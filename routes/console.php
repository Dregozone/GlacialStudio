<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('visits:prune')->daily();
Schedule::command('contact-messages:prune')->daily();
