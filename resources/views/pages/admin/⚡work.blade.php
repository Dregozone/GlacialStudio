<?php

use App\Livewire\Concerns\ManagesContentList;
use App\Models\PastWork;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Past work')] class extends Component
{
    use ManagesContentList;

    /**
     * @return class-string<PastWork>
     */
    protected function modelClass(): string
    {
        return PastWork::class;
    }
};

?>

<x-admin.content-list
    title="Past work"
    noun="past work"
    :items="$this->items"
    :create-url="route('admin.work.create')"
    edit-route="admin.work.edit"
    :describe="fn ($work) => ucfirst((string) $work->type)" />
