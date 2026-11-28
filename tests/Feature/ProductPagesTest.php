<?php

use App\Enums\ProductAudience;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('backfills slugs and audiences for the seeded products', function () {
    expect(Product::query()->where('name', 'Scribe MES')->first())
        ->slug->toBe('scribe-mes')
        ->audience->toBe(ProductAudience::Business)
        ->demo_request->toBeTrue()
        ->and(Product::query()->where('name', 'Better Planner')->first())
        ->slug->toBe('better-planner')
        ->audience->toBe(ProductAudience::Consumer)
        ->demo_request->toBeFalse();
});

it('shows a detail page for each active product', function () {
    $product = Product::factory()->withDetails()->create(['name' => 'Habit Hero']);

    $this->get(route('products.show', $product))
        ->assertSuccessful()
        ->assertSee('<title>Habit Hero - Glacial Studio</title>', false)
        ->assertSee($product->tagline)
        ->assertSee('Quick to set up')
        ->assertSee('Is there a free trial?')
        ->assertSee('£4.99 / month')
        ->assertSee('Try it now')
        ->assertSee('"@type":"SoftwareApplication"', false);
});

it('returns 404 for inactive or unknown products', function () {
    $product = Product::factory()->inactive()->create();

    $this->get(route('products.show', $product))->assertNotFound();
    $this->get('/products/does-not-exist')->assertNotFound();
});

it('hides empty detail sections instead of inventing content', function () {
    $product = Product::factory()->create();

    $this->get(route('products.show', $product))
        ->assertSuccessful()
        ->assertDontSee('Highlights')
        ->assertDontSee('Screenshots')
        ->assertDontSee('Questions</h2>', false);
});

it('offers Scribe MES a demo request linked to the contact form', function () {
    $this->get('/products/scribe-mes')
        ->assertSuccessful()
        ->assertSee('Request a demo')
        ->assertSee(e(route('home', ['type' => 'scribe-demo']).'#contact'), false)
        ->assertSee('Visit site');
});

it('groups the homepage products by audience', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    $business = strpos($html, 'For business');
    $apps = strpos($html, '>Apps</h3>');

    expect($business)->not->toBeFalse()
        ->and($apps)->not->toBeFalse()
        ->and(strpos($html, 'Scribe MES'))->toBeGreaterThan($business)->toBeLessThan($apps)
        ->and(strpos($html, 'Better Planner'))->toBeGreaterThan($apps)
        ->and($html)->toContain(route('products.show', 'scribe-mes'));
});

it('shows Live and Visit Site for a product with a link but no image', function () {
    Product::query()->delete();
    Product::factory()->create(['name' => 'Linked Only', 'img' => 'missing.png', 'link' => 'https://example.test']);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Linked Only')
        ->assertSee('Live')
        ->assertSee('Visit Site')
        ->assertSee('https://example.test', false)
        ->assertDontSee('Coming Soon');
});

it('shows the Candles shop as live with its image', function () {
    expect(public_path('img/candles.png'))->toBeFile();

    $html = $this->get(route('home'))->assertSuccessful()->getContent();
    $candlesCard = substr($html, strpos($html, 'img/candles.png') - 2000, 6000);

    expect($candlesCard)
        ->toContain('Live')
        ->toContain('https://candles.glacialstudio.co.uk')
        ->not->toContain('Coming Soon');
});

it('gives new products a unique slug from their name', function () {
    $first = Product::query()->create(['name' => 'Same Name', 'description' => 'd', 'features' => '']);
    $second = Product::query()->create(['name' => 'Same Name', 'description' => 'd', 'features' => '']);

    expect($first->slug)->toBe('same-name')
        ->and($second->slug)->toBe('same-name-2');
});
