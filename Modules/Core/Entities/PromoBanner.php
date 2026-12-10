<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PromoBanner extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'eyebrow', 'title', 'body', 'cta_label', 'cta_url', 'image_url',
        'audience', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    /** Banner aktif untuk peran pengunjung tertentu. */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('audience', ['all', $audience])
            ->orderBy('sort_order')
            ->orderBy('created_at');
    }
}
