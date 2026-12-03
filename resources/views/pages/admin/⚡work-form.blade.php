<?php

use App\Livewire\Forms\PastWorkForm;
use App\Models\PastWork;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::admin')] class extends Component
{
    use WithFileUploads;

    public PastWorkForm $form;

    public function mount(?PastWork $pastWork = null): void
    {
        if ($pastWork?->exists) {
            $this->form->setPastWork($pastWork);
        }
    }

    /**
     * Save the past work and go back to the list.
     */
    public function save(): void
    {
        $pastWork = $this->form->save();

        session()->flash('success', "Saved {$pastWork->name}.");

        $this->redirectRoute('admin.work.index', navigate: true);
    }

    public function render()
    {
        return $this->view()->title($this->form->pastWork ? 'Edit past work' : 'Add past work');
    }
};

?>

<div class="max-w-3xl">
    <a href="{{ route('admin.work.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">← All past work</a>
    <h1 class="text-2xl font-display font-bold text-white mt-2 mb-6">{{ $form->pastWork ? 'Edit '.$form->pastWork->name : 'Add past work' }}</h1>

    <form wire:submit="save" class="glass-card p-6 space-y-6" novalidate>
        <x-admin.field model="form.name" label="Project name" required />
        <x-admin.field model="form.description" label="Description" rows="3" required />
        <x-admin.field model="form.type" label="Type" help="For example: website, web application, online shop." required />
        <x-admin.image-field :current="$form->img" :upload="$form->image" required />
        <x-admin.checkbox model="form.active" label="Show on the site" />

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled">Save past work</button>
            <a href="{{ route('admin.work.index') }}" wire:navigate class="text-sm text-glacier-400 hover:text-white">Cancel</a>
        </div>
    </form>
</div>
