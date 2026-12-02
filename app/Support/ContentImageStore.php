<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ContentImageStore
{
    /**
     * The widest an uploaded image's WebP copy is made.
     */
    public const MAX_WIDTH = 1600;

    /**
     * Store an image uploaded in the admin on the public disk under img/{folder}, plus a smaller WebP copy beside it.
     *
     * Returns the stored path, such as "img/products/abc.jpg", which ResponsiveImage resolves to a URL.
     */
    public static function store(UploadedFile $image, string $folder): string
    {
        $path = $image->store("img/{$folder}", 'public');

        self::makeWebpCopy(Storage::disk('public')->path($path));

        return $path;
    }

    /**
     * Delete an uploaded image and its WebP copy. Images shipped in public/img are never touched.
     */
    public static function delete(?string $path): void
    {
        if (blank($path) || ! str_starts_with($path, 'img/') || ! ResponsiveImage::isUploaded($path)) {
            return;
        }

        $webpPath = preg_replace('/\.[^.\/]+$/', '.webp', $path);

        Storage::disk('public')->delete(array_unique([$path, $webpPath]));
    }

    /**
     * Write a WebP copy, scaled down to MAX_WIDTH, beside the image, using GD when it is available.
     */
    private static function makeWebpCopy(string $absolutePath): void
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return;
        }

        try {
            $source = @imagecreatefromstring((string) file_get_contents($absolutePath));

            if (! $source instanceof GdImage) {
                return;
            }

            if (imagesx($source) > self::MAX_WIDTH) {
                $scaled = imagescale($source, self::MAX_WIDTH);
                $source = $scaled instanceof GdImage ? $scaled : $source;
            }

            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);

            imagewebp($source, preg_replace('/\.[^.\/]+$/', '.webp', $absolutePath), 80);
        } catch (Throwable) {
            // The original upload is still served when no WebP copy can be made.
        }
    }
}
