<?php

namespace Tests\Feature\Storefront;

use App\Domain\CMS\Models\DanhMucSanPham;
use App\Domain\CMS\Models\SanPham;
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

it('matches part and product codes regardless of dashes, spaces, dots, underscores, or slashes', function () {
    $dashedPart = PhuTung::create([
        'thuong_hieu_id' => $this->mercury->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ma_phu_tung' => '010-02550-01',
        'ten_phu_tung' => 'Oil Seal Kit',
        'gia_ban' => 350000,
        'is_gia_lien_he' => false,
        'trang_thai' => 1,
    ]);

    $spacedPart = PhuTung::create([
        'thuong_hieu_id' => $this->mercury->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ma_phu_tung' => '6CE W0078 00',
        'ten_phu_tung' => 'Water Pump Repair Kit',
        'gia_ban' => 980000,
        'is_gia_lien_he' => false,
        'trang_thai' => 1,
    ]);

    $cat = DanhMucSanPham::create([
        'ma_danh_muc' => 'SP-CAT',
        'ten_danh_muc' => 'Phụ kiện bảo dưỡng',
        'slug' => 'phu-kien-bao-duong',
        'trang_thai' => 1,
    ]);

    SanPham::create([
        'danh_muc_san_pham_id' => $cat->id,
        'ma_san_pham' => '010 02550 01',
        'ten_san_pham' => 'Phớt trục chân vịt',
        'slug' => 'phot-truc-chan-vit',
        'gia_ban' => 350000,
        'trang_thai' => 1,
    ]);

    // 1. Storefront /san-pham: DB has spaces "010 02550 01", search uses dashes "010-02550-01" or compact "0100255001"
    $this->getJson('/api/public/san-pham?keyword=' . urlencode('010-02550-01'))
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.ma_san_pham', '010 02550 01');

    $this->getJson('/api/public/san-pham?keyword=0100255001')
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.ma_san_pham', '010 02550 01');

    // 2. /tra-cuu: DB has dashes "010-02550-01" searched with spaces, or DB has spaces searched with dashes
    $this->getJson('/api/public/tra-cuu?keyword=' . urlencode('010 02550 01'))
        ->assertOk()
        ->assertJsonPath('data.data.0.id', $dashedPart->id);

    $this->getJson('/api/public/tra-cuu?keyword=' . urlencode('6CE-W0078-00'))
        ->assertOk()
        ->assertJsonPath('data.data.0.id', $spacedPart->id);

    // 3. /quick-search finds exact and list matches for both dashed and spaced formats
    $this->getJson('/api/public/quick-search?q=' . urlencode('010-02550-01'))
        ->assertOk()
        ->assertJsonPath('data.exact_match.code', '010-02550-01')
        ->assertJsonPath('data.san_phams.0.code', '010 02550 01');

    $this->getJson('/api/public/quick-search?q=' . urlencode('6CE-W0078-00'))
        ->assertOk()
        ->assertJsonPath('data.exact_match.code', '6CE W0078 00');
});

it('serves fresh diagram image immediately with no-cache browser headers after catalog cache invalidation', function () {
    $this->diagram->update(['hinh_anh' => 'uploads/so_dos/old.webp']);

    $firstRes = $this->getJson('/api/public/so-do-model/' . $this->model300->ma_model . '?_cv=1001');
    $firstRes->assertOk()
        ->assertJsonPath('data.diagrams.0.hinh_anh', 'uploads/so_dos/old.webp');
    expect($firstRes->headers->get('Cache-Control'))->toContain('no-cache');
    expect($firstRes->headers->get('Cache-Control'))->toContain('no-store');

    // _cv khác nhau trên cùng version vẫn HIT server cache (chống cache-key explosion)
    $cachedRes = $this->getJson('/api/public/so-do-model/' . $this->model300->ma_model . '?_cv=1002');
    $cachedRes->assertOk()
        ->assertHeader('X-Cache', 'HIT');

    // Mô phỏng cập nhật ảnh mới & bump catalog cache version
    $this->diagram->update(['hinh_anh' => 'uploads/so_dos/new.webp']);
    app(\App\Domain\MarineCatalog\Services\CatalogCacheService::class)->clearAllCatalogCache();

    $secondRes = $this->getJson('/api/public/so-do-model/' . $this->model300->ma_model . '?_cv=1003');
    $secondRes->assertOk()
        ->assertHeader('X-Cache', 'MISS')
        ->assertJsonPath('data.diagrams.0.hinh_anh', 'uploads/so_dos/new.webp');
});

it('supports single-year models and start-to-end year range models across public lookup endpoints', function () {
    // Model 2010 - 2015 (range)
    $rangeModel = DongCoModel::create([
        'thuong_hieu_id' => $this->mercury->id,
        'loai_dong_co_id' => $this->outboard->id,
        'ma_model' => 'MERC-RANGE-10-15',
        'ten_model' => 'Mercury 150HP (2010-2015)',
        'nam_bat_dau' => 2010,
        'nam_ket_thuc' => 2015,
        'ma_luc' => 150,
        'loai_nhip' => '4 Thì',
        'trang_thai' => 1,
    ]);

    $rangeDiagram = SoDoPhuTung::create([
        'may_thuy_model_id' => $rangeModel->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ten_so_do' => 'Fuel Pump Assembly',
        'thu_tu' => 2,
        'trang_thai' => 1,
    ]);

    $rangePart = PhuTung::create([
        'thuong_hieu_id' => $this->mercury->id,
        'nhom_phu_tung_id' => $this->groupAccent->id,
        'ma_phu_tung' => '8M0999001',
        'ten_phu_tung' => 'Fuel Filter 150HP',
        'gia_ban' => 250000,
        'is_gia_lien_he' => false,
        'trang_thai' => 1,
    ]);

    ChiTietSoDo::create([
        'so_do_phu_tung_id' => $rangeDiagram->id,
        'phu_tung_id' => $rangePart->id,
        'ref_number' => '1',
        'qty' => 1,
    ]);

    // Model 2022 (single year: nam_ket_thuc = null -> chi khop 2022, khong khop 2023)
    $yearsRes = $this->getJson('/api/public/nam-san-xuat?thuong_hieu_id=' . $this->mercury->id);
    $yearsRes->assertOk();
    $yearsList = $yearsRes->json('data');
    expect($yearsList)->toContain(2022, 2015, 2013, 2010);
    expect($yearsList)->not->toContain(2023);

    // Chon nam 2013 nam trong khoang 2010 - 2015 -> tim thay dung rangeModel, khong dinh model300 (2022)
    $this->getJson('/api/public/dong-co-model?thuong_hieu_id=' . $this->mercury->id . '&nam_sx=2013')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $rangeModel->id);

    $this->getJson('/api/public/tra-cuu-so-do?nam_sx=2013')
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.id', $rangeDiagram->id);

    $this->getJson('/api/public/tra-cuu?nam_sx=2013')
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.data.0.ma_phu_tung', '8M0999001');

    // Nam 2023 -> khong khop model nao (vi model300 chi la 2022 don le, khong keo dai toi hien tai)
    $this->getJson('/api/public/dong-co-model?thuong_hieu_id=' . $this->mercury->id . '&nam_sx=2023')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // Quick search & Thuong hieu detail hien thi "2010 - 2015"
    $this->getJson('/api/public/quick-search?q=MERC-RANGE-10-15')
        ->assertOk()
        ->assertJsonPath('data.exact_match.year', '2010 - 2015');
});

it('finds commercial store SanPham items when searching by code or name on /api/public/tra-cuu', function () {
    $cat = DanhMucSanPham::create([
        'ten_danh_muc' => 'Bảo dưỡng Quicksilver',
        'slug' => 'bao-duong-quicksilver',
        'trang_thai' => 1,
    ]);

    SanPham::create([
        'danh_muc_san_pham_id' => $cat->id,
        'ma_san_pham' => '8M0182225',
        'ten_san_pham' => 'QUICKSILVER 25W-40 V6 OIL CHANGE KIT',
        'slug' => 'quicksilver-25w-40-v6-oil-change-kit-8m0182225',
        'gia_ban' => 1850000,
        'trang_thai' => 1,
    ]);

    $this->getJson('/api/public/tra-cuu?keyword=8M0182225')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'san_phams')
        ->assertJsonPath('san_phams_total', 1)
        ->assertJsonPath('san_phams.0.ma_san_pham', '8M0182225');

    // Khớp cả khi gõ kèm dấu gạch ngang
    $this->getJson('/api/public/tra-cuu?keyword=' . urlencode('8M-0182225'))
        ->assertOk()
        ->assertJsonCount(1, 'san_phams')
        ->assertJsonPath('san_phams.0.ma_san_pham', '8M0182225');
});
