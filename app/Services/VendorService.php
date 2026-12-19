<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplicationReviewEvent;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class VendorService
{
    public function create(array $data, User $actor): Vendor
    {
        return DB::transaction(function () use ($data, $actor): Vendor {
            $this->ensureUniqueUserId($data['user_id'] ?? null);

            $attributes = $this->prepareAttributes($data);
            $attributes['status'] = $data['status'] ?? Vendor::STATUS_PENDING;
            if (! in_array($attributes['status'], [Vendor::STATUS_PENDING, Vendor::STATUS_ACTIVE], true)) {
                throw ValidationException::withMessages([
                    'status' => __('A vendor can only be created as pending or approved.'),
                ]);
            }

            $vendor = Vendor::create($attributes);
            $this->syncAccessRole($vendor);
            $this->recordEvent($vendor, $actor, 'created', null, $vendor->status);

            return $vendor;
        });
    }

    public function update(Vendor $vendor, array $data, User $actor): Vendor
    {
        abort_if($vendor->is_demo, 404);

        return DB::transaction(function () use ($vendor, $data, $actor): Vendor {
            $lockedVendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);
            $previousStatus = $lockedVendor->status;
            $previousUserId = $lockedVendor->user_id;
            $attributes = $this->prepareAttributes($data, $lockedVendor);
            $lockedVendor->fill($attributes);
            $lockedVendor->save();

            if ($previousUserId !== $lockedVendor->user_id) {
                $previousUser = User::query()->find($previousUserId);
                if ($previousUser?->hasRole('vendor')) {
                    $previousUser->removeRole('vendor');
                }
            }

            $this->syncAccessRole($lockedVendor);
            $this->recordEvent($lockedVendor, $actor, 'profile_updated', $previousStatus, $lockedVendor->status);

            return $lockedVendor;
        });
    }

    public function activate(Vendor $vendor, User $actor): Vendor
    {
        $action = $vendor->status === Vendor::STATUS_SUSPENDED ? 'reactivated' : 'approved';

        return $this->transition($vendor, $actor, Vendor::STATUS_ACTIVE, $action);
    }

    public function suspend(Vendor $vendor, User $actor): Vendor
    {
        return $this->transition($vendor, $actor, Vendor::STATUS_SUSPENDED, 'suspended');
    }

    public function markUnderReview(Vendor $vendor, User $actor): Vendor
    {
        return $this->transition($vendor, $actor, Vendor::STATUS_UNDER_REVIEW, 'under_review');
    }

    public function requestInformation(Vendor $vendor, User $actor, string $reason): Vendor
    {
        return $this->transition($vendor, $actor, Vendor::STATUS_NEEDS_INFORMATION, 'information_requested', $reason);
    }

    public function reject(Vendor $vendor, User $actor, string $reason): Vendor
    {
        return $this->transition($vendor, $actor, Vendor::STATUS_REJECTED, 'rejected', $reason);
    }

    public function resubmit(Vendor $vendor, User $actor): Vendor
    {
        abort_if($vendor->is_demo, 404);

        return DB::transaction(function () use ($vendor, $actor): Vendor {
            $lockedVendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);
            $previousStatus = $lockedVendor->status;

            if (! in_array($previousStatus, [
                Vendor::STATUS_NEEDS_INFORMATION,
                Vendor::STATUS_REJECTED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => __('This application cannot be resubmitted from its current status.'),
                ]);
            }

            $lockedVendor->status = Vendor::STATUS_PENDING;
            $lockedVendor->save();
            $this->syncAccessRole($lockedVendor);
            $this->recordEvent($lockedVendor, $actor, 'resubmitted', $previousStatus, $lockedVendor->status);

            return $lockedVendor;
        });
    }

    private function transition(
        Vendor $vendor,
        User $actor,
        string $newStatus,
        string $action,
        ?string $reason = null,
    ): Vendor {
        abort_if($vendor->is_demo, 404);

        if (in_array($newStatus, [Vendor::STATUS_REJECTED, Vendor::STATUS_NEEDS_INFORMATION], true)) {
            $reason = trim((string) $reason);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => __('A reason is required for this decision.'),
                ]);
            }
        }

        return DB::transaction(function () use ($vendor, $actor, $newStatus, $action, $reason): Vendor {
            $lockedVendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);
            $previousStatus = $lockedVendor->status;
            $transitions = [
                Vendor::STATUS_PENDING => [
                    Vendor::STATUS_UNDER_REVIEW,
                    Vendor::STATUS_NEEDS_INFORMATION,
                    Vendor::STATUS_REJECTED,
                    Vendor::STATUS_ACTIVE,
                ],
                Vendor::STATUS_UNDER_REVIEW => [
                    Vendor::STATUS_NEEDS_INFORMATION,
                    Vendor::STATUS_REJECTED,
                    Vendor::STATUS_ACTIVE,
                ],
                Vendor::STATUS_NEEDS_INFORMATION => [
                    Vendor::STATUS_UNDER_REVIEW,
                    Vendor::STATUS_REJECTED,
                    Vendor::STATUS_ACTIVE,
                ],
                Vendor::STATUS_REJECTED => [Vendor::STATUS_UNDER_REVIEW, Vendor::STATUS_ACTIVE],
                Vendor::STATUS_ACTIVE => [Vendor::STATUS_SUSPENDED],
                Vendor::STATUS_SUSPENDED => [Vendor::STATUS_ACTIVE],
            ];

            if (! in_array($newStatus, $transitions[$previousStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => __('This application cannot move to the requested status.'),
                ]);
            }

            $lockedVendor->status = $newStatus;
            $lockedVendor->save();
            $this->syncAccessRole($lockedVendor);
            $this->recordEvent($lockedVendor, $actor, $action, $previousStatus, $newStatus, $reason);

            return $lockedVendor;
        });
    }

    private function prepareAttributes(array $data, ?Vendor $vendor = null): array
    {
        $attributes = [];

        if (array_key_exists('user_id', $data)) {
            $attributes['user_id'] = (int) $data['user_id'];
        }

        if (array_key_exists('name', $data)) {
            $attributes['name'] = trim((string) $data['name']);
        }

        $slugSource = $data['slug'] ?? $data['name'] ?? null;
        $slug = blank($slugSource) ? ($vendor?->slug ?? null) : Str::slug((string) $slugSource);
        $attributes['slug'] = $slug;

        if (array_key_exists('description', $data)) {
            $attributes['description'] = blank($data['description']) ? null : trim((string) $data['description']);
        }

        if (array_key_exists('phone', $data)) {
            $attributes['phone'] = blank($data['phone']) ? null : trim((string) $data['phone']);
        }

        if (array_key_exists('email', $data)) {
            $attributes['email'] = blank($data['email']) ? null : trim((string) $data['email']);
        }

        if ($vendor instanceof Vendor && ! array_key_exists('user_id', $data)) {
            $attributes['user_id'] = $vendor->user_id;
        }

        return $attributes;
    }

    private function recordEvent(
        Vendor $vendor,
        User $actor,
        string $action,
        ?string $fromStatus,
        string $toStatus,
        ?string $reason = null,
    ): void {
        VendorApplicationReviewEvent::query()->create([
            'vendor_id' => $vendor->id,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
        ]);
    }

    private function ensureUniqueUserId(?int $userId): void
    {
        if ($userId === null) {
            throw ValidationException::withMessages(['user_id' => 'The user_id field is required.']);
        }

        if (! User::query()->whereKey($userId)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'The selected user is invalid.']);
        }

        $exists = Vendor::query()->where('user_id', $userId)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['user_id' => 'This user is already associated with a vendor.']);
        }
    }

    private function syncAccessRole(Vendor $vendor): void
    {
        $role = Role::findOrCreate('vendor', 'web');
        $user = $vendor->user;

        if ($vendor->isActive()) {
            $user->assignRole($role);

            return;
        }

        if ($user->hasRole($role)) {
            $user->removeRole($role);
        }
    }
}
