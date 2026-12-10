<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Banner promo pada beranda publik (acuan mockup Stitch: blok merah
 * "Bareng Kamu, Kebaikan Terasa Lebih Ringan").
 *
 * Isinya diatur lewat admin, bukan ditanam di kode, supaya tim bisa
 * mengganti kampanye promosi tanpa rilis baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_banners', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('eyebrow')->nullable();     // mis. "Amanah Penggalang"
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('cta_label')->nullable();
            $t->string('cta_url')->nullable();
            $t->string('image_url')->nullable();
            $t->enum('audience', ['all', 'donor', 'organization'])->default('all');
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->index(['is_active', 'audience', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_banners');
    }
};
