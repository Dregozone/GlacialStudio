<?php

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public ContactMessage $contactMessage;

    public string $status = '';

    public string $notes = '';

    public string $followUpOn = '';

    /**
     * Fill the form from the message.
     */
    public function mount(): void
    {
        $this->fillFromMessage();
    }

    /**
     * Save the status, notes and follow-up date.
     */
    public function save(): void
    {
        $validated = $this->validate([
            'status' => ['required', Rule::in(ContactMessage::STATUSES)],
            'notes' => ['nullable', 'string', 'max:10000'],
            'followUpOn' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->contactMessage->update([
            'status' => $validated['status'],
            'notes' => filled($validated['notes']) ? $validated['notes'] : null,
            'follow_up_on' => filled($validated['followUpOn']) ? $validated['followUpOn'] : null,
        ]);

        $this->fillFromMessage();

        session()->flash('success', 'Saved.');
    }

    /**
     * Record that the sender has been replied to.
     */
    public function markReplied(): void
    {
        $this->contactMessage->update(['replied_at' => now()]);

        session()->flash('success', 'Marked as replied.');
    }

    /**
     * Clear the replied date, if it was marked by mistake.
     */
    public function clearReplied(): void
    {
        $this->contactMessage->update(['replied_at' => null]);

        session()->flash('success', 'Replied date cleared.');
    }

    /**
     * Delete the message for good and go back to the inbox.
     */
    public function delete(): void
    {
        $this->contactMessage->delete();

        session()->flash('success', 'Message deleted.');

        $this->redirectRoute('admin.messages.index', navigate: true);
    }

    /**
     * Copy the saved values into the form fields.
     */
    private function fillFromMessage(): void
    {
        $this->status = $this->contactMessage->status;
        $this->notes = (string) $this->contactMessage->notes;
        $this->followUpOn = (string) $this->contactMessage->follow_up_on?->toDateString();
    }

    public function render(): View
    {
        return $this->view()->title("Message from {$this->contactMessage->name}");
    }
};

?>

<div>
    <a href="{{ route('admin.messages.index') }}" wire:navigate class="inline-block mb-6 text-sm text-glacier-400 hover:text-white">← All messages</a>

    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-emerald-300" role="status">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="glass-card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <h1 class="text-2xl font-display font-bold text-white">{{ $contactMessage->name }}</h1>
                    <p class="text-sm text-glacier-300">{{ $contactMessage->email }} · {{ $contactMessage->created_at->format('j F Y, H:i') }}</p>
                </div>
                @if ($contactMessage->isFollowUpDue())
                    <span class="text-xs uppercase tracking-wide px-2.5 py-1 rounded-full border border-amber-500/30 bg-amber-500/10 text-amber-300">Follow up due</span>
                @endif
            </div>

            <p class="text-glacier-200 whitespace-pre-line mb-6">{{ $contactMessage->message }}</p>

            @if ($contactMessage->qualifyingDetails() !== [])
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-1 text-sm mb-6">
                    @foreach ($contactMessage->qualifyingDetails() as $label => $answer)
                        <div class="flex gap-2">
                            <dt class="text-glacier-400">{{ $label }}:</dt>
                            <dd class="text-glacier-200">{{ $answer }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ $contactMessage->replyMailto() }}" class="btn-primary">Reply</a>
                @if ($contactMessage->replied_at)
                    <span class="text-sm text-emerald-300">Replied {{ $contactMessage->replied_at->format('j M Y, H:i') }}</span>
                    <button type="button" wire:click="clearReplied" class="text-sm text-glacier-400 hover:text-white">Undo</button>
                @else
                    <button type="button" wire:click="markReplied" class="btn-secondary">Mark replied</button>
                @endif
            </div>
        </article>

        <form wire:submit="save" class="glass-card p-6 space-y-5">
            <h2 class="text-lg font-semibold text-white">Pipeline</h2>

            <div>
                <label for="status" class="block text-sm text-glacier-300 mb-1">Status</label>
                <select wire:model="status" id="status" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm">
                    @foreach (ContactMessage::STATUSES as $statusOption)
                        <option value="{{ $statusOption }}">{{ ucfirst($statusOption) }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <x-admin.field model="followUpOn" label="Follow up on" type="date" help="Leave empty for no follow-up." />

            <x-admin.field model="notes" label="Notes" :rows="6" help="Private: only seen here." />

            <button type="submit" class="btn-primary w-full">Save</button>

            <div class="border-t border-white/10 pt-4">
                <button type="button" wire:click="delete" wire:confirm="Delete this message for good?" class="btn-danger w-full">Delete message</button>
            </div>
        </form>
    </div>
</div>
