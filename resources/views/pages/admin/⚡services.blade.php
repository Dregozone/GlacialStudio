<?php

use App\Livewire\Concerns\ManagesContentList;
use App\Models\Service;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Services')] class extends Component
{
    use ManagesContentList;

    /**
     * @return class-string<Service>
     */
    protected function modelClass(): string
    {
        return Service::class;
    }
};

?>

<x-admin.content-list
    title="Services"
    noun="service"
    :items="$this->items"
    :create-url="route('admin.services.create')"
    edit-route="admin.services.edit"
    :describe="fn ($service) => $service->description" />
