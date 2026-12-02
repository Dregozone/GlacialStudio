<?php

use App\Enums\ProductAudience;
use App\Livewire\Forms\ProductForm;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::admin')] class extends Component
{
    use WithFileUploads;

    public ProductForm $form;

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->form->setProduct($product);
        }
    }

    public function addRow(string $field): void
    {
        $this->form->addRow($field);
    }

    public function removeRow(string $field, int $index): void
    {
        $this->form->removeRow($field, $index);
    }

    /**
     * Save the product and go back to the list.
     */
    public function save(): void
    {
        $product = $this->form->save();

        session()->flash('success', "Saved {$product->name}.");

        $this->redirectRoute('admin.products.index', navigate: true);
    }

    public function render()
    {
        return $this->view(['audiences' => ProductAudience::cases()])
            ->title($this->form->product ? 'Edit product' : 'Add product');
    }
};

?>

<div class="max-w-3xl">
    <a href="{{ route('admin.products.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">← All products</a>
    <h1 class="text-2xl font-display font-bold text-white mt-2 mb-6">{{ $form->product ? 'Edit '.$form->product->name : 'Add a product' }}</h1>

    <form wire:submit="save" class="space-y-6" novalidate>
        <section class="glass-card p-6 space-y-5">
            <h2 class="text-lg font-semibold text-white">Card</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <x-admin.field model="form.name" label="Name" required />
                <x-admin.field model="form.slug" label="Web address" help="Used in /products/…. Leave blank to make one from the name." />
            </div>

            <div>
                <label for="form-audience" class="block text-sm text-glacier-300 mb-1">Audience</label>
                <select wire:model="form.audience" id="form-audience" class="bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                    @foreach ($audiences as $audience)
                        <option value="{{ $audience->value }}">{{ $audience === ProductAudience::Business ? 'For business' : 'Apps (consumers)' }}</option>
                    @endforeach
                </select>
                @error('form.audience') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <x-admin.field model="form.description" label="Short description" rows="2" required />
            <x-admin.field model="form.tagline" label="Tagline" help="Shown on the card instead of the description when set." />
            <x-admin.repeatable-text field="features" label="Features" item-label="Feature" :rows="$form->features" />

            <div class="grid sm:grid-cols-3 gap-4">
                <x-admin.field model="form.monthly_price" label="Monthly price (£)" type="number" />
                <x-admin.field model="form.yearly_price" label="Yearly price (£)" type="number" />
                <x-admin.field model="form.one_time_price" label="One-off price (£)" type="number" help="Use -1 for “Variable costs”." />
            </div>
            <p class="text-xs text-glacier-500">Leave every price blank for a free product.</p>

            <x-admin.field model="form.link" label="Live site link" type="url" help="Leave blank to show “Coming Soon”." />
            <x-admin.image-field :current="$form->img" :upload="$form->image" />

            <div class="space-y-2">
                <x-admin.checkbox model="form.active" label="Show on the site" />
                <x-admin.checkbox model="form.demo_request" label="Offer a demo request" help="The detail page's main button asks for a demo instead of linking to the site." />
            </div>
        </section>

        <section class="glass-card p-6 space-y-5">
            <h2 class="text-lg font-semibold text-white">Detail page</h2>
            <x-admin.field model="form.long_description" label="About" rows="6" />
            <x-admin.field model="form.cta_label" label="Button label" help="For example: Try it now." />

            <fieldset class="space-y-3">
                <legend class="text-sm text-glacier-300 mb-1">Highlights</legend>
                @foreach ($form->highlights as $index => $highlight)
                    <div wire:key="highlight-{{ $index }}" class="rounded-xl border border-white/10 p-4 space-y-3">
                        <x-admin.field model="form.highlights.{{ $index }}.title" label="Highlight {{ $index + 1 }} title" />
                        <x-admin.field model="form.highlights.{{ $index }}.description" label="Highlight {{ $index + 1 }} description" rows="2" />
                        <button type="button" wire:click="removeRow('highlights', {{ $index }})" class="text-sm text-glacier-400 hover:text-white">Remove highlight {{ $index + 1 }}</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addRow('highlights')" class="text-sm text-primary-300 hover:text-primary-200">+ Add highlight</button>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-sm text-glacier-300 mb-1">Questions</legend>
                @foreach ($form->faq as $index => $item)
                    <div wire:key="faq-{{ $index }}" class="rounded-xl border border-white/10 p-4 space-y-3">
                        <x-admin.field model="form.faq.{{ $index }}.question" label="Question {{ $index + 1 }}" />
                        <x-admin.field model="form.faq.{{ $index }}.answer" label="Answer {{ $index + 1 }}" rows="2" />
                        <button type="button" wire:click="removeRow('faq', {{ $index }})" class="text-sm text-glacier-400 hover:text-white">Remove question {{ $index + 1 }}</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addRow('faq')" class="text-sm text-primary-300 hover:text-primary-200">+ Add question</button>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-sm text-glacier-300 mb-1">Screenshots</legend>
                @foreach ($form->screenshots as $index => $screenshot)
                    <div wire:key="screenshot-{{ $index }}" class="rounded-xl border border-white/10 p-4 space-y-3">
                        <x-admin.image-field model="form.screenshotUploads.{{ $index }}" label="Screenshot {{ $index + 1 }}"
                            :current="$screenshot['img'] ?? null" :upload="$form->screenshotUploads[$index] ?? null" />
                        <x-admin.field model="form.screenshots.{{ $index }}.alt" label="Screenshot {{ $index + 1 }} description" help="Describes the screenshot for people using screen readers." />
                        <button type="button" wire:click="removeRow('screenshots', {{ $index }})" class="text-sm text-glacier-400 hover:text-white">Remove screenshot {{ $index + 1 }}</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addRow('screenshots')" class="text-sm text-primary-300 hover:text-primary-200">+ Add screenshot</button>
            </fieldset>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">Save product</button>
            <a href="{{ route('admin.products.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">Cancel</a>
        </div>
    </form>
</div>
