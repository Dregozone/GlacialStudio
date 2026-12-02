<?php

use App\Livewire\Forms\ServiceForm;
use App\Models\Service;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::admin')] class extends Component
{
    use WithFileUploads;

    public ServiceForm $form;

    public function mount(?Service $service = null): void
    {
        if ($service?->exists) {
            $this->form->setService($service);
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
     * Save the service and go back to the list.
     */
    public function save(): void
    {
        $service = $this->form->save();

        session()->flash('success', "Saved {$service->name}.");

        $this->redirectRoute('admin.services.index', navigate: true);
    }

    public function render()
    {
        return $this->view()->title($this->form->service ? 'Edit service' : 'Add service');
    }
};

?>

<div class="max-w-3xl">
    <a href="{{ route('admin.services.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">← All services</a>
    <h1 class="text-2xl font-display font-bold text-white mt-2 mb-6">{{ $form->service ? 'Edit '.$form->service->name : 'Add a service' }}</h1>

    <form wire:submit="save" class="glass-card p-6 space-y-6" novalidate>
        <x-admin.field model="form.name" label="Name" required />
        <x-admin.field model="form.description" label="Description" rows="3" required />
        <x-admin.repeatable-text field="features" label="What's included" item-label="Feature" :rows="$form->features" />

        <div class="grid sm:grid-cols-3 gap-4">
            <x-admin.field model="form.one_time_price" label="Starting price (£)" type="number" help="Use -1 for “Variable costs”." />
            <x-admin.field model="form.monthly_price" label="Monthly price (£)" type="number" />
            <x-admin.field model="form.yearly_price" label="Yearly price (£)" type="number" />
        </div>

        <x-admin.field model="form.link" label="Link" type="url" />
        <x-admin.image-field :current="$form->img" :upload="$form->image" required />

        <div class="space-y-2">
            <x-admin.checkbox model="form.active" label="Show on the site" />
            <x-admin.checkbox model="form.default" label="Mark as popular" />
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">Save service</button>
            <a href="{{ route('admin.services.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">Cancel</a>
        </div>
    </form>
</div>
