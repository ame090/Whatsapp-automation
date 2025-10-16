<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schedule;
use App\Models\MessageSchedule;
use App\Jobs\SendWhatsAppMessageJob;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Schedule dispatcher: every minute queue pending messages due
        $this->app->booted(function () {
            $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
            $schedule->call(function () {
                $due = MessageSchedule::where('status', 'pending')
                    ->where('scheduled_at', '<=', now())
                    ->limit(50)
                    ->get();
                foreach ($due as $scheduleItem) {
                    dispatch(new SendWhatsAppMessageJob($scheduleItem->id));
                }
            })->everyMinute();
        });
    }
}
