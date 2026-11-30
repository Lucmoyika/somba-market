<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewInstance;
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

    public function boot(): void
    {
        View::composer('components.public-navigation', function (ViewInstance $view): void {
            $cartItems = app(CartService::class)->items(request()->session()->get('cart', []));

            $view->with('navigationCartItems', $cartItems);
        });
    }
}
