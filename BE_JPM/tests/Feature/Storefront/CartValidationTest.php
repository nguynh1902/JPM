<?php

namespace Tests\Feature\Storefront;

use App\Domain\CMS\Models\DanhMucSanPham;
use App\Domain\CMS\Models\SanPham;
use App\Domain\IAM\Models\User;
use App\Domain\MarineCatalog\Models\ThuongHieu;
use App\Domain\PIM\Models\NhomPhuTung;
use App\Domain\PIM\Models\PhuTung;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('prunes deleted or non-existent catalog items on getCart and updateCart while keeping valid ones', function () {
    $cat = DanhMucSanPham::create([
        'ma_danh_muc' => 'DM-NAV',
        'ten_danh_muc' => 'Navigation',
        'slug' => 'navigation',
        'trang_thai' => 1,
    ]);

    $validProduct = SanPham::create([
        'danh_muc_san_pham_id' => $cat->id,
        'ma_san_pham' => 'VALID-SP-01',
        'ten_san_pham' => 'GPS Valid Product',
        'slug' => 'gps-valid-product',
        'gia_ban' => 1500000,
        'trang_thai' => 1,
    ]);

    $brand = ThuongHieu::create(['code' => 'MER', 'name' => 'Mercury Marine', 'status' => 1]);
    $group = NhomPhuTung::create(['ma_nhom' => 'NPT-COWL', 'ten_nhom' => 'Cowl', 'trang_thai' => 1]);

    $validPart = PhuTung::create([
        'thuong_hieu_id' => $brand->id,
        'nhom_phu_tung_id' => $group->id,
        'ma_phu_tung' => 'VALID-PT-01',
        'ten_phu_tung' => 'Valid Part',
        'gia_ban' => 500000,
        'trang_thai' => 1,
    ]);

    $deletedPart = PhuTung::create([
        'thuong_hieu_id' => $brand->id,
        'nhom_phu_tung_id' => $group->id,
        'ma_phu_tung' => '8M0142205',
        'ten_phu_tung' => 'Deleted Part',
        'gia_ban' => 0,
        'trang_thai' => 1,
    ]);
    $deletedPartId = $deletedPart->id;
    $deletedPart->delete();

    $user = User::factory()->create([
        'cart_data' => json_encode([
            [
                'id' => 9999,
                'ma_phu_tung' => 'FT1P',
                'ten_phu_tung' => 'Orphaned Product',
                'loai_san_pham' => 'san_pham',
                'quantity' => 1,
            ],
            [
                'id' => $deletedPartId,
                'ma_phu_tung' => '8M0142205',
                'ten_phu_tung' => 'Deleted Part',
                'loai_san_pham' => 'phu_tung',
                'quantity' => 1,
            ],
            [
                'id' => $validProduct->id,
                'ma_phu_tung' => 'VALID-SP-01',
                'ten_phu_tung' => 'GPS Valid Product',
                'loai_san_pham' => 'san_pham',
                'quantity' => 2,
            ],
        ]),
    ]);

    $res = $this->actingAs($user)->getJson('/api/client/profile/cart')->assertStatus(200);
    $res->assertJsonCount(1, 'cart_data');
    $res->assertJsonPath('cart_data.0.ma_phu_tung', 'VALID-SP-01');

    $user->refresh();
    $savedAfterGet = json_decode((string) $user->cart_data, true);
    expect($savedAfterGet)->toHaveCount(1);

    $postRes = $this->actingAs($user)->postJson('/api/client/profile/cart', [
        'cart_data' => [
            [
                'id' => $deletedPartId,
                'ma_phu_tung' => '8M0142205',
                'ten_phu_tung' => 'Deleted Part',
                'loai_san_pham' => 'phu_tung',
                'quantity' => 1,
            ],
            [
                'id' => $validPart->id,
                'ma_phu_tung' => 'VALID-PT-01',
                'ten_phu_tung' => 'Valid Part',
                'loai_san_pham' => 'phu_tung',
                'quantity' => 3,
            ],
        ],
    ])->assertStatus(200);

    $postRes->assertJsonCount(1, 'cart_data');
    $postRes->assertJsonPath('cart_data.0.ma_phu_tung', 'VALID-PT-01');
});

it('prunes non-existent items via public cart validation endpoint', function () {
    $brand = ThuongHieu::create(['code' => 'MER', 'name' => 'Mercury Marine', 'status' => 1]);
    $group = NhomPhuTung::create(['ma_nhom' => 'NPT-GEN', 'ten_nhom' => 'General', 'trang_thai' => 1]);
    $part = PhuTung::create([
        'thuong_hieu_id' => $brand->id,
        'nhom_phu_tung_id' => $group->id,
        'ma_phu_tung' => 'KEEP-PART',
        'ten_phu_tung' => 'Keep Part',
        'gia_ban' => 200000,
        'trang_thai' => 1,
    ]);

    $res = $this->postJson('/api/public/cart/validate', [
        'cart_data' => [
            ['id' => 3, 'ma_phu_tung' => 'FT1P', 'ten_phu_tung' => 'Gone', 'loai_san_pham' => 'san_pham', 'quantity' => 1],
            ['id' => $part->id, 'ma_phu_tung' => 'KEEP-PART', 'ten_phu_tung' => 'Keep Part', 'loai_san_pham' => 'phu_tung', 'quantity' => 2],
        ],
    ])->assertStatus(200);

    $res->assertJsonCount(1, 'cart_data');
    $res->assertJsonPath('cart_data.0.ma_phu_tung', 'KEEP-PART');
});
