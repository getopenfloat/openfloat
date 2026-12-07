<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// TRAN18: close due auctions and send 'ending soon' notifications.
Schedule::call(fn () => DB::select('SELECT process_due_events()'))
    ->name('process-due-events')->everyFiveSeconds()->withoutOverlapping(1);

// US63: import connected Steam inventories in the background.
Schedule::command('steam:sync')->everyFifteenMinutes()->withoutOverlapping();
