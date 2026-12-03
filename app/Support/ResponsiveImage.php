<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResponsiveImage
{
    /**
     * Describe an image: its URL, a smaller WebP copy's URL when one sits beside it, and its size.
     *
     * Images are looked up in public/img first (the files shipped with the site), then on the public
     * storage disk (images uploaded in the admin, stored as paths such as "img/products/abc.jpg").
     *
     * @return array{src: string, webp: ?string, width: ?int, height: ?int}
     */
    public static function for(string $fileName): array
    {
        $webpFileName = Str::beforeLast($fileName, '.').'.webp';
        $isUploaded = self::isUploaded($fileName);

        $hasWebp = $webpFileName !== $fileName && is_file(self::localPath($webpFileName, $isUploaded));
        $sizedFile = self::localPath($hasWebp ? $webpFileName : $fileName, $isUploaded);
        $size = is_file($sizedFile) ? @getimagesize($sizedFile) : false;

        return [
            'src' => self::url($fileName, $isUploaded),
            'webp' => $hasWebp ? self::url($webpFileName, $isUploaded) : null,
            'width' => $size ? $size[0] : null,
            'height' => $size ? $size[1] : null,
        ];
    }

    /**
     * Whether the image exists in public/img or on the public storage disk.
     */
    public static function exists(string $fileName): bool
    {
        return is_file(public_path('img/'.$fileName)) || self::isUploaded($fileName);
    }

    /**
     * Whether the image was uploaded in the admin rather than shipped in public/img.
     */
    public static function isUploaded(string $fileName): bool
    {
        return ! is_file(public_path('img/'.$fileName))
            && Storage::disk('public')->exists($fileName);
    }

    /**
     * The image's path on disk.
     */
    private static function localPath(string $fileName, bool $isUploaded): string
    {
        return $isUploaded ? Storage::disk('public')->path($fileName) : public_path('img/'.$fileName);
    }

    /**
     * The image's public URL.
     */
    private static function url(string $fileName, bool $isUploaded): string
    {
        return asset(($isUploaded ? 'storage/' : 'img/').$fileName);
    }
}
