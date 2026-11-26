<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Events\ChoreCompletedEvent;
use App\Listeners\HandleChoreCompleted;
use App\Events\PaymentSettledEvent;
use App\Listeners\HandlePaymentSettled;
use App\Events\NeedLowStockEvent;
use App\Listeners\HandleNeedLowStock;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('helpers.php'))) {
            require_once app_path('helpers.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Event-Driven Architecture (RabbitMQ & Asynchronous Queues)
        Event::listen(ChoreCompletedEvent::class, HandleChoreCompleted::class);
        Event::listen(PaymentSettledEvent::class, HandlePaymentSettled::class);
        Event::listen(NeedLowStockEvent::class, HandleNeedLowStock::class);
    }
}
