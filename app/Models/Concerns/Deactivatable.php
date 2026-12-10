<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Deactivation, as distinct from deletion.
 *
 * A deactivated record stays in the database and stays visible in the
 * portal. It is simply marked as no longer in service, so it drops out
 * of day to day lists and, later, out of expiry alerts. Nothing is
 * destroyed, which is what a record retention policy requires.
 *
 * Deletion (soft delete) remains available separately for records that
 * were created in error.
 */
trait Deactivatable
{
    /**
     * Only records that are still in service.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->getTable().'.deactivated_at');
    }

    /**
     * Only records that have been deactivated.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->whereNotNull($query->getModel()->getTable().'.deactivated_at');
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
        return $this->deactivated_at === null;
    }

    public function deactivate(?int $userId = null): void
    {
        $this->forceFill([
            'deactivated_at' => now(),
            'deactivated_by' => $userId,
        ])->save();
    }

    public function activate(): void
    {
        $this->forceFill([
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
