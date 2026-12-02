<?php

namespace Tests\Feature\Storefront;

use App\Domain\MarineCatalog\Models\DongCoModel;
use App\Domain\MarineCatalog\Models\LoaiDongCo;
use App\Domain\MarineCatalog\Models\ThuongHieu;
use App\Domain\PIM\Models\ChiTietSoDo;
use App\Domain\PIM\Models\NhomPhuTung;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\PIM\Models\SoDoPhuTung;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->mercury = ThuongHieu::create([
        'code' => 'MER',
        'name' => 'Mercury',
        'status' => 1,
    ]);

    $this->outboard = LoaiDongCo::create([
        'ma_loai_dong_co' => 'OUT',
        'ten_loai_dong_co' => 'Outboard',
        'trang_thai' => 1,
    ]);

    $this->model300 = DongCoModel::create([
        'thuong_hieu_id' => $this->mercury->id,
        'loai_dong_co_id' => $this->outboard->id,
        'ma_model' => '300HP-V8-2B529482',
        'ten_model' => '300HP V8 2B529482 & Up',
        'nam_san_xuat' => 2022,
        'ma_luc' => 300,
        'loai_nhip' => '4 Thì',
        'trang_thai' => 1,
    ]);

    $this->groupAccent = NhomPhuTung::create([
        'ma_nhom' => 'ACCENT',
        'ten_nhom' => 'Accent Panel',
        'trang_thai' => 1,
    ]);

    $this->part = PhuTung::create([
        'thuong_hieu_id' => $this->mercury->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ma_phu_tung' => '8M0043703',
        'ten_phu_tung' => 'Screws M5x16 Accent Panel',
        'gia_ban' => 125000,
        'is_gia_lien_he' => false,
        'trang_thai' => 1,
    ]);

    $this->diagram = SoDoPhuTung::create([
        'may_thuy_model_id' => $this->model300->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ten_so_do' => '300HP V8 - Accent Panel',
        'thu_tu' => 1,
        'trang_thai' => 1,
    ]);

    ChiTietSoDo::create([
        'so_do_phu_tung_id' => $this->diagram->id,
        'phu_tung_id' => $this->part->id,
        'ref_number' => '1',
        'qty' => 2,
    ]);
});

it('finds both parts and diagrams when searching model names with extra tokens like R', function () {
    $diagRes = $this->getJson('/api/public/tra-cuu-so-do?keyword=' . urlencode('300HP R V8 2B529482 & Up'));
    $diagRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.id', $this->diagram->id);

    $partRes = $this->getJson('/api/public/tra-cuu?keyword=' . urlencode('300HP R V8 2B529482 & Up'));
    $partRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.ma_phu_tung', '8M0043703')
        ->assertJsonPath('facets.keyword_intent', 'model')
        ->assertJsonPath('facets.dong_co_model_ids.0', $this->model300->id)
        ->assertJsonPath('facets.thuong_hieu_ids.0', $this->mercury->id);
});

it('returns part cards data and synced engine/group facets when searching a part code', function () {
    $res = $this->getJson('/api/public/tra-cuu?keyword=8M0043703');
    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.ma_phu_tung', '8M0043703')
        ->assertJsonPath('facets.keyword_intent', 'part')
        ->assertJsonPath('facets.thuong_hieu_ids.0', $this->mercury->id)
        ->assertJsonPath('facets.loai_dong_co_ids.0', $this->outboard->id)
        ->assertJsonPath('facets.nam_sxs.0', 2022)
        ->assertJsonPath('facets.dong_co_model_ids.0', $this->model300->id)
        ->assertJsonPath('facets.nhom_phu_tung.0.id', $this->groupAccent->id);
});

it('finds model even with multi-character extra modifier token via relaxed fallback', function () {
    $diagRes = $this->getJson('/api/public/tra-cuu-so-do?keyword=' . urlencode('300HP Verado V8 2B529482'));
    $diagRes->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.id', $this->diagram->id);
});
