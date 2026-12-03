<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class KhoSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        DB::table('khos')->updateOrInsert(
            ['ma_kho' => 'KHO-TT'],
            [
                'ten_kho' => 'Kho Trung Tâm',
                'ma_kho' => 'KHO-TT',
                'dia_chi' => '137/2 Đ.Phan Anh - Q.Bình Tân - TP.Hồ Chí Minh',
                'trang_thai' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
