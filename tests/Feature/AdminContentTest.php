<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\ContentImage;
use App\Models\PastWork;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Product::query()->delete();
    Service::query()->delete();
    PastWork::query()->delete();
});

function contentAdmin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

dataset('admin content pages', [
    'products list' => fn () => route('admin.products.index'),
    'new product' => fn () => route('admin.products.create'),
    'edit product' => fn () => route('admin.products.edit', Product::factory()->create()),
    'services list' => fn () => route('admin.services.index'),
    'new service' => fn () => route('admin.services.create'),
    'edit service' => fn () => route('admin.services.edit', Service::factory()->create()),
    'past work list' => fn () => route('admin.work.index'),
    'new past work' => fn () => route('admin.work.create'),
    'edit past work' => fn () => route('admin.work.edit', PastWork::factory()->create()),
]);

it('sends guests to the sign in page', function (string $url) {
    $this->get($url)->assertRedirect(route('admin.login'));
})->with('admin content pages');

it('forbids signed-in users who are not admins', function (string $url) {
    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get($url)
        ->assertForbidden();
})->with('admin content pages');

it('shows admins the content pages, with the shared admin nav', function (string $url) {
    $this->actingAs(contentAdmin())
        ->get($url)
        ->assertSuccessful()
        ->assertSee('aria-label="Admin"', false)
        ->assertSee('Past work')
        ->assertSee('Sign out')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with('admin content pages');

it('re-checks the admin middleware on every Livewire action, not just the first page load', function () {
    expect(Livewire::getPersistentMiddleware())->toContain(EnsureUserIsAdmin::class, 'Illuminate\\Auth\\Middleware\\Authenticate');
});

it('lists every product, shown or hidden, in display order', function () {
    Product::factory()->create(['name' => 'Second Product', 'order' => 2]);
    Product::factory()->inactive()->create(['name' => 'Hidden Product', 'order' => 1]);

    $this->actingAs(contentAdmin())
        ->get(route('admin.products.index'))
        ->assertSeeInOrder(['Hidden Product', 'Second Product']);
});

it('creates a product with repeatable features, highlights and an uploaded image', function () {

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.product-form')
        ->set('form.name', 'Recipe Box')
        ->set('form.description', 'Plan meals for the week.')
        ->set('form.features', ['Weekly planner', '', ' Shopping list '])
        ->call('addRow', 'highlights')
        ->set('form.highlights.0.title', 'Quick')
        ->set('form.highlights.0.description', 'Set up in a minute.')
        ->call('addRow', 'faq')
        ->set('form.monthly_price', '3.99')
        ->set('form.link', 'https://recipes.example.com')
        ->set('form.image', UploadedFile::fake()->image('recipe.png', 2000, 1000))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->name)->toBe('Recipe Box')
        ->and($product->slug)->toBe('recipe-box')
        ->and($product->features)->toBe(['Weekly planner', 'Shopping list'])
        ->and($product->getRawOriginal('features'))->toBe('Weekly planner|Shopping list')
        ->and($product->highlights)->toBe([['title' => 'Quick', 'description' => 'Set up in a minute.']])
        ->and($product->faq)->toBeNull()
        ->and((float) $product->monthly_price)->toBe(3.99)
        ->and(ContentImage::isReference($product->img))->toBeTrue()
        ->and($product->hasImage())->toBeTrue();

    $image = ContentImage::query()->findOrFail(ContentImage::idFromReference($product->img));

    expect($image->mime_type)->toBe('image/png')
        ->and($image->width)->toBe(2000)
        ->and($image->webp_width)->toBe(1600)
        ->and($image->webp_height)->toBe(800)
        ->and(getimagesizefromstring(base64_decode($image->webp_data))[0])->toBe(1600);
});

it('edits a product and its screenshots', function () {
    $product = Product::factory()->withDetails()->create(['name' => 'Old Name']);

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.product-form', ['product' => $product])
        ->assertSet('form.name', 'Old Name')
        ->assertSet('form.features', ['Fast', 'Reliable', 'Simple'])
        ->set('form.name', 'New Name')
        ->call('removeRow', 'features', 1)
        ->call('addRow', 'screenshots')
        ->set('form.screenshotUploads.1', UploadedFile::fake()->image('shot.jpg'))
        ->set('form.screenshots.1.alt', 'Settings screen')
        ->call('save')
        ->assertHasNoErrors();

    $product->refresh();

    expect($product->name)->toBe('New Name')
        ->and($product->features)->toBe(['Fast', 'Simple'])
        ->and($product->screenshots)->toHaveCount(2)
        ->and($product->screenshots[0])->toBe(['img' => 'planner.png', 'alt' => 'Dashboard'])
        ->and($product->screenshots[1]['alt'])->toBe('Settings screen')
        ->and(ContentImage::isReference($product->screenshots[1]['img']))->toBeTrue();
});

it('validates the product form', function (array $input, string $errorKey) {

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.product-form')
        ->set('form.name', 'Valid Name')
        ->set('form.description', 'Valid description')
        ->set($input)
        ->call('save')
        ->assertHasErrors($errorKey);

    expect(Product::query()->count())->toBe(0);
})->with([
    'missing name' => [['form.name' => ''], 'form.name'],
    'missing description' => [['form.description' => ''], 'form.description'],
    'bad slug' => [['form.slug' => 'Not a slug!'], 'form.slug'],
    'unknown audience' => [['form.audience' => 'aliens'], 'form.audience'],
    'pipe in a feature' => [['form.features' => ['One|Two']], 'form.features.0'],
    'price not a number' => [['form.monthly_price' => 'cheap'], 'form.monthly_price'],
    'link not a url' => [['form.link' => 'not a link'], 'form.link'],
    'image not an image' => [['form.image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], 'form.image'],
    'image over 2 MB' => [['form.image' => UploadedFile::fake()->image('huge.jpg')->size(2049)], 'form.image'],
    'screenshot not an image' => [['form.screenshotUploads' => [UploadedFile::fake()->create('notes.txt', 1, 'text/plain')]], 'form.screenshotUploads.0'],
]);

it('refuses a slug another product already uses', function () {
    Product::factory()->create(['slug' => 'taken']);

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.product-form')
        ->set('form.name', 'Another')
        ->set('form.description', 'Another product')
        ->set('form.slug', 'taken')
        ->call('save')
        ->assertHasErrors('form.slug');
});

it('creates a service, and requires its image', function () {

    $component = Livewire::actingAs(contentAdmin())
        ->test('pages::admin.service-form')
        ->set('form.name', 'Hosting')
        ->set('form.description', 'Managed hosting.')
        ->set('form.features', ['Backups', 'Monitoring'])
        ->set('form.one_time_price', '499')
        ->call('save')
        ->assertHasErrors('form.image');

    expect(Service::query()->count())->toBe(0);

    $component->set('form.image', UploadedFile::fake()->image('hosting.jpg'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.services.index'));

    $service = Service::query()->sole();

    expect($service->features)->toBe(['Backups', 'Monitoring'])
        ->and((float) $service->one_time_price)->toBe(499.0)
        ->and(ContentImage::isReference($service->img))->toBeTrue();
});

it('validates the service form', function (array $input, string $errorKey) {
    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.service-form', ['service' => Service::factory()->create()])
        ->set($input)
        ->call('save')
        ->assertHasErrors($errorKey);
})->with([
    'missing name' => [['form.name' => ''], 'form.name'],
    'price below -1' => [['form.one_time_price' => '-5'], 'form.one_time_price'],
    'pipe in a feature' => [['form.features' => ['A|B']], 'form.features.0'],
    'image not an image' => [['form.image' => UploadedFile::fake()->create('a.txt', 1, 'text/plain')], 'form.image'],
]);

it('edits past work and replaces its uploaded image', function () {
    $oldImage = ContentImage::factory()->create();
    $pastWork = PastWork::factory()->create(['img' => $oldImage->reference()]);

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.work-form', ['pastWork' => $pastWork])
        ->set('form.description', 'A new description.')
        ->set('form.image', UploadedFile::fake()->image('new.jpg'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.work.index'));

    $pastWork->refresh();

    expect($pastWork->description)->toBe('A new description.')
        ->and($pastWork->img)->not->toBe($oldImage->reference())
        ->and(ContentImage::isReference($pastWork->img))->toBeTrue();

    expect(ContentImage::query()->whereKey($oldImage->id)->exists())->toBeFalse()
        ->and(ContentImage::query()->count())->toBe(1);
});

it('validates the past work form', function (array $input, string $errorKey) {
    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.work-form')
        ->set(['form.name' => 'Site', 'form.description' => 'A site', 'form.type' => 'website', ...$input])
        ->call('save')
        ->assertHasErrors($errorKey);
})->with([
    'missing name' => [['form.name' => ''], 'form.name'],
    'missing type' => [['form.type' => ''], 'form.type'],
    'missing image' => [[], 'form.image'],
]);

it('adds new rows to the end of the order', function () {
    PastWork::factory()->create(['order' => 7]);

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.work-form')
        ->set(['form.name' => 'Newest', 'form.description' => 'd', 'form.type' => 'website'])
        ->set('form.image', UploadedFile::fake()->image('new.jpg'))
        ->call('save');

    expect(PastWork::query()->firstWhere('name', 'Newest')->order)->toBe(8);
});

it('hides and shows rows', function (string $component, string $modelClass) {
    $item = $modelClass::factory()->create(['active' => true]);

    Livewire::actingAs(contentAdmin())
        ->test($component)
        ->call('toggleActive', $item->id);

    expect($item->fresh()->active)->toBeFalse();
})->with([
    'products' => ['pages::admin.products', Product::class],
    'services' => ['pages::admin.services', Service::class],
    'past work' => ['pages::admin.work', PastWork::class],
]);

it('reorders rows by dragging and with the arrow buttons', function () {
    $first = Service::factory()->create(['name' => 'First', 'order' => 1]);
    $second = Service::factory()->create(['name' => 'Second', 'order' => 2]);
    $third = Service::factory()->create(['name' => 'Third', 'order' => 3]);

    $component = Livewire::actingAs(contentAdmin())
        ->test('pages::admin.services')
        ->call('sort', $third->id, 0);

    expect(Service::query()->ordered()->pluck('name')->all())->toBe(['Third', 'First', 'Second']);

    $component->call('move', $third->id, 1);

    expect(Service::query()->ordered()->pluck('name')->all())->toBe(['First', 'Third', 'Second']);

    $component->call('move', $first->id, -1);

    expect(Service::query()->ordered()->pluck('name')->all())->toBe(['First', 'Third', 'Second']);
});

it('deletes a row and its uploaded images, but never shipped images', function () {
    $mainImage = ContentImage::factory()->create();
    $screenshot = ContentImage::factory()->create();
    $unrelatedImage = ContentImage::factory()->create();

    $product = Product::factory()->create([
        'img' => $mainImage->reference(),
        'screenshots' => [['img' => $screenshot->reference(), 'alt' => ''], ['img' => 'planner.png', 'alt' => '']],
    ]);

    Livewire::actingAs(contentAdmin())
        ->test('pages::admin.products')
        ->call('delete', $product->id);

    expect(Product::query()->count())->toBe(0);
    expect(ContentImage::query()->pluck('id')->all())->toBe([$unrelatedImage->id])
        ->and(is_file(public_path('img/planner.png')))->toBeTrue();
});

it('shows changes on the homepage straight away, in the chosen order', function () {
    $uploaded = ContentImage::factory()->create();

    PastWork::factory()->create(['name' => 'Later Work', 'order' => 2]);
    $work = PastWork::factory()->create(['name' => 'Earlier Work', 'order' => 1, 'img' => $uploaded->reference()]);
    Product::factory()->create(['name' => 'Zebra App', 'order' => 1]);
    Product::factory()->create(['name' => 'Alpha App', 'order' => 2]);
    $hidden = Service::factory()->create(['name' => 'Soon Hidden Service']);

    Livewire::actingAs(contentAdmin())->test('pages::admin.services')->call('toggleActive', $hidden->id);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Zebra App', 'Alpha App'])
        ->assertSeeInOrder(['Earlier Work', 'Later Work'])
        ->assertSee(route('content-images.show', [$uploaded, 'original']))
        ->assertDontSee('Soon Hidden Service');
});
