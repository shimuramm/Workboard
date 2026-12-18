<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('backlog:refresh')->everyTenMinutes()->withoutOverlapping();
