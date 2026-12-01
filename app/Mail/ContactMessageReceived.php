<?php

namespace App\Mail;

use App\Enums\StudioAvailability;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageReceived extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public ContactMessage $contactMessage) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Thanks for getting in touch with Glacial Studio',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.contact-message-received',
            with: [
                'replyTime' => config('studio.reply_time'),
                'availabilityLine' => StudioAvailability::current()->autoReplyLine(),
                'details' => $this->contactMessage->qualifyingDetails(),
            ],
        );
    }
}
