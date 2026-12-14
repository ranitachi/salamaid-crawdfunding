<?php

namespace Modules\Donation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Donation extends Model
{
    public $incrementing = false; protected $keyType = 'string';
    protected $fillable = [
        'campaign_id','user_id','gross_amount','fee_platform','fee_channel',
        'net_amount','method','anonymous','message','ref_code','receipt_number','status','paid_at','expired_at'
    ];
    protected $casts = ['anonymous'=>'boolean','paid_at'=>'datetime','expired_at'=>'datetime'];

    protected static function booted() {
        static::creating(function ($m) {
            $m->id ??= (string) Str::uuid();
            $m->receipt_number ??= self::nextReceiptNumber();
        });
    }

    /**
     * Nomor kwitansi yang bisa disebutkan donatur, misalnya
     * SLM-20261102-882914. Dibuat di model supaya donasi dari jalur mana pun
     * punya nomor, termasuk Saku Kebaikan yang tidak pernah menyentuh
     * penyedia pembayaran.
     *
     * Enam angka acak menghindari bocornya jumlah donasi harian, dan tabrakan
     * yang sangat jarang itu cukup dicoba ulang.
     */
    public static function nextReceiptNumber(): string
    {
        $prefix = 'SLM-'.now()->format('Ymd').'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $prefix.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            if (! self::query()->where('receipt_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        // Semua percobaan bertabrakan: pakai bentuk yang pasti berbeda
        // daripada menyimpan donasi tanpa nomor.
        return $prefix.strtoupper(Str::random(6));
    }

    public function campaign(){ return $this->belongsTo(\Modules\Catalog\Entities\Campaign::class); }
    public function user(){ return $this->belongsTo(\App\Models\User::class); }
    public function payment(){ return $this->hasOne(\Modules\Payment\Entities\Payment::class); }
}
