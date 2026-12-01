<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\CartService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewInstance;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Facebook\FacebookExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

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
        Event::listen(SocialiteWasCalled::class, [FacebookExtendSocialite::class, 'handle']);

        View::composer('components.public-navigation', function (ViewInstance $view): void {
            $cartItems = app(CartService::class)->items(request()->session()->get('cart', []));

            $view->with('navigationCartItems', $cartItems);

            if (! array_key_exists('navigationCategories', $view->getData())) {
                $categories = Category::query()
                    ->where('is_active', true)
                    ->whereHas('products', fn ($query) => $query->availableForPurchase())
                    ->orderBy('name')
                    ->take(12)
                    ->get(['name', 'slug'])
                    ->map(fn (Category $category) => [
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ])
                    ->all();

                $view->with('navigationCategories', $categories);
            }
        });
    }
}
