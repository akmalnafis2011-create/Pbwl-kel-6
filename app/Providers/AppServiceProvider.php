<?php

namespace App\Providers;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        Carbon::setLocale(config('app.locale', 'id'));
        Paginator::useTailwind();

        View::composer('*', function ($view): void {
            if (! $view->offsetExists('appSetting')) {
                try {
                    $setting = Schema::hasTable('settings')
                        ? Setting::current()
                        : new Setting(['institution_name' => config('app.name', 'Buku Tamu Digital')]);
                } catch (\Throwable) {
                    $setting = new Setting(['institution_name' => config('app.name', 'Buku Tamu Digital')]);
                }

                $view->with('appSetting', $setting);
            }
        });
    }
}
