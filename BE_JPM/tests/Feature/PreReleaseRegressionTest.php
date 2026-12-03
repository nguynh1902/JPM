<?php

namespace Tests\Feature;

use App\Domain\Core\Models\CauHinh;
use App\Domain\Core\Services\CauHinhService;
use App\Domain\IAM\Models\User;
use App\Domain\MarineCatalog\Models\ThuongHieu;
use App\Domain\PIM\Models\NhomPhuTung;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\Sales\Models\ChiTietBaoGia;
use App\Domain\Sales\Models\ChiTietDonHang;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use App\Domain\Sales\Services\JapanPoExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use ZipArchive;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    $this->adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create([
        'email' => 'qa-admin@jpm.vn',
        'password' => Hash::make('Secret123!'),
        'status' => 1,
    ]);
    $this->admin->assignRole($this->adminRole);
});

it('creates admin quote with shipping fields and converts custom non-catalog item into order without NOT NULL crash', function () {
    $res = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/yeu-cau-bao-gia', [
        'khach_hang_ten' => 'Nguyen Van Test',
        'khach_hang_sdt' => '0909123456',
        'khach_hang_email' => 'khach@jpm.vn',
        'dia_chi_giao_hang' => '123 Ben Cang, TP.HCM',
        'ten_don_vi_van_chuyen' => 'ViettelPost',
        'ma_van_don' => 'VTP-998877',
        'tien_coc_yeu_cau' => 500000,
        'da_thu' => 500000,
        'trang_thai' => 2,
        'chi_tiet' => [
            [
                'ten_phu_tung' => 'Gioang dat hang rieng OEM',
                'ma_phu_tung' => 'CUSTOM-OEM-999',
                'so_luong' => 2,
                'don_gia' => 750000,
            ],
        ],
    ]);

    $res->assertStatus(201)->assertJsonPath('success', true);

    $quote = YeuCauBaoGia::firstOrFail();
    expect($quote->ten_don_vi_van_chuyen)->toBe('ViettelPost')
        ->and($quote->ma_van_don)->toBe('VTP-998877');

    $orderItem = ChiTietDonHang::firstOrFail();
    expect($orderItem->id_san_pham)->toBeNull()
        ->and($orderItem->loai_san_pham)->toBe('custom')
        ->and($orderItem->ma_phu_tung)->toBe('CUSTOM-OEM-999');
});

it('enforces 72-hour quote expiry on both customer accept and report_deposit actions', function () {
    $quote = YeuCauBaoGia::create([
        'ma_yeu_cau' => 'YCBG-EXP-001',
        'loai_yeu_cau' => 'quote',
        'khach_hang_ten' => 'Khach Qua Han',
        'khach_hang_sdt' => '0909000111',
        'tong_tien' => 1000000,
        'tien_coc_yeu_cau' => 300000,
        'trang_thai' => 1,
        'token' => Str::random(32),
    ]);

    ChiTietBaoGia::create([
        'yeu_cau_bao_gia_id' => $quote->id,
        'ten_phu_tung' => 'Canh bom nuoc',
        'ma_phu_tung' => 'IMP-01',
        'so_luong' => 1,
        'don_gia' => 1000000,
    ]);

    YeuCauBaoGia::whereKey($quote->id)->update(['updated_at' => now()->subHours(80)]);

    $acceptRes = $this->postJson("/api/public/yeu-cau-bao-gia/{$quote->token}/action", [
        'action' => 'accept',
    ]);
    $acceptRes->assertStatus(422)->assertJsonPath('is_expired', true);

    // Đặt lại trang_thai = 1 với updated_at quá 72h để kiểm tra tiếp report_deposit
    YeuCauBaoGia::whereKey($quote->id)->update([
        'trang_thai' => 1,
        'updated_at' => now()->subHours(80),
    ]);

    $depositRes = $this->postJson("/api/public/yeu-cau-bao-gia/{$quote->token}/action", [
        'action' => 'report_deposit',
    ]);
    $depositRes->assertStatus(422)->assertJsonPath('is_expired', true);
});

it('exports real brand name in Japan PO Excel workbook instead of Chua phan hang', function () {
    $brand = ThuongHieu::create([
        'name' => 'YAMAHA',
        'code' => 'YAMAHA',
        'status' => 1,
    ]);
    $group = NhomPhuTung::create([
        'ma_nhom' => 'LAM-MAT',
        'ten_nhom' => 'He thong lam mat',
        'trang_thai' => 1,
    ]);
    $part = PhuTung::create([
        'thuong_hieu_id' => $brand->id,
        'nhom_phu_tung_id' => $group->id,
        'ma_phu_tung' => '6E5-44352-01',
        'ten_phu_tung' => 'Canh bom nuoc Yamaha',
        'gia_ban' => 450000,
        'trang_thai' => 1,
    ]);

    $order = DonHang::create([
        'ma_don_hang' => 'DH-PO-TEST1',
        'khach_hang_ten' => 'Chu Tau A',
        'khach_hang_sdt' => '0909888777',
        'tong_tien' => 900000,
        'trang_thai' => 1,
        'trang_thai_thanh_toan' => 1,
    ]);

    ChiTietDonHang::create([
        'id_don_hang' => $order->id,
        'id_san_pham' => $part->id,
        'loai_san_pham' => 'phu_tung',
        'ma_phu_tung' => $part->ma_phu_tung,
        'ten_phu_tung' => $part->ten_phu_tung,
        'so_luong' => 2,
        'don_gia' => 450000,
        'thanh_tien' => 900000,
    ]);

    $orders = DonHang::with(['chiTiet.phuTung.thuongHieu', 'chiTiet.sanPham'])->whereKey($order->id)->get();
    $service = app(JapanPoExportService::class);
    $item = $orders->first()->chiTiet->first();

    $resolveMeta = new \ReflectionMethod($service, 'resolveItemMeta');
    $resolveMeta->setAccessible(true);
    $meta = $resolveMeta->invoke($service, $item, collect(), []);

    expect($meta['brand'])->toBe('YAMAHA')
        ->and($meta['part_no'])->toBe('6E5-44352-01')
        ->and($meta['part_name'])->toBe('Canh bom nuoc Yamaha');

    $tempDir = storage_path('app/temp');
    if (is_writable($tempDir) || is_writable(sys_get_temp_dir())) {
        $filePath = $service->buildWorkbook($orders);
        try {
            expect(file_exists($filePath))->toBeTrue();
            $zip = new ZipArchive();
            expect($zip->open($filePath))->toBe(true);
            $xml = '';
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_ends_with($name, '.xml')) {
                    $xml .= (string) $zip->getFromIndex($i);
                }
            }
            $zip->close();

            expect($xml)->toContain('YAMAHA')
                ->and($xml)->not->toContain('Chua phan hang');
        } finally {
            @unlink($filePath);
        }
    }
});

it('clears stored SMTP password when smtp_clear_password is sent without smtp_password key', function () {
    $service = app(CauHinhService::class);
    $service->updateBatch([
        'smtp_password' => 'abcd efgh ijkl mnop',
    ]);

    expect(CauHinh::where('khoa_cau_hinh', 'smtp_password')->value('gia_tri'))->not->toBeEmpty();

    $service->updateBatch([
        'smtp_clear_password' => '1',
    ]);

    expect(CauHinh::where('khoa_cau_hinh', 'smtp_password')->value('gia_tri'))->toBe('');
});

it('renders Quote and Invoice emails matching JPM web sheet layout without QR block', function () {
    \Illuminate\Support\Facades\Mail::fake();

    $quote = YeuCauBaoGia::create([
        'ma_yeu_cau' => 'YCBG-MAIL-001',
        'loai_yeu_cau' => 'quote',
        'khach_hang_ten' => 'Admin Manager',
        'khach_hang_sdt' => '0901234567',
        'khach_hang_email' => 'customer@jpm.vn',
        'dia_chi_giao_hang' => 'K266/50/1 Da Nang',
        'ghi_chu_khach_hang' => 'Hello Admin',
        'tong_tien' => 2081750,
        'tien_coc_yeu_cau' => 500000,
        'trang_thai' => 1,
        'token' => Str::random(32),
    ]);
    ChiTietBaoGia::create([
        'yeu_cau_bao_gia_id' => $quote->id,
        'ten_phu_tung' => 'FISHTRAX PORTABLE VOI BIEU TUONG DSPLY',
        'ma_phu_tung' => 'FT1P',
        'so_luong' => 1,
        'don_gia' => 2081750,
    ]);

    $order = DonHang::create([
        'ma_don_hang' => 'DH-261129-5B44',
        'khach_hang_ten' => 'Admin Manager',
        'khach_hang_sdt' => '0901234567',
        'khach_hang_email' => 'customer@jpm.vn',
        'dia_chi_text' => 'K266/50/1 Da Nang',
        'ten_don_vi_van_chuyen' => 'ViettelPost',
        'ma_van_don' => '056685677867',
        'ghi_chu_khach_hang' => 'Hello Admin',
        'tong_tien' => 2081750,
        'trang_thai' => 2,
        'trang_thai_thanh_toan' => 2,
        'da_thu' => 2081750,
    ]);
    ChiTietDonHang::create([
        'id_don_hang' => $order->id,
        'id_san_pham' => null,
        'loai_san_pham' => 'custom',
        'ten_phu_tung' => 'FISHTRAX PORTABLE VOI BIEU TUONG DSPLY',
        'ma_phu_tung' => 'FT1P',
        'so_luong' => 1,
        'don_gia' => 2081750,
        'thanh_tien' => 2081750,
    ]);

    $mailService = app(\App\Domain\Communication\Services\DocumentMailService::class);
    expect($mailService->sendQuoteEmail($quote))->toBeTrue();
    expect($mailService->sendInvoiceEmail($order, 'deposit_confirmed'))->toBeTrue();

    \Illuminate\Support\Facades\Mail::assertSent(\App\Domain\Communication\Mail\SalesDocumentMail::class, 2);

    $sent = \Illuminate\Support\Facades\Mail::sent(\App\Domain\Communication\Mail\SalesDocumentMail::class);
    $quoteHtml = $sent[0]->render();
    $invoiceHtml = $sent[1]->render();

    expect($quoteHtml)
        ->toContain('BẢNG BÁO GIÁ PHỤ TÙNG')
        ->toContain('YCBG-MAIL-001')
        ->toContain('TỔNG HỢP CHI PHÍ')
        ->toContain('GHI CHÚ:')
        ->toContain('ĐƠN VỊ BÁO GIÁ')
        ->toContain('data:image/png;base64,')
        ->not->toContain('vietqr')
        ->not->toContain('Thông tin chuyển khoản thanh toán');

    expect($invoiceHtml)
        ->toContain('HÓA ĐƠN BÁN HÀNG')
        ->toContain('DH-261129-5B44')
        ->toContain('056685677867')
        ->toContain('TỔNG HỢP CHI PHÍ')
        ->toContain('Tổng giá trị hóa đơn')
        ->toContain('ĐƠN VỊ BÁN HÀNG')
        ->toContain('data:image/png;base64,')
        ->not->toContain('vietqr')
        ->not->toContain('Thông tin chuyển khoản thanh toán');
});
