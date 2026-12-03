<?php

namespace App\Support;

use App\Models\ContentImage;
use Illuminate\Support\Str;

class ResponsiveImage
{
    /**
     * Describe an image: its URL, a smaller WebP copy's URL when there is one, and its size.
     *
     * An image is either a file shipped in public/img (such as "founder.png") or an image uploaded
     * in the admin and kept in the database (a reference such as "db:12").
     *
     * @return array{src: string, webp: ?string, width: ?int, height: ?int}
     */
    public static function for(string $fileName): array
    {
        if (ContentImage::isReference($fileName)) {
            return self::forStoredImage($fileName);
        }

        $webpFileName = Str::beforeLast($fileName, '.').'.webp';

        $hasWebp = $webpFileName !== $fileName && is_file(public_path('img/'.$webpFileName));
        $sizedFile = public_path('img/'.($hasWebp ? $webpFileName : $fileName));
        $size = is_file($sizedFile) ? @getimagesize($sizedFile) : false;

        return [
            'src' => asset('img/'.$fileName),
            'webp' => $hasWebp ? asset('img/'.$webpFileName) : null,
            'width' => $size ? $size[0] : null,
            'height' => $size ? $size[1] : null,
        ];
    }

    /**
     * Whether the image exists in public/img or in the database.
     */
    public static function exists(string $fileName): bool
    {
        if (ContentImage::isReference($fileName)) {
            return self::storedImage($fileName) !== null;
        }

        return is_file(public_path('img/'.$fileName));
    }

    /**
     * Describe an image kept in the database.
     *
     * @return array{src: string, webp: ?string, width: ?int, height: ?int}
     */
    private static function forStoredImage(string $reference): array
    {
        $image = self::storedImage($reference);

        if ($image === null) {
            return ['src' => '', 'webp' => null, 'width' => null, 'height' => null];
        }

        $hasWebp = $image->hasWebp();

        return [
            'src' => route('content-images.show', [$image, 'original']),
            'webp' => $hasWebp ? route('content-images.show', [$image, 'webp']) : null,
            'width' => $hasWebp ? $image->webp_width : $image->width,
            'height' => $hasWebp ? $image->webp_height : $image->height,
        ];
    }

    /**
     * The stored image a reference points at, without its encoded data, looked up once per request.
     */
    private static function storedImage(string $reference): ?ContentImage
    {
        $id = ContentImage::idFromReference($reference);

        return once(fn (): ?ContentImage => ContentImage::query()->withoutData()->find($id));
    }
}
