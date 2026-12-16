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
        return $request->user()->hasRole('vendor')
            ? 'vendor.notifications.index'
            : 'customer.notifications.index';
    }
}
