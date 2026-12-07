<?php

use App\Support\InstagramFeed;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('instagram:refresh', function (InstagramFeed $feed): int {
    $token = config('services.instagram.access_token');
    if (! is_string($token) || trim($token) === '') {
        $this->error('Set INSTAGRAM_ACCESS_TOKEN before refreshing the feed.');

        return 1;
    }

    try {
        $count = $feed->refresh($token);
    } catch (Exception $exception) {
        $this->error('Instagram refresh failed. The last saved posts were retained.');

        return 1;
    }

    $this->info("Instagram feed refreshed with {$count} post(s).");

    return 0;
})->purpose('Refresh Instagram posters for the homepage');

Schedule::command('instagram:refresh')->everyThirtyMinutes()->withoutOverlapping(15)
    ->when(fn (): bool => filled(config('services.instagram.access_token')));
