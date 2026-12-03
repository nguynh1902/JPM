<?php

namespace App\Domain\Communication\Services;

use App\Domain\Communication\Mail\SalesDocumentMail;
use App\Domain\Core\Services\CauHinhService;
use App\Domain\Sales\Models\DonHang;
use App\Domain\Sales\Models\YeuCauBaoGia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Dịch vụ gửi Email Báo giá & Hóa đơn bán hàng (100% miễn phí với Gmail SMTP App Password
 * hoặc bất kỳ SMTP miễn phí nào như Brevo/Resend, cấu hình trực tiếp từ Giao diện Admin):
 * - Tự động dựng runtime SMTP mailer từ Cấu Hình Hệ Thống (mật khẩu mã hóa AES-256).
 * - Người gửi (From / Reply-To): Lấy động từ Cấu Hình Hệ Thống (`company_email` / `smtp_username`).
 * - Người nhận (To): Ưu tiên `khach_hang_email` trên báo giá/đơn hàng, fallback sang Email tài khoản khách.
 */
class DocumentMailService
{
    public function __construct(
        protected CauHinhService $cauHinhService
    ) {}

    /**
     * Lấy thông tin doanh nghiệp & cấu hình email công ty từ Cấu Hình Hệ Thống.
     */
    public function resolveCompanyMailContext(): array
    {
        $settings = $this->cauHinhService->getPublicSettings();
        $smtp = $this->cauHinhService->getMailRuntimeSettings();

        $configuredEmail = trim((string) ($settings['company_email'] ?? ''));
        $fallbackEmail = trim((string) config('mail.from.address', 'no-reply@jpmmarine.vn'));
        $companyEmail = filter_var($configuredEmail, FILTER_VALIDATE_EMAIL)
            ? $configuredEmail
            : (filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL) ? $fallbackEmail : 'no-reply@jpmmarine.vn');

        $companyName = trim((string) ($settings['company_name'] ?? '')) ?: 'JPM Marine — Phụ Tùng Tàu Thủy Nhật Bản';

        $smtpUsername = $smtp['username'] !== '' ? $smtp['username'] : $companyEmail;
        $isDynamicSmtpReady = $smtp['enabled']
            && $smtp['password'] !== ''
            && filter_var($smtpUsername, FILTER_VALIDATE_EMAIL);

        // Với Gmail SMTP miễn phí, Google yêu cầu địa chỉ From khớp tài khoản đăng nhập SMTP;
        // Reply-To luôn trỏ về company_email để khách bấm Trả lời đi thẳng vào email công ty mới nhất.
        $isGmailHost = str_contains(strtolower($smtp['host']), 'gmail.com')
            || str_contains(strtolower($smtp['host']), 'googlemail.com');
        $fromEmail = ($isDynamicSmtpReady && $isGmailHost) ? $smtpUsername : $companyEmail;

        return [
            'email'                 => $companyEmail,
            'from_email'            => $fromEmail,
            'reply_to_email'        => $companyEmail,
            'name'                  => $companyName,
            'hotline'               => trim((string) ($settings['company_hotline'] ?? '0357 993 134')),
            'address'               => trim((string) ($settings['company_address'] ?? '')),
            'smtp'                  => $smtp,
            'smtp_username'         => $smtpUsername,
            'is_dynamic_smtp_ready' => $isDynamicSmtpReady,
            'bank'                  => [
                'bank_name'    => trim((string) ($settings['vietqr_bank_name'] ?? $settings['vietqr_bank_id'] ?? '')),
                'account_no'   => trim((string) ($settings['vietqr_account_no'] ?? '')),
                'account_name' => trim((string) ($settings['vietqr_account_name'] ?? '')),
                'prefix'       => trim((string) ($settings['vietqr_prefix'] ?? 'JPM')),
            ],
        ];
    }

    /**
     * Gửi email văn bản thuần (dùng cho Quên mật khẩu) qua cùng hệ thống SMTP động.
     */
    public function sendPlainEmail(string $toEmail, string $subject, string $body): bool
    {
        $company = $this->resolveCompanyMailContext();
        try {
            $mailer = $this->resolveMailerInstance($company);
            $mailer->raw($body, function ($message) use ($toEmail, $subject, $company) {
                $message->from($company['from_email'], $company['name'])
                    ->replyTo($company['reply_to_email'], $company['name'])
                    ->to($toEmail)
                    ->subject($subject);
            });
            return true;
        } catch (\Throwable $e) {
            Log::warning('[DOCUMENT MAIL] Failed to send plain email', [
                'to'    => $toEmail,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Gửi email kiểm thử thật từ trang Cấu Hình Hệ Thống để Admin xác minh Gmail SMTP hoạt động 100%.
     *
     * @throws \RuntimeException
     */
    public function sendTestEmail(string $toEmail): array
    {
        $company = $this->resolveCompanyMailContext();

        if (!$company['smtp']['enabled']) {
            throw new \RuntimeException('Bạn chưa bật công tắc "Gửi Email Tự Động (SMTP)". Hãy bật lên và bấm Lưu Thay Đổi trước khi gửi thử.');
        }

        if (!$company['is_dynamic_smtp_ready']) {
            throw new \RuntimeException('Chưa đủ thông tin SMTP (cần Email gửi hợp lệ và Mật khẩu ứng dụng 16 ký tự). Vui lòng nhập và bấm Lưu Thay Đổi trước.');
        }

        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $companyHeading = $this->formatCompanyHeading($company['name']);
        $now = now();
        $payload = [
            'isQuote'        => true,
            'docTitle'       => 'BẢNG BÁO GIÁ PHỤ TÙNG',
            'docCodeLabel'   => 'Mã Báo Giá:',
            'docCode'        => 'YCBG-TEST-' . date('His'),
            'issuedAt'       => $now->format('d/m/Y H:i'),
            'createdDate'    => $now->format('d/m/Y'),
            'signatureDate'  => $this->formatSignatureDate($now),
            'expiresAt'      => $now->copy()->addHours(72)->format('d/m/Y H:i'),
            'quoteStatus'    => 1,
            'isPaidFull'     => false,
            'companyHeading' => $companyHeading,
            'siteHost'       => $frontendUrl,
            'logoPath'       => resource_path('assets/emails/jpm-logo-circle.png'),
            'signaturePath'  => resource_path('assets/emails/signature-jpm.png'),
            'inlineStatus'   => [
                'text'  => 'Kết nối SMTP thành công — Hiệu lực bảo lưu giá đến ' . $now->copy()->addHours(72)->format('d/m/Y H:i'),
                'color' => '#16a34a',
            ],
            'company'        => $company,
            'customer'       => [
                'name'    => 'Quản trị viên (Kiểm thử)',
                'phone'   => $company['hotline'],
                'email'   => $toEmail,
                'address' => $company['address'] ?: 'TP. Hồ Chí Minh',
            ],
            'customerNote'   => 'Email kiểm thử giao diện Báo giá & Hóa đơn chuẩn JPM Marine.',
            'techNote'       => '',
            'shipping'       => ['carrier' => '', 'tracking' => ''],
            'items'          => [
                [
                    'name'     => 'Lọc nhớt động cơ thủy Yamaha OEM (Mẫu kiểm thử)',
                    'code'     => '5GH-13440-71',
                    'model'    => 'Yamaha F150 / F200',
                    'qty'      => 2,
                    'price'    => 350000,
                    'subtotal' => 700000,
                ],
            ],
            'totalQuantity'  => 2,
            'summary'        => [
                'subtotal'         => 700000,
                'freight_collect'  => false,
                'shipping_fee'     => 0,
                'grand_total'      => 700000,
                'deposit_required' => 200000,
                'paid'             => 0,
                'remaining'        => 500000,
            ],
            'ctaLabel'       => 'Mở Website JPM Marine',
            'ctaUrl'         => $frontendUrl,
        ];

        $subject = "[{$company['name']}] Kiểm thử kết nối Email Báo Giá & Hóa Đơn";
        $mailer = $this->resolveMailerInstance($company);
        $mailer->to($toEmail)->send(new SalesDocumentMail(
            mailSubject: $subject,
            senderEmail: $company['from_email'],
            senderName: $company['name'],
            viewDataPayload: $payload,
            replyToEmail: $company['reply_to_email'],
        ));

        return [
            'from'     => $company['from_email'],
            'reply_to' => $company['reply_to_email'],
            'to'       => $toEmail,
            'host'     => $company['smtp']['host'],
        ];
    }

    /**
     * Gửi email Phiếu Báo Giá cho khách hàng khi Admin phát hành báo giá chính thức.
     */
    public function sendQuoteEmail(YeuCauBaoGia $quote): bool
    {
        $quote->loadMissing(['chiTiet', 'user']);
        $recipientEmail = $this->resolveRecipientEmail($quote->khach_hang_email, $quote->user?->email);

        if (!$recipientEmail) {
            return false;
        }

        $company = $this->resolveCompanyMailContext();
        $items = $quote->chiTiet->map(function ($ct) {
            $qty = max(1, (int) ($ct->so_luong ?? 1));
            $price = max(0, (float) ($ct->don_gia ?? 0));
            return [
                'name'     => (string) ($ct->ten_phu_tung ?? 'Phụ tùng'),
                'code'     => (string) ($ct->ma_phu_tung ?? ''),
                'model'    => (string) ($ct->model_may ?? ''),
                'qty'      => $qty,
                'price'    => $price,
                'subtotal' => $qty * $price,
            ];
        })->values()->all();

        $subtotal = array_reduce($items, fn($carry, $i) => $carry + $i['subtotal'], 0.0);
        if ($subtotal <= 0 && (float) $quote->tong_tien > 0) {
            $subtotal = (float) $quote->tong_tien;
        }
        $freightCollect = (bool) $quote->khach_tu_tra_cuoc;
        $shippingFee = $freightCollect ? 0.0 : max(0.0, (float) ($quote->phi_van_chuyen ?? 0));
        $grandTotal = $subtotal + $shippingFee;
        $depositRequired = max(0.0, (float) ($quote->tien_coc_yeu_cau ?? 0));
        $paid = max(0.0, (float) ($quote->da_thu ?? 0));

        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $ctaUrl = !empty($quote->token) ? "{$frontendUrl}/bao-gia/{$quote->token}" : "{$frontendUrl}/tra-cuu-don-hang";
        $createdAt = $quote->created_at ?? now();
        $issuedAt = $quote->updated_at ?? $createdAt;
        $expiresAt = $issuedAt->copy()->addHours(72)->format('d/m/Y H:i');
        $quoteStatus = (int) ($quote->trang_thai ?? 1);
        $totalQuantity = array_reduce($items, fn($carry, $i) => $carry + $i['qty'], 0);
        $remainingCod = max(0.0, $grandTotal - ($paid > 0 ? $paid : $depositRequired));

        $inlineStatus = match ($quoteStatus) {
            0 => ['text' => 'Kỹ thuật viên đang kiểm tra tồn kho & lập đơn giá...', 'color' => '#b45309'],
            1 => ['text' => "Hiệu lực bảo lưu giá đến {$expiresAt}", 'color' => '#2563eb'],
            2 => ['text' => 'Quý khách đã xác nhận chốt đơn. Kho JPM đang xử lý.', 'color' => '#16a34a'],
            4 => ['text' => 'Đơn hàng từ báo giá này đã giao thành công & hoàn tất thanh toán.', 'color' => '#16a34a'],
            default => ['text' => 'Báo giá đã hết hiệu lực hoặc đã hủy.', 'color' => '#dc2626'],
        };

        $payload = [
            'isQuote'        => true,
            'docTitle'       => 'BẢNG BÁO GIÁ PHỤ TÙNG',
            'docCodeLabel'   => 'Mã Báo Giá:',
            'docCode'        => (string) $quote->ma_yeu_cau,
            'issuedAt'       => $issuedAt->format('d/m/Y H:i'),
            'createdDate'    => $createdAt->format('d/m/Y'),
            'signatureDate'  => $this->formatSignatureDate($createdAt),
            'expiresAt'      => $quoteStatus === 1 ? $expiresAt : '',
            'quoteStatus'    => $quoteStatus,
            'isPaidFull'     => $quoteStatus === 4,
            'companyHeading' => $this->formatCompanyHeading($company['name']),
            'siteHost'       => $frontendUrl,
            'logoPath'       => resource_path('assets/emails/jpm-logo-circle.png'),
            'signaturePath'  => resource_path('assets/emails/signature-jpm.png'),
            'inlineStatus'   => $inlineStatus,
            'company'        => $company,
            'customer'       => [
                'name'    => (string) ($quote->khach_hang_ten ?? ''),
                'phone'   => (string) ($quote->khach_hang_sdt ?? ''),
                'email'   => $recipientEmail,
                'address' => (string) ($quote->dia_chi_giao_hang ?? ''),
            ],
            'customerNote'   => $this->cleanCustomerNote((string) ($quote->ghi_chu_khach_hang ?? '')),
            'techNote'       => trim((string) ($quote->ghi_chu_zalo ?? '')),
            'shipping'       => [
                'carrier'  => (string) ($quote->ten_don_vi_van_chuyen ?? ''),
                'tracking' => (string) ($quote->ma_van_don ?? ''),
            ],
            'items'          => $items,
            'totalQuantity'  => $totalQuantity,
            'summary'        => [
                'subtotal'         => $subtotal,
                'freight_collect'  => $freightCollect,
                'shipping_fee'     => $shippingFee,
                'grand_total'      => $grandTotal,
                'deposit_required' => $depositRequired,
                'paid'             => $paid,
                'remaining'        => $remainingCod,
            ],
            'ctaLabel'       => 'Xem & Xác Nhận Báo Giá Trực Tuyến',
            'ctaUrl'         => $ctaUrl,
        ];

        $subject = "[{$company['name']}] Phiếu Báo Giá Phụ Tùng #{$quote->ma_yeu_cau}";

        return $this->dispatchMail($recipientEmail, $subject, $company, $payload);
    }

    /**
     * Gửi email Hóa Đơn Bán Hàng cho khách hàng (khi xác nhận cọc hoặc khi hoàn thành đơn hàng).
     */
    public function sendInvoiceEmail(DonHang $order, string $stage = 'deposit_confirmed'): bool
    {
        $order->loadMissing(['chiTiet', 'khachHang.user', 'yeuCauBaoGia.user']);

        $fallbackAccountEmail = $order->khachHang?->user?->email ?? $order->yeuCauBaoGia?->user?->email;
        $orderEmail = $order->khach_hang_email ?: $order->yeuCauBaoGia?->khach_hang_email;
        $recipientEmail = $this->resolveRecipientEmail($orderEmail, $fallbackAccountEmail);

        if (!$recipientEmail) {
            return false;
        }

        $company = $this->resolveCompanyMailContext();
        $items = $order->chiTiet->map(function ($ct) {
            $qty = max(1, (int) ($ct->so_luong ?? 1));
            $price = max(0, (float) ($ct->don_gia ?? 0));
            return [
                'name'     => (string) ($ct->ten_phu_tung ?? 'Phụ tùng'),
                'code'     => (string) ($ct->ma_phu_tung ?? ''),
                'model'    => (string) ($ct->model_may ?? ''),
                'qty'      => $qty,
                'price'    => $price,
                'subtotal' => (float) ($ct->thanh_tien ?? ($qty * $price)),
            ];
        })->values()->all();

        $subtotal = array_reduce($items, fn($carry, $i) => $carry + $i['subtotal'], 0.0);
        if ($subtotal <= 0 && (float) $order->tong_tien > 0) {
            $subtotal = (float) $order->tong_tien;
        }
        $freightCollect = (bool) $order->khach_tu_tra_cuoc;
        $shippingFee = $freightCollect ? 0.0 : max(0.0, (float) ($order->phi_van_chuyen ?? 0));
        $grandTotal = $subtotal + $shippingFee;
        $depositRequired = max(0.0, (float) ($order->tien_coc_yeu_cau ?? 0));
        $paid = max(0.0, (float) ($order->da_thu ?? 0));
        $remaining = max(0.0, $grandTotal - $paid);

        $isCompleted = $stage === 'completed' || (int) $order->trang_thai === 3;
        $orderStatus = $isCompleted ? 3 : (int) ($order->trang_thai ?? 1);
        $effectivePaid = ($isCompleted || (int) ($order->trang_thai_thanh_toan ?? 0) === 2)
            ? max($paid, $grandTotal)
            : $paid;
        $remaining = max(0.0, $grandTotal - $effectivePaid);
        $isPaidFull = $isCompleted || ($grandTotal > 0 && $effectivePaid >= $grandTotal);
        $totalQuantity = array_reduce($items, fn($carry, $i) => $carry + $i['qty'], 0);

        $inlineStatus = match ($orderStatus) {
            3 => ['text' => 'Đơn hàng đã giao thành công & hoàn tất thanh toán.', 'color' => '#16a34a'],
            4 => ['text' => 'Đơn hàng đã hủy.', 'color' => '#dc2626'],
            2 => ['text' => 'Đơn hàng đang trên đường giao đến Quý khách.', 'color' => '#2563eb'],
            1 => [
                'text'  => ($effectivePaid > 0 && $remaining > 0)
                    ? ('Đã nhận cọc ' . number_format($effectivePaid, 0, ',', '.') . ' đ. Kho JPM đang xử lý.')
                    : 'Đã xác nhận đơn hàng. Kho JPM đang xử lý.',
                'color' => '#16a34a',
            ],
            default => ['text' => 'Đơn hàng đang chờ xác nhận thanh toán / tiền cọc.', 'color' => '#b45309'],
        };

        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $ctaUrl = "{$frontendUrl}/don-hang/{$order->ma_don_hang}";
        $createdAt = $order->created_at ?? now();

        $payload = [
            'isQuote'        => false,
            'docTitle'       => 'HÓA ĐƠN BÁN HÀNG',
            'docCodeLabel'   => 'Mã Đơn Hàng:',
            'docCode'        => (string) $order->ma_don_hang,
            'issuedAt'       => ($order->updated_at ?? $createdAt)->format('d/m/Y H:i'),
            'createdDate'    => $createdAt->format('d/m/Y'),
            'signatureDate'  => $this->formatSignatureDate($createdAt),
            'expiresAt'      => '',
            'quoteStatus'    => null,
            'isPaidFull'     => $isPaidFull,
            'companyHeading' => $this->formatCompanyHeading($company['name']),
            'siteHost'       => $frontendUrl,
            'logoPath'       => resource_path('assets/emails/jpm-logo-circle.png'),
            'signaturePath'  => resource_path('assets/emails/signature-jpm.png'),
            'inlineStatus'   => $inlineStatus,
            'company'        => $company,
            'customer'       => [
                'name'    => (string) ($order->khach_hang_ten ?? ''),
                'phone'   => (string) ($order->khach_hang_sdt ?? ''),
                'email'   => $recipientEmail,
                'address' => (string) ($order->dia_chi_text ?? ''),
            ],
            'customerNote'   => $this->cleanCustomerNote((string) ($order->ghi_chu_khach_hang ?? '')),
            'techNote'       => trim((string) ($order->ghi_chu_zalo ?? $order->yeuCauBaoGia?->ghi_chu_zalo ?? '')),
            'shipping'       => [
                'carrier'  => (string) ($order->ten_don_vi_van_chuyen ?? ''),
                'tracking' => (string) ($order->ma_van_don ?? ''),
            ],
            'items'          => $items,
            'totalQuantity'  => $totalQuantity,
            'summary'        => [
                'subtotal'         => $subtotal,
                'freight_collect'  => $freightCollect,
                'shipping_fee'     => $shippingFee,
                'grand_total'      => $grandTotal,
                'deposit_required' => $depositRequired,
                'paid'             => $effectivePaid,
                'remaining'        => $remaining,
            ],
            'ctaLabel'       => 'Xem Chi Tiết & In Hóa Đơn',
            'ctaUrl'         => $ctaUrl,
        ];

        $subjectPrefix = $isCompleted ? 'Hóa Đơn Hoàn Thành Đơn Hàng' : 'Xác Nhận Cọc & Hóa Đơn Đơn Hàng';
        $subject = "[{$company['name']}] {$subjectPrefix} #{$order->ma_don_hang}";

        return $this->dispatchMail($recipientEmail, $subject, $company, $payload);
    }

    private function formatCompanyHeading(string $companyName): string
    {
        $clean = trim($companyName);
        if ($clean === '') {
            return 'JPM MARINE — LINH KIỆN CANO - TÀU THUYỀN NHẬT BẢN';
        }
        $upper = mb_strtoupper($clean, 'UTF-8');
        if (str_contains($upper, 'LINH KIỆN') || str_contains($upper, 'TÀU THUYỀN')) {
            return $upper;
        }
        return "{$upper} — LINH KIỆN CANO - TÀU THUYỀN NHẬT BẢN";
    }

    private function formatSignatureDate(\DateTimeInterface $date): string
    {
        return 'Ngày ' . $date->format('d') . ' tháng ' . $date->format('m') . ' năm ' . $date->format('Y');
    }

    private function cleanCustomerNote(string $note): string
    {
        $cleaned = preg_replace('/\[?Chuyển từ Báo giá #[A-Z0-9-]+\]?\s*\|?\s*/iu', '', $note);
        $cleaned = preg_replace('/Báo giá #[A-Z0-9-]+\s*[-|:]?\s*/iu', '', (string) $cleaned);
        return trim((string) $cleaned);
    }

    private function resolveMailerInstance(array $company)
    {
        if (!empty($company['is_dynamic_smtp_ready'])) {
            $smtp = $company['smtp'];
            $scheme = $smtp['encryption'] === 'ssl' ? 'smtps' : 'smtp';

            return Mail::build([
                'transport'  => 'smtp',
                'scheme'     => $scheme,
                'host'       => $smtp['host'],
                'port'       => $smtp['port'],
                'encryption' => $smtp['encryption'] ?: null,
                'username'   => $company['smtp_username'],
                'password'   => $smtp['password'],
                'timeout'    => 15,
            ]);
        }

        return Mail::mailer();
    }

    private function resolveRecipientEmail(?string $orderEmail, ?string $accountEmail): ?string
    {
        $primary = trim((string) $orderEmail);
        if ($primary !== '' && filter_var($primary, FILTER_VALIDATE_EMAIL)) {
            return $primary;
        }
        $fallback = trim((string) $accountEmail);
        if ($fallback !== '' && filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
            return $fallback;
        }
        return null;
    }

    private function dispatchMail(
        string $recipientEmail,
        string $subject,
        array $company,
        array $payload
    ): bool {
        try {
            $mailer = $this->resolveMailerInstance($company);
            $mailer->to($recipientEmail)->send(new SalesDocumentMail(
                mailSubject: $subject,
                senderEmail: $company['from_email'],
                senderName: $company['name'],
                viewDataPayload: $payload,
                replyToEmail: $company['reply_to_email'],
            ));

            Log::info('[DOCUMENT MAIL] Sent sales document email', [
                'transport' => !empty($company['is_dynamic_smtp_ready']) ? ('dynamic_smtp:' . $company['smtp']['host']) : config('mail.default'),
                'from'      => $company['from_email'],
                'reply_to'  => $company['reply_to_email'],
                'to'        => $recipientEmail,
                'subject'   => $subject,
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('[DOCUMENT MAIL] Failed to send sales document email', [
                'from'    => $company['from_email'],
                'to'      => $recipientEmail,
                'subject' => $subject,
                'error'   => $e->getMessage(),
            ]);
            return false;
        }
    }
}
