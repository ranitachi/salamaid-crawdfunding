<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pengisian saldo. Berperan sama seperti Donation terhadap Payment: objek
 * bisnis yang dibayar, sementara Payment adalah artefak dari provider.
 */
class WalletTopup extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['wallet_id', 'amount', 'status', 'paid_at'];

    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
