<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use App\Notifications\StorePendingReviewNotification;

class StoreReviewNotificationService
{
    public function notifyPendingStore(Store $store): int
    {
        if ($store->is_demo || $store->status !== Store::STATUS_PENDING) {
            return 0;
        }

        $notified = 0;

        foreach (User::permission('stores.moderate')->get() as $user) {
            $hasUnreadNotification = $user->unreadNotifications()
                ->where('type', StorePendingReviewNotification::class)
                ->where('data', 'like', $this->storeIdPattern($store))
                ->exists();

            if ($hasUnreadNotification) {
                continue;
            }

            $user->notify(new StorePendingReviewNotification($store));
            $notified++;
        }

        return $notified;
    }

    public function notifyMissingPendingStores(): int
    {
        $notified = 0;
        $reviewers = User::permission('stores.moderate')->get();
        $pendingStores = Store::query()
            ->where('is_demo', false)
            ->where('status', Store::STATUS_PENDING)
            ->get(['id', 'name']);

        foreach ($pendingStores as $store) {
            foreach ($reviewers as $reviewer) {
                $alreadyNotified = $reviewer->notifications()
                    ->where('type', StorePendingReviewNotification::class)
                    ->where('data', 'like', $this->storeIdPattern($store))
                    ->exists();

                if ($alreadyNotified) {
                    continue;
                }

                $reviewer->notify(new StorePendingReviewNotification($store));
                $notified++;
            }
        }

        return $notified;
    }

    private function storeIdPattern(Store $store): string
    {
        return '%"store_id":'.$store->id.',%';
    }
}
