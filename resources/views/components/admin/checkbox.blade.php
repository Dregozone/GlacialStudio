@props(['model', 'label', 'help' => null])

<label class="flex items-start gap-2 text-sm text-glacier-200">
    <input wire:model="{{ $model }}" type="checkbox" class="mt-1">
    <span>
        {{ $label }}
        @if ($help)
            <span class="block text-xs text-glacier-500">{{ $help }}</span>
        @endif
    </span>
</label>
