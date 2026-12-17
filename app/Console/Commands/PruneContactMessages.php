<?php

namespace App\Console\Commands;

use App\Models\ContactMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('contact-messages:prune')]
#[Description('Delete contact messages not updated within the retention period, keeping any with a follow-up still to come.')]
class PruneContactMessages extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $months = (int) config('legal.contact_message_retention_months');
        $cutoff = now()->subMonths($months);

        $deleted = ContactMessage::query()
            ->where('updated_at', '<', $cutoff)
            ->where(function (Builder $query): void {
                $query->whereNull('follow_up_on')->orWhereDate('follow_up_on', '<', ContactMessage::today());
            })
            ->delete();

        $this->info("Pruned {$deleted} contact messages not updated since {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
