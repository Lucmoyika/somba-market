<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\VendorApplicationAttachmentController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\AddressController as CustomerAddressController;
use App\Http\Controllers\Customer\FavoriteController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\ProductReviewController;
use App\Http\Controllers\MarketplaceConversationController;
use App\Http\Controllers\MarketplaceNotificationController;
use App\Http\Controllers\Customer\ServiceBookingController;
use App\Http\Controllers\Customer\VendorApplicationController;
use App\Http\Controllers\Customer\VendorApplicationProductController;
use App\Http\Controllers\Delivery\DashboardController as DeliveryDashboardController;
use App\Http\Controllers\Delivery\OrderController as DeliveryOrderController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SuperAdmin\AdminController as SuperAdminAdminController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\FinanceController as SuperAdminFinanceController;
use App\Http\Controllers\SuperAdmin\RoleController as SuperAdminRoleController;
use App\Http\Controllers\SuperAdmin\SettingsController as SuperAdminSettingsController;
use App\Http\Controllers\Support\DashboardController as SupportDashboardController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\CatalogImportController as VendorCatalogImportController;
use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\Vendor\ServiceController as VendorServiceController;
use App\Http\Controllers\Vendor\ServiceBookingController as VendorServiceBookingController;
use App\Http\Controllers\Vendor\StoreController as VendorStoreController;
use App\Http\Controllers\Vendor\VendorController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::post('/nearby-location', [CatalogController::class, 'storeLocation'])->name('catalog.location.store');
Route::delete('/nearby-location', [CatalogController::class, 'clearLocation'])->name('catalog.location.destroy');
Route::get('/boutiques/{slug}', [CatalogController::class, 'showStore'])->name('stores.show');
Route::get('/produits/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::post('/services/location', [ServiceController::class, 'storeLocation'])->name('services.location.store');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items/{productId}', [CartController::class, 'store'])->whereNumber('productId')->name('cart.items.store');
Route::patch('/cart/items/{productId}', [CartController::class, 'update'])->whereNumber('productId')->name('cart.items.update');
Route::delete('/cart/items/{productId}', [CartController::class, 'destroy'])->whereNumber('productId')->name('cart.items.destroy');

Route::get('/locale/{locale}', function ($locale) {
    if (! in_array($locale, ['en', 'fr'], true)) {
        abort(404);
    }

    session(['locale' => $locale]);

    return redirect()->back();
})->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [SocialAuthController::class, 'redirectToProvider'])
        ->defaults('provider', 'google')
        ->name('google.login');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'handleCallback'])
        ->defaults('provider', 'google')
        ->name('google.callback');
    Route::get('/auth/facebook', [SocialAuthController::class, 'redirectToProvider'])
        ->defaults('provider', 'facebook')
        ->name('facebook.login');
    Route::get('/auth/facebook/callback', [SocialAuthController::class, 'handleCallback'])
        ->defaults('provider', 'facebook')
        ->name('facebook.callback');
});

// Temporary route to create a local admin user (only in local environment)
Route::get('/_create-admin', function () {
    if (! app()->environment('local')) {
        abort(403);
    }

    $roleClass = '\\Spatie\\Permission\\Models\\Role';
    $roleClass::firstOrCreate(['name' => 'admin']);

    $userClass = User::class;
    $user = $userClass::firstOrCreate(
        ['email' => 'admin@example.com'],
        ['name' => 'Admin', 'password' => bcrypt('secret')]
    );

    if (! $user->hasRole('admin')) {
        $user->assignRole('admin');
    }

    return response()->json(['email' => 'admin@example.com', 'password' => 'secret']);
});

// Local helper to render dashboard as admin (no auth cookies required)
Route::get('/_view-dashboard-admin', function () {
    if (! app()->environment('local')) {
        abort(403);
    }

    $user = User::where('email', 'admin@example.com')->first();
    if (! $user) {
        abort(404, 'Admin user not found');
    }

    Auth::login($user);

    return redirect()->route('admin.dashboard');
});

// Local helper to list seeded users and their roles
Route::get('/_seeded-users', function () {
    if (! app()->environment('local')) {
        abort(403);
    }

    $users = User::with('roles')->get()->map(function ($u) {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'roles' => $u->roles->pluck('name'),
        ];
    });

    return response()->json($users);
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        return match (true) {
            $user?->hasRole('super_admin') => redirect()->route('super-admin.dashboard'),
            $user?->hasRole('admin') && $user?->can('vendors.view') => redirect()->route('admin.dashboard'),
            $user?->hasRole('delivery') => redirect()->route('delivery.dashboard'),
            $user?->hasRole('support') => redirect()->route('support.dashboard'),
            $user?->hasRole('vendor') => redirect()->route('vendor.dashboard'),
            $user?->hasRole('customer') => redirect()->route('customer.dashboard'),
            default => view('dashboard'),
        };
    })->name('dashboard');

    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', AdminDashboardController::class)->middleware('permission:vendors.view')->name('dashboard');
            Route::get('/notifications', [MarketplaceNotificationController::class, 'index'])->middleware('permission:stores.moderate')->name('notifications.index');
            Route::post('/notifications/{notification}/read', [MarketplaceNotificationController::class, 'read'])->middleware('permission:stores.moderate')->name('notifications.read');
            Route::resource('categories', AdminCategoryController::class)->except('show')->middleware('permission:catalog.categories.manage');
            Route::get('/stores', [AdminStoreController::class, 'index'])->middleware('permission:stores.moderate')->name('stores.index');
            Route::patch('/stores/{store}/activate', [AdminStoreController::class, 'activate'])->middleware('permission:stores.moderate')->name('stores.activate');
            Route::patch('/stores/{store}/suspend', [AdminStoreController::class, 'suspend'])->middleware('permission:stores.moderate')->name('stores.suspend');
            Route::get('/products', [AdminProductController::class, 'index'])->middleware('permission:products.moderate')->name('products.index');
            Route::patch('/products/{product}/activate', [AdminProductController::class, 'activate'])->middleware('permission:products.moderate')->name('products.activate');
            Route::patch('/products/{product}/archive', [AdminProductController::class, 'archive'])->middleware('permission:products.moderate')->name('products.archive');
            Route::patch('/products/{product}/featured', [AdminProductController::class, 'toggleFeatured'])->middleware('permission:products.moderate')->name('products.featured');
            Route::get('/vendor-applications/attachments/{attachment}', [VendorApplicationAttachmentController::class, 'download'])
                ->middleware(['role:admin|super_admin', 'permission:vendors.view'])
                ->name('vendor-applications.attachments.download');
            Route::get('/finance', [SuperAdminFinanceController::class, 'index'])
                ->middleware('permission:payments.view')
                ->name('finance.index');
            Route::post('/finance/settlements', [SuperAdminFinanceController::class, 'createSettlement'])
                ->middleware('permission:payments.manage')
                ->name('finance.settlements.store');
            Route::patch('/finance/settlements/{settlement}', [SuperAdminFinanceController::class, 'updateSettlement'])
                ->middleware('permission:payments.manage')
                ->name('finance.settlements.update');
            Route::post('/finance/delivery-settlements', [SuperAdminFinanceController::class, 'createDeliverySettlement'])
                ->middleware('permission:payments.manage')
                ->name('finance.delivery-settlements.store');
            Route::patch('/finance/delivery-settlements/{settlement}', [SuperAdminFinanceController::class, 'updateDeliverySettlement'])
                ->middleware('permission:payments.manage')
                ->name('finance.delivery-settlements.update');
            Route::post('/finance/orders/{order}/refunds', [SuperAdminFinanceController::class, 'createRefund'])
                ->middleware('permission:payments.manage')
                ->name('finance.refunds.store');
            Route::patch('/finance/refunds/{refund}', [SuperAdminFinanceController::class, 'updateRefund'])
                ->middleware('permission:payments.manage')
                ->name('finance.refunds.update');
        });

    Route::prefix('super-admin')
        ->name('super-admin.')
        ->middleware('role:super_admin')
        ->group(function () {
            Route::get('/dashboard', SuperAdminDashboardController::class)->name('dashboard');
            Route::get('/admins', [SuperAdminAdminController::class, 'index'])->middleware('permission:admins.manage')->name('admins.index');
            Route::post('/admins', [SuperAdminAdminController::class, 'store'])->middleware('permission:admins.manage')->name('admins.store');
            Route::delete('/admins/{user}', [SuperAdminAdminController::class, 'destroy'])->middleware('permission:admins.manage')->name('admins.destroy');
            Route::resource('roles', SuperAdminRoleController::class)
                ->except(['show'])
                ->middleware('permission:roles.manage');
            Route::post('/roles/{role}/members', [SuperAdminRoleController::class, 'addMember'])
                ->middleware('permission:roles.manage')
                ->name('roles.members.store');
            Route::delete('/roles/{role}/members/{user}', [SuperAdminRoleController::class, 'removeMember'])
                ->middleware('permission:roles.manage')
                ->name('roles.members.destroy');
            Route::get('/settings', [SuperAdminSettingsController::class, 'edit'])
                ->middleware('permission:settings.manage')
                ->name('settings.edit');
            Route::put('/settings', [SuperAdminSettingsController::class, 'update'])
                ->middleware('permission:settings.manage')
                ->name('settings.update');
        });

    Route::prefix('vendor')
        ->name('vendor.')
        ->middleware('role:vendor')
        ->group(function () {
            Route::get('/dashboard', VendorDashboardController::class)->name('dashboard');
            Route::get('/messages', [MarketplaceConversationController::class, 'index'])->name('messages.index');
            Route::get('/notifications', [MarketplaceNotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications/{notification}/read', [MarketplaceNotificationController::class, 'read'])->name('notifications.read');
            Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
            Route::patch('/orders/{order}/status', [VendorOrderController::class, 'updateStatus'])->name('orders.status');
            Route::patch('/orders/{order}/delivery-assignment', [VendorOrderController::class, 'assignDeliveryUser'])->name('orders.delivery-assignment');
            Route::get('/catalog-imports', [VendorCatalogImportController::class, 'index'])->name('catalog-imports.index');
            Route::post('/catalog-imports/preview', [VendorCatalogImportController::class, 'preview'])->name('catalog-imports.preview');
            Route::post('/catalog-imports/{catalogImport}/confirm', [VendorCatalogImportController::class, 'confirm'])->name('catalog-imports.confirm');
            Route::get('/orders/{order}/messages', [MarketplaceConversationController::class, 'order'])->name('messages.order');
            Route::post('/orders/{order}/messages', [MarketplaceConversationController::class, 'sendOrder'])->name('messages.order.store');
            Route::resource('stores', VendorStoreController::class)->except('show');
            Route::resource('products', VendorProductController::class)->except('show');
            Route::resource('services', VendorServiceController::class)->except('show');
            Route::get('/service-requests', [VendorServiceBookingController::class, 'index'])->name('service-bookings.index');
            Route::get('/service-requests/{booking}/messages', [MarketplaceConversationController::class, 'serviceBooking'])->name('messages.service');
            Route::post('/service-requests/{booking}/messages', [MarketplaceConversationController::class, 'sendServiceBooking'])->name('messages.service.store');
            Route::patch('/service-requests/{booking}/respond', [VendorServiceBookingController::class, 'respond'])->name('service-bookings.respond');
        });

    Route::resource('vendors', VendorController::class)
        ->middleware(['auth', 'can:viewAny,App\\Models\\Vendor']);

    Route::patch('/vendors/{vendor}/activate', [VendorController::class, 'activate'])
        ->middleware('can:activate,vendor')
        ->name('vendors.activate');

    Route::patch('/vendors/{vendor}/suspend', [VendorController::class, 'suspend'])
        ->middleware('can:suspend,vendor')
        ->name('vendors.suspend');

    Route::prefix('customer')
        ->name('customer.')
        ->middleware('role:customer')
        ->group(function () {
            Route::get('/dashboard', CustomerDashboardController::class)->name('dashboard');
            Route::get('/messages', [MarketplaceConversationController::class, 'index'])->name('messages.index');
            Route::get('/notifications', [MarketplaceNotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications/{notification}/read', [MarketplaceNotificationController::class, 'read'])->name('notifications.read');
            Route::get('/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
            Route::post('/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
            Route::put('/addresses/{address}', [CustomerAddressController::class, 'update'])->name('addresses.update');
            Route::patch('/addresses/{address}/default', [CustomerAddressController::class, 'makeDefault'])->name('addresses.default');
            Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');
            Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
            Route::post('/favorites/{type}/{slug}', [FavoriteController::class, 'store'])->name('favorites.store');
            Route::delete('/favorites/{type}/{slug}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
            Route::get('/vendor-application', [VendorApplicationController::class, 'create'])->name('vendor-application.create');
            Route::post('/vendor-application', [VendorApplicationController::class, 'store'])->name('vendor-application.store');
            Route::put('/vendor-application', [VendorApplicationController::class, 'update'])->name('vendor-application.update');
            Route::post('/vendor-application/products', [VendorApplicationProductController::class, 'store'])->name('vendor-application.products.store');
            Route::put('/vendor-application/products/{product}', [VendorApplicationProductController::class, 'update'])->name('vendor-application.products.update');
            Route::get('/orders', [CustomerOrderController::class, 'index'])
                ->middleware('permission:orders.view')
                ->name('orders.index');
            Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])
                ->middleware('permission:orders.view')
                ->name('orders.show');
            Route::get('/orders/{order}/messages', [MarketplaceConversationController::class, 'order'])->name('messages.order');
            Route::post('/orders/{order}/messages', [MarketplaceConversationController::class, 'sendOrder'])->name('messages.order.store');
            Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])
                ->middleware('permission:orders.cancel')
                ->name('orders.cancel');
            Route::post('/orders/{order}/received', [CustomerOrderController::class, 'confirmReceipt'])
                ->middleware('permission:orders.view')
                ->name('orders.received');
            Route::post('/orders/{order}/payments', [CustomerPaymentController::class, 'store'])
                ->middleware('permission:orders.create')
                ->name('orders.payments.store');
            Route::get('/payments/{payment}/return', [CustomerPaymentController::class, 'return'])
                ->name('payments.return');
            Route::post('/orders/{order}/products/{product}/review', [ProductReviewController::class, 'store'])
                ->middleware('permission:orders.view')
                ->name('orders.products.reviews.store');
            Route::get('/checkout', [CheckoutController::class, 'create'])
                ->middleware('permission:orders.create')
                ->name('checkout.create');
            Route::post('/checkout', [CheckoutController::class, 'store'])
                ->middleware('permission:orders.create')
                ->name('checkout.store');
            Route::get('/service-bookings', [ServiceBookingController::class, 'index'])->name('service-bookings.index');
            Route::get('/service-bookings/{booking}/messages', [MarketplaceConversationController::class, 'serviceBooking'])->name('messages.service');
            Route::post('/service-bookings/{booking}/messages', [MarketplaceConversationController::class, 'sendServiceBooking'])->name('messages.service.store');
            Route::post('/services/{service:slug}/bookings', [ServiceBookingController::class, 'store'])->name('services.bookings.store');
            Route::post('/service-bookings/{booking}/cancel', [ServiceBookingController::class, 'cancel'])->name('service-bookings.cancel');
            Route::post('/service-bookings/{booking}/accept-quote', [ServiceBookingController::class, 'acceptQuote'])->name('service-bookings.accept-quote');
        });

    Route::prefix('delivery')
        ->name('delivery.')
        ->middleware('role:delivery')
        ->group(function () {
            Route::get('/dashboard', DeliveryDashboardController::class)->name('dashboard');
            Route::get('/orders', [DeliveryOrderController::class, 'index'])->name('orders.index');
            Route::patch('/orders/{order}/status', [DeliveryOrderController::class, 'updateStatus'])->name('orders.status');
        });

    Route::prefix('support')
        ->name('support.')
        ->middleware('role:support')
        ->group(function () {
            Route::get('/dashboard', SupportDashboardController::class)->name('dashboard');
        });

    Route::get('/permissions/orders-manage', function () {
        return response()->json([
            'message' => 'orders.manage granted',
        ]);
    })
        ->middleware('permission:orders.manage')
        ->name('permissions.orders-manage');
});
