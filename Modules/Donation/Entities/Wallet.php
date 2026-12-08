<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Wallet extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['user_id', 'balance_cached', 'status', 'frozen_reason'];

    protected $casts = ['balance_cached' => 'integer'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function entries()
    {
        return $this->hasMany(WalletEntry::class)->latest();
    }

    public function isSpendable(): bool
    {
        return $this->status === 'active';
    }
}
