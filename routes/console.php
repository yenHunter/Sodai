<?php

use Illuminate\Support\Facades\Schedule;

// ── Abandoned-cart recovery ──
// The command itself checks the abandoned_cart_enabled setting, so the
// schedule stays unconditional and admins toggle behavior in Settings → Notification.
Schedule::command('carts:send-reminders')->everyThirtyMinutes()->withoutOverlapping();

// ── Weekly sales summary ──
// Same pattern: the command checks weekly_sales_summary_enabled in settings.
// Mondays 08:00, covering the previous Mon–Sun week.
Schedule::command('reports:send-weekly-summary')->weeklyOn(1, '8:00');

// ── Queue health ──
// The wrapper reads the depth threshold from Settings, logs queue depth and
// dispatches QueueBusy when a queue reaches it. The failed-jobs alert only
// emails when the backlog starts a new incident.
Schedule::command('queue:monitor-depth')
    ->everyTenMinutes()
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/queue-monitor.log'));

Schedule::command('queue:alert-failed-jobs')
    ->everyTenMinutes()
    ->withoutOverlapping();

// ── Nightly demo reset ──
// A public demo is edited by every visitor: renamed products, emptied stock,
// orders left cancelled. demo:reset clears the seeded rows, rebuilds them and
// checks the result. The command is a no-op unless DEMO_MODE=true, so a normal
// shop's schedule carries this entry without ever acting on it.
Schedule::command('demo:reset --force')
    ->dailyAt('03:00')
    ->withoutOverlapping(30);

// ── Monthly sales summary ──
// Same pattern: the command checks monthly_sales_summary_enabled in settings.
// On the 1st at 08:00, covering the previous calendar month.
Schedule::command('reports:send-monthly-summary')->monthlyOn(1, '8:00');
