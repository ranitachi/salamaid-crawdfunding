<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WalletWithdrawal extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    /** Status yang masih menahan dana di dompet. */
    public const HOLDING_STATUSES = ['requested', 'approved'];

    protected $fillable = [
        'wallet_id', 'bank_account_id', 'amount', 'fee', 'status',
        'approved_by', 'approved_at', 'paid_by', 'paid_at',
        'evidence_path', 'evidence_mime', 'evidence_size', 'note',
    ];

    protected $casts = [
        'amount' => 'integer',
        'fee' => 'integer',
        'evidence_size' => 'integer',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function bankAccount()
    {
        return $this->belongsTo(WalletBankAccount::class, 'bank_account_id');
    }

    /** Nominal yang ditahan: yang diterima donatur ditambah biaya transfer. */
    public function heldAmount(): int
    {
        return $this->amount + $this->fee;
    }
}
