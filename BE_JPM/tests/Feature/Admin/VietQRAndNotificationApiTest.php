<?php

namespace Tests\Feature\Admin;

use App\Domain\IAM\Models\User;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'admin']);
    $this->user->assignRole($role);
});

it('can generate public vietqr for order and check status', function () {
    $order = DonHang::create([
        'ma_don_hang' => 'DH-TEST-QR-001',
        'tong_tien' => 5000000,
        'tien_coc_yeu_cau' => 1000000,
        'da_thu' => 0,
        'trang_thai' => 0,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Nguyen Van A',
        'khach_hang_sdt' => '0912345678',
    ]);

    $response = $this->getJson('/api/public/vietqr/don-hang/' . $order->ma_don_hang);
    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'order_code' => 'DH-TEST-QR-001',
                 'is_paid' => false,
             ]);

    $statusRes = $this->getJson('/api/public/vietqr/check-status/order/' . $order->ma_don_hang);
    $statusRes->assertStatus(200)
              ->assertJson([
                  'success' => true,
                  'order_code' => 'DH-TEST-QR-001',
                  'paid_amount' => 0,
              ]);
});

it('can reconcile payment webhook and notify customer via simulation', function () {
    $order = DonHang::create([
        'ma_don_hang' => 'DH-TEST-RECON-002',
        'tong_tien' => 2000000,
        'tien_coc_yeu_cau' => 500000,
        'da_thu' => 0,
        'trang_thai' => 0,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Le Van B',
        'khach_hang_sdt' => '0987654321',
    ]);

    $payload = [
        'amountIn' => 500000,
        'transactionContent' => 'JPM DH-TEST-RECON-002 COC',
        'referenceNumber' => 'TX_BANK_TEST_001',
        'gateway' => 'VietinBank Test',
    ];

    $webhookToken = config('services.sepay.webhook_token');

    // Unauthenticated webhook must be rejected
    $this->postJson('/api/webhooks/payment/reconciliation', $payload)
        ->assertStatus(401);

    $response = $this->withHeaders([
        'Authorization' => 'Apikey ' . $webhookToken,
    ])->postJson('/api/webhooks/payment/reconciliation', $payload);
    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'matched' => 'don_hang',
                 'order_code' => 'DH-TEST-RECON-002',
                 'paid_added' => 500000,
                 'payment_status' => 1,
             ]);

    $this->assertDatabaseHas('don_hangs', [
        'ma_don_hang' => 'DH-TEST-RECON-002',
        'da_thu' => 500000,
    ]);

    $this->assertDatabaseHas('giao_dich_thanh_toans', [
        'ma_giao_dich' => 'TX_BANK_TEST_001',
        'ma_tham_chieu' => 'DH-TEST-RECON-002',
    ]);

    $this->assertDatabaseHas('lich_su_thong_baos', [
        'ma_tham_chieu' => 'DH-TEST-RECON-002',
        'so_dien_thoai' => '0987654321',
    ]);
});

it('can dispatch shipping notification to customer and truck driver', function () {
    $order = DonHang::create([
        'ma_don_hang' => 'DH-TEST-SHIP-003',
        'tong_tien' => 3000000,
        'tien_coc_yeu_cau' => 0,
        'da_thu' => 3000000,
        'trang_thai' => 1,
        'trang_thai_thanh_toan' => 2,
        'khach_hang_ten' => 'Chu Tau Nam Du',
        'khach_hang_sdt' => '0901234567',
        'dia_chi_text' => 'Ben tau Rach Gia, Kien Giang',
    ]);

    $shippingData = [
        'ten_nha_xe' => 'Chanh Xe To Chau',
        'bien_so_xe' => '68C-999.88',
        'ten_tai_xe' => 'Bac Tai Sau',
        'sdt_tai_xe' => '0919888777',
        'so_kien_hang' => 2,
        'dia_diem_tra_hang' => 'Ben tau Rach Gia',
        'notify_customer' => true,
        'notify_driver' => true,
    ];

    $response = $this->actingAs($this->user)->postJson('/api/admin/thong-bao/gui-chanh-xe/' . $order->id, $shippingData);
    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
             ]);

    $this->assertDatabaseHas('lich_su_thong_baos', [
        'so_dien_thoai' => '0901234567',
        'ma_tham_chieu' => 'DH-TEST-SHIP-003',
    ]);

    $this->assertDatabaseHas('lich_su_thong_baos', [
        'so_dien_thoai' => '0919888777',
        'ma_tham_chieu' => 'DH-TEST-SHIP-003',
    ]);
});

it('can flush and warm up catalog cache', function () {
    $response = $this->actingAs($this->user)->postJson('/api/admin/he-thong/clear-cache', [
        'warmup' => true,
    ]);

    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
             ])
             ->assertJsonStructure([
                 'stats' => [
                     'thuong_hieu',
                     'loai_dong_co',
                     'dong_co_model',
                     'nhom_phu_tung',
                 ]
             ]);
});

it('coerces compact2 template to compact, omits zero amount, and resolves real order codes past bank noise', function () {
    \App\Domain\Core\Models\CauHinh::updateOrCreate(
        ['khoa_cau_hinh' => 'vietqr_template'],
        ['gia_tri' => 'compact2', 'loai_gia_tri' => 'text', 'trang_thai' => 1]
    );
    \App\Domain\Sales\Services\VietQRService::clearBankConfigCache();

    $paidOrder = DonHang::create([
        'ma_don_hang' => 'DH-ZERO-004',
        'tong_tien' => 1500000,
        'tien_coc_yeu_cau' => 500000,
        'da_thu' => 1500000,
        'trang_thai' => 1,
        'trang_thai_thanh_toan' => 2,
        'khach_hang_ten' => 'Tran Thi C',
        'khach_hang_sdt' => '0909998887',
    ]);

    $qrRes = $this->getJson('/api/public/vietqr/don-hang/' . $paidOrder->ma_don_hang);
    $qrRes->assertStatus(200);
    $qrUrl = (string) $qrRes->json('qr_url');
    expect($qrUrl)->toContain('-compact.png?');
    expect($qrUrl)->not->toContain('compact2');
    expect($qrUrl)->not->toContain('amount=');

    $pendingOrder = DonHang::create([
        'ma_don_hang' => 'DH-NOISE-005',
        'tong_tien' => 2000000,
        'tien_coc_yeu_cau' => 500000,
        'da_thu' => 0,
        'trang_thai' => 0,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Pham Van D',
        'khach_hang_sdt' => '0908887776',
    ]);

    $webhookToken = config('services.sepay.webhook_token');
    $reconRes = $this->withHeaders([
        'Authorization' => 'Apikey ' . $webhookToken,
    ])->postJson('/api/webhooks/payment/reconciliation', [
        'amountIn' => 500000,
        'transactionContent' => 'MBVCB.99123.DH-FAKE-999 COCDH COC DH-NOISE-005 CHUYEN KHOAN',
        'referenceNumber' => 'TX_NOISE_005',
        'gateway' => 'Sacombank',
    ]);

    $reconRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'matched' => 'don_hang',
            'order_code' => 'DH-NOISE-005',
            'payment_status' => 1,
        ]);
});
