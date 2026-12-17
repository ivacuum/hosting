<?php

use App\Console\Commands;
use App\Domain\Config;
use App\Domain\Metrics\Console\Commands\ProcessMetrics;
use App\Domain\Metrics\Console\Commands\TrimMetricsStream;
use Illuminate\Support\Facades\Schedule;

$cronOutput = Config::CronOutput->get();

// cron('* * * * *')
// 1. minute 0-59
// 2. hour 0-23
// 3. day of month 1-31
// 4. month 1-12
// 5. day of week 0-7 (0 and 7 is Sunday)
Schedule::command(ProcessMetrics::class)
    ->withoutOverlapping()
    ->appendOutputTo($cronOutput);

Schedule::command(Commands\SitemapBuild::class)
    ->dailyAt('2:30')
    ->appendOutputTo($cronOutput);

Schedule::command('model:prune', [
    '--model' => [
        // После миграции моделей из App в App\Models
        // можно будет указать App\Domain и App\Models вместо конкретных моделей
        App\Domain\Log\Models\ExternalHttpRequest::class,
        App\Models\PasswordResetToken::class,
    ],
])
    ->twiceDailyAt(first: 2, second: 14, offset: 35)
    ->appendOutputTo($cronOutput);

Schedule::command(TrimMetricsStream::class)
    ->twiceDailyAt(first: 2, second: 14, offset: 38)
    ->appendOutputTo($cronOutput);

Schedule::command(Commands\RtoUpdate::class)
    ->everyThreeHours(offset: 20)
    ->appendOutputTo($cronOutput);

Schedule::command(Commands\RefreshSocialMediaTokens::class)
    ->dailyAt('14:40')
    ->appendOutputTo($cronOutput);

Schedule::command(Commands\PublishSocialMediaPosts::class)
    ->dailyAt('15:00')
    ->appendOutputTo($cronOutput);

Schedule::command(Commands\PingDcppHubs::class)
    ->dailyAt('15:25')
    ->appendOutputTo($cronOutput);
