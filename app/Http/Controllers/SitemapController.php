<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Public pages listed in the sitemap: route name => date the page last changed (Y-m-d).
     * Add a new public page here; leave out admin, API, honeypot and utility routes.
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'home' => '2026-11-28',
        'meet-the-owner' => '2026-11-28',
        'privacy-policy' => '2026-11-28',
        'terms-of-service' => '2026-11-28',
    ];

    /**
     * Render the XML sitemap of public pages.
     */
    public function __invoke(): Response
    {
        $entries = collect(self::PAGES)
            ->map(fn (string $lastModified, string $routeName): array => [
                'loc' => route($routeName),
                'lastmod' => $lastModified,
            ])
            ->values()
            ->concat($this->insightEntries());

        return response()
            ->view('sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * The insights list and each published post, only once there is at least one.
     *
     * @return list<array{loc: string, lastmod: string}>
     */
    private function insightEntries(): array
    {
        $posts = Post::query()->published()->latestPublished()->get(['id', 'slug', 'published_at', 'updated_at']);

        if ($posts->isEmpty()) {
            return [];
        }

        $postEntries = $posts->map(fn (Post $post): array => [
            'loc' => route('insights.show', $post),
            'lastmod' => $post->updated_at->toDateString(),
        ]);

        return [
            ['loc' => route('insights.index'), 'lastmod' => $posts->max('updated_at')->toDateString()],
            ...$postEntries->all(),
        ];
    }
}
