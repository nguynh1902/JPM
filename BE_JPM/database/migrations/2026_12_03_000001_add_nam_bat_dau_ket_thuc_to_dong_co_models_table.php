<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dong_co_models', function (Blueprint $table) {
            if (!Schema::hasColumn('dong_co_models', 'nam_bat_dau')) {
                $table->integer('nam_bat_dau')->nullable()->after('nam_san_xuat');
            }
            if (!Schema::hasColumn('dong_co_models', 'nam_ket_thuc')) {
                $table->integer('nam_ket_thuc')->nullable()->after('nam_bat_dau');
            }
        });

        DB::statement('UPDATE dong_co_models SET nam_bat_dau = nam_san_xuat WHERE nam_bat_dau IS NULL AND nam_san_xuat IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('dong_co_models', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('dong_co_models', 'nam_bat_dau')) {
                $dropCols[] = 'nam_bat_dau';
            }
            if (Schema::hasColumn('dong_co_models', 'nam_ket_thuc')) {
                $dropCols[] = 'nam_ket_thuc';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
