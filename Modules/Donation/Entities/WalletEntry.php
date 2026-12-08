<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Entri buku besar dompet. Hanya bertambah: tidak pernah diubah atau dihapus.
 * Koreksi ditulis sebagai entri lawan bertipe `reversal`.
 */
class WalletEntry extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'wallet_id', 'amount', 'type', 'source_type', 'source_id',
        'balance_after', 'note', 'created_by',
    ];

    protected $casts = ['amount' => 'integer', 'balance_after' => 'integer'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
        static::updating(fn () => throw new \LogicException('Entri dompet tidak boleh diubah; tulis entri reversal.'));
        static::deleting(fn () => throw new \LogicException('Entri dompet tidak boleh dihapus; tulis entri reversal.'));
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
