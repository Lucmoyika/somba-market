<?php

namespace App\Console\Commands;

use App\Services\StoreReviewNotificationService;
use Illuminate\Console\Command;

class NotifyPendingStores extends Command
{
    protected $signature = 'somba:notify-pending-stores';

    protected $description = 'Create missing admin notifications for stores awaiting review';

    public function handle(StoreReviewNotificationService $notifications): int
    {
        $count = $notifications->notifyMissingPendingStores();

        $this->info("Created {$count} notification(s) for pending stores.");

        return self::SUCCESS;
    }
}
