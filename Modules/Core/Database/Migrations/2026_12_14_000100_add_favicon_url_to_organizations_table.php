<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (! Schema::hasColumn('organizations', 'favicon_url')) {
                $table->string('favicon_url')->nullable()->after('logo_url');
            }
        });

        DB::table('app_settings')
            ->where('key', 'favicon_url')
            ->where('value', '/icon/salamaid-favicon.svg')
            ->update([
                'value' => '/icon/icon-web.png',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            if (Schema::hasColumn('organizations', 'favicon_url')) {
                $table->dropColumn('favicon_url');
            }
        });
    }
};
