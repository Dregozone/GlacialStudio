<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets every crawler in, keeps the honeypot out and points to the sitemap', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)
        ->toContain("User-agent: *\nDisallow: /archive")
        ->toContain('Sitemap: https://glacialstudio.co.uk/sitemap.xml')
        ->not->toMatch('/^Disallow: \/\s*$/m');
});

it('serves a valid XML sitemap of the public pages only', function () {
    $response = $this->get('/sitemap.xml')
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());

    expect($xml)->not->toBeFalse();

    $locations = [];

    foreach ($xml->url as $url) {
        $locations[] = (string) $url->loc;
    }

    expect($locations)->toBe([
        route('home'),
        route('meet-the-owner'),
        route('privacy-policy'),
        route('terms-of-service'),
    ]);

    foreach ($xml->url as $url) {
        expect((string) $url->lastmod)->toMatch('/^\d{4}-\d{2}-\d{2}$/');
    }

    expect($response->getContent())
        ->not->toContain('/my-ip')
        ->not->toContain('/archive')
        ->not->toContain('/admin')
        ->not->toContain('/api');
});

it('renders a unique title, description, canonical and social tags on every public page', function () {
    $titles = [];
    $descriptions = [];

    foreach (['home', 'meet-the-owner', 'privacy-policy', 'terms-of-service'] as $routeName) {
        $html = $this->get(route($routeName))->assertSuccessful()->getContent();

        preg_match('/<title>(.*?)<\/title>/s', $html, $title);
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $description);

        $titles[] = $title[1];
        $descriptions[] = $description[1];

        expect($html)
            ->toContain('<link rel="canonical" href="'.route($routeName).'">')
            ->toContain('<meta property="og:title" content="'.$title[1].'">')
            ->toContain('<meta property="og:description" content="'.$description[1].'">')
            ->toContain('<meta property="og:url" content="'.route($routeName).'">')
            ->toContain('<meta property="og:image" content="'.asset('img/og-image.jpg').'">')
            ->toContain('<meta property="og:site_name" content="Glacial Studio">')
            ->toContain('<meta property="og:locale" content="en_GB">')
            ->toContain('<meta property="og:type"')
            ->toContain('<meta name="twitter:card" content="summary_large_image">')
            ->not->toContain('name="keywords"');
    }

    expect(array_unique($titles))->toHaveCount(4)
        ->and(array_unique($descriptions))->toHaveCount(4);
});

it('ships the social share image and favicons the layout links to', function () {
    [$width, $height] = getimagesize(public_path('img/og-image.jpg'));

    expect([$width, $height])->toBe([1200, 630])
        ->and(public_path('favicon-96x96.png'))->toBeFile()
        ->and(public_path('apple-touch-icon.png'))->toBeFile();
});

/**
 * Pull the JSON-LD blocks out of a page.
 *
 * @return list<array<string, mixed>>
 */
function jsonLdBlocks(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

it('describes the studio with JSON-LD on the homepage', function () {
    $blocks = collect(jsonLdBlocks($this->get(route('home'))->getContent()))
        ->where('@type', 'ProfessionalService')
        ->values()
        ->all();

    expect($blocks)->toHaveCount(1)
        ->and($blocks[0])->toMatchArray([
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            'name' => 'Glacial Studio',
            'url' => route('home'),
            'logo' => asset('img/gs-logo.png'),
            'email' => 'hello@glacialstudio.co.uk',
            'sameAs' => ['https://www.facebook.com/GlacialStudioWebSolutions'],
        ])
        ->and($blocks[0]['areaServed']['name'])->toBe('United Kingdom');
});

it('describes the founder with JSON-LD on Meet the Owner', function () {
    $blocks = jsonLdBlocks($this->get(route('meet-the-owner'))->getContent());

    expect($blocks)->toHaveCount(1)
        ->and($blocks[0]['@type'])->toBe('Person')
        ->and($blocks[0]['worksFor']['name'])->toBe('Glacial Studio');
});
