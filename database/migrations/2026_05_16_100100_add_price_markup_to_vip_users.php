<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vip_users', function (Blueprint $table) {
            if (!Schema::hasColumn('vip_users', 'price_markup_pct')) {
                $table->decimal('price_markup_pct', 5, 2)->default(0)
                      ->comment('Installer markup percentage added on top of admin price');
            }
            if (!Schema::hasColumn('vip_users', 'price_markup_flat')) {
                $table->decimal('price_markup_flat', 10, 2)->default(0)
                      ->comment('Flat dollar amount added per item on top of admin price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vip_users', function (Blueprint $table) {
            $table->dropColumn(['price_markup_pct', 'price_markup_flat']);
        });
    }
};
