<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Reads the latest posts from the owner's external RSS or Atom feed (config studio.blog_feed_url).
 */
class BlogFeed
{
    /**
     * How long a fetched feed is kept, in seconds (6 hours).
     */
    public const CACHE_SECONDS = 6 * 60 * 60;

    /**
     * How long a failed fetch is remembered before trying again, in seconds, so a broken feed isn't fetched on every page view.
     */
    public const FAILURE_CACHE_SECONDS = 15 * 60;

    /**
     * Whether a feed URL is configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('studio.blog_feed_url'));
    }

    /**
     * The newest posts from the feed, or an empty list when none is configured or it can't be read.
     *
     * @return list<array{title: string, url: string, summary: string, published_at: ?Carbon}>
     */
    public function latest(int $limit = 3): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $url = (string) config('studio.blog_feed_url');
        $cacheKey = 'studio.blog-feed.'.sha1($url);

        $cached = Cache::get($cacheKey);

        if (! is_array($cached)) {
            $items = $this->fetch($url);
            $cached = ['items' => $items ?? []];

            Cache::put($cacheKey, $cached, $items === null ? self::FAILURE_CACHE_SECONDS : self::CACHE_SECONDS);
        }

        return array_map(fn (array $item): array => [
            ...$item,
            'published_at' => $item['published_at'] !== null ? Carbon::parse($item['published_at']) : null,
        ], array_slice($cached['items'], 0, $limit));
    }

    /**
     * Fetch and parse the feed, or null when it can't be fetched or read.
     *
     * @return list<array{title: string, url: string, summary: string, published_at: ?string}>|null
     */
    private function fetch(string $url): ?array
    {
        try {
            $response = Http::timeout(5)->connectTimeout(3)->accept('application/rss+xml, application/atom+xml, application/xml, text/xml')->get($url);

            if (! $response->successful()) {
                return null;
            }

            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            if ($xml === false) {
                return null;
            }

            return $this->parse($xml);
        } catch (Throwable $exception) {
            Log::info('The blog feed could not be read.', ['url' => $url, 'error' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * Read the items of an RSS 2.0 or Atom feed, newest first, keeping only those with a title and an http(s) link.
     *
     * @return list<array{title: string, url: string, summary: string, published_at: ?string}>
     */
    private function parse(SimpleXMLElement $xml): array
    {
        $items = [];

        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $items[] = $this->item(
                    (string) $item->title,
                    (string) $item->link,
                    (string) $item->description,
                    (string) $item->pubDate,
                );
            }
        } else {
            $xml->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');

            foreach ($xml->xpath('//atom:entry') ?: [] as $entry) {
                $entry->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');
                $link = $entry->xpath('atom:link[@rel="alternate"]/@href') ?: $entry->xpath('atom:link/@href') ?: [];

                $items[] = $this->item(
                    (string) $entry->title,
                    (string) ($link[0] ?? ''),
                    (string) $entry->summary !== '' ? (string) $entry->summary : (string) $entry->content,
                    (string) $entry->published !== '' ? (string) $entry->published : (string) $entry->updated,
                );
            }
        }

        $items = array_values(array_filter($items));

        usort($items, fn (array $a, array $b): int => strcmp((string) $b['published_at'], (string) $a['published_at']));

        return $items;
    }

    /**
     * One feed item, or null when it has no title or no safe link.
     *
     * @return array{title: string, url: string, summary: string, published_at: ?string}|null
     */
    private function item(string $title, string $url, string $summary, string $date): ?array
    {
        $title = trim(html_entity_decode(strip_tags($title)));
        $url = trim($url);

        if ($title === '' || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return null;
        }

        try {
            $publishedAt = $date !== '' ? Carbon::parse($date)->toIso8601String() : null;
        } catch (Throwable) {
            $publishedAt = null;
        }

        return [
            'title' => Str::limit($title, 120),
            'url' => $url,
            'summary' => Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($summary)))), 160),
            'published_at' => $publishedAt,
        ];
    }
}
