@props(['title', 'items', 'createUrl', 'editRoute', 'describe' => null, 'noun' => 'item'])

<div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-display font-bold text-white">{{ $title }}</h1>
        <a href="{{ $createUrl }}" wire:navigate class="btn-primary">Add {{ $noun }}</a>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-emerald-300" role="status">
            {{ session('success') }}
        </div>
    @endif

    <p class="mb-4 text-sm text-glacier-400">Drag the handle or use the arrows to change the order on the site. Changes show straight away.</p>

    @if ($items->isEmpty())
        <div class="glass-card p-5 text-glacier-300">Nothing here yet.</div>
    @else
        <ol wire:sort="sort" class="space-y-3">
            @foreach ($items as $item)
                <li wire:key="item-{{ $item->id }}" wire:sort:item="{{ $item->id }}"
                    class="glass-card p-4 flex flex-wrap items-center gap-4">
                    <span wire:sort:handle class="cursor-grab text-glacier-500 select-none" title="Drag to reorder" aria-hidden="true">
                        ⋮⋮
                    </span>

                    <div class="flex-1 min-w-48">
                        <p class="font-semibold text-white">{{ $item->name }}</p>
                        @if ($describe)
                            <p class="text-sm text-glacier-400">{{ $describe($item) }}</p>
                        @endif
                    </div>

                    <span @class([
                        'text-xs uppercase tracking-wide px-2.5 py-1 rounded-full border',
                        'border-emerald-500/30 bg-emerald-500/10 text-emerald-300' => $item->active,
                        'border-white/10 bg-white/5 text-glacier-400' => ! $item->active,
                    ])>{{ $item->active ? 'Shown' : 'Hidden' }}</span>

                    <div wire:sort:ignore class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="move({{ $item->id }}, -1)" @disabled($loop->first)
                            class="rounded-lg border border-white/10 px-2.5 py-1.5 text-sm disabled:opacity-30">
                            <span aria-hidden="true">↑</span><span class="sr-only">Move {{ $item->name }} up</span>
                        </button>
                        <button type="button" wire:click="move({{ $item->id }}, 1)" @disabled($loop->last)
                            class="rounded-lg border border-white/10 px-2.5 py-1.5 text-sm disabled:opacity-30">
                            <span aria-hidden="true">↓</span><span class="sr-only">Move {{ $item->name }} down</span>
                        </button>
                        <button type="button" wire:click="toggleActive({{ $item->id }})"
                            class="rounded-lg border border-white/10 px-3 py-1.5 text-sm hover:bg-white/5">
                            {{ $item->active ? 'Hide' : 'Show' }}<span class="sr-only"> {{ $item->name }}</span>
                        </button>
                        <a href="{{ route($editRoute, $item) }}" wire:navigate
                            class="rounded-lg border border-white/10 px-3 py-1.5 text-sm hover:bg-white/5">
                            Edit<span class="sr-only"> {{ $item->name }}</span>
                        </a>
                        <button type="button" wire:click="delete({{ $item->id }})"
                            wire:confirm="Delete {{ $item->name }}? This can't be undone."
                            class="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-500">
                            Delete<span class="sr-only"> {{ $item->name }}</span>
                        </button>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
