@props(['model' => 'form.image', 'current' => null, 'upload' => null, 'label' => 'Image', 'required' => false])

@php
    $id = str_replace('.', '-', $model);
    $error = $errors->first($model);
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm text-glacier-300 mb-1">
        {{ $label }}@if ($required) <span class="text-red-400" aria-hidden="true">*</span>@endif
    </label>

    <div class="flex flex-wrap items-start gap-4">
        @if ($upload && method_exists($upload, 'isPreviewable') && $upload->isPreviewable())
            <img src="{{ $upload->temporaryUrl() }}" alt="Preview of the chosen image" class="h-24 w-36 rounded-lg object-cover border border-white/10">
        @elseif (filled($current) && \App\Support\ResponsiveImage::exists($current))
            <img src="{{ \App\Support\ResponsiveImage::for($current)['src'] }}" alt="Current image" class="h-24 w-36 rounded-lg object-cover border border-white/10">
        @endif

        <div class="flex-1 min-w-48">
            <input wire:model="{{ $model }}" id="{{ $id }}" type="file" accept="image/*"
                @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                class="block w-full text-sm text-glacier-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-2 file:text-white">
            <p class="mt-1 text-xs text-glacier-500">JPG, PNG, GIF or WebP, up to 2 MB. A smaller WebP copy is made automatically.</p>
            <div wire:loading wire:target="{{ $model }}" class="mt-1 text-xs text-glacier-400">Uploading…</div>
            @if ($error)
                <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $error }}</p>
            @endif
        </div>
    </div>
</div>
