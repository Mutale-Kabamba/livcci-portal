<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\NotificationAutomationService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    app(NotificationAutomationService::class)->sendVerificationReminders();
})->dailyAt('09:00')->name('mail:verification-reminders')->withoutOverlapping();

Schedule::call(function () {
    app(NotificationAutomationService::class)->sendNewsDigestUpdates();
})->dailyAt('17:00')->name('mail:news-digest')->withoutOverlapping();

Schedule::call(function () {
    app(NotificationAutomationService::class)->sendRenewalReminders();
})->dailyAt('08:00')->name('mail:renewal-reminders')->withoutOverlapping();

// Constitution 16.2 / 7.7.2: open the subscription year on 1 Jan and apply good-standing rules daily.
Schedule::command('membership:enforce-standing')->dailyAt('06:00')->name('membership:enforce-standing')->withoutOverlapping();

// Online payments: confirm checkouts whose browser never reported back (closed tab, dropped connection).
Schedule::command('payments:reconcile-lenco')->everyTenMinutes()->name('payments:reconcile-lenco')->withoutOverlapping();

// Events: free seats held by unpaid bookings, and send day-before reminders.
Schedule::call(function () {
    app(\App\Services\Events\EventPaymentService::class)->expireStale();
})->everyFiveMinutes()->name('events:expire-holds')->withoutOverlapping();

Schedule::call(function () {
    app(\App\Services\Events\EventReminderService::class)->sendDayBefore();
})->dailyAt('09:00')->name('events:reminders')->withoutOverlapping();

// Finance: weekly reminder of asset insurance that has lapsed or lapses within 30 days.
Schedule::command('finance:asset-alerts')->weeklyOn(1, '07:30')->name('finance:asset-alerts')->withoutOverlapping();
