<?php

namespace App\Domain\Sales\Services;

use App\Domain\Communication\Services\NotificationService;
use App\Domain\Core\Models\CauHinh;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\GiaoDichThanhToan;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VietQRService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Lấy cấu hình tài khoản ngân hàng (Ưu tiên đọc từ CSDL Cấu Hình Hệ Thống, fallback về .env)
     */
    public function getBankConfig(): array
    {
        $dbConfigs = Cache::remember('vietqr_bank_config', 300, function () {
            try {
                return CauHinh::whereIn('khoa_cau_hinh', [
                    'vietqr_bank_id',
                    'vietqr_bank_name',
                    'vietqr_account_no',
                    'vietqr_account_name',
                    'vietqr_template',
                    'vietqr_prefix',
                ])->pluck('gia_tri', 'khoa_cau_hinh')->toArray();
            } catch (\Throwable $e) {
                return [];
            }
        });

        $rawTemplate = !empty($dbConfigs['vietqr_template']) ? trim((string) $dbConfigs['vietqr_template']) : (string) config('services.vietqr.template', 'compact');
        $template = in_array($rawTemplate, ['compact', 'qr_only'], true) ? $rawTemplate : 'compact';

        $rawPrefix = !empty($dbConfigs['vietqr_prefix']) ? (string) $dbConfigs['vietqr_prefix'] : 'JPM';
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($rawPrefix))) ?: 'JPM';

        return [
            'bank_id'      => !empty($dbConfigs['vietqr_bank_id']) ? $dbConfigs['vietqr_bank_id'] : config('services.vietqr.bank_id', 'STB'),
            'bank_name'    => !empty($dbConfigs['vietqr_bank_name']) ? $dbConfigs['vietqr_bank_name'] : config('services.vietqr.bank_name', 'Sacombank'),
            'account_no'   => !empty($dbConfigs['vietqr_account_no']) ? $dbConfigs['vietqr_account_no'] : config('services.vietqr.account_no', '0357993134'),
            'account_name' => !empty($dbConfigs['vietqr_account_name']) ? $dbConfigs['vietqr_account_name'] : config('services.vietqr.account_name', 'NGUYEN THANH VIET'),
            'template'     => $template,
            'prefix'       => $prefix,
        ];
    }

    public static function clearBankConfigCache(): void
    {
        Cache::forget('vietqr_bank_config');
    }

    private function buildQrUrl(array $bankCfg, float $amount, string $transferContent): string
    {
        $query = [
            'addInfo'     => $transferContent,
            'accountName' => $bankCfg['account_name'],
        ];
        $intAmount = (int) round($amount);
        if ($intAmount > 0) {
            $query = ['amount' => $intAmount] + $query;
        }

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?%s',
            $bankCfg['bank_id'],
            $bankCfg['account_no'],
            $bankCfg['template'],
            http_build_query($query, '', '&', PHP_QUERY_RFC3986)
        );
    }

    /**
     * Sinh thông tin mã VietQR cho Đơn hàng
     */
    public function generateDonHangQR(DonHang $donHang, string $type = 'auto'): array
    {
        $bankCfg = $this->getBankConfig();
        $bankId = $bankCfg['bank_id'];
        $bankName = $bankCfg['bank_name'];
        $accountNo = $bankCfg['account_no'];
        $accountName = $bankCfg['account_name'];

        $shippingFee = $donHang->khach_tu_tra_cuoc ? 0 : (float)($donHang->phi_van_chuyen ?? 0);
        $totalOrder = (float)($donHang->tong_tien + $shippingFee);
        $daThu = (float)($donHang->da_thu ?? 0);
        $tienCoc = (float)($donHang->tien_coc_yeu_cau ?? 0);

        $isDeposit = false;
        $prefix = $bankCfg['prefix'];
        if ($type === 'deposit' || ($type === 'auto' && $tienCoc > 0 && $daThu < $tienCoc)) {
            $amount = max(0, $tienCoc - $daThu);
            $isDeposit = true;
            $transferContent = "{$prefix} " . $donHang->ma_don_hang;
        } else {
            $amount = max(0, $totalOrder - $daThu);
            $transferContent = "{$prefix} " . $donHang->ma_don_hang;
        }

        $qrUrl = $this->buildQrUrl($bankCfg, $amount, $transferContent);

        $isPaid = ($daThu >= $totalOrder && $totalOrder > 0);
        $isDepositPaid = ($daThu >= $tienCoc && $tienCoc > 0);

        return [
            'success' => true,
            'qr_url' => $qrUrl,
            'bank_id' => $bankId,
            'bank_name' => $bankName,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => $amount,
            'amount_formatted' => number_format($amount, 0, ',', '.') . ' đ',
            'transfer_content' => $transferContent,
            'is_deposit' => $isDeposit,
            'is_deposit_paid' => $isDepositPaid,
            'is_paid' => $isPaid,
            'order_code' => $donHang->ma_don_hang,
            'total_order' => $totalOrder,
            'deposit_required' => $tienCoc,
            'paid_amount' => $daThu,
            'remaining_amount' => max(0, $totalOrder - $daThu),
            'order_status' => $donHang->trang_thai,
            'payment_status' => $donHang->trang_thai_thanh_toan,
        ];
    }

    /**
     * Sinh thông tin mã VietQR tiền cọc cho Yêu cầu báo giá
     */
    public function generateBaoGiaQR(YeuCauBaoGia $quote): array
    {
        $bankCfg = $this->getBankConfig();
        $bankId = $bankCfg['bank_id'];
        $bankName = $bankCfg['bank_name'];
        $accountNo = $bankCfg['account_no'];
        $accountName = $bankCfg['account_name'];

        $tienCoc = (float)($quote->tien_coc_yeu_cau ?? 0);
        $shippingFee = $quote->khach_tu_tra_cuoc ? 0.0 : (float)($quote->phi_van_chuyen ?? 0);
        $tongTien = (float)($quote->tong_tien ?? 0) + $shippingFee;
        $daThu = (float)($quote->da_thu ?? 0);
        $targetAmount = $tienCoc > 0 ? $tienCoc : $tongTien;
        $amount = max(0, $targetAmount - $daThu);

        $prefix = $bankCfg['prefix'];
        $transferContent = "{$prefix} " . $quote->ma_yeu_cau;

        $qrUrl = $this->buildQrUrl($bankCfg, $amount, $transferContent);

        $isDepositPaid = ((int)$quote->trang_thai === 2 || ($quote->tien_coc_yeu_cau > 0 && ($quote->da_thu ?? 0) >= $quote->tien_coc_yeu_cau));

        return [
            'success' => true,
            'qr_url' => $qrUrl,
            'bank_id' => $bankId,
            'bank_name' => $bankName,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => $amount,
            'amount_formatted' => number_format($amount, 0, ',', '.') . ' đ',
            'transfer_content' => $transferContent,
            'quote_code' => $quote->ma_yeu_cau,
            'total_amount' => $tongTien,
            'deposit_required' => $tienCoc,
            'is_deposit_paid' => $isDepositPaid,
            'quote_status' => $quote->trang_thai,
        ];
    }

    /**
     * Webhook tự động đối soát tiền chuyển khoản
     */
    public function reconcileWebhook(array $payload): array
    {
        $amountIn = (float)($payload['amountIn'] ?? $payload['transferAmount'] ?? $payload['amount'] ?? 0);
        $content = (string)($payload['transactionContent'] ?? $payload['content'] ?? $payload['description'] ?? '');
        $refNumber = (string)($payload['referenceNumber'] ?? $payload['id'] ?? ('REF_' . time()));
        $accountNo = (string)($payload['accountNumber'] ?? $payload['account_no'] ?? '');
        $gateway = (string)($payload['gateway'] ?? 'VietQR Bank');
        $transactionDate = isset($payload['transactionDate']) ? date('Y-m-d H:i:s', strtotime($payload['transactionDate'])) : now();

        Log::info("[VIETQR RECONCILIATION] Received payload: Ref={$refNumber}, Amount={$amountIn}, Content='{$content}'");

        if ($amountIn <= 0) {
            return ['success' => false, 'message' => 'Số tiền giao dịch không hợp lệ'];
        }

        // Bóc tách mã Đơn hàng (DH...) hoặc Mã Yêu cầu báo giá (YCBG...) từ nội dung chuyển khoản
        [$matchedOrderCode, $matchedQuoteCode] = $this->resolveMatchedDocumentCodes($content);

        $notifyOrder = null;

        $result = DB::transaction(function () use (
            $amountIn, $content, $refNumber, $accountNo, $gateway, $transactionDate, $matchedOrderCode, $matchedQuoteCode, $payload, &$notifyOrder
        ) {
            // Kiểm tra chống duplicate Webhook bên trong transaction với lockForUpdate
            $existingTx = GiaoDichThanhToan::where('ma_giao_dich', $refNumber)->lockForUpdate()->first();
            if ($existingTx) {
                return [
                    'success' => true,
                    'message' => 'Giao dịch đã được đối soát trước đó',
                    'transaction_id' => $existingTx->id,
                ];
            }

            // 1. Trường hợp khớp Đơn hàng (DonHang)
            if ($matchedOrderCode) {
                $order = DonHang::where('ma_don_hang', $matchedOrderCode)->lockForUpdate()->first();
                if ($order && (int) $order->trang_thai !== 4) {
                    $order->da_thu = (float)($order->da_thu ?? 0) + $amountIn;
                    $shippingFee = $order->khach_tu_tra_cuoc ? 0 : (float)($order->phi_van_chuyen ?? 0);
                    $totalRequired = (float)($order->tong_tien + $shippingFee);
                    $depositRequired = (float)($order->tien_coc_yeu_cau ?? 0);

                    if ($totalRequired > 0 && $order->da_thu >= $totalRequired) {
                        $order->trang_thai_thanh_toan = 2; // 2 = Đã thanh toán 100%
                        if ((int)$order->trang_thai === 0) {
                            $order->trang_thai = 1; // Đang xử lý
                        }
                    } elseif ($depositRequired > 0 && $order->da_thu >= $depositRequired) {
                        $order->trang_thai_thanh_toan = 1; // 1 = Đã đặt cọc đủ mức yêu cầu
                        if ((int)$order->trang_thai === 0) {
                            $order->trang_thai = 1; // Đang xử lý
                        }
                    }
                    $order->save();

                    // Ghi log giao dịch
                    $tx = GiaoDichThanhToan::create([
                        'gateway' => $gateway,
                        'ma_giao_dich' => $refNumber,
                        'so_tai_khoan' => $accountNo,
                        'so_tien' => $amountIn,
                        'noi_dung' => $content,
                        'loai_doi_tuong' => 'don_hang',
                        'id_doi_tuong' => $order->id,
                        'ma_tham_chieu' => $order->ma_don_hang,
                        'trang_thai' => 'Thành công',
                        'du_lieu_raw' => $payload,
                        'ngay_giao_dich' => $transactionDate,
                    ]);

                    // Đánh dấu để gửi thông báo SAU khi DB transaction commit
                    $notifyOrder = $order;

                    return [
                        'success' => true,
                        'matched' => 'don_hang',
                        'order_code' => $order->ma_don_hang,
                        'paid_added' => $amountIn,
                        'total_paid' => $order->da_thu,
                        'payment_status' => $order->trang_thai_thanh_toan,
                        'order_status' => $order->trang_thai,
                        'transaction_id' => $tx->id,
                    ];
                }
            }

            // 2. Trường hợp khớp Yêu cầu báo giá (YeuCauBaoGia)
            if ($matchedQuoteCode) {
                $quote = YeuCauBaoGia::where('ma_yeu_cau', $matchedQuoteCode)->lockForUpdate()->first();
                if ($quote && (int) $quote->trang_thai !== 3) {
                    $quote->da_thu = (float)($quote->da_thu ?? 0) + $amountIn;
                    $depositReq = (float)($quote->tien_coc_yeu_cau ?? 0);
                    $quoteShipping = $quote->khach_tu_tra_cuoc ? 0.0 : (float)($quote->phi_van_chuyen ?? 0);
                    $quoteTotal = (float)($quote->tong_tien ?? 0) + $quoteShipping;
                    $threshold = $depositReq > 0 ? $depositReq : $quoteTotal;
                    if ($threshold > 0 && $quote->da_thu >= $threshold && (int) $quote->trang_thai < 2) {
                        $quote->trang_thai = 2; // Đã chốt / Đã cọc
                    }
                    $quote->save();

                    $tx = GiaoDichThanhToan::create([
                        'gateway' => $gateway,
                        'ma_giao_dich' => $refNumber,
                        'so_tai_khoan' => $accountNo,
                        'so_tien' => $amountIn,
                        'noi_dung' => $content,
                        'loai_doi_tuong' => 'yeu_cau_bao_gia',
                        'id_doi_tuong' => $quote->id,
                        'ma_tham_chieu' => $quote->ma_yeu_cau,
                        'trang_thai' => 'Thành công',
                        'du_lieu_raw' => $payload,
                        'ngay_giao_dich' => $transactionDate,
                    ]);

                    return [
                        'success' => true,
                        'matched' => 'yeu_cau_bao_gia',
                        'quote_code' => $quote->ma_yeu_cau,
                        'paid_added' => $amountIn,
                        'total_paid' => $quote->da_thu,
                        'quote_status' => $quote->trang_thai,
                        'transaction_id' => $tx->id,
                    ];
                }
            }

            // 3. Trường hợp không tìm thấy đơn khớp (Lưu lại để kế toán đối soát thủ công)
            $unmatchedTx = GiaoDichThanhToan::create([
                'gateway' => $gateway,
                'ma_giao_dich' => $refNumber,
                'so_tai_khoan' => $accountNo,
                'so_tien' => $amountIn,
                'noi_dung' => $content,
                'loai_doi_tuong' => 'khac',
                'id_doi_tuong' => null,
                'ma_tham_chieu' => $matchedOrderCode ?: ($matchedQuoteCode ?: 'UNKNOWN'),
                'trang_thai' => 'Không khớp',
                'du_lieu_raw' => $payload,
                'ngay_giao_dich' => $transactionDate,
            ]);

            return [
                'success' => false,
                'matched' => 'none',
                'message' => 'Không tìm thấy đơn hàng hoặc báo giá khớp với nội dung chuyển khoản',
                'transaction_id' => $unmatchedTx->id,
            ];
        });

        // Gửi SMS / Zalo ZNS xác nhận NGOÀI DB::transaction để không giữ DB lock
        if ($notifyOrder) {
            try {
                $this->notificationService->sendDepositConfirmedToCustomer($notifyOrder, $amountIn);
            } catch (\Throwable $e) {
                Log::error("[VIETQR NOTIFY ERROR] Order {$notifyOrder->ma_don_hang}: " . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * Bóc tách an toàn mã Đơn hàng (DH...) hoặc Yêu cầu báo giá (YCBG...) từ nội dung sao kê.
     * Yêu cầu ranh giới từ và có ít nhất 1 chữ số để không bắt nhầm tiền tố hoặc chữ rác ngân hàng.
     *
     * @return array{0: ?string, 1: ?string}
     */
    protected function resolveMatchedDocumentCodes(string $content): array
    {
        $matchedOrderCode = null;
        if (preg_match_all('/(?<![A-Z0-9])(DH[0-9A-Z_-]*\d[0-9A-Z_-]*)/i', $content, $orderMatches)) {
            $candidates = array_values(array_unique(array_filter(array_map(
                fn ($raw) => trim(strtoupper((string) $raw), '-_'),
                $orderMatches[1] ?? []
            ))));
            foreach ($candidates as $candidate) {
                if (DonHang::where('ma_don_hang', $candidate)->exists()) {
                    $matchedOrderCode = $candidate;
                    break;
                }
            }
            $matchedOrderCode ??= ($candidates[0] ?? null);
        }

        $matchedQuoteCode = null;
        if (preg_match_all('/(?<![A-Z0-9])(YCBG[0-9A-Z_-]*\d[0-9A-Z_-]*)/i', $content, $quoteMatches)) {
            $candidates = array_values(array_unique(array_filter(array_map(
                fn ($raw) => trim(strtoupper((string) $raw), '-_'),
                $quoteMatches[1] ?? []
            ))));
            foreach ($candidates as $candidate) {
                if (YeuCauBaoGia::where('ma_yeu_cau', $candidate)->exists()) {
                    $matchedQuoteCode = $candidate;
                    break;
                }
            }
            $matchedQuoteCode ??= ($candidates[0] ?? null);
        }

        return [$matchedOrderCode, $matchedQuoteCode];
    }
}
