<?php

use App\Models\PastWork;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Product::query()->delete();
    Service::query()->delete();
    PastWork::query()->delete();
});

it('exposes pipe-delimited features as a list without empty entries', function (string $modelClass) {
    $model = new $modelClass(['features' => 'Fast| Reliable ||Cheap|']);

    expect($model->features)->toBe(['Fast', 'Reliable', 'Cheap'])
        ->and((new $modelClass(['features' => '']))->features)->toBe([]);
})->with([
    'product' => Product::class,
    'service' => Service::class,
]);

it('keeps the features stored as a pipe-delimited string', function () {
    $product = Product::query()->create([
        'name' => 'Stored',
        'description' => 'Stored product',
        'features' => 'One|Two',
    ]);

    expect($product->getRawOriginal('features'))->toBe('One|Two');
});

it('scopes past work to active rows in display order', function () {
    PastWork::query()->create(['name' => 'Second', 'description' => 'd', 'type' => 't', 'img' => 'a.png', 'order' => 2]);
    PastWork::query()->create(['name' => 'Hidden', 'description' => 'd', 'type' => 't', 'img' => 'a.png', 'order' => 0, 'active' => false]);
    PastWork::query()->create(['name' => 'First', 'description' => 'd', 'type' => 't', 'img' => 'a.png', 'order' => 1]);

    expect(PastWork::query()->active()->ordered()->pluck('name')->all())->toBe(['First', 'Second']);
});

it('shows only active products, services and past work on the home page', function () {
    Product::query()->create(['name' => 'Visible Product', 'description' => 'd', 'features' => 'Shiny feature|Second feature']);
    Product::query()->create(['name' => 'Hidden Product', 'description' => 'd', 'features' => '', 'active' => false]);
    Service::query()->create(['name' => 'Visible Service', 'description' => 'd', 'features' => '', 'img' => 'a.png']);
    Service::query()->create(['name' => 'Hidden Service', 'description' => 'd', 'features' => '', 'img' => 'a.png', 'active' => false]);
    PastWork::query()->create(['name' => 'Visible Work', 'description' => 'd', 'type' => 't', 'img' => 'a.png', 'order' => 1]);
    PastWork::query()->create(['name' => 'Hidden Work', 'description' => 'd', 'type' => 't', 'img' => 'a.png', 'order' => 2, 'active' => false]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Visible Product')
        ->assertSee('Shiny feature')
        ->assertSee('Second feature')
        ->assertDontSee('Hidden Product')
        ->assertSee('Visible Service')
        ->assertDontSee('Hidden Service')
        ->assertSee('Visible Work')
        ->assertDontSee('Hidden Work');
});

it('asks search engines not to index the my-ip page', function () {
    $this->get(route('my-ip'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
