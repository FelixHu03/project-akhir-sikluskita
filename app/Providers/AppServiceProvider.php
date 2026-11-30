<?php

namespace App\Providers;

use App\Events\UserStatisticsUpdated;
use App\Models\Announcement;
use App\Models\AutoSlider;
use App\Models\CompanyActivity;
use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sponsor;
use App\Models\Subscription;
use App\Observers\CompanyActivityObserver;
use App\Observers\CompanyRequestObserver;
use App\Observers\PaymentObserver;
use App\Observers\SiteContentObserver;
use App\Observers\SubscriptionObserver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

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
        Announcement::observe(SiteContentObserver::class);
        AutoSlider::observe(SiteContentObserver::class);
        Sponsor::observe(SiteContentObserver::class);
        Product::observe(SiteContentObserver::class);
        Payment::observe(PaymentObserver::class);
        Subscription::observe(SubscriptionObserver::class);
        CompanyRequest::observe(CompanyRequestObserver::class);
        CompanyActivity::observe(CompanyActivityObserver::class);

        Event::listen(
            Registered::class,
            function (Registered $event): void {

                rescue(function () {

                    UserStatisticsUpdated::dispatch();
                });
            }
        );
    }
}
