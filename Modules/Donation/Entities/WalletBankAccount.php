<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Rekening tujuan penarikan. Nomor rekening disimpan terenkripsi dan hanya
 * ditampilkan sebagian; rekening baru bisa dipakai setelah petugas
 * mencocokkan nama pemiliknya dengan pemilik akun.
 */
class WalletBankAccount extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id', 'bank_code', 'bank_name', 'account_number', 'account_name',
        'verified_at', 'verified_by', 'rejection_reason',
    ];

    protected $casts = [
        'account_number' => 'encrypted',
        'verified_at' => 'datetime',
    ];

    protected $hidden = ['account_number'];

    protected static function booted()
    {
        static::creating(fn ($m) => $m->id ??= (string) Str::uuid());
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** Empat digit terakhir saja, untuk ditampilkan ke pemiliknya. */
    public function maskedNumber(): string
    {
        $number = (string) $this->account_number;

        return $number === '' ? '' : str_repeat('•', max(0, strlen($number) - 4)).substr($number, -4);
    }
}
