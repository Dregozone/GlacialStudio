@props(['model', 'label', 'type' => 'text', 'help' => null, 'rows' => null, 'required' => false])

@php
    $id = str_replace('.', '-', $model);
    $error = $errors->first($model);
    $describedBy = trim(($help ? "{$id}-help " : '').($error ? "{$id}-error" : ''));
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="block text-sm text-glacier-300 mb-1">
        {{ $label }}@if ($required) <span class="text-red-400" aria-hidden="true">*</span>@endif
    </label>

    @if ($rows)
        <textarea wire:model="{{ $model }}" id="{{ $id }}" rows="{{ $rows }}" @required($required)
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm"></textarea>
    @else
        <input wire:model="{{ $model }}" id="{{ $id }}" type="{{ $type }}" @required($required)
            @if ($type === 'number') step="0.01" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('class') }}
            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
    @endif

    @if ($help)
        <p id="{{ $id }}-help" class="mt-1 text-xs text-glacier-500">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-400">{{ $error }}</p>
    @endif
</div>
