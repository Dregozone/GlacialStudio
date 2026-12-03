<?php

namespace App\Support;

use App\Models\ContentImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Keeps images uploaded in the admin in the database, base64-encoded, so they survive redeploys
 * to servers whose disk is wiped.
 */
class ContentImageStore
{
    /**
     * The widest an uploaded image's WebP copy is made.
     */
    public const MAX_WIDTH = 1600;

    /**
     * Store an uploaded image, plus a smaller WebP copy when GD can make one.
     *
     * Returns the reference to save in the image column, such as "db:12", which ResponsiveImage resolves to a URL.
     */
    public static function store(UploadedFile $image): string
    {
        $contents = (string) file_get_contents($image->getRealPath());
        $size = @getimagesizefromstring($contents);
        $webp = self::makeWebpCopy($contents);

        $contentImage = ContentImage::query()->create([
            'mime_type' => $size['mime'] ?? ($image->getMimeType() ?: 'application/octet-stream'),
            'width' => $size ? $size[0] : null,
            'height' => $size ? $size[1] : null,
            'data' => base64_encode($contents),
            'webp_width' => $webp['width'] ?? null,
            'webp_height' => $webp['height'] ?? null,
            'webp_data' => isset($webp) ? base64_encode($webp['contents']) : null,
        ]);

        return $contentImage->reference();
    }

    /**
     * Delete a stored image. Images shipped in public/img are never touched.
     */
    public static function delete(?string $reference): void
    {
        $id = ContentImage::idFromReference($reference);

        if ($id !== null) {
            ContentImage::query()->whereKey($id)->delete();
        }
    }

    /**
     * A WebP copy of the image, scaled down to MAX_WIDTH, or null when GD isn't available or can't read it.
     *
     * @return array{contents: string, width: int, height: int}|null
     */
    private static function makeWebpCopy(string $contents): ?array
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $source = @imagecreatefromstring($contents);

            if (! $source instanceof GdImage) {
                return null;
            }

            if (imagesx($source) > self::MAX_WIDTH) {
                $scaled = imagescale($source, self::MAX_WIDTH);
                $source = $scaled instanceof GdImage ? $scaled : $source;
            }

            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);

            ob_start();
            $written = imagewebp($source, null, 80);
            $webp = (string) ob_get_clean();

            if (! $written || $webp === '') {
                return null;
            }

            return ['contents' => $webp, 'width' => imagesx($source), 'height' => imagesy($source)];
        } catch (Throwable) {
            // The original upload is still served when no WebP copy can be made.
            return null;
        }
    }
}
