<?php

namespace App\Support;

use Illuminate\Support\Str;

class ResponsiveImage
{
    /**
     * Describe an image in public/img: its URL, a smaller WebP copy's URL when one sits beside it, and its size.
     *
     * @return array{src: string, webp: ?string, width: ?int, height: ?int}
     */
    public static function for(string $fileName): array
    {
        $webpFileName = Str::beforeLast($fileName, '.').'.webp';
        $hasWebp = $webpFileName !== $fileName && is_file(public_path("img/{$webpFileName}"));
        $sizedFile = public_path('img/'.($hasWebp ? $webpFileName : $fileName));
        $size = is_file($sizedFile) ? @getimagesize($sizedFile) : false;

        return [
            'src' => asset("img/{$fileName}"),
            'webp' => $hasWebp ? asset("img/{$webpFileName}") : null,
            'width' => $size ? $size[0] : null,
            'height' => $size ? $size[1] : null,
        ];
    }
}
