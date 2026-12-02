@props(['field', 'label', 'rows', 'itemLabel' => 'Item'])

<fieldset class="space-y-2">
    <legend class="text-sm text-glacier-300 mb-1">{{ $label }}</legend>
    @foreach ($rows as $index => $value)
        <div wire:key="{{ $field }}-{{ $index }}" class="flex items-start gap-2">
            <div class="flex-1">
                <label for="form-{{ $field }}-{{ $index }}" class="sr-only">{{ $itemLabel }} {{ $index + 1 }}</label>
                <input wire:model="form.{{ $field }}.{{ $index }}" id="form-{{ $field }}-{{ $index }}" type="text"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                @error("form.{$field}.{$index}") <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <button type="button" wire:click="removeRow('{{ $field }}', {{ $index }})"
                class="rounded-lg border border-white/10 px-3 py-2 text-sm hover:bg-white/5">
                Remove<span class="sr-only"> {{ strtolower($itemLabel) }} {{ $index + 1 }}</span>
            </button>
        </div>
    @endforeach
    <button type="button" wire:click="addRow('{{ $field }}')" class="text-sm text-primary-300 hover:text-primary-200">+ Add {{ strtolower($itemLabel) }}</button>
</fieldset>
