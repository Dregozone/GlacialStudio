<?php

use Illuminate\Support\Facades\Schedule;

// Both clean-ups run at 03:00, the slot the other apps' nightly jobs share. Where apps share one
// database that sleeps when idle (Laravel Cloud), one wake-up then serves all of them.
Schedule::command('visits:prune')->dailyAt('03:00');
Schedule::command('contact-messages:prune')->dailyAt('03:00');

Schedule::command('contact-messages:follow-ups')->dailyAt('08:00')->timezone('Europe/London');
