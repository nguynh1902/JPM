<?php

namespace Tests\Feature\Admin;

use App\Domain\IAM\Models\User;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'admin']);
    $this->user->assignRole($role);
});

it('returns clean operational dashboard metrics for marine parts workflow', function () {
    $res = $this->actingAs($this->user)->getJson('/api/admin/dashboard/stats?period=month');

    $res->assertStatus(200)
        ->assertJson(['success' => true])
        ->assertJsonStructure([
            'success',
            'data' => [
                'kpis' => [
                    'total_sales',
                    'collected_amount',
                    'receivable_amount',
                    'total_procurement',
                    'sales_today',
                    'total_orders',
                    'processing_orders',
                    'shipping_orders',
                    'total_quotes',
                    'quote_conversion_rate',
                    'pending_quotes',
                    'deposit_reported_count',
                    'open_po_count',
                    'new_support_count',
                ],
                'revenue_chart' => ['categories', 'series'],
                'distribution_chart' => ['series', 'labels', 'percentages', 'counts'],
                'recent_activities',
                'top_selling',
            ],
        ]);
});

it('calculates grand total with shipping fee, deduplicates graduated quotes, matches DonHang tabs, and supports fresh bypass', function () {
    $graduatedQuote = YeuCauBaoGia::create([
        'ma_yeu_cau' => 'YCBG-261202-AAA1',
        'loai_yeu_cau' => 'quote',
        'khach_hang_ten' => 'Nguyen Van A',
        'khach_hang_sdt' => '0901234567',
        'tong_tien' => 2000000,
        'phi_van_chuyen' => 81750,
        'da_thu' => 2081750,
        'trang_thai' => 4,
        'token' => 'tok-graduated-1',
    ]);

    // Đơn đã hoàn tất từ báo giá trên (có phí vận chuyển, không phải khách tự trả cước)
    DonHang::create([
        'ma_don_hang' => 'DH-261202-BBB1',
        'yeu_cau_bao_gia_id' => $graduatedQuote->id,
        'khach_hang_ten' => 'Nguyen Van A',
        'khach_hang_sdt' => '0901234567',
        'tong_tien' => 2000000,
        'phi_van_chuyen' => 81750,
        'khach_tu_tra_cuoc' => false,
        'da_thu' => 2081750,
        'trang_thai' => 3,
    ]);

    // Đơn đang xử lý (trang_thai = 1): tổng 1.000.000 + ship 50.000 = 1.050.000, đã cọc 300.000 -> còn phải thu 750.000
    DonHang::create([
        'ma_don_hang' => 'DH-261202-PROC',
        'khach_hang_ten' => 'Tran Van B',
        'khach_hang_sdt' => '0902222222',
        'tong_tien' => 1000000,
        'phi_van_chuyen' => 50000,
        'khach_tu_tra_cuoc' => false,
        'da_thu' => 300000,
        'trang_thai' => 1,
    ]);

    // Đơn trực tiếp chờ xác nhận (trang_thai = 0, khách tự trả cước): tổng 500.000, đã thu 0 -> không tính vào processing_orders
    DonHang::create([
        'ma_don_hang' => 'DH-261202-WAIT',
        'khach_hang_ten' => 'Le Van C',
        'khach_hang_sdt' => '0903333333',
        'tong_tien' => 500000,
        'phi_van_chuyen' => 40000,
        'khach_tu_tra_cuoc' => true,
        'da_thu' => 0,
        'trang_thai' => 0,
    ]);

    // Đơn đã hủy (trang_thai = 4) -> phải bị loại khỏi doanh thu và tổng đơn
    DonHang::create([
        'ma_don_hang' => 'DH-261202-CANC',
        'khach_hang_ten' => 'Pham Van D',
        'khach_hang_sdt' => '0904444444',
        'tong_tien' => 9999999,
        'phi_van_chuyen' => 0,
        'da_thu' => 0,
        'trang_thai' => 4,
    ]);

    // Phiếu báo giá mới chưa lên đơn -> phải hiện trong recent_activities & pending_quotes
    YeuCauBaoGia::create([
        'ma_yeu_cau' => 'YCBG-261202-NEW1',
        'loai_yeu_cau' => 'quote',
        'khach_hang_ten' => 'Hoang Van E',
        'khach_hang_sdt' => '0905555555',
        'tong_tien' => 0,
        'trang_thai' => 0,
        'token' => 'tok-new-1',
    ]);

    $res = $this->actingAs($this->user)->getJson('/api/admin/dashboard/stats?period=month&fresh=1');
    $res->assertOk();

    $kpis = $res->json('data.kpis');
    // 2.081.750 + 1.050.000 + 500.000 = 3.631.750
    expect((float) $kpis['total_sales'])->toBe(3631750.0);
    // 2.081.750 + 300.000 + 0 = 2.381.750
    expect((float) $kpis['collected_amount'])->toBe(2381750.0);
    // 0 + 750.000 + 500.000 = 1.250.000
    expect((float) $kpis['receivable_amount'])->toBe(1250000.0);
    expect($kpis['total_orders'])->toBe(3);
    expect($kpis['processing_orders'])->toBe(1);
    expect($kpis['awaiting_confirm_orders'])->toBe(1);
    expect($kpis['pending_quotes'])->toBe(1);

    $recentCodes = collect($res->json('data.recent_activities'))->pluck('code')->all();
    expect($recentCodes)->toContain('DH-261202-BBB1');
    expect($recentCodes)->toContain('YCBG-261202-NEW1');
    // Báo giá đã lên đơn DH-261202-BBB1 KHÔNG được lặp lại trong recent_activities
    expect($recentCodes)->not->toContain('YCBG-261202-AAA1');

    // Đơn trang_thai=0 map sang tab quoted_quotes (khớp DonHang.vue)
    $waitItem = collect($res->json('data.recent_activities'))->firstWhere('code', 'DH-261202-WAIT');
    expect($waitItem['tab_target'])->toBe('quoted_quotes');

    // Tạo thêm đơn mới trong cùng phút -> fresh=1 phải phản ánh ngay lập tức
    DonHang::create([
        'ma_don_hang' => 'DH-261202-FRESH',
        'khach_hang_ten' => 'Fresh Customer',
        'khach_hang_sdt' => '0906666666',
        'tong_tien' => 200000,
        'phi_van_chuyen' => 0,
        'da_thu' => 200000,
        'trang_thai' => 3,
    ]);

    $freshRes = $this->actingAs($this->user)->getJson('/api/admin/dashboard/stats?period=month&fresh=1');
    $freshRes->assertOk();
    expect($freshRes->json('data.kpis.total_orders'))->toBe(4);
    expect((float) $freshRes->json('data.kpis.total_sales'))->toBe(3831750.0);

    // Biểu đồ tròn khử trùng báo giá đã lên đơn (chỉ đếm YCBG mở YCBG-261202-NEW1 = 1)
    expect($freshRes->json('data.distribution_chart.counts'))->toBe([
        'completed' => 2,
        'processing' => 2,
        'quote' => 1,
    ]);
});
