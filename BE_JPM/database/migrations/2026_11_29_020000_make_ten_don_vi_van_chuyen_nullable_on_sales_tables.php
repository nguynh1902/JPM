<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('don_hangs') && Schema::hasColumn('don_hangs', 'ten_don_vi_van_chuyen')) {
            Schema::table('don_hangs', function (Blueprint $table) {
                $table->string('ten_don_vi_van_chuyen')->nullable()->default(null)->change();
            });

            DB::table('don_hangs')
                ->where('trang_thai', '<', 2)
                ->where(function ($q) {
                    $q->whereNull('ma_van_don')->orWhere('ma_van_don', '');
                })
                ->whereIn('ten_don_vi_van_chuyen', ['ViettelPost', 'VietPosst', ''])
                ->update(['ten_don_vi_van_chuyen' => null]);
        }

        if (Schema::hasTable('yeu_cau_bao_gias') && Schema::hasColumn('yeu_cau_bao_gias', 'ten_don_vi_van_chuyen')) {
            Schema::table('yeu_cau_bao_gias', function (Blueprint $table) {
                $table->string('ten_don_vi_van_chuyen')->nullable()->default(null)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('don_hangs') && Schema::hasColumn('don_hangs', 'ten_don_vi_van_chuyen')) {
            DB::table('don_hangs')
                ->whereNull('ten_don_vi_van_chuyen')
                ->update(['ten_don_vi_van_chuyen' => 'ViettelPost']);

            Schema::table('don_hangs', function (Blueprint $table) {
                $table->string('ten_don_vi_van_chuyen')->default('ViettelPost')->change();
            });
        }
    }
};
