<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WalletReconciliation extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'reconciled_on', 'ledger_total', 'reserved_total', 'topup_total', 'withdrawal_total',
        'provider_balance', 'float_balance', 'ledger_consistent', 'note', 'checked_by', 'checked_at',
    ];

    protected $casts = [
        'reconciled_on' => 'date',
        'ledger_total' => 'integer',
        'reserved_total' => 'integer',
        'topup_total' => 'integer',
        'withdrawal_total' => 'integer',
        'provider_balance' => 'integer',
        'float_balance' => 'integer',
        'ledger_consistent' => 'boolean',
        'checked_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    /**
     * Dana yang benar-benar dipegang menurut catatan petugas, dibandingkan
     * dengan kewajiban ke donatur. Null selama salah satu sisi belum diisi.
     */
    public function shortfall(): ?int
    {
        if ($this->provider_balance === null && $this->float_balance === null) {
            return null;
        }

        return $this->ledger_total - (int) $this->provider_balance - (int) $this->float_balance;
    }

    public function isBalanced(): bool
    {
        return $this->ledger_consistent && ($this->shortfall() !== null && $this->shortfall() <= 0);
    }
}
