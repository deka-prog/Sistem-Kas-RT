<?php

namespace App\Providers;

use App\Models\BillPayment;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer(['layouts.app', 'admin.layout.main', 'warga.layout.main'], function (ViewInstance $view): void {
            $user = auth()->user();
            $unpaidPaymentCount = 0;

            if ($user && ! $user->isAdmin()) {
                $unpaidPaymentCount = BillPayment::query()
                    ->where('user_id', $user->id)
                    ->where('status', 'pending')
                    ->count();
            }

            $view->with('unpaidPaymentCount', $unpaidPaymentCount);
        });
    }
}
