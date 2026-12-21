<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $fillable = [
        'name', 'slug', 'applies_to', 'requires_expiry',
        'warning_days', 'required', 'restricted', 'allow_multiple',
        'sort_order', 'active',
    ];

    protected function casts(): array
    {
        return [
            'requires_expiry' => 'boolean',
            'required' => 'boolean',
            'restricted' => 'boolean',
            'allow_multiple' => 'boolean',
            'active' => 'boolean',
            'warning_days' => 'integer',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Types that belong to one kind of record, in display order.
     */
    public function scopeFor(Builder $query, string $appliesTo): Builder
    {
        return $query->where('applies_to', $appliesTo)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Hide restricted types from users without the sensitive permission.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && \App\Support\Permissions::allows($user, \App\Support\Permissions::VIEW_SENSITIVE_DOCUMENTS)) {
            return $query;
        }

        return $query->where('restricted', false);
    }
}
