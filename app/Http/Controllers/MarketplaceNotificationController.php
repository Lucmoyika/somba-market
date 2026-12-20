<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        if ($request->user()->can('stores.moderate')) {
            return view('admin.notifications.index', compact('notifications'));
        }

        return view('notifications.index', compact('notifications'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();
        $notification->markAsRead();
        $target = $notification->data['url'] ?? null;

        return is_string($target) && str_starts_with($target, '/') && ! str_starts_with($target, '//')
            ? redirect()->to($target)
            : to_route($this->indexRoute($request));
    }

    private function indexRoute(Request $request): string
    {
        return match (true) {
            $request->user()->can('stores.moderate') => 'admin.notifications.index',
            $request->user()->hasRole('vendor') => 'vendor.notifications.index',
            default => 'customer.notifications.index',
        };
    }
}
