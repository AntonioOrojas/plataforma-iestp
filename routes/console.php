<?php

use Illuminate\Support\Facades\Schedule;

// Requiere cron: * * * * * cd /var/www/plataforma-iestp/current && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:30');   // tokens móviles vencidos
Schedule::command('queue:prune-failed --hours=720')->weekly();
Schedule::command('cache:prune-stale-tags')->hourly();
