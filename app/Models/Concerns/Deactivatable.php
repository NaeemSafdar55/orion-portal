<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Deactivation, as distinct from deletion.
 *
 * The `active` boolean is the single source of truth. It is the column
 * the list pages, the filters and the indexes already use.
 *
 * `deactivated_at` and `deactivated_by` are the audit stamp only. They
 * record who took the record out of service and when, which is what a
 * retention policy needs. They are never read to decide whether a
 * record is active.
 *
 * A deactivated record stays in the database and stays visible. It is
 * simply marked as no longer in service, so it drops out of the active
 * lists and, from Milestone 3, out of expiry alerts. Deletion stays
 * separate, for records created in error.
 */
trait Deactivatable
{
    /**
     * Only records that are still in service.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.active', true);
    }

    /**
     * Only records that have been deactivated.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.active', false);
    }

    /**
     * Filter by the status value coming from a list page.
     * Anything other than 'active' or 'inactive' means no filter.
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status === 'active') {
            return $this->scopeActive($query);
        }

        if ($status === 'inactive') {
            return $this->scopeInactive($query);
        }

        return $query;
    }

    public function isActive(): bool
    {
        return (bool) $this->active;
    }

    public function deactivate(?int $userId = null): void
    {
        $this->forceFill([
            'active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => $userId,
        ])->save();
    }

    public function activate(): void
    {
        $this->forceFill([
            'active' => true,
            'deactivated_at' => null,
            'deactivated_by' => null,
        ])->save();
    }

    /**
     * The user who deactivated this record.
     */
    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }
}
