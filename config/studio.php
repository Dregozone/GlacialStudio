<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Availability
    |--------------------------------------------------------------------------
    |
    | Whether the studio is taking new projects: "available", "limited" or
    | "waitlist". Drives the hero, portfolio and contact wording, and the
    | enquiry auto-reply. Unknown values fall back to "waitlist".
    |
    */
    'availability' => env('STUDIO_AVAILABILITY', 'waitlist'),

    /*
    |--------------------------------------------------------------------------
    | Available From
    |--------------------------------------------------------------------------
    |
    | Optional, free text, e.g. "March 2027". Shown on the waitlist banner.
    |
    */
    'available_from' => env('STUDIO_AVAILABLE_FROM'),

    /*
    |--------------------------------------------------------------------------
    | Reply Time
    |--------------------------------------------------------------------------
    |
    | How soon enquiries get a reply, as it reads in the auto-reply email:
    | "I'll reply {reply_time}."
    |
    */
    'reply_time' => env('STUDIO_REPLY_TIME', 'within 2 working days'),

    /*
    |--------------------------------------------------------------------------
    | Booking URL
    |--------------------------------------------------------------------------
    |
    | Optional link to book a call (e.g. Calendly). Shown beside the contact
    | form when set and the studio is taking work.
    |
    */
    'booking_url' => env('STUDIO_BOOKING_URL'),
];
