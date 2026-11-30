<?php

namespace App\Enums;

enum StudioAvailability: string
{
    case Available = 'available';
    case Limited = 'limited';
    case Waitlist = 'waitlist';

    /**
     * The availability set in config('studio.availability'), defaulting to the waitlist.
     */
    public static function current(): self
    {
        return self::tryFrom((string) config('studio.availability')) ?? self::Waitlist;
    }

    /**
     * Whether new projects can start now (fully or with limited capacity).
     */
    public function isAcceptingWork(): bool
    {
        return $this !== self::Waitlist;
    }

    public function heroCta(): string
    {
        return match ($this) {
            self::Available, self::Limited => 'Start Your Project',
            self::Waitlist => 'Join the Waitlist',
        };
    }

    public function portfolioCta(): string
    {
        return match ($this) {
            self::Available, self::Limited => 'Get Started Today',
            self::Waitlist => 'Join the Waitlist',
        };
    }

    public function bannerTitle(): string
    {
        return match ($this) {
            self::Available => 'Taking new projects',
            self::Limited => 'Limited availability',
            self::Waitlist => filled(config('studio.available_from'))
                ? 'Booked until '.config('studio.available_from')
                : 'Currently fully booked',
        };
    }

    public function bannerText(): string
    {
        return match ($this) {
            self::Available => "I'm taking on new projects now. Tell me what you have in mind and I'll get back to you.",
            self::Limited => 'I have room for a small number of new projects. Get in touch soon to secure a slot.',
            self::Waitlist => "Tell me about your project and I'll be in touch as soon as a slot opens up.",
        };
    }

    public function formHeading(): string
    {
        return match ($this) {
            self::Available, self::Limited => 'Tell Me About Your Project',
            self::Waitlist => 'Join the Waitlist',
        };
    }

    /**
     * One sentence for the auto-reply email about when work could start.
     */
    public function autoReplyLine(): string
    {
        return match ($this) {
            self::Available => "I'm taking on new projects now, so we could get started soon.",
            self::Limited => 'I have limited availability at the moment, so I will confirm when we could start.',
            self::Waitlist => filled(config('studio.available_from'))
                ? 'I am booked until '.config('studio.available_from').", and I've added you to the waitlist."
                : "I'm fully booked at the moment, and I've added you to the waitlist.",
        };
    }
}
