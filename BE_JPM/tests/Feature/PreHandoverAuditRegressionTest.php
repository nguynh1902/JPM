<?php

namespace Tests\Feature;

use App\Domain\CMS\Models\DanhMucSanPham;
use App\Domain\CMS\Models\SanPham;
use App\Domain\IAM\Models\User;
use App\Domain\MarineCatalog\Models\ThuongHieu;
use App\Domain\PIM\Models\NhomPhuTung;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    $perms = [
        'Xem Tin tức & CMS',
        'Xem Khách hàng',
        'Xem Đơn hàng',
        'Duyệt Đơn hàng',
        'Sửa Đơn hàng',
        'Sửa Sản phẩm',
        'Thêm Phụ tùng',
        'Sửa Phụ tùng',
    ];
    foreach ($perms as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }

    $this->adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $this->cmsRole = Role::firstOrCreate(['name' => 'cms_editor', 'guard_name' => 'web']);
    $this->cmsRole->syncPermissions(['Xem Tin tức & CMS']);
});

it('revokes other sessions without invalidating the caller current token', function () {
    $user = User::factory()->create([
        'email' => 'multi-device@jpm.vn',
        'password' => Hash::make('Secret123!'),
    ]);
    $user->assignRole($this->adminRole);

    $token1 = $user->createToken('Device 1')->plainTextToken;
    $token2 = $user->createToken('Device 2')->plainTextToken;

    // Revoke other sessions using Device 2
    $this->withHeader('Authorization', 'Bearer ' . $token2)
        ->postJson('/api/sessions/revoke-others')
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    // Caller token (Device 2) MUST remain valid
    $this->withHeader('Authorization', 'Bearer ' . $token2)
        ->getJson('/api/me')
        ->assertStatus(200);

    // Revoked token (Device 1) MUST be rejected
    app('auth')->forgetGuards();
    $this->withHeader('Authorization', 'Bearer ' . $token1)
        ->getJson('/api/me')
        ->assertStatus(401);
});

it('blocks overwriting already-enabled 2FA secret on /api/2fa/setup', function () {
    $user = User::factory()->create([
        'email' => '2fa-user@jpm.vn',
        'password' => Hash::make('Secret123!'),
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ]);
    $user->assignRole($this->adminRole);

    $this->actingAs($user)
        ->postJson('/api/2fa/setup')
        ->assertStatus(409);
});

it('enforces domain-scoped RBAC so CMS-only staff cannot access customer PII or orders', function () {
    $cmsUser = User::factory()->create();
    $cmsUser->assignRole($this->cmsRole);

    $this->actingAs($cmsUser)->getJson('/api/admin/tin-tuc')->assertStatus(200);
    $this->actingAs($cmsUser)->getJson('/api/admin/khach-hang')->assertStatus(403);
    $this->actingAs($cmsUser)->getJson('/api/admin/don-hang')->assertStatus(403);
});

it('blocks guest from accepting an unquoted (trang_thai = 0) quotation', function () {
    $quote = YeuCauBaoGia::create([
        'ma_yeu_cau' => 'YCBG-UNQUOTED-01',
        'token' => 'tok-unquoted-01',
        'khach_hang_ten' => 'Khach A',
        'khach_hang_sdt' => '0912345678',
        'tong_tien' => 0,
        'trang_thai' => 0,
    ]);

    $this->postJson('/api/public/yeu-cau-bao-gia/' . $quote->token . '/action', [
        'action' => 'accept',
    ])->assertStatus(422);
});

it('does not mark order deposited on micro-payment below deposit threshold and skips cancelled orders', function () {
    $token = config('services.sepay.webhook_token');

    $order = DonHang::create([
        'ma_don_hang' => 'DH-MICRO-01',
        'tong_tien' => 2000000,
        'tien_coc_yeu_cau' => 500000,
        'da_thu' => 0,
        'trang_thai' => 0,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Khach Micro',
        'khach_hang_sdt' => '0909111222',
    ]);

    $this->withHeader('Authorization', 'Apikey ' . $token)
        ->postJson('/api/webhooks/payment/reconciliation', [
            'amountIn' => 1000,
            'transactionContent' => 'COC DH-MICRO-01',
            'referenceNumber' => 'TX-MICRO-01',
        ])
        ->assertStatus(200);

    $order->refresh();
    expect((int) $order->da_thu)->toBe(1000);
    expect((int) $order->trang_thai_thanh_toan)->toBe(0);
    expect((int) $order->trang_thai)->toBe(0);

    // Cancelled order must not be reconciled
    $cancelled = DonHang::create([
        'ma_don_hang' => 'DH-CANCEL-01',
        'tong_tien' => 1000000,
        'tien_coc_yeu_cau' => 300000,
        'da_thu' => 0,
        'trang_thai' => 4,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Khach Huy',
        'khach_hang_sdt' => '0909333444',
    ]);

    $this->withHeader('Authorization', 'Apikey ' . $token)
        ->postJson('/api/webhooks/payment/reconciliation', [
            'amountIn' => 300000,
            'transactionContent' => 'COC DH-CANCEL-01',
            'referenceNumber' => 'TX-CANCEL-01',
        ])
        ->assertStatus(200)
        ->assertJson(['success' => false]);

    expect((int) $cancelled->fresh()->da_thu)->toBe(0);
});

it('blocks completing or resurrecting a cancelled order', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    $cancelled = DonHang::create([
        'ma_don_hang' => 'DH-DEAD-01',
        'tong_tien' => 500000,
        'trang_thai' => 4,
        'trang_thai_thanh_toan' => 0,
        'khach_hang_ten' => 'Khach Huy',
        'khach_hang_sdt' => '0909555666',
    ]);

    $this->actingAs($admin)
        ->postJson('/api/admin/don-hang/' . $cancelled->id . '/hoan-thanh')
        ->assertStatus(422);

    $this->actingAs($admin)
        ->putJson('/api/admin/don-hang/' . $cancelled->id, ['status' => 1])
        ->assertStatus(422);
});

it('preserves SanPham gallery when updating metadata without sending thu_vien_anh_kept', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    $cat = DanhMucSanPham::create([
        'ten_danh_muc' => 'Vật tư biển',
        'slug' => 'vat-tu-bien',
        'trang_thai' => 1,
    ]);

    $sp = SanPham::create([
        'danh_muc_san_pham_id' => $cat->id,
        'ma_san_pham' => 'SP-GAL-01',
        'ten_san_pham' => 'Dầu máy thủy 4T',
        'slug' => 'dau-may-thuy-4t',
        'gia_ban' => 250000,
        'thu_vien_anh' => ['/uploads/san-pham/pic1.webp', '/uploads/san-pham/pic2.webp'],
        'trang_thai' => 1,
    ]);

    $this->actingAs($admin)
        ->putJson('/api/admin/san-pham/' . $sp->id, [
            'danh_muc_san_pham_id' => $cat->id,
            'ma_san_pham' => 'SP-GAL-01',
            'ten_san_pham' => 'Dầu máy thủy 4T Updated',
            'slug' => 'dau-may-thuy-4t',
            'gia_ban' => 260000,
            'trang_thai' => 1,
        ])
        ->assertStatus(200);

    $sp->refresh();
    expect($sp->thu_vien_anh)->toBe(['/uploads/san-pham/pic1.webp', '/uploads/san-pham/pic2.webp']);
});

it('creates PhuTung with null gia_ban (Gia lien he) without NOT NULL database crash', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    $brand = ThuongHieu::create([
        'code' => 'YMH',
        'name' => 'Yamaha Marine',
        'status' => 1,
    ]);

    $group = NhomPhuTung::create([
        'ma_nhom' => 'NPT-01',
        'ten_nhom' => 'Bơm nước',
        'trang_thai' => 1,
    ]);

    $this->actingAs($admin)
        ->postJson('/api/admin/phu-tung', [
            'thuong_hieu_id' => $brand->id,
            'nhom_phu_tung_id' => $group->id,
            'ma_phu_tung' => '6E5-44352-01',
            'ten_phu_tung' => 'Cánh bơm nước Yamaha',
            'gia_ban' => null,
            'is_gia_lien_he' => true,
            'trang_thai' => 1,
        ])
        ->assertSuccessful();

    $part = PhuTung::where('ma_phu_tung', '6E5-44352-01')->first();
    expect($part)->not->toBeNull();
    expect((float) $part->gia_ban)->toBe(0.0);
});

it('validates public contact form phone and rejects malformed array query params gracefully', function () {
    $this->postJson('/api/public/lien-he', [
        'ho_ten' => 'Test User',
        'email' => 'test@example.com',
        'so_dien_thoai' => 'abc-not-a-phone',
        'noi_dung' => 'Cần tư vấn phụ tùng',
    ])->assertStatus(422);

    // Array query param must not trigger 500 Array to string conversion
    $this->getJson('/api/public/dong-co-model?thuong_hieu_id[]=1')
        ->assertStatus(200);
});

it('persists and updates chiTiet ref_number, qty, x, and y on SoDoPhuTung', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    $brand = ThuongHieu::create(['code' => 'MER', 'name' => 'Mercury Marine', 'status' => 1]);
    $loai = \App\Domain\MarineCatalog\Models\LoaiDongCo::create([
        'ma_loai_dong_co' => 'LDC-OB',
        'ten_loai_dong_co' => 'Outboard',
        'trang_thai' => 1,
    ]);
    $model = \App\Domain\MarineCatalog\Models\DongCoModel::create([
        'thuong_hieu_id' => $brand->id,
        'loai_dong_co_id' => $loai->id,
        'ma_model' => 'MERC-300-V8',
        'ten_model' => '300HP V8',
        'trang_thai' => 1,
    ]);
    $group = NhomPhuTung::create(['ma_nhom' => 'NPT-COWL', 'ten_nhom' => 'Accent Panel', 'trang_thai' => 1]);
    $part = PhuTung::create([
        'thuong_hieu_id' => $brand->id,
        'nhom_phu_tung_id' => $group->id,
        'ma_phu_tung' => '8M0142205',
        'ten_phu_tung' => 'ACCENT COWL ASSEMBLY',
        'gia_ban' => 0,
        'trang_thai' => 1,
    ]);

    $createRes = $this->actingAs($admin)->postJson('/api/admin/so-do', [
        'ten_so_do' => 'Accent Panel - MERC-300-V8',
        'may_thuy_model_id' => $model->id,
        'nhom_phu_tung_id' => $group->id,
        'trang_thai' => 1,
        'chiTiet' => [
            ['phu_tung_id' => $part->id, 'ref_number' => '1', 'qty' => 2, 'x' => 25.5, 'y' => 40.25],
        ],
    ])->assertStatus(200);

    $diagramId = $createRes->json('data.id');

    $this->assertDatabaseHas('chi_tiet_so_dos', [
        'so_do_phu_tung_id' => $diagramId,
        'phu_tung_id' => $part->id,
        'ref_number' => '1',
        'qty' => 2,
    ]);

    $this->actingAs($admin)->putJson("/api/admin/so-do/{$diagramId}", [
        'ten_so_do' => 'Accent Panel - MERC-300-V8',
        'may_thuy_model_id' => $model->id,
        'nhom_phu_tung_id' => $group->id,
        'trang_thai' => 1,
        'is_update_chi_tiet' => 1,
        'chiTiet' => [
            ['phu_tung_id' => $part->id, 'ref_number' => '5A', 'qty' => 1, 'x' => 30, 'y' => 60],
        ],
    ])->assertStatus(200);

    $this->assertDatabaseHas('chi_tiet_so_dos', [
        'so_do_phu_tung_id' => $diagramId,
        'phu_tung_id' => $part->id,
        'ref_number' => '5A',
    ]);
});
