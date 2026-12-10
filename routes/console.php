<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('meet:send-reminders')->everyFiveMinutes();
