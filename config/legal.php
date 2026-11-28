<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Last Updated Dates
    |--------------------------------------------------------------------------
    |
    | The date each legal page was last changed, shown as "Last updated".
    | Update the matching date whenever a page's text changes.
    |
    */
    'privacy_updated' => '2026-11-28',

    'terms_updated' => '2026-11-28',

    /*
    |--------------------------------------------------------------------------
    | Contact Message Retention (months)
    |--------------------------------------------------------------------------
    |
    | Contact messages not updated for this many months are deleted by
    | contact-messages:prune. The privacy policy states this period.
    |
    */
    'contact_message_retention_months' => (int) env('CONTACT_MESSAGE_RETENTION_MONTHS', 24),
];
