<?php

namespace App\Console\Commands;

use App\Mail\FollowUpsDue;
use App\Models\ContactMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('contact-messages:follow-ups')]
#[Description('Email the admin a list of enquiries due a follow-up today, when there are any.')]
class SendFollowUpReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $adminEmail = config('services.admin_notify.email');

        if (blank($adminEmail)) {
            $this->info('No admin email is set (ADMIN_NOTIFY_EMAIL), so no reminder was sent.');

            return self::SUCCESS;
        }

        $dueMessages = ContactMessage::query()->followUpDue()->orderBy('follow_up_on')->oldest()->get();

        if ($dueMessages->isEmpty()) {
            $this->info('No follow-ups are due today.');

            return self::SUCCESS;
        }

        Mail::to($adminEmail)->send(new FollowUpsDue($dueMessages));

        $this->info("Sent a reminder for {$dueMessages->count()} follow-ups.");

        return self::SUCCESS;
    }
}
