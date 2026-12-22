<?php

use Illuminate\Support\Facades\Schedule;

// Scheduled maintenance tasks can be registered here
Schedule::command('sanctum:prune-expired --hours=24')->daily();
