<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('visits:prune')->daily();
