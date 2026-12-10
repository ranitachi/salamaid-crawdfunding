<?php

namespace Modules\Transparency\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CampaignBudgetItem extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['campaign_id', 'title', 'description', 'planned_amount', 'sort_order'];

    protected $casts = ['planned_amount' => 'integer', 'sort_order' => 'integer'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    public function campaign()
    {
        return $this->belongsTo(\Modules\Catalog\Entities\Campaign::class);
    }

    /** Laporan dana yang ditautkan ke pos ini. */
    public function reports()
    {
        return $this->hasMany(CampaignUpdate::class, 'budget_item_id');
    }

    /**
     * Realisasi pos ini: jumlah laporan dana yang sudah dipublikasikan.
     * Dihitung dari koleksi yang sudah dimuat agar tidak menambah query
     * saat dipakai di halaman detail.
     */
    public function realisedFrom(iterable $publishedReports): int
    {
        $total = 0;

        foreach ($publishedReports as $report) {
            if ((string) $report->budget_item_id === (string) $this->getKey()) {
                $total += (int) $report->amount_used;
            }
        }

        return $total;
    }

    public function progressFrom(iterable $publishedReports): int
    {
        if ($this->planned_amount <= 0) {
            return 0;
        }

        return min(100, (int) round($this->realisedFrom($publishedReports) / $this->planned_amount * 100));
    }
}
