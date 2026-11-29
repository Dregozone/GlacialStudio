<?php

use App\Support\ResponsiveImage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The <img> tags on a rendered page.
 *
 * @return list<string>
 */
function imageTags(string $html): array
{
    preg_match_all('/<img\b[^>]*>/s', $html, $matches);

    return $matches[0];
}

it('lazy-loads every image below the header and gives each a width and height', function (string $routeName) {
    $tags = imageTags($this->get(route($routeName))->assertSuccessful()->getContent());

    expect($tags)->not->toBeEmpty();

    foreach ($tags as $tag) {
        $isHeaderLogo = str_contains($tag, 'fetchpriority="high"');

        expect($tag)
            ->toMatch('/\swidth="\d+"/')
            ->toMatch('/\sheight="\d+"/')
            ->toContain('decoding="async"');

        if (! $isHeaderLogo) {
            expect($tag)->toContain('loading="lazy"');
        }
    }
})->with(['home', 'meet-the-owner']);

it('keeps the homepage images under 1 MB in total', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    preg_match_all('/<picture\b.*?<\/picture>|<img\b[^>]*>/s', $html, $matches);

    $totalBytes = collect($matches[0])
        ->map(function (string $markup): string {
            preg_match('/<source srcset="([^"]+)"/', $markup, $webp);
            preg_match('/<img[^>]*\ssrc="([^"]+)"/', $markup, $img);

            return $webp[1] ?? $img[1];
        })
        ->unique()
        ->map(fn (string $url): string => public_path(ltrim(parse_url($url, PHP_URL_PATH), '/')))
        ->filter(fn (string $path): bool => is_file($path))
        ->sum(fn (string $path): int => filesize($path));

    expect($totalBytes)->toBeLessThan(1024 * 1024);
});

it('no longer ships the 8.7 MB founder photo or the unused images', function (string $file) {
    expect(public_path($file))->not->toBeFile();
})->with([
    'img/wedding-morning-tsp.png',
    'img/wedding-morning-tsp-noshadow.png',
    'img/scribe2.png',
    'img/hero-top.png',
    'img/hero-bottom.png',
    'img/hero2.png',
    'img/beeactive.jpg',
    'favicon-old.ico',
    'favicon-old.svg',
]);

it('describes an image with its WebP copy and size', function () {
    $image = ResponsiveImage::for('founder.png');

    expect($image['src'])->toBe(asset('img/founder.png'))
        ->and($image['webp'])->toBe(asset('img/founder.webp'))
        ->and($image['width'])->toBe(1000)
        ->and($image['height'])->toBe(667);
});

it('falls back to the original when there is no WebP copy or no file', function () {
    expect(ResponsiveImage::for('missing.png'))->toBe([
        'src' => asset('img/missing.png'),
        'webp' => null,
        'width' => null,
        'height' => null,
    ]);
});

it('requests fewer font weights', function () {
    $html = $this->get(route('home'))->getContent();

    expect($html)
        ->toContain('family=Inter:wght@300;400;500;600;700&')
        ->toContain('family=Playfair+Display:wght@400;600;700&')
        ->toContain('display=swap')
        ->not->toContain('font-awesome/6.7.2/css/all.min.css');
});
