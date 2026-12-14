<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor kwitansi yang bisa dibaca dan disebutkan donatur, misalnya
 * SLM-20261102-882914.
 *
 * Kolom tersendiri, bukan ref_code: ref_code adalah kode rujukan penggalang
 * dana, dan memakainya ulang akan mengacaukan atribusi penggalangan. Nomor
 * pembayaran provider juga tidak dipakai karena donasi dari Saku Kebaikan
 * tidak pernah menyentuh provider.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $t) {
            $t->string('receipt_number', 24)->nullable()->unique()->after('ref_code');
        });

        // Donasi lama ikut mendapat nomor, supaya kwitansinya tidak menampilkan
        // UUID mentah seperti sebelumnya. Urutan per tanggal membuat nomornya
        // pasti unik tanpa bergantung pada keberuntungan angka acak.
        $sequence = [];

        // Tanpa filter whereNull: memfilter kolom yang sedang diperbarui membuat
        // baris keluar dari hasil, sehingga chunk berbasis offset melewatinya.
        DB::table('donations')->orderBy('created_at')->orderBy('id')
            ->select('id', 'created_at')->chunk(500, function ($rows) use (&$sequence) {
                foreach ($rows as $row) {
                    $date = date('Ymd', strtotime((string) $row->created_at));
                    $sequence[$date] = ($sequence[$date] ?? 0) + 1;

                    DB::table('donations')->where('id', $row->id)->update([
                        'receipt_number' => 'SLM-'.$date.'-'
                            .str_pad((string) $sequence[$date], 6, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $t) {
            $t->dropUnique(['receipt_number']);
            $t->dropColumn('receipt_number');
        });
    }
};
