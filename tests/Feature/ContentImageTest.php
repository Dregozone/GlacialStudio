<?php

use App\Models\ContentImage;
use App\Support\ContentImageStore;
use App\Support\ResponsiveImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

it('stores an upload in the database with a smaller WebP copy', function () {
    $reference = ContentImageStore::store(UploadedFile::fake()->image('wide.jpg', 2400, 1200));

    $image = ContentImage::query()->sole();

    expect($reference)->toBe('db:'.$image->id)
        ->and($image->mime_type)->toBe('image/jpeg')
        ->and([$image->width, $image->height])->toBe([2400, 1200])
        ->and([$image->webp_width, $image->webp_height])->toBe([1600, 800])
        ->and(getimagesizefromstring(base64_decode($image->data))[0])->toBe(2400);
});

it('serves a stored image and its WebP copy from the database, cached for a year', function () {
    $reference = ContentImageStore::store(UploadedFile::fake()->image('photo.png', 300, 200));
    $image = ContentImage::query()->sole();

    $original = $this->get(route('content-images.show', [$image, 'original']))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('ETag', '"'.$image->id.'-original"')
        ->assertCookieMissing(config('session.cookie'));

    expect($original->headers->get('Cache-Control'))->toContain('max-age=31536000')->toContain('immutable')
        ->and($original->getContent())->toBe(base64_decode($image->data));

    $this->get(route('content-images.show', [$image, 'webp']))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'image/webp');

    expect(ResponsiveImage::for($reference))->toBe([
        'src' => route('content-images.show', [$image, 'original']),
        'webp' => route('content-images.show', [$image, 'webp']),
        'width' => 300,
        'height' => 200,
    ]);
});

it('answers a repeat request with 304 Not Modified', function () {
    $image = ContentImage::factory()->create();

    $this->get(route('content-images.show', [$image, 'original']), ['If-None-Match' => '"'.$image->id.'-original"'])
        ->assertStatus(304);
});

it('returns 404 for a missing image or a WebP copy that was never made', function () {
    $image = ContentImage::factory()->create();

    $this->get(route('content-images.show', [$image, 'webp']))->assertNotFound();
    $this->get(route('content-images.show', [$image->id + 1, 'original']))->assertNotFound();
    $this->get('/content-images/'.$image->id.'/gif')->assertNotFound();

    expect(ResponsiveImage::exists('db:'.($image->id + 1)))->toBeFalse()
        ->and(ResponsiveImage::exists($image->reference()))->toBeTrue();
});

it('deletes only stored images, never shipped files', function () {
    $image = ContentImage::factory()->create();

    ContentImageStore::delete('planner.png');
    ContentImageStore::delete(null);
    expect(ContentImage::query()->count())->toBe(1);

    ContentImageStore::delete($image->reference());
    expect(ContentImage::query()->count())->toBe(0);
});
