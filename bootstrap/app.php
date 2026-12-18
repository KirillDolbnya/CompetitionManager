<?php

use App\Jobs\SendCompetitionNotifications;
use App\Models\Competition;
use App\Models\VkUser;
use App\Services\CompetitionCleanupService;
use App\Services\CompetitionNotificationService;
use App\Services\ResetUserStagesService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call(CompetitionCleanupService::class)
            ->daily()
            ->timezone('Europe/Moscow')
            ->name('competition_cleanup')
            ->withoutOverlapping();

        $schedule->call(CompetitionNotificationService::class)
            ->everyTenMinutes()
            ->timezone('Europe/Moscow')
            ->name('competition_notification')
            ->withoutOverlapping();

        $schedule->call(ResetUserStagesService::class)
            ->everyTenMinutes()
            ->timezone('Europe/Moscow')
            ->name('competition_stage_clear')
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
