<?php

namespace Tests\Feature\Storefront;

use App\Domain\IAM\Models\KhachHang;
use App\Domain\IAM\Models\User;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    foreach ([
        'Xem Đơn hàng',
        'Xóa Đơn hàng',
        'Thêm Khách hàng',
        'Cập nhật Tồn kho',
        'Soạn thảo Tin tức & CMS',
    ] as $permName) {
        Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
    }

    $this->customerRole = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
    $this->staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
});

it('normalizes phone formats and case-insensitive codes on guest quick lookup while hiding mismatches', function () {
    DonHang::create([
        'ma_don_hang' => 'DH-ACTOR-01',
        'khach_hang_ten' => 'Guest One',
        'khach_hang_sdt' => '0901234567',
        'tong_tien' => 500000,
        'trang_thai' => 1,
    ]);

    YeuCauBaoGia::create([
        'ma_yeu_cau' => 'BG-ACTOR-01',
        'loai_yeu_cau' => 'quote',
        'khach_hang_ten' => 'Guest Two',
        'khach_hang_sdt' => '0912345678',
        'tong_tien' => 0,
        'trang_thai' => 0,
    ]);

    $this->postJson('/api/public/tra-cuu-nhanh', [
        'code' => ' dh-actor-01 ',
        'phone' => '0901 234-567',
    ])->assertStatus(200)->assertJsonPath('type', 'order')->assertJsonPath('data.ma_don_hang', 'DH-ACTOR-01');

    $this->postJson('/api/public/tra-cuu-nhanh', [
        'code' => 'bg-actor-01',
        'phone' => '+84 912 345 678',
    ])->assertStatus(200)->assertJsonPath('type', 'quote')->assertJsonPath('data.ma_yeu_cau', 'BG-ACTOR-01');

    $this->postJson('/api/public/tra-cuu-nhanh', [
        'code' => 'DH-ACTOR-01',
        'phone' => '0999999999',
    ])->assertStatus(404);
});

it('counts both owned and email-matched guest quotes and orders in customer profile stats', function () {
    $customer = User::factory()->create([
        'email' => 'buyer@jpm.vn',
        'phone' => '0908111222',
    ]);
    $customer->assignRole($this->customerRole);

    $kh = KhachHang::create([
        'id_tai_khoan' => $customer->id,
        'ho_ten' => 'Buyer User',
        'so_dien_thoai' => '0908111222',
    ]);

    $otherUser = User::factory()->create(['email' => 'other@jpm.vn']);
    $otherKh = KhachHang::create([
        'id_tai_khoan' => $otherUser->id,
        'ho_ten' => 'Other User',
        'so_dien_thoai' => '0908999000',
    ]);

    // Quote owned directly by user + guest quote with matching email
    YeuCauBaoGia::create([
        'user_id' => $customer->id,
        'ma_yeu_cau' => 'BG-OWN-1',
        'khach_hang_ten' => 'Buyer User',
        'khach_hang_sdt' => '0908111222',
        'khach_hang_email' => 'buyer@jpm.vn',
        'trang_thai' => 0,
    ]);
    YeuCauBaoGia::create([
        'user_id' => null,
        'ma_yeu_cau' => 'BG-GUEST-2',
        'khach_hang_ten' => 'Buyer Guest',
        'khach_hang_sdt' => '0908111222',
        'khach_hang_email' => 'BUYER@JPM.VN',
        'trang_thai' => 0,
    ]);
    YeuCauBaoGia::create([
        'user_id' => $otherUser->id,
        'ma_yeu_cau' => 'BG-OTHER-3',
        'khach_hang_ten' => 'Other User',
        'khach_hang_sdt' => '0908999000',
        'khach_hang_email' => 'other@jpm.vn',
        'trang_thai' => 0,
    ]);

    // Order linked to KhachHang + guest order with matching email
    DonHang::create([
        'id_khach_hang' => $kh->id,
        'ma_don_hang' => 'DH-OWN-1',
        'khach_hang_ten' => 'Buyer User',
        'khach_hang_sdt' => '0908111222',
        'khach_hang_email' => 'buyer@jpm.vn',
        'tong_tien' => 100000,
        'trang_thai' => 1,
    ]);
    DonHang::create([
        'id_khach_hang' => null,
        'ma_don_hang' => 'DH-GUEST-2',
        'khach_hang_ten' => 'Buyer Guest',
        'khach_hang_sdt' => '0908111222',
        'khach_hang_email' => 'buyer@jpm.vn',
        'tong_tien' => 200000,
        'trang_thai' => 1,
    ]);
    DonHang::create([
        'id_khach_hang' => $otherKh->id,
        'ma_don_hang' => 'DH-OTHER-3',
        'khach_hang_ten' => 'Other User',
        'khach_hang_sdt' => '0908999000',
        'khach_hang_email' => 'other@jpm.vn',
        'tong_tien' => 300000,
        'trang_thai' => 1,
    ]);

    $this->actingAs($customer)
        ->getJson('/api/client/profile/stats')
        ->assertStatus(200)
        ->assertJson([
            'quote_count' => 2,
            'order_count' => 2,
        ]);
});

it('enforces cross-actor boundaries, portal/client login separation, and custom staff write-to-read RBAC parity', function () {
    // 1. Guest blocked from client & admin routes
    $this->getJson('/api/client/profile')->assertStatus(401);
    $this->getJson('/api/admin/dashboard/stats')->assertStatus(401);

    // 2. Customer blocked from portal routes & portal login channel
    $customer = User::factory()->create([
        'email' => 'cust@jpm.vn',
        'password' => Hash::make('Secret@123'),
    ]);
    $customer->assignRole($this->customerRole);

    $this->actingAs($customer)->getJson('/api/admin/dashboard/stats')->assertStatus(403);
    $this->postJson('/api/login', [
        'login_id' => 'cust@jpm.vn',
        'password' => 'Secret@123',
        'login_channel' => 'portal',
    ])->assertStatus(403);

    // 3. Custom Staff role with only write permission can read portal dashboard/catalog without leaking unrelated mutations
    $warehouseRole = Role::firstOrCreate(['name' => 'Kho Write Only', 'guard_name' => 'web']);
    $warehouseRole->syncPermissions(['Cập nhật Tồn kho']);

    $warehouseUser = User::factory()->create([
        'email' => 'kho@jpm.vn',
        'password' => Hash::make('Secret@123'),
    ]);
    $warehouseUser->assignRole($warehouseRole);

    // Staff cannot login via client storefront login channel and must not leak portal hint
    $staffOnClientRes = $this->postJson('/api/login', [
        'login_id' => 'kho@jpm.vn',
        'password' => 'Secret@123',
        'login_channel' => 'client',
    ])->assertStatus(403);
    expect($staffOnClientRes->json('error_code'))->not->toBe('PORTAL_LOGIN_REQUIRED');
    expect((string) $staffOnClientRes->json('message'))->not->toContain('Cổng Quản Trị');

    $this->actingAs($warehouseUser)->getJson('/api/admin/dashboard/stats')->assertStatus(200);
    $this->actingAs($warehouseUser)->getJson('/api/admin/san-pham')->assertStatus(200);
    $this->actingAs($warehouseUser)->deleteJson('/api/admin/don-hang/1')->assertStatus(403);
});
