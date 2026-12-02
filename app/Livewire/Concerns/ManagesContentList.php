<?php

namespace App\Livewire\Concerns;

use App\Support\ContentImageStore;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

/**
 * Shared list actions for the admin content pages: show/hide, reorder and delete.
 */
trait ManagesContentList
{
    /**
     * The model class the list manages.
     *
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    /**
     * Every row, in display order.
     *
     * @return Collection<int, Model>
     */
    #[Computed]
    public function items(): Collection
    {
        return $this->modelClass()::query()->orderBy('order')->orderBy('id')->get();
    }

    /**
     * Show a hidden row on the site, or hide a shown one.
     */
    public function toggleActive(int $id): void
    {
        $item = $this->modelClass()::query()->findOrFail($id);
        $item->update(['active' => ! $item->active]);

        unset($this->items);
    }

    /**
     * Move a row to a new zero-based position (called by wire:sort and the move buttons).
     */
    public function sort(int $id, int $position): void
    {
        $ids = $this->items->pluck('id')->reject(fn (int $itemId): bool => $itemId === $id)->values()->all();

        abort_unless($this->items->contains('id', $id), 404);

        array_splice($ids, max(0, min($position, count($ids))), 0, [$id]);

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $itemId) {
                $this->modelClass()::query()->whereKey($itemId)->update(['order' => $index + 1]);
            }
        });

        unset($this->items);
    }

    /**
     * Move a row one place up (-1) or down (+1).
     */
    public function move(int $id, int $direction): void
    {
        $currentPosition = $this->items->search(fn (Model $item): bool => $item->getKey() === $id);

        abort_if($currentPosition === false, 404);

        $this->sort($id, $currentPosition + ($direction < 0 ? -1 : 1));
    }

    /**
     * Delete a row and any image uploaded for it.
     */
    public function delete(int $id): void
    {
        $item = $this->modelClass()::query()->findOrFail($id);

        foreach ($this->imagePathsOf($item) as $path) {
            ContentImageStore::delete($path);
        }

        $item->delete();

        unset($this->items);
    }

    /**
     * The images stored for a row, deleted with it.
     *
     * @return list<?string>
     */
    protected function imagePathsOf(Model $item): array
    {
        return [$item->img];
    }
}
