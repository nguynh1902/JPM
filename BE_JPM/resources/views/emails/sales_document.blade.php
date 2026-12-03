@php
  $logoSrc = null;
  if (!empty($logoPath) && is_file($logoPath)) {
      $logoBytes = @file_get_contents($logoPath);
      if ($logoBytes !== false && $logoBytes !== '') {
          $logoSrc = isset($message)
              ? $message->embedData($logoBytes, 'jpm-logo-circle.png', 'image/png')
              : 'data:image/png;base64,' . base64_encode($logoBytes);
      }
  }

  $signatureSrc = null;
  if (!empty($signaturePath) && is_file($signaturePath)) {
      $sigBytes = @file_get_contents($signaturePath);
      if ($sigBytes !== false && $sigBytes !== '') {
          $signatureSrc = isset($message)
              ? $message->embedData($sigBytes, 'signature-jpm.png', 'image/png')
              : 'data:image/png;base64,' . base64_encode($sigBytes);
      }
  }

  $totalQty = $totalQuantity ?? array_reduce($items ?? [], fn($c, $i) => $c + max(1, (int) ($i['qty'] ?? 1)), 0);
  $subtotalVal = (float) ($summary['subtotal'] ?? 0);
  $freightCollect = !empty($summary['freight_collect']);
  $shippingFee = (float) ($summary['shipping_fee'] ?? 0);
  $grandTotal = (float) ($summary['grand_total'] ?? 0);
  $depositRequired = (float) ($summary['deposit_required'] ?? 0);
  $paidVal = (float) ($summary['paid'] ?? 0);
  $remainingVal = (float) ($summary['remaining'] ?? 0);
  $paidFull = !empty($isPaidFull);
  $qStatus = $quoteStatus ?? null;
  $companyShortName = trim((string) ($company['name'] ?? 'JPM Marine'));
  $headingText = $companyHeading ?? (mb_strtoupper($companyShortName, 'UTF-8') . ' — LINH KIỆN CANO - TÀU THUYỀN NHẬT BẢN');
  $codeLabel = $docCodeLabel ?? ($isQuote ? 'Mã Báo Giá:' : 'Mã Đơn Hàng:');
  $createdDateStr = $createdDate ?? ($issuedAt ?? now()->format('d/m/Y'));
  $sigDateStr = $signatureDate ?? ('Ngày ' . now()->format('d') . ' tháng ' . now()->format('m') . ' năm ' . now()->format('Y'));
  $statusLine = $inlineStatus ?? [
      'text'  => $isQuote ? 'Báo giá phụ tùng chính hãng JPM Marine.' : 'Hóa đơn bán hàng chính thức từ JPM Marine.',
      'color' => '#2563eb',
  ];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $docTitle }} #{{ $docCode }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Inter, Roboto, Helvetica, Arial, sans-serif; color:#0f172a; -webkit-font-smoothing:antialiased;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:28px 12px;">
    <tr>
      <td align="center">
        <!-- TỜ CHỨNG TỪ JPM (.exdoc-sheet — ĐỒNG BỘ 100% TRANG BÁO GIÁ & HÓA ĐƠN WEB, KHÔNG KÈM MÃ QR) -->
        <table role="presentation" width="760" cellspacing="0" cellpadding="0" border="0" style="max-width:760px; width:100%; background-color:#ffffff; border:1px solid #cbd5e1; border-radius:8px; box-shadow:0 4px 20px rgba(15, 23, 42, 0.06);">
          <tr>
            <td style="padding:32px 38px 28px 38px;">

              <!-- 1. TOP HEADER: LOGO TRÒN JPM + THÔNG TIN ĐƠN VỊ -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:8px;">
                <tr>
                  <td valign="middle" width="94" style="width:94px; padding-right:16px;">
                    @if($logoSrc)
                      <img src="{{ $logoSrc }}" alt="JPM Logo" width="78" height="78" style="display:block; width:78px; height:78px; border-radius:50%; border:0;">
                    @else
                      <table role="presentation" width="78" height="78" cellspacing="0" cellpadding="0" border="0" style="width:78px; height:78px; background-color:#0f172a; border-radius:50%;">
                        <tr>
                          <td align="center" valign="middle" style="color:#ffffff; font-size:15px; font-weight:800; letter-spacing:2px;">JPM</td>
                        </tr>
                      </table>
                    @endif
                  </td>
                  <td valign="middle">
                    <div style="font-size:16.5px; font-weight:800; color:#0f172a; letter-spacing:-0.01em; line-height:1.35; margin-bottom:4px;">
                      {{ $headingText }}
                    </div>
                    <div style="font-size:13px; color:#334155; line-height:1.5; margin-bottom:2px;">
                      @if(!empty($siteHost))
                        <span style="color:#64748b;">Website:</span>
                        <span style="color:#334155;">{{ $siteHost }}</span>
                      @endif
                      @if(!empty($siteHost) && !empty($company['email']))
                        <span style="color:#cbd5e1; padding:0 6px;">&middot;</span>
                      @endif
                      @if(!empty($company['email']))
                        <span style="color:#64748b;">Email:</span>
                        <span style="color:#334155;">{{ $company['email'] }}</span>
                      @endif
                    </div>
                    <div style="font-size:13px; color:#334155; line-height:1.5;">
                      @if(!empty($company['hotline']))
                        <span style="color:#64748b;">ĐT/Zalo:</span>
                        <strong style="color:#0f172a;">{{ $company['hotline'] }}</strong>
                      @endif
                      @if(!empty($company['hotline']) && !empty($company['address']))
                        <span style="color:#cbd5e1; padding:0 6px;">&middot;</span>
                      @endif
                      @if(!empty($company['address']))
                        <span style="color:#334155;">{{ $company['address'] }}</span>
                      @endif
                    </div>
                  </td>
                </tr>
              </table>

              <!-- 2. TIÊU ĐỀ CHỨNG TỪ CĂN GIỮA -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td align="center" style="padding:14px 0 20px 0;">
                    <div style="font-size:25px; font-weight:800; color:#0A1128; letter-spacing:0.6px; text-transform:uppercase; line-height:1.25;">
                      {{ $docTitle }}
                    </div>
                  </td>
                </tr>
              </table>

              <!-- 3. THÔNG TIN KHÁCH HÀNG & GIAO NHẬN (DẠNG HÀNG NGANG GỌN CHUẨN PHIẾU WEB) -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:14px;">
                <tr>
                  <td style="padding:3px 0; font-size:14px; line-height:1.6;">
                    <span style="color:#64748b; font-weight:500;">Tên khách hàng:</span>&nbsp;<strong style="font-size:15px; font-weight:700; color:#0A1128;">{{ $customer['name'] ?: 'Quý khách hàng' }}</strong>
                    @if(!empty($customer['phone']))
                      <span style="display:inline-block; width:22px;">&nbsp;</span>
                      <span style="color:#64748b; font-weight:500;">SĐT:</span>&nbsp;<strong style="color:#0f172a; font-weight:700;">{{ $customer['phone'] }}</strong>
                    @endif
                    @if(!empty($customer['email']))
                      <span style="display:inline-block; width:22px;">&nbsp;</span>
                      <span style="color:#64748b; font-weight:500;">Email:</span>&nbsp;<span style="color:#0f172a; font-weight:600;">{{ $customer['email'] }}</span>
                    @endif
                  </td>
                </tr>
                <tr>
                  <td style="padding:3px 0; font-size:14px; line-height:1.6;">
                    <span style="color:#64748b; font-weight:500;">Địa chỉ nhận hàng:</span>&nbsp;@if(!empty($customer['address']))<span style="color:#0f172a; font-weight:600;">{{ $customer['address'] }}</span>@else<span style="color:#94a3b8; font-style:italic;">Chưa cập nhật địa chỉ giao hàng</span>@endif
                  </td>
                </tr>
                @if(!empty($shipping['carrier']) || !empty($shipping['tracking']))
                  <tr>
                    <td style="padding:3px 0; font-size:14px; line-height:1.6;">
                      @if(!empty($shipping['carrier']))
                        <span style="color:#64748b; font-weight:500;">Đơn vị vận chuyển:</span>&nbsp;<span style="color:#0f172a; font-weight:600;">{{ $shipping['carrier'] }}</span>
                      @endif
                      @if(!empty($shipping['carrier']) && !empty($shipping['tracking']))
                        <span style="display:inline-block; width:22px;">&nbsp;</span>
                      @endif
                      @if(!empty($shipping['tracking']))
                        <span style="color:#64748b; font-weight:500;">Mã vận đơn:</span>&nbsp;<strong style="color:#0369a1; font-weight:700;">{{ $shipping['tracking'] }}</strong>
                      @endif
                    </td>
                  </tr>
                @endif
                @if(!empty($customerNote))
                  <tr>
                    <td style="padding:3px 0; font-size:14px; line-height:1.6;">
                      <span style="color:#64748b; font-weight:500;">Ghi chú khách hàng:</span>&nbsp;<span style="color:#0f172a; font-weight:600;">{{ $customerNote }}</span>
                    </td>
                  </tr>
                @endif
              </table>

              <!-- THANH TRẠNG THÁI + NGÀY LẬP & MÃ CHỨNG TỪ NGAY TRÊN MÉP BẢNG -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:8px;">
                <tr>
                  <td valign="middle" style="font-size:13px; font-weight:600; color:{{ $statusLine['color'] }}; padding-right:12px;">
                    {{ $statusLine['text'] }}
                  </td>
                  <td valign="middle" align="right" style="font-size:13px; color:#334155; white-space:nowrap;">
                    <span>Ngày lập: <strong style="color:#0f172a;">{{ $createdDateStr }}</strong></span>
                    <span style="color:#94a3b8; padding:0 8px;">|</span>
                    <span>{{ $codeLabel }} <strong style="font-family:'Courier New', Courier, monospace; color:#0A1128;">{{ $docCode }}</strong></span>
                  </td>
                </tr>
              </table>

              <!-- 4. BẢNG CHI TIẾT PHỤ TÙNG / SẢN PHẨM -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:separate; border-spacing:0; border:1px solid #cbd5e1; border-radius:8px; overflow:hidden; margin-bottom:22px;">
                <thead>
                  <tr style="background-color:#f8fafc;">
                    <th align="center" width="46" style="width:46px; padding:12px 10px; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1.5px solid #cbd5e1;">#</th>
                    <th align="left" style="padding:12px 14px; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1.5px solid #cbd5e1;">Tên phụ tùng &amp; Mã OEM</th>
                    <th align="center" width="66" style="width:66px; padding:12px 10px; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1.5px solid #cbd5e1;">SL</th>
                    <th align="right" width="136" style="width:136px; padding:12px 14px; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1.5px solid #cbd5e1; white-space:nowrap;">Đơn giá</th>
                    <th align="right" width="142" style="width:142px; padding:12px 14px; font-size:11.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.05em; border-bottom:1.5px solid #cbd5e1; white-space:nowrap;">Thành tiền</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($items as $idx => $item)
                    @php
                      $isLast = $idx === (count($items) - 1);
                      $rowBorder = $isLast ? 'none' : '1px solid #e2e8f0';
                      $unitPrice = (float) ($item['price'] ?? 0);
                      $rowTotal = (float) ($item['subtotal'] ?? ($unitPrice * max(1, (int) ($item['qty'] ?? 1))));
                    @endphp
                    <tr>
                      <td align="center" valign="middle" style="padding:14px 10px; font-size:13.5px; font-weight:600; color:#64748b; border-bottom:{{ $rowBorder }};">
                        {{ $idx + 1 }}
                      </td>
                      <td valign="middle" style="padding:14px 14px; border-bottom:{{ $rowBorder }};">
                        <div style="font-size:14px; font-weight:600; color:#0f172a; line-height:1.4; margin-bottom:3px;">
                          {{ $item['name'] }}
                        </div>
                        @if(!empty($item['code']))
                          <div style="font-size:12.5px; line-height:1.35;">
                            <span style="color:#94a3b8; font-weight:400;">Mã:</span>
                            <span style="font-family:'Courier New', Courier, monospace; font-weight:700; color:#0284c7; margin-left:3px;">{{ $item['code'] }}</span>
                          </div>
                        @endif
                        @if(!empty($item['model']))
                          <div style="font-size:12px; line-height:1.35; margin-top:2px;">
                            <span style="color:#94a3b8; font-weight:400;">Model:</span>
                            <span style="color:#64748b; font-weight:500; margin-left:3px;">{{ $item['model'] }}</span>
                          </div>
                        @endif
                      </td>
                      <td align="center" valign="middle" style="padding:14px 10px; border-bottom:{{ $rowBorder }};">
                        <span style="display:inline-block; min-width:24px; padding:4px 9px; border-radius:6px; background-color:#f1f5f9; color:#0f172a; font-size:13px; font-weight:700; text-align:center;">
                          {{ $item['qty'] }}
                        </span>
                      </td>
                      <td align="right" valign="middle" style="padding:14px 14px; font-size:13.5px; font-weight:600; color:#1e293b; white-space:nowrap; border-bottom:{{ $rowBorder }};">
                        @if($unitPrice > 0)
                          {{ number_format($unitPrice, 0, ',', '.') }} đ
                        @else
                          <span style="color:#94a3b8; font-weight:400; font-style:italic;">Chờ báo giá</span>
                        @endif
                      </td>
                      <td align="right" valign="middle" style="padding:14px 14px; font-size:13.5px; font-weight:700; color:#dc2626; white-space:nowrap; border-bottom:{{ $rowBorder }};">
                        @if($unitPrice > 0)
                          {{ number_format($rowTotal, 0, ',', '.') }} đ
                        @else
                          <span style="color:#94a3b8; font-weight:400;">&mdash;</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>

              <!-- 5. CỤM 2 CỘT DƯỚI: GHI CHÚ BÊN TRÁI | TỔNG HỢP CHI PHÍ BÊN PHẢI -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
                <tr>
                  <!-- CỘT TRÁI: GHI CHÚ -->
                  <td valign="top" width="54%" style="width:54%; padding:6px 24px 4px 0;">
                    <div style="font-size:13px; font-weight:800; color:#0A1128; text-decoration:underline; margin-bottom:8px;">
                      GHI CHÚ:
                    </div>
                    <ul style="margin:0; padding-left:18px; font-size:13px; color:#334155; line-height:1.65;">
                      <li style="margin-bottom:4px;">{{ $companyShortName }} - cam kết phụ tùng đúng mã sản phẩm (OEM), đúng xuất xứ Nhật Bản. UY TÍN.</li>
                      @if($isQuote)
                        @if(!empty($expiresAt))
                          <li style="margin-bottom:4px;">Báo giá có hiệu lực bảo lưu đơn giá &amp; tỷ giá JPY trong vòng <strong>72 giờ</strong> (đến <strong>{{ $expiresAt }}</strong>).</li>
                        @endif
                        <li style="margin-bottom:4px;">Đối với những sản phẩm không có sẵn tại kho, thời gian đặt nhập và nhận hàng dự kiến 10 - 12 ngày.</li>
                        <li style="margin-bottom:4px;">Hình thức thanh toán: Chuyển khoản đặt cọc hoặc thanh toán khi nhận hàng (COD).</li>
                      @else
                        <li style="margin-bottom:4px;">Quý khách vui lòng kiểm tra đúng mã sản phẩm, số lượng và tình trạng đóng gói khi nhận hàng.</li>
                        <li style="margin-bottom:4px;">Cần hỗ trợ kỹ thuật, bảo hành hoặc theo dõi vận đơn, vui lòng liên hệ Hotline/Zalo: <strong style="color:#0f172a;">{{ $company['hotline'] ?: '0357 993 134' }}</strong>.</li>
                      @endif
                      @if(!empty($techNote))
                        <li style="color:#0f172a; font-weight:600;">Ghi chú kỹ thuật viên: {{ $techNote }}</li>
                      @endif
                    </ul>
                  </td>

                  <!-- CỘT PHẢI: TỔNG HỢP CHI PHÍ -->
                  <td valign="top" width="46%" style="width:46%;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #cbd5e1; border-radius:10px;">
                      <tr>
                        <td style="padding:18px 20px;">
                          <div style="font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:0.06em; color:#0A1128; padding-bottom:10px; margin-bottom:10px; border-bottom:1px solid #cbd5e1;">
                            TỔNG HỢP CHI PHÍ
                          </div>

                          <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                            <tr>
                              <td style="padding:4px 0; font-size:13.5px; color:#475569;">Tạm tính ({{ $totalQty }} sp)</td>
                              <td align="right" style="padding:4px 0; font-size:13.5px; font-weight:600; color:#0f172a; white-space:nowrap;">
                                @if($subtotalVal > 0)
                                  {{ number_format($subtotalVal, 0, ',', '.') }} đ
                                @else
                                  <span style="color:#94a3b8; font-weight:400; font-style:italic;">Chờ định giá</span>
                                @endif
                              </td>
                            </tr>
                            <tr>
                              <td style="padding:4px 0 8px 0; font-size:13.5px; color:#475569;">Phí vận chuyển</td>
                              <td align="right" style="padding:4px 0 8px 0; font-size:13.5px; font-weight:600; white-space:nowrap;">
                                @if($freightCollect)
                                  <span style="color:#2563eb; font-weight:500;">Khách tự trả cước chành xe</span>
                                @elseif($shippingFee > 0)
                                  <span style="color:#0f172a;">{{ number_format($shippingFee, 0, ',', '.') }} đ</span>
                                @else
                                  <span style="color:#16a34a; font-weight:600;">Miễn phí</span>
                                @endif
                              </td>
                            </tr>

                            <!-- ĐƯỜNG KẺ CHIA TỔNG GIÁ TRỊ -->
                            <tr>
                              <td colspan="2" style="border-top:1px solid #cbd5e1; font-size:0; line-height:0; height:1px; padding:0;">&nbsp;</td>
                            </tr>

                            <tr>
                              <td style="padding:10px 0 8px 0; font-size:14.5px; font-weight:700; color:#0A1128;">
                                {{ $isQuote ? 'Tổng giá trị đơn hàng' : 'Tổng giá trị hóa đơn' }}
                              </td>
                              <td align="right" style="padding:10px 0 8px 0; font-size:19px; font-weight:800; color:#dc2626; white-space:nowrap;">
                                {{ number_format($grandTotal, 0, ',', '.') }} đ
                              </td>
                            </tr>

                            @if($isQuote)
                              @if($paidFull && $grandTotal > 0)
                                <tr>
                                  <td colspan="2" style="border-top:1px dashed #cbd5e1; font-size:0; line-height:0; height:1px; padding:0;">&nbsp;</td>
                                </tr>
                                <tr>
                                  <td style="padding:8px 0 2px 0; font-size:13px; color:#475569;">
                                    Đã thanh toán <span style="font-size:12px; font-weight:600; color:#16a34a;">(Đã thanh toán đủ)</span>
                                  </td>
                                  <td align="right" style="padding:8px 0 2px 0; font-size:13.5px; font-weight:700; color:#16a34a; white-space:nowrap;">
                                    {{ number_format($grandTotal, 0, ',', '.') }} đ
                                  </td>
                                </tr>
                              @elseif($depositRequired > 0)
                                <tr>
                                  <td colspan="2" style="border-top:1px dashed #cbd5e1; font-size:0; line-height:0; height:1px; padding:0;">&nbsp;</td>
                                </tr>
                                <tr>
                                  <td style="padding:8px 0 4px 0; font-size:13px; color:#475569;">
                                    Tiền cọc yêu cầu
                                    <span style="font-size:12px; font-weight:600; color:{{ $qStatus === 2 ? '#16a34a' : '#b45309' }};">
                                      ({{ $qStatus === 2 ? 'Đã nhận cọc' : 'Chưa đặt cọc' }})
                                    </span>
                                  </td>
                                  <td align="right" style="padding:8px 0 4px 0; font-size:13.5px; font-weight:700; color:#0A1128; white-space:nowrap;">
                                    {{ number_format($depositRequired, 0, ',', '.') }} đ
                                  </td>
                                </tr>
                                <tr>
                                  <td style="padding:4px 0 2px 0; font-size:13px; font-weight:600; color:#0f172a;">Thu khi nhận hàng (COD)</td>
                                  <td align="right" style="padding:4px 0 2px 0; font-size:13.5px; font-weight:700; color:#dc2626; white-space:nowrap;">
                                    {{ number_format($remainingVal, 0, ',', '.') }} đ
                                  </td>
                                </tr>
                              @endif
                            @else
                              @if($paidVal > 0 || $depositRequired > 0 || $remainingVal > 0)
                                <tr>
                                  <td colspan="2" style="border-top:1px dashed #cbd5e1; font-size:0; line-height:0; height:1px; padding:0;">&nbsp;</td>
                                </tr>
                                @if($paidVal > 0)
                                  <tr>
                                    <td style="padding:8px 0 4px 0; font-size:13px; color:#475569;">
                                      {{ $paidFull ? 'Đã thanh toán' : 'Tiền cọc đã nhận' }}
                                      <span style="font-size:12px; font-weight:600; color:#16a34a;">
                                        ({{ $paidFull ? 'Đã thanh toán đủ' : 'Đã nhận cọc' }})
                                      </span>
                                    </td>
                                    <td align="right" style="padding:8px 0 4px 0; font-size:13.5px; font-weight:700; color:#0A1128; white-space:nowrap;">
                                      {{ number_format($paidVal, 0, ',', '.') }} đ
                                    </td>
                                  </tr>
                                @elseif($depositRequired > 0)
                                  <tr>
                                    <td style="padding:8px 0 4px 0; font-size:13px; color:#475569;">
                                      Tiền cọc yêu cầu
                                      <span style="font-size:12px; font-weight:600; color:#b45309;">(Chưa đặt cọc)</span>
                                    </td>
                                    <td align="right" style="padding:8px 0 4px 0; font-size:13.5px; font-weight:700; color:#0A1128; white-space:nowrap;">
                                      {{ number_format($depositRequired, 0, ',', '.') }} đ
                                    </td>
                                  </tr>
                                @endif
                                @if($remainingVal > 0)
                                  <tr>
                                    <td style="padding:4px 0 2px 0; font-size:13px; font-weight:600; color:#0f172a;">Thu khi nhận hàng (COD)</td>
                                    <td align="right" style="padding:4px 0 2px 0; font-size:13.5px; font-weight:700; color:#dc2626; white-space:nowrap;">
                                      {{ number_format($remainingVal, 0, ',', '.') }} đ
                                    </td>
                                  </tr>
                                @endif
                              @endif
                            @endif
                          </table>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <!-- 6. CHỮ KÝ CHỨNG TỪ -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="padding:10px 0 4px 0;">
                <tr>
                  <td valign="top" align="center" width="50%" style="width:50%; padding-right:12px;">
                    <div style="font-size:13px; font-style:italic; color:#475569; margin-bottom:4px;">&nbsp;</div>
                    <div style="font-size:14px; font-weight:800; color:#0A1128; letter-spacing:0.3px;">
                      {{ $isQuote ? 'KHÁCH ĐẶT HÀNG' : 'KHÁCH NHẬN HÀNG' }}
                    </div>
                    <div style="font-size:12.5px; color:#64748b; margin-top:3px;">
                      {{ $isQuote ? '(Xác nhận trực tuyến qua nút bên dưới)' : '(Ký, ghi rõ họ tên)' }}
                    </div>
                  </td>
                  <td valign="top" align="center" width="50%" style="width:50%; padding-left:12px;">
                    <div style="font-size:13px; font-style:italic; color:#475569; margin-bottom:4px;">
                      {{ $sigDateStr }}
                    </div>
                    <div style="font-size:14px; font-weight:800; color:#0A1128; letter-spacing:0.3px;">
                      {{ $isQuote ? 'ĐƠN VỊ BÁO GIÁ' : 'ĐƠN VỊ BÁN HÀNG' }}
                    </div>
                    @if($signatureSrc)
                      <div style="padding-top:8px;">
                        <img src="{{ $signatureSrc }}" alt="Chữ ký đơn vị {{ $isQuote ? 'báo giá' : 'bán hàng' }}" height="74" style="display:inline-block; height:74px; width:auto; max-width:220px; border:0;">
                      </div>
                    @endif
                  </td>
                </tr>
              </table>

            </td>
          </tr>
        </table>

        <!-- NÚT MỞ CHỨNG TỪ TRỰC TUYẾN BÊN DƯỚI TỜ CHỨNG TỪ (KHÔNG CHÈN MÃ QR VÀO EMAIL) -->
        @if(!empty($ctaUrl))
          <table role="presentation" width="760" cellspacing="0" cellpadding="0" border="0" style="max-width:760px; width:100%;">
            <tr>
              <td align="center" style="padding:20px 12px 6px 12px;">
                <a href="{{ $ctaUrl }}" target="_blank" style="display:inline-block; background-color:#F82249; color:#ffffff; text-decoration:none; font-size:14px; font-weight:700; padding:11px 26px; border-radius:6px;">
                  {{ $ctaLabel }}
                </a>
                <div style="font-size:12px; color:#64748b; margin-top:10px;">
                  Hoặc mở trực tiếp liên kết: <a href="{{ $ctaUrl }}" style="color:#0284c7; text-decoration:none;">{{ $ctaUrl }}</a>
                </div>
              </td>
            </tr>
          </table>
        @endif

      </td>
    </tr>
  </table>
</body>
</html>
