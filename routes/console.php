<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('visits:prune')->daily();
Schedule::command('contact-messages:prune')->daily();
Schedule::command('contact-messages:follow-ups')->dailyAt('08:00')->timezone('Europe/London');
