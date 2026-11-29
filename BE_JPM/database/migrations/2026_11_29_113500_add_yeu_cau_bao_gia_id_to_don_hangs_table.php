<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('don_hangs') && !Schema::hasColumn('don_hangs', 'yeu_cau_bao_gia_id')) {
            Schema::table('don_hangs', function (Blueprint $table) {
                $table->unsignedBigInteger('yeu_cau_bao_gia_id')->nullable()->after('ma_don_hang');
                $table->index('yeu_cau_bao_gia_id', 'idx_don_hangs_ycbg_id');
            });
        }

        if (Schema::hasTable('don_hangs') && Schema::hasTable('yeu_cau_bao_gias') && Schema::hasColumn('don_hangs', 'yeu_cau_bao_gia_id')) {
            $quoteIdsByCode = DB::table('yeu_cau_bao_gias')->pluck('id', 'ma_yeu_cau');
            $orders = DB::table('don_hangs')
                ->whereNull('yeu_cau_bao_gia_id')
                ->whereNotNull('ghi_chu_khach_hang')
                ->get(['id', 'ghi_chu_khach_hang', 'trang_thai']);

            foreach ($orders as $order) {
                if (preg_match('/YCBG-[^\s|\]]+/', (string) $order->ghi_chu_khach_hang, $m)) {
                    $quoteId = $quoteIdsByCode[$m[0]] ?? null;
                    if ($quoteId) {
                        DB::table('don_hangs')
                            ->where('id', $order->id)
                            ->update(['yeu_cau_bao_gia_id' => $quoteId]);

                        if ((int) $order->trang_thai === 4) {
                            DB::table('yeu_cau_bao_gias')
                                ->where('id', $quoteId)
                                ->where('trang_thai', '!=', 3)
                                ->update(['trang_thai' => 3]);
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('don_hangs') && Schema::hasColumn('don_hangs', 'yeu_cau_bao_gia_id')) {
            Schema::table('don_hangs', function (Blueprint $table) {
                $table->dropIndex('idx_don_hangs_ycbg_id');
                $table->dropColumn('yeu_cau_bao_gia_id');
            });
        }
    }
};
