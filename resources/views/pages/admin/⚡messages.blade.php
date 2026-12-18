<?php

use App\Enums\BudgetBand;
use App\Enums\ProjectType;
use App\Models\ContactMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] #[Title('Messages')] class extends Component
{
    use WithPagination;

    /**
     * Messages shown on each page.
     */
    public const PER_PAGE = 20;

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'type', except: '')]
    public string $projectType = '';

    #[Url(except: '')]
    public string $budget = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    /**
     * Go back to the first page whenever a filter, the search or the sort changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'projectType', 'budget', 'search', 'sort'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Clear every filter and the search.
     */
    public function clearFilters(): void
    {
        $this->reset('status', 'projectType', 'budget', 'search', 'sort');
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, ContactMessage>
     */
    #[Computed]
    public function messages(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return ContactMessage::query()
            ->when(in_array($this->status, ContactMessage::STATUSES, true), fn (Builder $query) => $query->where('status', $this->status))
            ->when(ProjectType::tryFrom($this->projectType), fn (Builder $query, ProjectType $type) => $query->where('project_type', $type))
            ->when(BudgetBand::tryFrom($this->budget), fn (Builder $query, BudgetBand $band) => $query->where('budget', $band))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = "%{$search}%";

                $query->where(function (Builder $query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('message', 'like', $like);
                });
            })
            ->when(
                $this->sort === 'follow-up',
                fn (Builder $query) => $query->orderByRaw('follow_up_on is null')->orderBy('follow_up_on')->latest()->orderByDesc('id'),
                fn (Builder $query) => $query->latest()->orderByDesc('id'),
            )
            ->paginate(self::PER_PAGE);
    }

    /**
     * How many messages need following up today, across every filter.
     */
    #[Computed]
    public function followUpsDueCount(): int
    {
        return ContactMessage::query()->followUpDue()->count();
    }

    /**
     * Whether any filter or search is applied.
     */
    public function isFiltered(): bool
    {
        return $this->status !== '' || $this->projectType !== '' || $this->budget !== '' || trim($this->search) !== '';
    }

    /**
     * The start of a message, for the list.
     */
    public function preview(ContactMessage $contactMessage): string
    {
        return Str::limit($contactMessage->message, 180);
    }
};

?>

<div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-display font-bold text-white">Messages</h1>
        @if ($this->followUpsDueCount > 0)
            <button type="button" wire:click="$set('sort', 'follow-up')" class="text-sm rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-amber-300">
                {{ $this->followUpsDueCount }} follow-up{{ $this->followUpsDueCount === 1 ? '' : 's' }} due
            </button>
        @endif
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-emerald-300" role="status">
            {{ session('success') }}
        </div>
    @endif

    <form wire:submit.prevent class="glass-card p-4 mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5 items-end" role="search">
        <div class="lg:col-span-2">
            <label for="search" class="block text-sm text-glacier-300 mb-1">Search name, email or message</label>
            <input wire:model.live.debounce.400ms="search" id="search" type="search" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label for="status" class="block text-sm text-glacier-300 mb-1">Status</label>
            <select wire:model.live="status" id="status" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                <option value="">Any</option>
                @foreach (ContactMessage::STATUSES as $statusOption)
                    <option value="{{ $statusOption }}">{{ ucfirst($statusOption) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="project-type" class="block text-sm text-glacier-300 mb-1">Project type</label>
            <select wire:model.live="projectType" id="project-type" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                <option value="">Any</option>
                @foreach (ProjectType::cases() as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="budget" class="block text-sm text-glacier-300 mb-1">Budget</label>
            <select wire:model.live="budget" id="budget" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                <option value="">Any</option>
                @foreach (BudgetBand::cases() as $band)
                    <option value="{{ $band->value }}">{{ $band->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <label for="sort" class="text-sm text-glacier-300">Sort</label>
                <select wire:model.live="sort" id="sort" class="bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                    <option value="newest">Newest first</option>
                    <option value="follow-up">Follow-up date</option>
                </select>
            </div>
            @if ($this->isFiltered())
                <button type="button" wire:click="clearFilters" class="text-sm text-glacier-300 hover:text-white">Clear filters</button>
            @endif
        </div>
    </form>

    <p class="sr-only" role="status">{{ $this->messages->total() }} messages</p>

    <div class="space-y-3">
        @forelse ($this->messages as $message)
            <article wire:key="message-{{ $message->id }}" class="glass-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3 mb-2">
                    <div>
                        <h2 class="font-semibold text-white">
                            <a href="{{ route('admin.messages.show', $message) }}" wire:navigate class="hover:text-primary-300">{{ $message->name }}</a>
                        </h2>
                        <p class="text-sm text-glacier-300">{{ $message->email }} · {{ $message->created_at->format('j M Y, H:i') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($message->isFollowUpDue())
                            <span class="text-xs uppercase tracking-wide px-2.5 py-1 rounded-full border border-amber-500/30 bg-amber-500/10 text-amber-300">Follow up due</span>
                        @elseif ($message->follow_up_on)
                            <span class="text-xs px-2.5 py-1 rounded-full border border-white/10 bg-white/5 text-glacier-300">Follow up {{ $message->follow_up_on->format('j M') }}</span>
                        @endif
                        @if ($message->replied_at)
                            <span class="text-xs px-2.5 py-1 rounded-full border border-emerald-500/30 bg-emerald-500/10 text-emerald-300">Replied</span>
                        @endif
                        <span class="text-xs uppercase tracking-wide px-2.5 py-1 rounded-full border border-white/10 bg-white/5">{{ $message->status }}</span>
                    </div>
                </div>

                <p class="text-sm text-glacier-200 mb-2">{{ $this->preview($message) }}</p>

                @if ($message->qualifyingDetails() !== [])
                    <p class="text-xs text-glacier-400">
                        {{ collect($message->qualifyingDetails())->map(fn ($answer, $label) => "{$label}: {$answer}")->implode(' · ') }}
                    </p>
                @endif
            </article>
        @empty
            <div class="glass-card p-5 text-glacier-300">
                {{ $this->isFiltered() ? 'No messages match these filters.' : 'No contact messages yet.' }}
            </div>
        @endforelse
    </div>

    @if ($this->messages->hasPages())
        <nav aria-label="Message pages" class="mt-6 flex items-center justify-between text-sm">
            <button type="button" wire:click="previousPage" @disabled($this->messages->onFirstPage()) class="btn-secondary disabled:opacity-40">Previous</button>
            <span class="text-glacier-400">Page {{ $this->messages->currentPage() }} of {{ $this->messages->lastPage() }}</span>
            <button type="button" wire:click="nextPage" @disabled(! $this->messages->hasMorePages()) class="btn-secondary disabled:opacity-40">Next</button>
        </nav>
    @endif
</div>
