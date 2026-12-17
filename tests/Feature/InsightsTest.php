<?php

use App\Models\Post;
use App\Services\BlogFeed;
use Database\Seeders\PostSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * A small RSS feed with the given number of items, newest first.
 */
function rssFeed(int $items = 4): string
{
    $entries = collect(range(1, $items))->map(fn (int $number): string => '<item>'
        ."<title>Feed post {$number}</title>"
        ."<link>https://dregozone.com/posts/{$number}</link>"
        ."<description>&lt;p&gt;Summary {$number}&lt;/p&gt;</description>"
        .'<pubDate>'.now()->subDays($number)->toRssString().'</pubDate>'
        .'</item>')->implode('');

    return '<?xml version="1.0"?><rss version="2.0"><channel><title>Dregozone</title>'.$entries.'</channel></rss>';
}

it('lists published posts, newest first, with pagination', function () {
    Post::factory()->create(['title' => 'Older Post', 'published_at' => now()->subDays(5)]);
    Post::factory()->create(['title' => 'Newer Post', 'published_at' => now()->subDay()]);
    Post::factory()->count(9)->create(['published_at' => now()->subMonth()]);

    $this->get(route('insights.index'))
        ->assertSuccessful()
        ->assertSee('<title>Insights - Glacial Studio</title>', false)
        ->assertSeeInOrder(['Newer Post', 'Older Post'])
        ->assertSee('Page 1 of 2')
        ->assertSee('Older posts');

    $this->get(route('insights.index', ['page' => 2]))
        ->assertSuccessful()
        ->assertDontSee('Newer Post')
        ->assertSee('Newer posts');
});

it('leaves drafts, scheduled and inactive posts off the list', function () {
    Post::factory()->create(['title' => 'Live Post']);
    Post::factory()->draft()->create(['title' => 'Draft Post']);
    Post::factory()->scheduled()->create(['title' => 'Scheduled Post']);
    Post::factory()->inactive()->create(['title' => 'Hidden Post']);

    $this->get(route('insights.index'))
        ->assertSee('Live Post')
        ->assertDontSee('Draft Post')
        ->assertDontSee('Scheduled Post')
        ->assertDontSee('Hidden Post');
});

it('says there are no posts yet when none are published', function () {
    $this->get(route('insights.index'))
        ->assertSuccessful()
        ->assertSee('No posts yet');
});

it('shows a published post with its own meta and Article structured data', function () {
    $post = Post::factory()->create([
        'title' => 'How Much Does A Website Cost',
        'excerpt' => 'A straight answer on small business website prices in the UK.',
        'body' => "## The short answer\n\nIt depends on **what you need**.",
    ]);

    $html = $this->get(route('insights.show', $post))
        ->assertSuccessful()
        ->assertSee('<title>How Much Does A Website Cost - Glacial Studio</title>', false)
        ->assertSee('<meta name="description" content="A straight answer on small business website prices in the UK.">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<link rel="canonical" href="'.route('insights.show', $post).'">', false)
        ->assertSee('<h2>The short answer</h2>', false)
        ->assertSee('<strong>what you need</strong>', false)
        ->getContent();

    preg_match('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', $html, $jsonLd);
    $data = json_decode($jsonLd[1], true);

    expect($data)
        ->{'@type'}->toBe('Article')
        ->headline->toBe('How Much Does A Website Cost')
        ->datePublished->toBe($post->published_at->toIso8601String())
        ->author->toMatchArray(['@type' => 'Person', 'name' => 'Anders Learmonth'])
        ->publisher->toMatchArray(['@type' => 'Organization', 'name' => 'Glacial Studio']);
});

it('returns 404 for draft, scheduled and inactive posts', function (string $state) {
    $post = Post::factory()->{$state}()->create();

    $this->get(route('insights.show', $post))->assertNotFound();
})->with(['draft', 'scheduled', 'inactive']);

it('returns 404 for a post that does not exist', function () {
    $this->get('/insights/no-such-post')->assertNotFound();
});

it('renders Markdown safely, stripping raw HTML and unsafe links', function () {
    $post = Post::factory()->create([
        'body' => "Hello <script>alert('x')</script> <img src=x onerror=alert(1)>\n\n[Click me](javascript:alert(1))\n\n<iframe src=\"https://evil.example\"></iframe>",
    ]);

    $html = $post->bodyHtml();

    expect($html)
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toContain('<iframe')
        ->not->toContain('javascript:')
        ->toContain('Click me');

    $this->get(route('insights.show', $post))
        ->assertSuccessful()
        ->assertDontSee("<script>alert('x')</script>", false)
        ->assertDontSee('javascript:alert', false);
});

it('gives new posts a unique slug from their title', function () {
    $first = Post::factory()->create(['title' => 'Same Title', 'slug' => null]);
    $second = Post::factory()->create(['title' => 'Same Title', 'slug' => null]);

    expect($first->slug)->toBe('same-title')
        ->and($second->slug)->toBe('same-title-2');
});

it('shows the latest three insights on the homepage only when posts exist', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('Latest <span class="gradient-text">insights</span>', false)
        ->assertDontSee(route('insights.index').'"', false);

    Post::factory()->create(['title' => 'First Post', 'published_at' => now()->subDays(4)]);
    Post::factory()->create(['title' => 'Second Post', 'published_at' => now()->subDays(3)]);
    Post::factory()->create(['title' => 'Third Post', 'published_at' => now()->subDays(2)]);
    Post::factory()->create(['title' => 'Fourth Post', 'published_at' => now()->subDay()]);
    Post::factory()->draft()->create(['title' => 'Draft Post']);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Latest <span class="gradient-text">insights</span>', false)
        ->assertSeeInOrder(['Fourth Post', 'Third Post', 'Second Post'])
        ->assertDontSee('First Post')
        ->assertDontSee('Draft Post')
        ->assertSee(route('insights.index').'"', false);
});

it('fills the homepage strip from the configured feed and caches it', function () {
    config(['studio.blog_feed_url' => 'https://dregozone.com/feed']);
    Http::fake(['dregozone.com/*' => Http::response(rssFeed(), 200, ['Content-Type' => 'application/rss+xml'])]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Latest <span class="gradient-text">insights</span>', false)
        ->assertSeeInOrder(['Feed post 1', 'Feed post 2', 'Feed post 3'])
        ->assertDontSee('Feed post 4')
        ->assertSee('https://dregozone.com/posts/1')
        ->assertSee('Summary 1')
        ->assertDontSee('&lt;p&gt;Summary', false);

    $this->get(route('home'))->assertSuccessful();

    Http::assertSentCount(1);
});

it('puts posts written here before feed posts', function () {
    config(['studio.blog_feed_url' => 'https://dregozone.com/feed']);
    Http::fake(['dregozone.com/*' => Http::response(rssFeed())]);
    Post::factory()->create(['title' => 'Local Post']);

    $this->get(route('home'))
        ->assertSeeInOrder(['Local Post', 'Feed post 1', 'Feed post 2'])
        ->assertDontSee('Feed post 3');
});

it('reads Atom feeds too', function () {
    config(['studio.blog_feed_url' => 'https://dregozone.com/atom']);
    Http::fake(['dregozone.com/*' => Http::response(
        '<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom"><title>Dregozone</title>'
        .'<entry><title>Atom post</title><link rel="alternate" href="https://dregozone.com/atom-post"/>'
        .'<summary>Atom summary</summary><updated>2026-12-01T10:00:00Z</updated></entry></feed>'
    )]);

    expect(app(BlogFeed::class)->latest())
        ->toHaveCount(1)
        ->{0}->toMatchArray(['title' => 'Atom post', 'url' => 'https://dregozone.com/atom-post', 'summary' => 'Atom summary']);
});

it('skips feed items whose links are not http or https', function () {
    config(['studio.blog_feed_url' => 'https://dregozone.com/feed']);
    Http::fake(['dregozone.com/*' => Http::response(
        '<?xml version="1.0"?><rss version="2.0"><channel>'
        .'<item><title>Bad</title><link>javascript:alert(1)</link></item>'
        .'<item><title>Good</title><link>https://dregozone.com/good</link></item>'
        .'</channel></rss>'
    )]);

    expect(collect(app(BlogFeed::class)->latest())->pluck('title')->all())->toBe(['Good']);
});

it('fails silently when the feed errors, times out or is not XML', function (Closure $response) {
    config(['studio.blog_feed_url' => 'https://dregozone.com/feed']);
    Http::fake(['dregozone.com/*' => $response]);

    expect(app(BlogFeed::class)->latest())->toBe([]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('Latest <span class="gradient-text">insights</span>', false);
})->with([
    'server error' => fn () => fn () => Http::response('Oops', 500),
    'timeout' => fn () => fn () => throw new ConnectionException('Timed out'),
    'not XML' => fn () => fn () => Http::response('<html><body>Not a feed'),
]);

it('remembers a failed fetch for a short while instead of retrying on every page view', function () {
    config(['studio.blog_feed_url' => 'https://dregozone.com/feed']);
    Http::fake(['dregozone.com/*' => Http::response('Oops', 500)]);

    app(BlogFeed::class)->latest();
    app(BlogFeed::class)->latest();

    Http::assertSentCount(1);

    $this->travel(BlogFeed::FAILURE_CACHE_SECONDS + 1)->seconds();
    app(BlogFeed::class)->latest();

    Http::assertSentCount(2);
});

it('does not fetch anything when no feed is configured', function () {
    config(['studio.blog_feed_url' => null]);
    Http::fake();

    expect(app(BlogFeed::class)->latest())->toBe([]);

    Http::assertNothingSent();
});

it('serves an RSS feed of published posts', function () {
    $post = Post::factory()->create(['title' => 'Feed & Friends']);
    Post::factory()->draft()->create(['title' => 'Draft Post']);

    $response = $this->get(route('insights.feed'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());

    expect($xml)->not->toBeFalse()
        ->and(count($xml->channel->item))->toBe(1)
        ->and((string) $xml->channel->item[0]->title)->toBe('Feed & Friends')
        ->and((string) $xml->channel->item[0]->link)->toBe(route('insights.show', $post));
});

it('adds the insights list and published posts to the sitemap only once there are posts', function () {
    $this->get('/sitemap.xml')->assertDontSee('/insights');

    $post = Post::factory()->create();
    Post::factory()->draft()->create(['slug' => 'draft-post']);

    $this->get('/sitemap.xml')
        ->assertSee('<loc>'.route('insights.index').'</loc>', false)
        ->assertSee('<loc>'.route('insights.show', $post).'</loc>', false)
        ->assertDontSee('draft-post');
});

it('links to the insights list from the footer only once there are posts', function () {
    $this->get(route('meet-the-owner'))->assertDontSee(route('insights.index').'"', false);

    Post::factory()->create();

    $this->get(route('meet-the-owner'))->assertSee(route('insights.index').'"', false);
});

it('seeds one inactive example post that never shows on the site', function () {
    $this->seed(PostSeeder::class);
    $this->seed(PostSeeder::class);

    $post = Post::query()->sole();

    expect($post->active)->toBeFalse();

    $this->get(route('insights.show', $post))->assertNotFound();
});

afterEach(function () {
    Cache::flush();
});
