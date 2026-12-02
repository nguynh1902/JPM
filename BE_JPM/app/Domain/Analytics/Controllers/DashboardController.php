<?php

namespace App\Domain\Analytics\Controllers;

use App\Domain\CMS\Models\LienHe;
use App\Domain\Procurement\Models\DonNhapHang;
use App\Domain\Procurement\Models\TonKho;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        try {
            $period = (string) $request->query('period', 'year');
            $startDateParam = $request->query('start_date');
            $endDateParam = $request->query('end_date');

            if ($period === 'custom' && $startDateParam && $endDateParam) {
                $parsedStart = Carbon::parse($startDateParam)->startOfDay();
                $parsedEnd = Carbon::parse($endDateParam)->endOfDay();
                if ($parsedStart->gt($parsedEnd)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Ngày bắt đầu phải nhỏ hơn hoặc bằng ngày kết thúc.',
                    ], 422);
                }
                if ($parsedStart->diffInDays($parsedEnd) > 366) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Khoảng thời gian thống kê tối đa là 366 ngày.',
                    ], 422);
                }
            }

            $cacheKey = 'dashboard_stats:' . md5($period . '|' . ($startDateParam ?? '') . '|' . ($endDateParam ?? '') . '|' . now()->format('Y-m-d-H-i'));

            if ($request->boolean('fresh')) {
                $payload = $this->buildStatsPayload($period, $startDateParam, $endDateParam);
                Cache::put($cacheKey, $payload, 60);
            } else {
                $payload = Cache::remember($cacheKey, 60, function () use ($period, $startDateParam, $endDateParam) {
                    return $this->buildStatsPayload($period, $startDateParam, $endDateParam);
                });
            }

            return response()->json([
                'success' => true,
                'data' => $payload,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi tải dữ liệu Dashboard.',
            ], 500);
        }
    }

    private function buildStatsPayload(string $period, ?string $startDateParam, ?string $endDateParam): array
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        if ($period === 'custom' && $startDateParam && $endDateParam) {
            $startDate = Carbon::parse($startDateParam)->startOfDay();
            $endDate = Carbon::parse($endDateParam)->endOfDay();
            $daysDiff = $startDate->diffInDays($endDate) + 1;
            $prevStart = $startDate->copy()->subDays($daysDiff)->startOfDay();
            $prevEnd = $startDate->copy()->subSecond();
        } else {
            switch ($period) {
                case 'today':
                    $startDate = $now->copy()->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $prevStart = $now->copy()->subDay()->startOfDay();
                    $prevEnd = $now->copy()->subDay()->endOfDay();
                    break;
                case 'yesterday':
                    $startDate = $now->copy()->subDay()->startOfDay();
                    $endDate = $now->copy()->subDay()->endOfDay();
                    $prevStart = $now->copy()->subDays(2)->startOfDay();
                    $prevEnd = $now->copy()->subDays(2)->endOfDay();
                    break;
                case 'last_7_days':
                    $startDate = $now->copy()->subDays(6)->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $prevStart = $now->copy()->subDays(13)->startOfDay();
                    $prevEnd = $now->copy()->subDays(7)->endOfDay();
                    break;
                case 'last_30_days':
                    $startDate = $now->copy()->subDays(29)->startOfDay();
                    $endDate = $now->copy()->endOfDay();
                    $prevStart = $now->copy()->subDays(59)->startOfDay();
                    $prevEnd = $now->copy()->subDays(30)->endOfDay();
                    break;
                case 'week':
                    $startDate = $now->copy()->startOfWeek();
                    $endDate = $now->copy()->endOfWeek();
                    $prevStart = $now->copy()->subWeek()->startOfWeek();
                    $prevEnd = $now->copy()->subWeek()->endOfWeek();
                    break;
                case 'last_month':
                    $startDate = $now->copy()->subMonth()->startOfMonth();
                    $endDate = $now->copy()->subMonth()->endOfMonth();
                    $prevStart = $now->copy()->subMonths(2)->startOfMonth();
                    $prevEnd = $now->copy()->subMonths(2)->endOfMonth();
                    break;
                case 'year':
                    $startDate = $now->copy()->startOfYear();
                    $endDate = $now->copy()->endOfYear();
                    $prevStart = $now->copy()->subYear()->startOfYear();
                    $prevEnd = $now->copy()->subYear()->endOfYear();
                    break;
                case 'all':
                    $startDate = Carbon::create(max(2024, $now->year - 2), 1, 1)->startOfYear();
                    $endDate = $now->copy()->endOfDay();
                    $prevStart = Carbon::createFromTimestamp(0);
                    $prevEnd = Carbon::createFromTimestamp(0);
                    break;
                case 'month':
                default:
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                    $prevStart = $now->copy()->subMonth()->startOfMonth();
                    $prevEnd = $now->copy()->subMonth()->endOfMonth();
                    break;
            }
        }

        // Biểu thức tổng giá trị phải thanh toán chuẩn toàn hệ thống (đồng bộ DonHangController & PaymentController)
        $grandTotalSql = '(COALESCE(tong_tien, 0) + CASE WHEN COALESCE(khach_tu_tra_cuoc, 0) = 1 THEN 0 ELSE COALESCE(phi_van_chuyen, 0) END)';

        // Tập phiếu YCBG đã chuyển lên Đơn hàng chính thức (khử trùng đồng bộ 100% graduatedQuoteLookup ở DonHang.vue)
        $graduatedQuoteIds = [];
        $graduatedQuoteCodes = [];
        DonHang::query()
            ->select(['yeu_cau_bao_gia_id', 'ghi_chu_khach_hang'])
            ->where(function ($q) {
                $q->whereNotNull('yeu_cau_bao_gia_id')
                  ->orWhere('ghi_chu_khach_hang', 'like', '%YCBG-%');
            })
            ->get()
            ->each(function ($ord) use (&$graduatedQuoteIds, &$graduatedQuoteCodes) {
                if (!empty($ord->yeu_cau_bao_gia_id)) {
                    $graduatedQuoteIds[] = (int) $ord->yeu_cau_bao_gia_id;
                }
                if (!empty($ord->ghi_chu_khach_hang) && preg_match('/YCBG-[^\s|\]]+/', $ord->ghi_chu_khach_hang, $m)) {
                    $graduatedQuoteCodes[] = $m[0];
                }
            });
        $graduatedQuoteIds = array_values(array_unique($graduatedQuoteIds));
        $graduatedQuoteCodes = array_values(array_unique($graduatedQuoteCodes));

        $excludeGraduatedQuotes = function ($query) use ($graduatedQuoteIds, $graduatedQuoteCodes) {
            if (!empty($graduatedQuoteIds)) {
                $query->whereNotIn('id', $graduatedQuoteIds);
            }
            if (!empty($graduatedQuoteCodes)) {
                $query->whereNotIn('ma_yeu_cau', $graduatedQuoteCodes);
            }
            return $query;
        };

        // 1. KPI: TỔNG DOANH THU, THỰC THU & CÒN PHẢI THU COD (Chỉ tính đơn hợp lệ: bỏ đơn hủy trang_thai = 4)
        $salesQuery = DonHang::whereBetween('created_at', [$startDate, $endDate])
            ->where('trang_thai', '!=', 4);
        $totalSales = (float) (clone $salesQuery)
            ->selectRaw("COALESCE(SUM({$grandTotalSql}), 0) as total")
            ->value('total');
        $collectedAmount = (float) (clone $salesQuery)->sum('da_thu');
        $receivableAmount = (float) (clone $salesQuery)
            ->selectRaw("COALESCE(SUM(CASE WHEN {$grandTotalSql} > COALESCE(da_thu, 0) THEN {$grandTotalSql} - COALESCE(da_thu, 0) ELSE 0 END), 0) as rem")
            ->value('rem');

        $prevSales = (float) DonHang::whereBetween('created_at', [$prevStart, $prevEnd])
            ->where('trang_thai', '!=', 4)
            ->selectRaw("COALESCE(SUM({$grandTotalSql}), 0) as total")
            ->value('total');

        $todaySales = (float) DonHang::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('trang_thai', '!=', 4)
            ->selectRaw("COALESCE(SUM({$grandTotalSql}), 0) as total")
            ->value('total');

        $salesGrowth = $prevSales > 0
            ? round((($totalSales - $prevSales) / $prevSales) * 100, 1)
            : ($totalSales > 0 ? 100 : 0);

        // 2. KPI: TỔNG ĐƠN HÀNG (Loại trừ đơn đã hủy để khớp doanh thu)
        $totalOrders = (int) DonHang::whereBetween('created_at', [$startDate, $endDate])
            ->where('trang_thai', '!=', 4)
            ->count();
        $prevOrders = (int) DonHang::whereBetween('created_at', [$prevStart, $prevEnd])
            ->where('trang_thai', '!=', 4)
            ->count();
        $todayOrders = (int) DonHang::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('trang_thai', '!=', 4)
            ->count();
        $ordersGrowth = $prevOrders > 0
            ? round((($totalOrders - $prevOrders) / $prevOrders) * 100, 1)
            : ($totalOrders > 0 ? 100 : 0);

        // Trạng thái vận hành trực tiếp (live) khớp 100% các tab của DonHang.vue:
        // - quoted_quotes: YCBG trang_thai=1 (chưa lên đơn) + DonHang trang_thai=0
        // - processing: DonHang trang_thai=1 + YCBG trang_thai=2 (chưa lên đơn)
        // - shipping: DonHang trang_thai=2
        $liveOrderCounts = DonHang::whereIn('trang_thai', [0, 1, 2])
            ->selectRaw('trang_thai, COUNT(*) as cnt')
            ->groupBy('trang_thai')
            ->pluck('cnt', 'trang_thai');
        $unlinkedApprovedQuotes = (int) $excludeGraduatedQuotes(YeuCauBaoGia::where('trang_thai', 2))->count();
        $awaitingConfirmOrders = (int) ($liveOrderCounts[0] ?? 0);
        $processingOrders = (int) ($liveOrderCounts[1] ?? 0) + $unlinkedApprovedQuotes;
        $shippingOrders = (int) ($liveOrderCounts[2] ?? 0);

        // 3. KPI: YÊU CẦU BÁO GIÁ (Loại trừ báo giá đã hủy trang_thai = 3)
        $totalQuotes = (int) YeuCauBaoGia::whereBetween('created_at', [$startDate, $endDate])
            ->where('trang_thai', '!=', 3)
            ->count();
        $convertedQuotes = (int) YeuCauBaoGia::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('trang_thai', [2, 4])
            ->count();
        $quoteConversionRate = $totalQuotes > 0
            ? round(($convertedQuotes / $totalQuotes) * 100, 1)
            : 0.0;
        $pendingQuotes = (int) $excludeGraduatedQuotes(YeuCauBaoGia::where('trang_thai', 0))->count();
        $todayQuotes = (int) YeuCauBaoGia::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('trang_thai', '!=', 3)
            ->count();
        $prevQuotes = (int) YeuCauBaoGia::whereBetween('created_at', [$prevStart, $prevEnd])
            ->where('trang_thai', '!=', 3)
            ->count();
        $quotesGrowth = $prevQuotes > 0
            ? round((($totalQuotes - $prevQuotes) / $prevQuotes) * 100, 1)
            : ($totalQuotes > 0 ? 100 : 0);

        $depositReportedQuotes = (int) $excludeGraduatedQuotes(
            YeuCauBaoGia::where('trang_thai', 1)
                ->where('da_bao_chuyen_khoan', 1)
                ->whereRaw('COALESCE(da_thu, 0) <= 0')
        )->count();
        $depositReportedOrders = (int) DonHang::whereIn('trang_thai', [0, 1, 2])
            ->where('da_bao_chuyen_khoan', 1)
            ->whereRaw("COALESCE(da_thu, 0) < {$grandTotalSql}")
            ->count();
        $depositReportedCount = $depositReportedQuotes + $depositReportedOrders;

        // 4. KPI: CẢNH BÁO THIẾU HÀNG (chỉ tính kho đang hoạt động trang_thai = 1) & HỖ TRỢ KỸ THUẬT
        $activeTonKhoQuery = TonKho::query()
            ->join('khos', 'ton_khos.id_kho', '=', 'khos.id')
            ->whereNull('khos.deleted_at')
            ->where('khos.trang_thai', 1);

        $replenishStats = (clone $activeTonKhoQuery)
            ->where('ton_khos.so_luong_dang_giu', '>', 0)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(ton_khos.so_luong_dang_giu), 0) as total_qty')
            ->first();
        $itemsNeedReplenish = (int) ($replenishStats->cnt ?? 0);
        $totalQtyNeedReplenish = (int) ($replenishStats->total_qty ?? 0);
        $lowStockCount = (int) (clone $activeTonKhoQuery)
            ->where(function ($q) {
                $q->where('ton_khos.so_luong_dang_giu', '>', 0)
                  ->orWhereRaw('(ton_khos.so_luong_ton - ton_khos.so_luong_dang_giu) <= 2');
            })
            ->count();
        $openPOCount = (int) DonNhapHang::whereIn('trang_thai', [0, 1])->count();
        $newSupportCount = (int) LienHe::where('trang_thai', 'Mới')->count();

        $totalProcurement = (float) DonNhapHang::whereBetween('created_at', [$startDate, $endDate])
            ->where('trang_thai', '!=', 3)
            ->sum('tong_tien');

        // 5. BIỂU ĐỒ DOANH THU & THỰC THU (Cùng thang đo tổng giá trị đơn hàng)
        $buckets = $this->buildChartBuckets($period, $startDate, $endDate, $now);

        $chartStart = $buckets[0]['start'] ?? $startDate;
        $chartEnd = $buckets[count($buckets) - 1]['end'] ?? $endDate;

        $orderRows = DonHang::whereBetween('created_at', [$chartStart, $chartEnd])
            ->where('trang_thai', '!=', 4)
            ->get(['created_at', 'tong_tien', 'phi_van_chuyen', 'khach_tu_tra_cuoc', 'da_thu']);

        $chartCategories = [];
        $salesData = [];
        $collectedData = [];

        foreach ($buckets as $bucket) {
            $chartCategories[] = $bucket['label'];
            $bStartTs = $bucket['start']->timestamp;
            $bEndTs = $bucket['end']->timestamp;

            $sVal = 0.0;
            $cVal = 0.0;
            foreach ($orderRows as $row) {
                $ts = $row->created_at ? $row->created_at->timestamp : 0;
                if ($ts >= $bStartTs && $ts <= $bEndTs) {
                    $shipping = $row->khach_tu_tra_cuoc ? 0.0 : (float) ($row->phi_van_chuyen ?? 0);
                    $sVal += (float) ($row->tong_tien ?? 0) + $shipping;
                    $cVal += (float) ($row->da_thu ?? 0);
                }
            }

            $salesData[] = round($sVal / 1000000, 2);
            $collectedData[] = round($cVal / 1000000, 2);
        }

        // 6. PHÂN BỔ LUỒNG GIAO DỊCH (Khử trùng YCBG đã chuyển thành đơn hàng)
        $orderDist = DonHang::whereBetween('created_at', [$startDate, $endDate])
            ->where('trang_thai', '!=', 4)
            ->selectRaw('trang_thai, COUNT(*) as cnt')
            ->groupBy('trang_thai')
            ->pluck('cnt', 'trang_thai');

        $completedOrderCount = (int) ($orderDist[3] ?? 0);
        $processingOrderCount = (int) (($orderDist[0] ?? 0) + ($orderDist[1] ?? 0) + ($orderDist[2] ?? 0));
        $quoteCount = (int) $excludeGraduatedQuotes(
            YeuCauBaoGia::whereBetween('created_at', [$startDate, $endDate])
                ->where('trang_thai', '!=', 3)
        )->count();

        $totalDist = $completedOrderCount + $processingOrderCount + $quoteCount;
        $distPercentages = [
            'completed' => $totalDist > 0 ? round(($completedOrderCount / $totalDist) * 100, 1) : 0,
            'processing' => $totalDist > 0 ? round(($processingOrderCount / $totalDist) * 100, 1) : 0,
            'quote' => $totalDist > 0 ? round(($quoteCount / $totalDist) * 100, 1) : 0,
        ];

        // 7. GIAO DỊCH GẦN ĐÂY — Khử trùng YCBG đã chuyển thành Đơn hàng & đồng bộ tab với DonHang.vue
        Carbon::setLocale('vi');
        $recentOrders = DonHang::with('khachHang')
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get()
            ->map(function ($order) {
                $statusMap = [
                    0 => ['label' => 'CHỜ XÁC NHẬN', 'class' => 'bg-pastel-warning', 'tab' => 'quoted_quotes'],
                    1 => ['label' => 'ĐANG XỬ LÝ', 'class' => 'bg-pastel-secondary', 'tab' => 'processing'],
                    2 => ['label' => 'ĐANG GIAO', 'class' => 'bg-pastel-info', 'tab' => 'shipping'],
                    3 => ['label' => 'HOÀN TẤT', 'class' => 'bg-pastel-success', 'tab' => 'completed'],
                    4 => ['label' => 'ĐÃ HỦY', 'class' => 'bg-pastel-danger', 'tab' => 'cancelled'],
                ];
                $st = $statusMap[$order->trang_thai] ?? ['label' => 'KHÔNG RÕ', 'class' => 'bg-pastel-secondary', 'tab' => 'all'];
                $name = $order->khachHang ? $order->khachHang->ho_ten : ($order->khach_hang_ten ?? 'Khách mua trực tiếp');
                $phone = $order->khachHang ? $order->khachHang->so_dien_thoai : ($order->khach_hang_sdt ?? 'N/A');
                $shippingFee = $order->khach_tu_tra_cuoc ? 0.0 : (float) ($order->phi_van_chuyen ?? 0);

                return [
                    'id' => $order->id,
                    'type' => 'order',
                    'type_label' => 'ĐƠN HÀNG',
                    'type_badge' => 'bg-pastel-warning',
                    'tab_target' => $st['tab'],
                    'code' => $order->ma_don_hang ?? ('DH-' . $order->id),
                    'customer_name' => $name,
                    'customer_phone' => $phone,
                    'amount' => (float) ($order->tong_tien ?? 0) + $shippingFee,
                    'status_label' => $st['label'],
                    'status_class' => $st['class'],
                    'created_at' => $order->created_at ? $order->created_at->format('d/m/Y H:i') : '',
                    'time_ago' => $order->created_at ? $order->created_at->diffForHumans() : '',
                    '_sort_ts' => $order->created_at ? $order->created_at->timestamp : 0,
                ];
            });

        $recentQuotes = $excludeGraduatedQuotes(YeuCauBaoGia::query())
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get()
            ->map(function ($quote) {
                $statusMap = [
                    0 => ['label' => 'CHỜ BÁO GIÁ', 'class' => 'bg-pastel-warning', 'tab' => 'pending_quotes'],
                    1 => ['label' => 'CHỜ KHÁCH CHỐT', 'class' => 'bg-pastel-info', 'tab' => 'quoted_quotes'],
                    2 => ['label' => 'ĐÃ CHỐT', 'class' => 'bg-pastel-success', 'tab' => 'processing'],
                    3 => ['label' => 'ĐÃ HỦY', 'class' => 'bg-pastel-danger', 'tab' => 'cancelled'],
                    4 => ['label' => 'HOÀN TẤT', 'class' => 'bg-pastel-success', 'tab' => 'completed'],
                ];
                $st = $statusMap[$quote->trang_thai] ?? ['label' => 'CHỜ XỬ LÝ', 'class' => 'bg-pastel-warning', 'tab' => 'pending_quotes'];
                $shippingFee = $quote->khach_tu_tra_cuoc ? 0.0 : (float) ($quote->phi_van_chuyen ?? 0);

                return [
                    'id' => $quote->id,
                    'type' => 'quote',
                    'type_label' => 'BÁO GIÁ',
                    'type_badge' => 'bg-pastel-info',
                    'tab_target' => $st['tab'],
                    'code' => $quote->ma_yeu_cau ?? ('BG-' . $quote->id),
                    'customer_name' => $quote->khach_hang_ten ?? 'Khách yêu cầu báo giá',
                    'customer_phone' => $quote->khach_hang_sdt ?? 'N/A',
                    'amount' => (float) ($quote->tong_tien ?? 0) + ($quote->tong_tien > 0 ? $shippingFee : 0),
                    'status_label' => $st['label'],
                    'status_class' => $st['class'],
                    'created_at' => $quote->created_at ? $quote->created_at->format('d/m/Y H:i') : '',
                    'time_ago' => $quote->created_at ? $quote->created_at->diffForHumans() : '',
                    '_sort_ts' => $quote->created_at ? $quote->created_at->timestamp : 0,
                ];
            });

        $allActivities = collect($recentOrders)
            ->concat($recentQuotes)
            ->sortByDesc('_sort_ts')
            ->values()
            ->take(6)
            ->map(function ($item) {
                unset($item['_sort_ts']);
                return $item;
            })
            ->all();

        // 8. TOP MẶT HÀNG / PHỤ TÙNG BÁN CHẠY TRONG KỲ
        $soldRows = \App\Domain\Sales\Models\ChiTietDonHang::query()
            ->join('don_hangs', 'chi_tiet_don_hangs.id_don_hang', '=', 'don_hangs.id')
            ->whereNull('don_hangs.deleted_at')
            ->where('don_hangs.trang_thai', '!=', 4)
            ->whereBetween('don_hangs.created_at', [$startDate, $endDate])
            ->get([
                'chi_tiet_don_hangs.id_san_pham',
                'chi_tiet_don_hangs.ma_phu_tung',
                'chi_tiet_don_hangs.ten_phu_tung',
                'chi_tiet_don_hangs.model_may',
                'chi_tiet_don_hangs.so_luong',
                'chi_tiet_don_hangs.don_gia',
                'chi_tiet_don_hangs.thanh_tien',
            ]);

        $topSelling = $soldRows
            ->groupBy(function ($row) {
                $code = trim((string) ($row->ma_phu_tung ?? ''));
                $name = trim((string) ($row->ten_phu_tung ?? ''));
                return ($code !== '' ? $code : ('SP-' . ($row->id_san_pham ?? 0))) . '|' . ($name !== '' ? $name : 'Phụ tùng');
            })
            ->map(function ($group) {
                $first = $group->first();
                $code = trim((string) ($first->ma_phu_tung ?? ''));
                $name = trim((string) ($first->ten_phu_tung ?? ''));
                $revenue = $group->sum(function ($row) {
                    $line = (float) ($row->thanh_tien ?? 0);
                    return $line > 0 ? $line : ((int) ($row->so_luong ?? 0) * (float) ($row->don_gia ?? 0));
                });
                return [
                    'code' => $code !== '' ? $code : ('SP-' . ($first->id_san_pham ?? 0)),
                    'name' => $name !== '' ? $name : 'Phụ tùng',
                    'model_may' => (string) ($first->model_may ?? ''),
                    'qty_sold' => (int) $group->sum('so_luong'),
                    'revenue' => (float) $revenue,
                ];
            })
            ->sortByDesc('qty_sold')
            ->values()
            ->take(5)
            ->all();

        return [
            'kpis' => [
                'total_sales' => $totalSales,
                'collected_amount' => $collectedAmount,
                'receivable_amount' => $receivableAmount,
                'total_procurement' => $totalProcurement,
                'sales_today' => $todaySales,
                'sales_growth' => $salesGrowth,

                'total_orders' => $totalOrders,
                'orders_today' => $todayOrders,
                'orders_growth' => $ordersGrowth,
                'awaiting_confirm_orders' => $awaitingConfirmOrders,
                'processing_orders' => $processingOrders,
                'shipping_orders' => $shippingOrders,

                'total_quotes' => $totalQuotes,
                'converted_quotes' => $convertedQuotes,
                'quote_conversion_rate' => $quoteConversionRate,
                'pending_quotes' => $pendingQuotes,
                'deposit_reported_count' => $depositReportedCount,
                'quotes_today' => $todayQuotes,
                'quotes_growth' => $quotesGrowth,

                'items_need_replenish' => $itemsNeedReplenish,
                'total_qty_need_replenish' => $totalQtyNeedReplenish,
                'low_stock_count' => $lowStockCount,
                'open_po_count' => $openPOCount,
                'new_support_count' => $newSupportCount,
            ],
            'revenue_chart' => [
                'categories' => $chartCategories,
                'series' => [
                    [
                        'name' => 'Doanh Thu Bán Hàng (Tr.đ)',
                        'data' => $salesData,
                    ],
                    [
                        'name' => 'Đã Thu / Đặt Cọc (Tr.đ)',
                        'data' => $collectedData,
                    ],
                ],
                'current_period_revenue' => $totalSales,
                'growth_rate' => $salesGrowth,
            ],
            'distribution_chart' => [
                'series' => [$completedOrderCount, $processingOrderCount, $quoteCount],
                'labels' => ['Đơn Hoàn Tất', 'Đơn Đang Xử Lý', 'Yêu Cầu Báo Giá'],
                'percentages' => $distPercentages,
                'counts' => [
                    'completed' => $completedOrderCount,
                    'processing' => $processingOrderCount,
                    'quote' => $quoteCount,
                ],
            ],
            'recent_activities' => $allActivities,
            'top_selling' => $topSelling,
        ];
    }

    private function buildChartBuckets(string $period, Carbon $startDate, Carbon $endDate, Carbon $now): array
    {
        $buckets = [];

        if ($period === 'custom' || in_array($period, ['last_7_days', 'last_30_days', 'last_month', 'yesterday'], true)) {
            $days = $startDate->diffInDays($endDate);
            if ($days === 0) {
                foreach ([['00h - 06h', 0, 6], ['06h - 12h', 6, 12], ['12h - 18h', 12, 18], ['18h - 24h', 18, 24]] as [$label, $hStart, $hEnd]) {
                    $buckets[] = [
                        'label' => $label,
                        'start' => $startDate->copy()->addHours($hStart),
                        'end' => $hEnd === 24 ? $startDate->copy()->endOfDay() : $startDate->copy()->addHours($hEnd)->subSecond(),
                    ];
                }
            } elseif ($days <= 31) {
                for ($d = 0; $d <= $days; $d++) {
                    $day = $startDate->copy()->addDays($d);
                    $buckets[] = [
                        'label' => $day->format('d/m'),
                        'start' => $day->copy()->startOfDay(),
                        'end' => $day->copy()->endOfDay(),
                    ];
                }
            } elseif ($days <= 120) {
                $cursor = $startDate->copy();
                $weekIdx = 1;
                while ($cursor->lte($endDate)) {
                    $wEnd = $cursor->copy()->addDays(6);
                    if ($wEnd->gt($endDate)) {
                        $wEnd = $endDate->copy();
                    }
                    $buckets[] = [
                        'label' => 'T' . $weekIdx . ' (' . $cursor->format('d/m') . '-' . $wEnd->format('d/m') . ')',
                        'start' => $cursor->copy()->startOfDay(),
                        'end' => $wEnd->copy()->endOfDay(),
                    ];
                    $cursor = $wEnd->copy()->addDay();
                    $weekIdx++;
                }
            } else {
                $cursor = $startDate->copy()->startOfMonth();
                while ($cursor->lte($endDate)) {
                    $mEnd = $cursor->copy()->endOfMonth();
                    if ($mEnd->gt($endDate)) {
                        $mEnd = $endDate->copy();
                    }
                    $buckets[] = [
                        'label' => 'T' . $cursor->format('m/y'),
                        'start' => $cursor->copy()->startOfDay(),
                        'end' => $mEnd->copy()->endOfDay(),
                    ];
                    $cursor = $cursor->copy()->addMonth()->startOfMonth();
                }
            }

            return $buckets;
        }

        switch ($period) {
            case 'today':
                foreach ([['00h - 06h', 0, 6], ['06h - 12h', 6, 12], ['12h - 18h', 12, 18], ['18h - 24h', 18, 24]] as [$label, $hStart, $hEnd]) {
                    $buckets[] = [
                        'label' => $label,
                        'start' => $now->copy()->startOfDay()->addHours($hStart),
                        'end' => $hEnd === 24 ? $now->copy()->endOfDay() : $now->copy()->startOfDay()->addHours($hEnd)->subSecond(),
                    ];
                }
                break;

            case 'week':
                $dayNames = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
                $startOfWeek = $now->copy()->startOfWeek();
                for ($d = 0; $d < 7; $d++) {
                    $target = $startOfWeek->copy()->addDays($d);
                    $buckets[] = [
                        'label' => $dayNames[$d] . ' (' . $target->format('d/m') . ')',
                        'start' => $target->copy()->startOfDay(),
                        'end' => $target->copy()->endOfDay(),
                    ];
                }
                break;

            case 'month':
                $daysInMonth = $now->daysInMonth;
                $weeks = [
                    ['Tuần 1 (01-07)', 1, 7],
                    ['Tuần 2 (08-14)', 8, 14],
                    ['Tuần 3 (15-21)', 15, 21],
                    ['Tuần 4 (22-28)', 22, 28],
                ];
                if ($daysInMonth > 28) {
                    $weeks[] = ['Tuần 5 (29-' . $daysInMonth . ')', 29, $daysInMonth];
                }
                foreach ($weeks as [$label, $dStart, $dEnd]) {
                    $buckets[] = [
                        'label' => $label,
                        'start' => $now->copy()->day($dStart)->startOfDay(),
                        'end' => $now->copy()->day($dEnd)->endOfDay(),
                    ];
                }
                break;

            case 'all':
                $currentYear = $now->year;
                $startYear = max(2024, $currentYear - 2);
                for ($y = $startYear; $y <= $currentYear; $y++) {
                    $buckets[] = [
                        'label' => 'Năm ' . $y,
                        'start' => Carbon::create($y, 1, 1)->startOfYear(),
                        'end' => Carbon::create($y, 12, 31)->endOfYear(),
                    ];
                }
                break;

            case 'year':
            default:
                $currentMonthNum = $now->month;
                $currentYear = $now->year;
                for ($m = 1; $m <= $currentMonthNum; $m++) {
                    $buckets[] = [
                        'label' => 'Tháng ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT),
                        'start' => Carbon::create($currentYear, $m, 1)->startOfMonth(),
                        'end' => Carbon::create($currentYear, $m, 1)->endOfMonth(),
                    ];
                }
                break;
        }

        return $buckets;
    }
}
