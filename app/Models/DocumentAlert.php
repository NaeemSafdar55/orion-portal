<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentAlert extends Model
{
    public const STAGE_WARNING = 'warning';
    public const STAGE_EXPIRED = 'expired';

    protected $fillable = [
        'document_id', 'document_type_id', 'documentable_type', 'documentable_id',
        'company_id', 'stage', 'expires_on', 'notified_at', 'acknowledged_at',
        'acknowledged_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_on' => 'date',
            'notified_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function documentable()
    {
        return $this->morphTo();
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('acknowledged_at');
    }

    public function scopeAcknowledged(Builder $query): Builder
    {
        return $query->whereNotNull('acknowledged_at');
    }

    public function scopeUnsent(Builder $query): Builder
    {
        return $query->whereNull('notified_at');
    }

    /**
     * Alerts whose underlying document is still the current one and has
     * not been deleted. An alert about a replaced or removed document is
     * stale and should not be shown.
     */
    public function scopeLive(Builder $query): Builder
    {
        // Alerts for inactive records are kept, not deleted, so they come
        // back if the record is reactivated.
        return $query->whereHas('document', fn (Builder $q) => $q->where('is_current', true)->onActiveRecords());
    }

    /**
     * Hide alerts about restricted document types from users without
     * the sensitive permission, the same way the documents themselves
     * are hidden.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && \App\Support\Permissions::allows($user, \App\Support\Permissions::VIEW_SENSITIVE_DOCUMENTS)) {
            return $query;
        }

        return $query->whereHas('documentType', fn (Builder $q) => $q->where('restricted', false));
    }

    public function getRecordLabelAttribute(): string
    {
        $record = $this->documentable;

        if (! $record) {
            return 'Record removed';
        }

        return match (class_basename($record)) {
            'Driver' => trim(($record->first_name ?? '').' '.($record->last_name ?? '')) ?: 'Driver #'.$record->id,
            'Vehicle' => $record->unit_number ? 'Unit '.$record->unit_number : $record->vin,
            'Company' => $record->name,
            default => class_basename($record).' #'.$record->id,
        };
    }

    public function getRecordUrlAttribute(): string
    {
        return match ($this->documentable_type) {
            \App\Models\Driver::class => '/drivers/'.$this->documentable_id,
            \App\Models\Vehicle::class => '/vehicles/'.$this->documentable_id,
            \App\Models\Company::class => '/companies/'.$this->documentable_id,
            default => '/',
        };
    }
}
