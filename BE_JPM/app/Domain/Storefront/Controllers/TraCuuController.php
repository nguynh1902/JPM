<?php

namespace App\Domain\Storefront\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Domain\MarineCatalog\Models\ThuongHieu;
use App\Domain\PIM\Models\NhomPhuTung;
use App\Domain\MarineCatalog\Models\DongCoModel;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\PIM\Models\SoDoPhuTung;
use App\Domain\CMS\Models\Faq;
use App\Domain\CMS\Models\LienHe;
use App\Domain\Core\Support\CodeSearchHelper;
use App\Domain\MarineCatalog\Services\CatalogCacheService;

class TraCuuController extends Controller
{
    private const SEARCH_SYNONYMS = [
        'canh quat' => 'propeller', 'cánh quạt' => 'propeller',
        'chan vit' => 'propeller', 'chân vịt' => 'propeller',
        'bugi' => 'spark plug', 'loc dau' => 'oil filter', 'lọc dầu' => 'oil filter',
        'bom nhien lieu' => 'fuel pump', 'bơm nhiên liệu' => 'fuel pump',
        'may phat' => 'alternator', 'máy phát' => 'alternator',
        'nap may' => 'cowling', 'nắp máy' => 'cowling',
        'vo may' => 'cowling', 'vỏ máy' => 'cowling',
        'ron' => 'gasket', 'gioang' => 'gasket', 'gioăng' => 'gasket',
        'bu long' => 'bolt', 'bù lông' => 'bolt',
        'oc vit' => 'screw', 'ốc vít' => 'screw',
        'vong bi' => 'bearing', 'vòng bi' => 'bearing',
        'bac dan' => 'bearing', 'bạc đạn' => 'bearing',
        'puly' => 'pulley', 'day curoa' => 'belt', 'dây curoa' => 'belt',
    ];

    private function translateKeyword(?string $keyword): ?string
    {
        if ($keyword === null) {
            return null;
        }
        $lowerKw = mb_strtolower(trim($keyword));
        return self::SEARCH_SYNONYMS[$lowerKw] ?? null;
    }

    /**
     * Tách từ khóa thành các token có nghĩa (>= 2 ký tự) để tìm gần đúng model/phụ tùng.
     */
    private function extractSearchTokens(string $kw): array
    {
        $parts = preg_split('/[\s\-_.,\/&+()]+/u', trim($kw), -1, PREG_SPLIT_NO_EMPTY);
        $tokens = [];
        $seen = [];
        foreach ($parts ?: [] as $part) {
            $t = trim($part);
            if (mb_strlen($t) < 2) {
                continue;
            }
            $lower = mb_strtolower($t);
            if (!isset($seen[$lower])) {
                $seen[$lower] = true;
                $tokens[] = $t;
            }
            if (count($tokens) >= 8) {
                break;
            }
        }
        return $tokens;
    }

    private function applyDiagramTokenFilter($q, string $token, ?string $translated = null): void
    {
        $q->where(function ($selfQ) use ($token) {
            CodeSearchHelper::orWhereCodeLike($selfQ, 'ten_so_do', $token);
        })->orWhereHas('model', function ($mQ) use ($token) {
            $mQ->where(function ($sub) use ($token) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_model', $token);
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_model', $token);
            });
        })->orWhereHas('model.thuongHieu', function ($bQ) use ($token) {
            $bQ->where('name', 'like', "%{$token}%")
               ->orWhere('code', 'like', "%{$token}%");
        })->orWhereHas('nhomPhuTung', function ($nQ) use ($token, $translated) {
            $nQ->where('ten_nhom', 'like', "%{$token}%")
               ->orWhere('ma_nhom', 'like', "%{$token}%");
            if ($translated) {
                $nQ->orWhere('ten_nhom', 'like', "%{$translated}%");
            }
        })->orWhereHas('chiTiets.phuTung', function ($pQ) use ($token, $translated) {
            $pQ->where(function ($sub) use ($token, $translated) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_phu_tung', $token);
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_phu_tung', $token);
                if ($translated) {
                    $sub->orWhere('ten_phu_tung', 'like', "%{$translated}%");
                }
            });
        });

        if ($translated) {
            $q->orWhere('ten_so_do', 'like', "%{$translated}%");
        }
    }

    private function applyPartTokenFilter($q, string $token, ?string $translated = null): void
    {
        $q->where(function ($selfQ) use ($token) {
            CodeSearchHelper::orWhereCodeLike($selfQ, 'ma_phu_tung', $token);
            CodeSearchHelper::orWhereCodeLike($selfQ, 'ten_phu_tung', $token);
            $selfQ->orWhere('mo_ta', 'like', "%{$token}%")
                  ->orWhere('thong_so_ky_thuat', 'like', "%{$token}%");
        })->orWhereHas('thuongHieu', function ($b) use ($token) {
            $b->where('name', 'like', "%{$token}%")
              ->orWhere('code', 'like', "%{$token}%");
        })->orWhereHas('nhomPhuTung', function ($n) use ($token, $translated) {
            $n->where('ten_nhom', 'like', "%{$token}%")
              ->orWhere('ma_nhom', 'like', "%{$token}%");
            if ($translated) {
                $n->orWhere('ten_nhom', 'like', "%{$translated}%");
            }
        })->orWhereHas('dongCoModels', function ($m) use ($token) {
            $m->where(function ($sub) use ($token) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_model', $token);
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_model', $token);
            });
        })->orWhereHas('soDoPhuTungs.model', function ($m) use ($token) {
            $m->where(function ($sub) use ($token) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_model', $token);
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_model', $token);
            });
        })->orWhereHas('soDoPhuTungs', function ($sd) use ($token, $translated) {
            $sd->where('ten_so_do', 'like', "%{$token}%");
            if ($translated) {
                $sd->orWhere('ten_so_do', 'like', "%{$translated}%");
            }
        })->orWhereHas('maThayThes.phuTungMoi', function ($sub) use ($token) {
            $sub->where(function ($inner) use ($token) {
                CodeSearchHelper::orWhereCodeLike($inner, 'ma_phu_tung', $token);
                CodeSearchHelper::orWhereCodeLike($inner, 'ten_phu_tung', $token);
            });
        })->orWhereHas('thayTheChos.phuTungCu', function ($sub) use ($token) {
            $sub->where(function ($inner) use ($token) {
                CodeSearchHelper::orWhereCodeLike($inner, 'ma_phu_tung', $token);
                CodeSearchHelper::orWhereCodeLike($inner, 'ten_phu_tung', $token);
            });
        });

        if ($translated) {
            $q->orWhere('ten_phu_tung', 'like', "%{$translated}%")
              ->orWhere('mo_ta', 'like', "%{$translated}%")
              ->orWhere('thong_so_ky_thuat', 'like', "%{$translated}%");
        }
    }

    private function applyProductTokenFilter($q, string $token, ?string $translated = null): void
    {
        $q->where(function ($selfQ) use ($token) {
            CodeSearchHelper::orWhereCodeLike($selfQ, 'ma_san_pham', $token);
            CodeSearchHelper::orWhereCodeLike($selfQ, 'ten_san_pham', $token);
            $selfQ->orWhere('mo_ta_chi_tiet', 'like', "%{$token}%")
                  ->orWhere('thong_so_ky_thuat', 'like', "%{$token}%");
        })->orWhereHas('danhMuc', function ($c) use ($token, $translated) {
            $c->where('ten_danh_muc', 'like', "%{$token}%");
            if ($translated) {
                $c->orWhere('ten_danh_muc', 'like', "%{$translated}%");
            }
        });

        if ($translated) {
            $q->orWhere('ten_san_pham', 'like', "%{$translated}%")
              ->orWhere('mo_ta_chi_tiet', 'like', "%{$translated}%")
              ->orWhere('thong_so_ky_thuat', 'like', "%{$translated}%");
        }
    }

    /**
     * Áp dụng lọc từ khóa: khớp nguyên cụm HOẶC khớp đồng thời các token có nghĩa.
     */
    private function applyStrictKeywordCondition($query, string $kw, callable $tokenApplier): void
    {
        $translated = $this->translateKeyword($kw);
        $tokens = $this->extractSearchTokens($kw);

        $query->where(function ($subQ) use ($kw, $translated, $tokens, $tokenApplier) {
            $tokenApplier($subQ, $kw, $translated);

            if (count($tokens) >= 2) {
                $subQ->orWhere(function ($allTokensQ) use ($tokens, $tokenApplier) {
                    foreach ($tokens as $tok) {
                        $tokTranslated = $this->translateKeyword($tok);
                        $allTokensQ->where(function ($singleQ) use ($tok, $tokTranslated, $tokenApplier) {
                            $tokenApplier($singleQ, $tok, $tokTranslated);
                        });
                    }
                });
            }
        });
    }

    /**
     * Fallback khi từ khóa dài (>= 3 token) có 1 từ thừa/lệch nhẹ mà query strict ra 0 kết quả.
     */
    private function findRelaxedMatchedIds($baseQuery, string $kw, callable $tokenApplier, callable $textExtractor): array
    {
        $tokens = $this->extractSearchTokens($kw);
        if (count($tokens) < 3) {
            return [];
        }

        // Sắp xếp token dài nhất trước để lấy tập ứng viên nhỏ mà chính xác (VD: 2B529482, 300HP)
        $sortedTokens = $tokens;
        usort($sortedTokens, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $anchorTokens = array_slice($sortedTokens, 0, 2);

        $candidateQuery = clone $baseQuery;
        $candidateQuery->where(function ($q) use ($anchorTokens, $tokenApplier) {
            foreach ($anchorTokens as $tok) {
                $tokTranslated = $this->translateKeyword($tok);
                $q->orWhere(function ($sq) use ($tok, $tokTranslated, $tokenApplier) {
                    $tokenApplier($sq, $tok, $tokTranslated);
                });
            }
        });

        $candidates = $candidateQuery->limit(250)->get();
        $minRequired = max(2, (int) ceil(count($tokens) * 0.6));
        $matchedIds = [];

        foreach ($candidates as $item) {
            $haystack = mb_strtolower($textExtractor($item));
            $cleanHaystack = mb_strtolower(CodeSearchHelper::stripSeparators($haystack));
            $hits = 0;
            foreach ($tokens as $tok) {
                $lowerTok = mb_strtolower($tok);
                $cleanTok = mb_strtolower(CodeSearchHelper::stripSeparators($tok));
                if (str_contains($haystack, $lowerTok) || ($cleanTok !== '' && str_contains($cleanHaystack, $cleanTok))) {
                    $hits++;
                }
            }
            if ($hits >= $minRequired) {
                $matchedIds[] = $item->id;
            }
        }

        return $matchedIds;
    }

    private function applyDiagramRequestFilters($query, Request $request): void
    {
        $query->whereHas('model', function ($q) use ($request) {
            if ($request->filled('thuong_hieu_id')) {
                $q->where('thuong_hieu_id', $request->thuong_hieu_id);
            }
            if ($request->filled('loai_dong_co_id')) {
                $q->where('loai_dong_co_id', $request->loai_dong_co_id);
            }
            if ($request->filled('loai_nhip')) {
                $this->applyLoaiNhipFilter($q, $request->loai_nhip);
            }
            if ($request->filled('nam_sx')) {
                $q->whereYearMatches((int) $request->nam_sx);
            }
            if ($request->filled('dong_co_model_id')) {
                $q->where('id', $request->dong_co_model_id);
            }
        });

        if ($request->filled('nhom_phu_tung_id')) {
            $query->where('nhom_phu_tung_id', $request->nhom_phu_tung_id);
        }
    }

    private function applyPartRequestFilters($query, Request $request): void
    {
        if ($request->filled('thuong_hieu_id')) {
            $query->where('thuong_hieu_id', $request->thuong_hieu_id);
        }

        if ($request->filled('nhom_phu_tung_id')) {
            $nhomPhuTungId = $request->nhom_phu_tung_id;
            $query->where(function ($q) use ($nhomPhuTungId) {
                if (is_array($nhomPhuTungId)) {
                    $q->whereIn('nhom_phu_tung_id', $nhomPhuTungId);
                } else {
                    $q->where('nhom_phu_tung_id', $nhomPhuTungId);
                }
                $q->orWhereHas('soDoPhuTungs', function ($q2) use ($nhomPhuTungId) {
                    if (is_array($nhomPhuTungId)) {
                        $q2->whereIn('nhom_phu_tung_id', $nhomPhuTungId);
                    } else {
                        $q2->where('nhom_phu_tung_id', $nhomPhuTungId);
                    }
                });
            });
        }

        if ($request->filled('dong_co_model_id')) {
            $dongCoModelId = $request->dong_co_model_id;
            $query->where(function ($q) use ($dongCoModelId) {
                $q->whereHas('dongCoModels', function ($q2) use ($dongCoModelId) {
                    $q2->where('dong_co_models.id', $dongCoModelId);
                })->orWhereHas('soDoPhuTungs', function ($q3) use ($dongCoModelId) {
                    $q3->where('may_thuy_model_id', $dongCoModelId)->where('trang_thai', 1);
                });
            });
        }

        if ($request->filled('nam_sx')) {
            $namSx = (int) $request->nam_sx;
            $query->where(function ($q) use ($namSx) {
                $q->whereHas('dongCoModels', function ($q2) use ($namSx) {
                    $q2->whereYearMatches($namSx);
                })->orWhereHas('soDoPhuTungs', function ($q3) use ($namSx) {
                    $q3->whereHas('model', function ($q4) use ($namSx) {
                        $q4->whereYearMatches($namSx);
                    });
                });
            });
        }

        if ($request->filled('loai_dong_co_id')) {
            $loaiDongCoId = $request->loai_dong_co_id;
            $query->where(function ($q) use ($loaiDongCoId) {
                $q->whereHas('dongCoModels', function ($q2) use ($loaiDongCoId) {
                    $q2->where('loai_dong_co_id', $loaiDongCoId);
                })->orWhereHas('soDoPhuTungs', function ($q3) use ($loaiDongCoId) {
                    $q3->whereHas('model', function ($q4) use ($loaiDongCoId) {
                        $q4->where('loai_dong_co_id', $loaiDongCoId);
                    });
                });
            });
        }

        if ($request->filled('loai_nhip')) {
            $loaiNhip = trim((string) $request->loai_nhip);
            $query->where(function ($q) use ($loaiNhip) {
                $q->whereHas('dongCoModels', function ($q2) use ($loaiNhip) {
                    $this->applyLoaiNhipFilter($q2, $loaiNhip);
                })->orWhereHas('soDoPhuTungs', function ($q3) use ($loaiNhip) {
                    $q3->whereHas('model', function ($q4) use ($loaiNhip) {
                        $this->applyLoaiNhipFilter($q4, $loaiNhip);
                    });
                });
            });
        }

        if ($request->filled('min_price')) {
            $query->where('gia_ban', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('gia_ban', '<=', (float) $request->max_price);
        }
    }

    private function applyLoaiNhipFilter($query, $loaiNhip): void
    {
        if ($loaiNhip === null || trim((string) $loaiNhip) === '') {
            return;
        }
        $val = trim((string) $loaiNhip);
        $num = preg_replace('/[^0-9]/', '', $val);
        if ($num !== '') {
            $query->where(function ($q) use ($val, $num) {
                $q->where('loai_nhip', $val)
                  ->orWhere('loai_nhip', $num)
                  ->orWhere('loai_nhip', $num . ' Thì');
            });
        } else {
            $query->where('loai_nhip', $val);
        }
    }
    public function submitLienHe(Request $request)
    {
        $data = $request->validate([
            'ho_ten' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'so_dien_thoai' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
            'noi_dung' => 'required|string|max:5000',
        ], [
            'so_dien_thoai.regex' => 'Số điện thoại không hợp lệ.',
            'noi_dung.max' => 'Nội dung liên hệ tối đa 5.000 ký tự.',
        ]);

        $data['ho_ten'] = trim($data['ho_ten']);
        $data['email'] = trim($data['email']);
        $data['so_dien_thoai'] = trim($data['so_dien_thoai']);
        $data['noi_dung'] = trim($data['noi_dung']);
        if ($data['ho_ten'] === '' || $data['noi_dung'] === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ họ tên và nội dung liên hệ.'], 422);
        }

        $data['trang_thai'] = 'Mới';
        LienHe::create($data);

        return response()->json(['success' => true, 'message' => 'Đã gửi liên hệ thành công.']);
    }

    public function faqs(Request $request)
    {
        $limit = min(max((int) $request->get('limit', 50), 1), 100);
        $excludedFaqCats = \App\Domain\CMS\Models\ChuyenMuc::where('type', 'FAQ')
            ->where('status', '!=', 'ACTIVE')
            ->pluck('name');

        $query = \App\Domain\CMS\Models\Faq::where(function ($q) {
            $q->where('status', 'active')
              ->orWhere('status', 1)
              ->orWhere('status', 'ACTIVE');
        });

        if ($excludedFaqCats->isNotEmpty()) {
            $query->whereNotIn('category', $excludedFaqCats);
        }

        $faqs = $query->orderBy('id', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $faqs
        ]);
    }


    public function sanPhamBanChay(Request $request)
    {
        $limit = min(max((int) $request->get('limit', 4), 1), 100);
        $products = \App\Domain\CMS\Models\SanPham::with('danhMuc')
            ->where('trang_thai', 1)
                        ->orderBy('id', 'desc') // TODO: Implement real order counting logic later
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }


    private function normalizePhoneDigits(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    public function traCuuNhanh(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'phone' => 'required|string'
        ]);

        $code = strtoupper(trim($request->code));
        $normalizedInputPhone = $this->normalizePhoneDigits($request->phone);

        if ($code === '' || $normalizedInputPhone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy giao dịch nào khớp với Mã và Số điện thoại này.'
            ], 404);
        }

        // Check if it's an Order (Don Hang)
        $order = \App\Domain\Sales\Models\DonHang::with(['chiTiet.phuTung', 'chiTiet.sanPham', 'diaChi'])
            ->whereRaw('UPPER(ma_don_hang) = ?', [$code])
            ->first();

        if ($order && $this->normalizePhoneDigits($order->khach_hang_sdt) === $normalizedInputPhone) {
            return response()->json([
                'success' => true,
                'type' => 'order',
                'data' => $order
            ]);
        }

        // Check if it's a Quote (Yeu Cau Bao Gia)
        $quote = \App\Domain\Sales\Models\YeuCauBaoGia::with('chiTiet')
            ->whereRaw('UPPER(ma_yeu_cau) = ?', [$code])
            ->first();

        if ($quote && $this->normalizePhoneDigits($quote->khach_hang_sdt) === $normalizedInputPhone) {
            return response()->json([
                'success' => true,
                'type' => 'quote',
                'data' => $quote
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Không tìm thấy giao dịch nào khớp với Mã và Số điện thoại này.'
        ], 404);
    }

    // Lấy sản phẩm ngẫu nhiên cho trang chủ
    public function phuTungNoiBat(Request $request)
    {
        $limit = min(max((int) $request->get('limit', 4), 1), 100);
        $products = PhuTung::with(['thuongHieu', 'nhomPhuTung'])
            ->where('trang_thai', 1)
                        ->orderBy('id', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
    // Lấy danh sách thương hiệu
    public function thuongHieu()
    {
        $brands = Cache::remember('public_thuong_hieu', 86400, function () {
            return ThuongHieu::where('status', 1)->orderBy('created_at', 'asc')->get();
        });
        return response()->json([
            'success' => true,
            'data' => $brands
        ]);
    }

    // Lấy chi tiết thương hiệu theo code (YAM, HON...) để load catalog
    public function thuongHieuChiTiet($code)
    {
        $brand = ThuongHieu::where('status', 1)
            ->where(function ($q) use ($code) {
                $q->where('code', strtoupper($code))->orWhere('name', 'LIKE', $code);
            })
            ->first();
        if (!$brand) {
            return response()->json(['success' => false, 'message' => 'Brand not found'], 404);
        }

        // Lấy tất cả models của hãng này
        $models = DongCoModel::with('loaiDongCo')->where('thuong_hieu_id', $brand->id)->where('trang_thai', 1)->get();
        
        // Bóc tách danh sách Loại động cơ duy nhất từ các models này
        $loaiDongCos = $models->pluck('loaiDongCo')->unique('id')->filter()->values();
        
        // Tính khoảng năm (bao phủ cả model đơn năm lẫn dải Từ năm - Đến năm)
        $years = $models->flatMap(fn ($m) => $m->covered_years)->unique()->sortDesc()->values()->toArray();

        // Tạo mảng models tối giản để trả về Frontend
        $mappedModels = $models->map(function($m) {
            return [
                'id' => $m->id,
                'hp' => $m->ma_luc,
                'year' => $m->year_label,
                'nam_bat_dau' => $m->nam_bat_dau ?? $m->nam_san_xuat,
                'nam_ket_thuc' => $m->nam_ket_thuc,
                'code' => $m->ma_model,
                'name' => $m->ten_model,
                'stroke' => $m->loai_nhip,
                'loai' => $m->loaiDongCo ? $m->loaiDongCo->ma_loai_dong_co : '',
                'desc' => $m->mo_ta ?? $m->ten_model,
            ];
        });

        // Tạo mảng Loại động cơ tối giản
        $mappedLoai = $loaiDongCos->map(function($l) {
            return [
                'value' => $l->ma_loai_dong_co,
                'label' => $l->ten_loai_dong_co,
            ];
        });

        // Lấy danh sách các loại Thì (Stroke) duy nhất
        $strokes = $models->pluck('loai_nhip')->filter()->unique()->values()->toArray();

        return response()->json([
            'success' => true,
            'data' => [
                'brand' => $brand,
                'loaiDongCoList' => $mappedLoai,
                'models' => $mappedModels,
                'years' => $years,
                'strokes' => $strokes
            ]
        ]);
    }

    // Lấy danh sách nhóm phụ tùng
    public function nhomPhuTung(Request $request)
    {
        $thuongHieuId = $request->integer('thuong_hieu_id') ?: null;
        $loaiDongCoId = $request->integer('loai_dong_co_id') ?: null;
        $dongCoModelId = $request->integer('dong_co_model_id') ?: null;
        $namSx = $request->integer('nam_sx') ?: null;
        $rawNhip = $request->query('loai_nhip');
        $loaiNhip = is_scalar($rawNhip) ? mb_substr(trim((string) $rawNhip), 0, 30) : null;
        if ($loaiNhip === '') {
            $loaiNhip = null;
        }
        $ver = CatalogCacheService::getVersion();

        $cacheKey = "public_nhom_phu_tung_v{$ver}_" . ($thuongHieuId ?? 'all') . '_' . ($loaiDongCoId ?? 'all') . '_' . ($dongCoModelId ?? 'all') . '_' . ($namSx ?? 'all') . '_' . ($loaiNhip ?? 'all');

        $groups = Cache::remember($cacheKey, 86400, function () use ($thuongHieuId, $loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
            $query = NhomPhuTung::where('trang_thai', 1);

            if ($thuongHieuId || $loaiDongCoId || $dongCoModelId || $namSx || $loaiNhip) {
                $query->where(function ($outer) use ($thuongHieuId, $loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                    $outer->whereHas('phuTungs', function ($q) use ($thuongHieuId, $loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                        $q->where('trang_thai', 1);
                        if ($thuongHieuId) {
                            $q->where('thuong_hieu_id', $thuongHieuId);
                        }
                        if ($loaiDongCoId || $dongCoModelId || $namSx || $loaiNhip) {
                            $q->where(function ($q3) use ($loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                                $q3->whereHas('dongCoModels', function ($q2) use ($loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                                    if ($dongCoModelId) {
                                        $q2->where('dong_co_models.id', $dongCoModelId);
                                    } else {
                                        if ($loaiDongCoId) {
                                            $q2->where('dong_co_models.loai_dong_co_id', $loaiDongCoId);
                                        }
                                        if ($loaiNhip) {
                                            $this->applyLoaiNhipFilter($q2, $loaiNhip);
                                        }
                                    }
                                    if ($namSx) {
                                        $q2->whereYearMatches((int) $namSx);
                                    }
                                });

                                $q3->orWhereHas('soDoPhuTungs', function ($q4) use ($loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                                    $q4->where('trang_thai', 1)->whereHas('model', function ($q5) use ($loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                                        if ($dongCoModelId) {
                                            $q5->where('id', $dongCoModelId);
                                        } else {
                                            if ($loaiDongCoId) {
                                                $q5->where('loai_dong_co_id', $loaiDongCoId);
                                            }
                                            if ($loaiNhip) {
                                                $this->applyLoaiNhipFilter($q5, $loaiNhip);
                                            }
                                        }
                                        if ($namSx) {
                                            $q5->whereYearMatches((int) $namSx);
                                        }
                                    });
                                });
                            });
                        }
                    })->orWhereHas('soDoPhuTungs', function ($sdQ) use ($thuongHieuId, $loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                        $sdQ->where('trang_thai', 1)->whereHas('model', function ($mQ) use ($thuongHieuId, $loaiDongCoId, $dongCoModelId, $namSx, $loaiNhip) {
                            if ($thuongHieuId) {
                                $mQ->where('thuong_hieu_id', $thuongHieuId);
                            }
                            if ($dongCoModelId) {
                                $mQ->where('id', $dongCoModelId);
                            } else {
                                if ($loaiDongCoId) {
                                    $mQ->where('loai_dong_co_id', $loaiDongCoId);
                                }
                                if ($loaiNhip) {
                                    $this->applyLoaiNhipFilter($mQ, $loaiNhip);
                                }
                            }
                            if ($namSx) {
                                $mQ->whereYearMatches((int) $namSx);
                            }
                        });
                    });
                });
            }
            return $query->get();
        });

        return response()->json([
            'success' => true,
            'data' => $groups
        ]);
    }

    // Lấy danh sách model động cơ (có thể lọc theo brand)
    public function loaiDongCo(Request $request)
    {
        $brandId = $request->integer('thuong_hieu_id') ?: null;
        $ver = CatalogCacheService::getVersion();
        $cacheKey = "public_loai_dong_co_v{$ver}_" . ($brandId ?? 'all');
        $types = \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () use ($brandId) {
            $query = \App\Domain\MarineCatalog\Models\LoaiDongCo::where('trang_thai', 1);
            if ($brandId) {
                $query->whereHas('dongCoModels', function($q) use ($brandId) {
                    $q->where('thuong_hieu_id', $brandId)->where('trang_thai', 1);
                });
            }
            return $query->get();
        });
        
        return response()->json([
            'success' => true,
            'data' => $types
        ]);
    }

    public function dongCoModel(Request $request)
    {
        $thuongHieuId = $request->integer('thuong_hieu_id') ?: null;
        $loaiDongCoId = $request->integer('loai_dong_co_id') ?: null;
        $namSx = $request->integer('nam_sx') ?: null;
        $rawNhip = $request->query('loai_nhip');
        $loaiNhip = is_scalar($rawNhip) ? mb_substr(trim((string) $rawNhip), 0, 30) : null;
        if ($loaiNhip === '') {
            $loaiNhip = null;
        }
        $ver = CatalogCacheService::getVersion();
        $cacheKey = "public_dong_co_model_v{$ver}_" . ($thuongHieuId ?? 'all') . '_' . ($loaiDongCoId ?? 'all') . '_' . ($namSx ?? 'all') . '_' . ($loaiNhip ?? 'all');
        $models = Cache::remember($cacheKey, 86400, function () use ($thuongHieuId, $loaiDongCoId, $namSx, $loaiNhip) {
            $query = DongCoModel::where('trang_thai', 1);
            
            if ($thuongHieuId) {
                $query->where('thuong_hieu_id', $thuongHieuId);
            }
            if ($loaiDongCoId) {
                $query->where('loai_dong_co_id', $loaiDongCoId);
            }
            if ($namSx) {
                $query->whereYearMatches((int) $namSx);
            }
            if ($loaiNhip !== null) {
                $this->applyLoaiNhipFilter($query, $loaiNhip);
            }
            return $query->get();
        });

        return response()->json([
            'success' => true,
            'data' => $models
        ]);
    }

    // Lấy danh sách năm sản xuất dựa trên dữ liệu model (hoặc range tĩnh)
    public function namSanXuat(Request $request)
    {
        $thuongHieuId = $request->integer('thuong_hieu_id') ?: null;
        $loaiDongCoId = $request->integer('loai_dong_co_id') ?: null;
        $rawNhip = $request->query('loai_nhip');
        $loaiNhip = is_scalar($rawNhip) ? mb_substr(trim((string) $rawNhip), 0, 30) : null;
        if ($loaiNhip === '') {
            $loaiNhip = null;
        }
        $ver = CatalogCacheService::getVersion();
        $cacheKey = "public_nam_san_xuat_v{$ver}_" . ($thuongHieuId ?? 'all') . '_' . ($loaiDongCoId ?? 'all') . '_' . ($loaiNhip ?? 'all');
        
        $years = Cache::remember($cacheKey, 86400, function () use ($thuongHieuId, $loaiDongCoId, $loaiNhip) {
            $query = DongCoModel::where('trang_thai', 1);

            if ($thuongHieuId) {
                $query->where('thuong_hieu_id', $thuongHieuId);
            }
            if ($loaiDongCoId) {
                $query->where('loai_dong_co_id', $loaiDongCoId);
            }
            if ($loaiNhip !== null) {
                $this->applyLoaiNhipFilter($query, $loaiNhip);
            }

            $modelYears = $query->select('nam_bat_dau', 'nam_ket_thuc', 'nam_san_xuat')->get();
            return $modelYears->flatMap(fn ($m) => $m->covered_years)->unique()->sortDesc()->values()->toArray();
        });

        return response()->json([
            'success' => true,
            'data' => $years
        ]);
    }

    // Lấy danh sách loại thì (Stroke: 2 Thì / 4 Thì) dựa trên dữ liệu model
    public function loaiNhip(Request $request)
    {
        $thuongHieuId = $request->integer('thuong_hieu_id') ?: null;
        $loaiDongCoId = $request->integer('loai_dong_co_id') ?: null;
        $ver = CatalogCacheService::getVersion();
        $cacheKey = "public_loai_nhip_v{$ver}_" . ($thuongHieuId ?? 'all') . '_' . ($loaiDongCoId ?? 'all');

        $strokes = Cache::remember($cacheKey, 86400, function () use ($thuongHieuId, $loaiDongCoId) {
            $query = DongCoModel::where('trang_thai', 1);

            if ($thuongHieuId) {
                $query->where('thuong_hieu_id', $thuongHieuId);
            }
            if ($loaiDongCoId) {
                $query->where('loai_dong_co_id', $loaiDongCoId);
            }

            return $query->select('loai_nhip')
                ->whereNotNull('loai_nhip')
                ->where('loai_nhip', '!=', '')
                ->distinct()
                ->orderBy('loai_nhip', 'asc')
                ->pluck('loai_nhip')
                ->toArray();
        });

        return response()->json([
            'success' => true,
            'data' => $strokes
        ]);
    }

    // Tra cứu sơ đồ nhóm phụ tùng
    public function traCuuSoDo(Request $request)
    {
        $baseQuery = SoDoPhuTung::with(['nhomPhuTung', 'model.thuongHieu'])
            ->where('trang_thai', 1);
        $this->applyDiagramRequestFilters($baseQuery, $request);

        $kw = trim((string) ($request->keyword ?? ''));
        $perPage = min(max((int) ($request->per_page ?? 24), 1), 100);

        $query = clone $baseQuery;
        if ($kw !== '') {
            $this->applyStrictKeywordCondition($query, $kw, fn ($q, $tok, $tr) => $this->applyDiagramTokenFilter($q, $tok, $tr));
        }

        $diagrams = (clone $query)->orderBy('may_thuy_model_id')->orderBy('thu_tu')->paginate($perPage);

        // Nếu từ khóa dài có sai khác nhẹ (VD: "300HP R V8 2B529482 & Up" vs "300HP V8 2B529482 & Up")
        if ($kw !== '' && $diagrams->total() === 0) {
            $relaxedBase = (clone $baseQuery)->with(['nhomPhuTung', 'model.thuongHieu', 'chiTiets.phuTung']);
            $matchedIds = $this->findRelaxedMatchedIds(
                $relaxedBase,
                $kw,
                fn ($q, $tok, $tr) => $this->applyDiagramTokenFilter($q, $tok, $tr),
                function ($diag) {
                    $partsText = $diag->chiTiets->map(fn ($ct) => ($ct->phuTung?->ma_phu_tung ?? '') . ' ' . ($ct->phuTung?->ten_phu_tung ?? ''))->implode(' ');
                    return implode(' ', array_filter([
                        $diag->ten_so_do,
                        $diag->nhomPhuTung?->ten_nhom,
                        $diag->nhomPhuTung?->ma_nhom,
                        $diag->model?->ma_model,
                        $diag->model?->ten_model,
                        $diag->model?->thuongHieu?->name,
                        $diag->model?->thuongHieu?->code,
                        $partsText,
                    ]));
                }
            );
            $fallbackQuery = clone $baseQuery;
            if (!empty($matchedIds)) {
                $fallbackQuery->whereIn('id', $matchedIds);
            } else {
                $fallbackQuery->whereRaw('1 = 0');
            }
            $diagrams = $fallbackQuery->orderBy('may_thuy_model_id')->orderBy('thu_tu')->paginate($perPage);
        }

        return response()->json([
            'success' => true,
            'data' => $diagrams
        ]);
    }

    private function buildSearchFacets(Request $request, $partBaseQuery, string $keyword, array $matchedPartIds = []): array
    {
        $brandIds = [];
        $engineTypeIds = [];
        $strokes = [];
        $years = [];
        $modelsMap = [];
        $groupsMap = [];

        // 1. Lấy model & nhóm phụ tùng từ các phụ tùng khớp
        $partsForFacetsQuery = (clone $partBaseQuery)->with([
            'nhomPhuTung:id,ten_nhom',
            'dongCoModels:id,thuong_hieu_id,loai_dong_co_id,loai_nhip,nam_san_xuat,nam_bat_dau,nam_ket_thuc,ma_model,ten_model',
            'soDoPhuTungs:id,may_thuy_model_id,nhom_phu_tung_id',
            'soDoPhuTungs.nhomPhuTung:id,ten_nhom',
            'soDoPhuTungs.model:id,thuong_hieu_id,loai_dong_co_id,loai_nhip,nam_san_xuat,nam_bat_dau,nam_ket_thuc,ma_model,ten_model',
        ]);
        if (!empty($matchedPartIds)) {
            $partsForFacetsQuery->whereIn('id', $matchedPartIds);
        } elseif ($keyword !== '') {
            $this->applyStrictKeywordCondition($partsForFacetsQuery, $keyword, fn ($q, $tok, $tr) => $this->applyPartTokenFilter($q, $tok, $tr));
        }
        $sampleParts = $partsForFacetsQuery->limit(120)->get();

        foreach ($sampleParts as $p) {
            if ($p->thuong_hieu_id) {
                $brandIds[(int) $p->thuong_hieu_id] = (int) $p->thuong_hieu_id;
            }
            if ($p->nhomPhuTung) {
                $groupsMap[(int) $p->nhomPhuTung->id] = [
                    'id' => (int) $p->nhomPhuTung->id,
                    'ten_nhom' => $p->nhomPhuTung->ten_nhom,
                ];
            }
            foreach ($p->dongCoModels as $m) {
                $modelsMap[(int) $m->id] = $m;
            }
            foreach ($p->soDoPhuTungs as $sd) {
                if ($sd->nhomPhuTung) {
                    $groupsMap[(int) $sd->nhomPhuTung->id] = [
                        'id' => (int) $sd->nhomPhuTung->id,
                        'ten_nhom' => $sd->nhomPhuTung->ten_nhom,
                    ];
                }
                if ($sd->model) {
                    $modelsMap[(int) $sd->model->id] = $sd->model;
                }
            }
        }

        // 2. Bổ sung từ sơ đồ khớp (kể cả khi user tìm model hoặc nhóm chưa có nhiều phụ tùng)
        $diagQuery = SoDoPhuTung::with([
            'nhomPhuTung:id,ten_nhom',
            'model:id,thuong_hieu_id,loai_dong_co_id,loai_nhip,nam_san_xuat,nam_bat_dau,nam_ket_thuc,ma_model,ten_model',
            'model.thuongHieu:id,name,code',
        ])->where('trang_thai', 1);
        $this->applyDiagramRequestFilters($diagQuery, $request);

        $diagramsMatched = collect();
        if ($keyword !== '') {
            $strictDiagQ = (clone $diagQuery);
            $this->applyStrictKeywordCondition($strictDiagQ, $keyword, fn ($q, $tok, $tr) => $this->applyDiagramTokenFilter($q, $tok, $tr));
            $diagramsMatched = $strictDiagQ->limit(120)->get();

            if ($diagramsMatched->isEmpty()) {
                $relaxedDiagIds = $this->findRelaxedMatchedIds(
                    (clone $diagQuery)->with(['nhomPhuTung', 'model.thuongHieu', 'chiTiets.phuTung']),
                    $keyword,
                    fn ($q, $tok, $tr) => $this->applyDiagramTokenFilter($q, $tok, $tr),
                    function ($diag) {
                        $partsText = $diag->chiTiets->map(fn ($ct) => ($ct->phuTung?->ma_phu_tung ?? '') . ' ' . ($ct->phuTung?->ten_phu_tung ?? ''))->implode(' ');
                        return implode(' ', array_filter([
                            $diag->ten_so_do,
                            $diag->nhomPhuTung?->ten_nhom,
                            $diag->model?->ma_model,
                            $diag->model?->ten_model,
                            $diag->model?->thuongHieu?->name,
                            $partsText,
                        ]));
                    }
                );
                if (!empty($relaxedDiagIds)) {
                    $diagramsMatched = (clone $diagQuery)->whereIn('id', $relaxedDiagIds)->limit(120)->get();
                }
            }
        } else {
            $diagramsMatched = $diagQuery->limit(120)->get();
        }

        foreach ($diagramsMatched as $d) {
            if ($d->nhomPhuTung) {
                $groupsMap[(int) $d->nhomPhuTung->id] = [
                    'id' => (int) $d->nhomPhuTung->id,
                    'ten_nhom' => $d->nhomPhuTung->ten_nhom,
                ];
            }
            if ($d->model) {
                $modelsMap[(int) $d->model->id] = $d->model;
            }
        }

        // 3. Nếu đang lọc/tìm model nhưng bảng chi tiết/sơ đồ chưa phủ hết, đối chiếu thêm trực tiếp DongCoModel
        if ($keyword !== '' && empty($modelsMap)) {
            $modelBase = DongCoModel::with('thuongHieu')->where('trang_thai', 1);
            if ($request->filled('thuong_hieu_id')) {
                $modelBase->where('thuong_hieu_id', $request->thuong_hieu_id);
            }
            if ($request->filled('loai_dong_co_id')) {
                $modelBase->where('loai_dong_co_id', $request->loai_dong_co_id);
            }
            if ($request->filled('loai_nhip')) {
                $this->applyLoaiNhipFilter($modelBase, $request->loai_nhip);
            }
            if ($request->filled('nam_sx')) {
                $modelBase->whereYearMatches((int) $request->nam_sx);
            }
            if ($request->filled('dong_co_model_id')) {
                $modelBase->where('id', $request->dong_co_model_id);
            }

            $tokens = $this->extractSearchTokens($keyword);
            $directModels = (clone $modelBase)->where(function ($mq) use ($keyword, $tokens) {
                CodeSearchHelper::orWhereCodeLike($mq, 'ma_model', $keyword);
                CodeSearchHelper::orWhereCodeLike($mq, 'ten_model', $keyword);
                if (count($tokens) >= 2) {
                    $mq->orWhere(function ($all) use ($tokens) {
                        foreach ($tokens as $tok) {
                            $all->where(function ($sq) use ($tok) {
                                CodeSearchHelper::orWhereCodeLike($sq, 'ma_model', $tok);
                                CodeSearchHelper::orWhereCodeLike($sq, 'ten_model', $tok);
                                $sq->orWhereHas('thuongHieu', fn ($b) => $b->where('name', 'like', "%{$tok}%")->orWhere('code', 'like', "%{$tok}%"));
                            });
                        }
                    });
                }
            })->limit(50)->get();

            foreach ($directModels as $dm) {
                $modelsMap[(int) $dm->id] = $dm;
            }
        }

        // Chuẩn hóa danh sách từ modelsMap
        foreach ($modelsMap as $m) {
            if ($m->thuong_hieu_id) {
                $brandIds[(int) $m->thuong_hieu_id] = (int) $m->thuong_hieu_id;
            }
            if ($m->loai_dong_co_id) {
                $engineTypeIds[(int) $m->loai_dong_co_id] = (int) $m->loai_dong_co_id;
            }
            if ($m->loai_nhip !== null && trim((string) $m->loai_nhip) !== '') {
                $strokes[trim((string) $m->loai_nhip)] = trim((string) $m->loai_nhip);
            }
            foreach ($m->covered_years as $y) {
                $years[$y] = $y;
            }
        }

        // Xác định ý định từ khóa (tìm phụ tùng cụ thể hay tìm model)
        $keywordIntent = 'mixed';
        if ($keyword !== '') {
            $directPartMatch = PhuTung::where('trang_thai', 1)
                ->where(function ($pq) use ($keyword) {
                    CodeSearchHelper::orWhereCodeLike($pq, 'ma_phu_tung', $keyword);
                    CodeSearchHelper::orWhereCodeLike($pq, 'ten_phu_tung', $keyword);
                    $translated = $this->translateKeyword($keyword);
                    if ($translated) {
                        $pq->orWhere('ten_phu_tung', 'like', "%{$translated}%");
                    }
                })->exists();

            if ($directPartMatch) {
                $keywordIntent = 'part';
            } elseif (!empty($modelsMap)) {
                $keywordIntent = 'model';
            }
        }

        $yearValues = array_values($years);
        rsort($yearValues);

        return [
            'keyword_intent' => $keywordIntent,
            'thuong_hieu_ids' => array_values($brandIds),
            'loai_dong_co_ids' => array_values($engineTypeIds),
            'loai_nhips' => array_values($strokes),
            'nam_sxs' => $yearValues,
            'dong_co_model_ids' => array_keys($modelsMap),
            'nhom_phu_tung' => array_values($groupsMap),
        ];
    }

    public function traCuu(Request $request)
    {
        $keyword = trim($request->keyword ?? '');

        $baseQuery = PhuTung::with(['thuongHieu', 'nhomPhuTung'])
            ->where('trang_thai', 1);
        $this->applyPartRequestFilters($baseQuery, $request);

        $query = clone $baseQuery;
        if ($keyword !== '') {
            $this->applyStrictKeywordCondition($query, $keyword, fn ($q, $tok, $tr) => $this->applyPartTokenFilter($q, $tok, $tr));
        }

        $sort = $request->get('sort_by', 'newest');
        if ($sort === 'price_asc') {
            $query->orderBy('gia_ban', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('gia_ban', 'desc');
        } else {
            $query->orderBy('id', 'desc');
        }

        $perPage = min(max((int) ($request->has('per_page') ? $request->per_page : 12), 1), 100);
        $phuTungs = (clone $query)->paginate($perPage);
        $matchedPartIds = [];

        // Fallback khi từ khóa dài có 1 từ lệch nhẹ (VD: model "300HP R V8 2B529482 & Up")
        if ($keyword !== '' && $phuTungs->total() === 0) {
            $relaxedBase = (clone $baseQuery)->with([
                'thuongHieu',
                'nhomPhuTung',
                'dongCoModels',
                'soDoPhuTungs.model',
            ]);
            $matchedPartIds = $this->findRelaxedMatchedIds(
                $relaxedBase,
                $keyword,
                fn ($q, $tok, $tr) => $this->applyPartTokenFilter($q, $tok, $tr),
                function ($p) {
                    $modelsText = $p->dongCoModels->map(fn ($m) => $m->ma_model . ' ' . $m->ten_model)->implode(' ');
                    $diagText = $p->soDoPhuTungs->map(fn ($d) => $d->ten_so_do . ' ' . ($d->model?->ma_model ?? '') . ' ' . ($d->model?->ten_model ?? ''))->implode(' ');
                    return implode(' ', array_filter([
                        $p->ma_phu_tung,
                        $p->ten_phu_tung,
                        $p->mo_ta,
                        $p->thong_so_ky_thuat,
                        $p->thuongHieu?->name,
                        $p->thuongHieu?->code,
                        $p->nhomPhuTung?->ten_nhom,
                        $modelsText,
                        $diagText,
                    ]));
                }
            );

            $fallbackQuery = clone $baseQuery;
            if (!empty($matchedPartIds)) {
                $fallbackQuery->whereIn('id', $matchedPartIds);
            } else {
                $fallbackQuery->whereRaw('1 = 0');
            }
            if ($sort === 'price_asc') {
                $fallbackQuery->orderBy('gia_ban', 'asc');
            } elseif ($sort === 'price_desc') {
                $fallbackQuery->orderBy('gia_ban', 'desc');
            } else {
                $fallbackQuery->orderBy('id', 'desc');
            }
            $phuTungs = $fallbackQuery->paginate($perPage);
        }

        $facets = $this->buildSearchFacets($request, $baseQuery, $keyword, $matchedPartIds);

        // Hỗ trợ tìm sản phẩm cửa hàng phổ thông (SanPham) khi tra cứu theo từ khóa/mã SP
        $sanPhams = collect();
        $sanPhamsTotal = 0;
        $hasEngineOnlyFilters = $request->filled('thuong_hieu_id')
            || $request->filled('loai_dong_co_id')
            || $request->filled('dong_co_model_id')
            || $request->filled('nam_sx')
            || $request->filled('loai_nhip')
            || $request->filled('nhom_phu_tung_id');

        if ($keyword !== '' && !$hasEngineOnlyFilters) {
            $spQuery = \App\Domain\CMS\Models\SanPham::with('danhMuc')
                ->where('trang_thai', 1);
            $this->applyStrictKeywordCondition($spQuery, $keyword, fn ($q, $tok, $tr) => $this->applyProductTokenFilter($q, $tok, $tr));

            if ($request->filled('min_price')) {
                $spQuery->where('gia_ban', '>=', (float) $request->min_price);
            }
            if ($request->filled('max_price')) {
                $spQuery->where('gia_ban', '<=', (float) $request->max_price);
            }

            $sanPhamsTotal = (clone $spQuery)->count();

            if ($sort === 'price_asc') {
                $spQuery->orderBy('gia_ban', 'asc');
            } elseif ($sort === 'price_desc') {
                $spQuery->orderBy('gia_ban', 'desc');
            } else {
                $spQuery->orderBy('id', 'desc');
            }

            $sanPhams = $spQuery->limit(24)->get();
        }

        return response()->json([
            'success' => true,
            'data' => $phuTungs,
            'san_phams' => $sanPhams,
            'san_phams_total' => $sanPhamsTotal,
            'facets' => $facets,
        ]);
    }

    // Lấy danh sách sơ đồ và phụ tùng thuộc Model Động Cơ
    
    public function soDoByModelId($modelId)
    {
        $diagrams = \App\Domain\PIM\Models\SoDoPhuTung::with(['nhomPhuTung'])->withCount('phuTungs')
            ->where('may_thuy_model_id', $modelId)
            ->where('trang_thai', 1)
            ->orderBy('thu_tu')
            ->get();
            
        return response()->json([
            'success' => true,
            'data' => $diagrams
        ]);
    }
    public function soDoModel($modelCode)
    {
        $decodedCode = trim((string) $modelCode);
        $model = DongCoModel::with('thuongHieu')
            ->where('trang_thai', 1)
            ->where(function ($q) use ($decodedCode) {
                $q->where('ma_model', strtoupper($decodedCode));
                CodeSearchHelper::whereCodeEquals($q, 'ma_model', $decodedCode, true);
            })
            ->first();
        if (!$model) {
            return response()->json(['success' => false, 'message' => 'Model not found'], 404);
        }

        $diagrams = SoDoPhuTung::with(['nhomPhuTung', 'chiTiets.phuTung'])
            ->where('may_thuy_model_id', $model->id)
            ->where('trang_thai', 1)
            ->orderBy('thu_tu')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'model' => $model,
                'diagrams' => $diagrams
            ]
        ]);
    }

    public function quickSearch(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'success' => true,
                'data' => [
                    'query' => $q,
                    'exact_match' => null,
                    'models' => [],
                    'phu_tungs' => [],
                    'san_phams' => []
                ]
            ]);
        }

        $upperQ = strtoupper($q);

        // 1. Check exact match
        $exactMatch = null;

        $exactPart = PhuTung::with('thuongHieu')
            ->where('trang_thai', 1)
            ->where(function($pQ) use ($upperQ, $q) {
                $pQ->where('ma_phu_tung', $upperQ);
                CodeSearchHelper::whereCodeEquals($pQ, 'ma_phu_tung', $q, true);
            })
            ->first();

        if ($exactPart) {
            $exactMatch = [
                'type' => 'phu_tung',
                'title' => $exactPart->ma_phu_tung . ' - ' . $exactPart->ten_phu_tung,
                'code' => $exactPart->ma_phu_tung,
                'url' => '/chi-tiet-phu-tung/' . $exactPart->ma_phu_tung,
                'price' => $exactPart->gia_ban,
                'is_contact_price' => (bool)$exactPart->is_gia_lien_he,
                'brand' => $exactPart->thuongHieu?->name
            ];
        } else {
            $exactModel = DongCoModel::with('thuongHieu')
                ->where('trang_thai', 1)
                ->where(function ($mQ) use ($upperQ, $q) {
                    $mQ->where('ma_model', $upperQ);
                    CodeSearchHelper::whereCodeEquals($mQ, 'ma_model', $q, true);
                })
                ->first();

            if ($exactModel) {
                $exactMatch = [
                    'type' => 'model',
                    'title' => $exactModel->ten_model . ' (' . $exactModel->ma_model . ')',
                    'code' => $exactModel->ma_model,
                    'url' => '/so-do/' . $exactModel->ma_model,
                    'brand' => $exactModel->thuongHieu?->name,
                    'year' => $exactModel->year_label
                ];
            }
        }

        // 2. Search DongCoModel (Engine Diagrams)
        $models = DongCoModel::with('thuongHieu')
            ->where('trang_thai', 1)
            ->where(function ($sub) use ($q) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_model', $q);
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_model', $q);
            })
            ->limit(5)
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'code' => $m->ma_model,
                    'name' => $m->ten_model,
                    'hp' => $m->ma_luc,
                    'year' => $m->year_label,
                    'brand' => $m->thuongHieu?->name,
                    'brand_code' => $m->thuongHieu?->code,
                    'url' => '/so-do/' . $m->ma_model
                ];
            });

        // 3. Search PhuTung (OEM & Aftermarket Parts)
        $phuTungs = PhuTung::with(['thuongHieu', 'nhomPhuTung'])
            ->where('trang_thai', 1)
            ->where(function ($sub) use ($q) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_phu_tung', $q);
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_phu_tung', $q);
            })
            ->limit(6)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'code' => $p->ma_phu_tung,
                    'name' => $p->ten_phu_tung,
                    'price' => $p->gia_ban,
                    'is_contact_price' => (bool)$p->is_gia_lien_he,
                    'image' => $p->hinh_anh,
                    'group' => $p->nhomPhuTung?->ten_nhom,
                    'brand' => $p->thuongHieu?->name,
                    'url' => '/chi-tiet-phu-tung/' . $p->ma_phu_tung
                ];
            });

        // 4. Search General Products (SanPham CMS)
        $sanPhams = \App\Domain\CMS\Models\SanPham::with('danhMuc')
            ->where('trang_thai', 1)
            ->where(function ($sub) use ($q) {
                CodeSearchHelper::orWhereCodeLike($sub, 'ma_san_pham', $q);
                CodeSearchHelper::orWhereCodeLike($sub, 'ten_san_pham', $q);
            })
            ->limit(4)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'code' => $s->ma_san_pham,
                    'name' => $s->ten_san_pham,
                    'slug' => $s->slug,
                    'price' => $s->gia_ban,
                    'sale_price' => $s->gia_khuyen_mai,
                    'image' => $s->hinh_anh_chinh ?? $s->hinh_anh,
                    'hinh_anh' => $s->hinh_anh_chinh ?? $s->hinh_anh,
                    'category' => $s->danhMuc?->ten_danh_muc,
                    'url' => '/chi-tiet-san-pham/' . $s->slug
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'query' => $q,
                'exact_match' => $exactMatch,
                'models' => $models,
                'phu_tungs' => $phuTungs,
                'san_phams' => $sanPhams
            ]
        ]);
    }
    // Lấy chi tiết phụ tùng
    public function chiTietPhuTung($code)
    {
        $code = trim($code);
        $upperCode = strtoupper($code);

        $query = PhuTung::with(['thuongHieu', 'nhomPhuTung', 'dongCoModels', 'soDoPhuTungs.model.thuongHieu', 'maThayThes.phuTungMoi', 'thayTheChos.phuTungCu'])
            ->where('trang_thai', 1)
            ->where(function($q) use ($upperCode, $code) {
                $q->where('ma_phu_tung', $upperCode);
                CodeSearchHelper::whereCodeEquals($q, 'ma_phu_tung', $code, true);
                if (is_numeric($code)) {
                    $q->orWhere('id', (int)$code);
                }
            });

        $phuTung = $query->first();

        if (!$phuTung) {
            return response()->json(['success' => false, 'message' => 'Phụ tùng không tồn tại'], 404);
        }

        // Lấy danh sách phụ tùng liên quan (cùng nhóm phụ tùng)
        $relatedParts = collect();
        if ($phuTung->nhom_phu_tung_id) {
            $relatedParts = PhuTung::with(['thuongHieu', 'nhomPhuTung'])
                ->where('nhom_phu_tung_id', $phuTung->nhom_phu_tung_id)
                ->where('id', '!=', $phuTung->id)
                ->where('trang_thai', 1)
                ->limit(10)
                ->get();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'phu_tung' => $phuTung,
                'related_parts' => $relatedParts
            ]
        ]);
    }
}












