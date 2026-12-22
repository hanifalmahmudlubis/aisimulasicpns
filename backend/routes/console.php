<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('exams:finish-expired')->everyMinute()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();
