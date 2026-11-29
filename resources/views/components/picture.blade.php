@props(['file', 'alt', 'eager' => false])

@php($image = \App\Support\ResponsiveImage::for($file))

<picture class="block">
    @if ($image['webp'])
        <source srcset="{{ $image['webp'] }}" type="image/webp">
    @endif
    <img src="{{ $image['src'] }}"
        alt="{{ $alt }}"
        @if ($image['width']) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
        @if ($eager) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        {{ $attributes }} />
</picture>
