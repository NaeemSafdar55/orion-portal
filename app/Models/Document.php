<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use SoftDeletes;

    public const STATUS_OK = 'ok';
    public const STATUS_WARNING = 'warning';   // yellow
    public const STATUS_EXPIRED = 'expired';   // red

    protected $fillable = [
        'documentable_type', 'documentable_id', 'document_type_id',
        'disk', 'path', 'original_name', 'label', 'mime_type', 'size_bytes',
        'issued_on', 'expires_on', 'replaced_by_id', 'is_current',
        'uploaded_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'expires_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function documentable()
    {
        return $this->morphTo();
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->current()->whereNotNull('expires_on')->whereDate('expires_on', '<', now());
    }

    /**
     * Due within the warning window for its document type.
     */
    public function scopeDueSoon(Builder $query): Builder
    {
        return $query->current()
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '>=', now())
            ->whereHas('documentType', function (Builder $q) {
                $q->whereRaw('DATEDIFF(documents.expires_on, CURDATE()) <= document_types.warning_days');
            });
    }

    /**
     * Current documents that are expired or inside their warning window.
     * Negative day counts are expired, so this covers both red and yellow.
     */
    public function scopeNeedsAttention(Builder $query): Builder
    {
        return $query->current()
            ->whereNotNull('expires_on')
            ->whereHas('documentType', function (Builder $q) {
                $q->whereRaw('DATEDIFF(documents.expires_on, CURDATE()) <= document_types.warning_days');
            })
            ->onActiveRecords();
    }

    /**
     * Only documents whose driver, vehicle or company is still active.
     * Inactive records are kept on file but are not chased for renewals.
     */
    public function scopeOnActiveRecords(Builder $query): Builder
    {
        return $query->whereHasMorph(
            'documentable',
            [\App\Models\Driver::class, \App\Models\Vehicle::class, \App\Models\Company::class],
            fn (Builder $q) => $q->where('active', true),
        );
    }

    /**
     * Hide documents of a restricted type from users without the
     * sensitive permission. Applied on every read path, not just the UI.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && Permissions::allows($user, Permissions::VIEW_SENSITIVE_DOCUMENTS)) {
            return $query;
        }

        return $query->whereHas('documentType', fn (Builder $q) => $q->where('restricted', false));
    }

    /**
     * Superseded versions of this document's type for the same record,
     * newest first. This is what keeps the last three years on file.
     */
    public function scopeHistoryFor(Builder $query, Model $owner, int $documentTypeId): Builder
    {
        return $query->where('documentable_type', $owner->getMorphClass())
            ->where('documentable_id', $owner->getKey())
            ->where('document_type_id', $documentTypeId)
            ->where('is_current', false)
            ->orderByDesc('created_at');
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (! $this->expires_on) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expires_on->startOfDay(), false);
    }

    public function getStatusAttribute(): string
    {
        if (! $this->expires_on) {
            return self::STATUS_OK;
        }

        $days = $this->days_until_expiry;

        if ($days < 0) {
            return self::STATUS_EXPIRED;
        }

        $warningDays = $this->documentType?->warning_days ?? 30;

        return $days <= $warningDays ? self::STATUS_WARNING : self::STATUS_OK;
    }

    /**
     * Files are private. They are served through the download route,
     * which checks the permission on every request, so a URL cannot be
     * shared or guessed. When this moves to Azure Blob Storage the only
     * change is the disk in config.
     */
    public function getUrlAttribute(): ?string
    {
        return $this->exists ? route('documents.download', $this->getKey()) : null;
    }

    public function getSizeForHumansAttribute(): ?string
    {
        if (! $this->size_bytes) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $this->size_bytes;
        $i = 0;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, $i === 0 ? 0 : 1).' '.$units[$i];
    }

    /**
     * Remove the file from the disk as well as the row. Only called when
     * a record is being purged, never on an ordinary delete, because the
     * history has to survive.
     */
    public function deleteFile(): void
    {
        if ($this->path && Storage::disk($this->disk)->exists($this->path)) {
            Storage::disk($this->disk)->delete($this->path);
        }
    }
}
