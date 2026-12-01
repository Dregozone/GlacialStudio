<?php

namespace App\Observers;

use App\Mail\ContactMessageBurstSummary;
use App\Mail\ContactMessageReceived;
use App\Mail\NewContactMessage;
use App\Models\BannedIpAddress;
use App\Models\ContactMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactMessageObserver
{
    public const INDIVIDUAL_EMAIL_LIMIT = 5;

    public const BURST_WINDOW_MINUTES = 10;

    public const AUTO_REPLY_COOLDOWN_MINUTES = 60;

    /**
     * Once the response has been sent, email the admin about a new contact message and thank the sender.
     */
    public function created(ContactMessage $contactMessage): void
    {
        $senderIpAddress = request()->ip();

        defer(function () use ($contactMessage, $senderIpAddress): void {
            if ($senderIpAddress !== null && BannedIpAddress::query()->where('ip_address', $senderIpAddress)->exists()) {
                return;
            }

            $windowLengthSeconds = self::BURST_WINDOW_MINUTES * 60;
            $windowStart = intdiv(now()->timestamp, $windowLengthSeconds) * $windowLengthSeconds;
            $windowEnd = Carbon::createFromTimestamp($windowStart + $windowLengthSeconds);

            try {
                $this->notifyAdmin($contactMessage, $windowStart, $windowEnd);
            } catch (Throwable $exception) {
                Log::error('Failed to send the new contact message email.', [
                    'contact_message_id' => $contactMessage->id,
                    'exception' => $exception,
                ]);
            }

            try {
                $this->sendAutoReply($contactMessage, $windowStart, $windowEnd);
            } catch (Throwable $exception) {
                Log::error('Failed to send the contact message auto-reply.', [
                    'contact_message_id' => $contactMessage->id,
                    'exception' => $exception,
                ]);
            }
        });
    }

    /**
     * Thank the sender, at most once an hour per address and within the burst limit, so the form can't be used to email strangers.
     */
    private function sendAutoReply(ContactMessage $contactMessage, int $windowStart, Carbon $windowEnd): void
    {
        $cooldownKey = 'contact_messages:auto_reply:'.hash('sha256', mb_strtolower($contactMessage->email));

        if (! Cache::add($cooldownKey, true, now()->addMinutes(self::AUTO_REPLY_COOLDOWN_MINUTES))) {
            return;
        }

        $counterKey = "contact_messages:auto_replied:{$windowStart}";
        Cache::add($counterKey, 0, $windowEnd);

        if ((int) Cache::increment($counterKey) > self::INDIVIDUAL_EMAIL_LIMIT) {
            return;
        }

        Mail::to($contactMessage->email, $contactMessage->name)->send(new ContactMessageReceived($contactMessage));
    }

    private function notifyAdmin(ContactMessage $contactMessage, int $windowStart, Carbon $windowEnd): void
    {
        $recipient = config('services.admin_notify.email');

        if (blank($recipient)) {
            return;
        }

        $counterKey = "contact_messages:notified:{$windowStart}";

        Cache::add($counterKey, 0, $windowEnd);
        $messagesInWindow = (int) Cache::increment($counterKey);

        if ($messagesInWindow <= self::INDIVIDUAL_EMAIL_LIMIT) {
            Mail::to($recipient)->send(new NewContactMessage($contactMessage));

            return;
        }

        if ($messagesInWindow === self::INDIVIDUAL_EMAIL_LIMIT + 1) {
            Mail::to($recipient)->send(new ContactMessageBurstSummary(
                self::INDIVIDUAL_EMAIL_LIMIT,
                self::BURST_WINDOW_MINUTES,
                $windowEnd,
            ));
        }
    }
}
