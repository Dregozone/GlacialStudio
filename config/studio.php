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

    /*
    |--------------------------------------------------------------------------
    | Blog Feed URL
    |--------------------------------------------------------------------------
    |
    | Optional RSS or Atom feed (e.g. dregozone.com's). When set, the latest
    | three posts from it show in the homepage "Latest insights" strip,
    | after any posts written here. Fetched at most every 6 hours; if the
    | feed can't be read, it is left out without an error.
    |
    */
    'blog_feed_url' => env('STUDIO_BLOG_FEED_URL'),
];
