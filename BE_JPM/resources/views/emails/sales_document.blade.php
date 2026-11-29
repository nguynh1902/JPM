<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $docTitle }} #{{ $docCode }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1e293b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:28px 12px;">
    <tr>
      <td align="center">
        <!-- MAIN SHEET (ĐỒNG BỘ GIAO DIỆN BÁO GIÁ & HÓA ĐƠN CLIENT) -->
        <table role="presentation" width="680" cellspacing="0" cellpadding="0" border="0" style="max-width:680px; width:100%; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 4px 18px rgba(10,17,40,0.06);">

          <!-- TOP ACCENT BAR -->
          <tr>
            <td style="height:4px; background-color:#F82249; font-size:0; line-height:0;">&nbsp;</td>
          </tr>

          <!-- HEADER BAND (DEEP NAVY CHUẨN JPM MARINE) -->
          <tr>
            <td style="background-color:#0A1128; padding:26px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td valign="top" style="width:58%; padding-right:16px;">
                    <div style="font-size:18px; font-weight:800; color:#ffffff; letter-spacing:0.4px; margin-bottom:6px;">
                      {{ $company['name'] }}
                    </div>
                    @if(!empty($company['address']))
                      <div style="font-size:12.5px; color:#cbd5e1; line-height:1.5; margin-bottom:3px;">
                        Địa chỉ: {{ $company['address'] }}
                      </div>
                    @endif
                    <div style="font-size:12.5px; color:#cbd5e1; line-height:1.5;">
                      @if(!empty($company['hotline']))
                        Hotline: <strong style="color:#ffffff;">{{ $company['hotline'] }}</strong>
                      @endif
                      @if(!empty($company['hotline']) && !empty($company['email']))
                        &nbsp;&bull;&nbsp;
                      @endif
                      @if(!empty($company['email']))
                        Email: <span style="color:#ffffff;">{{ $company['email'] }}</span>
                      @endif
                    </div>
                  </td>
                  <td valign="top" align="right" style="width:42%;">
                    <div style="font-size:11px; font-weight:700; letter-spacing:1.2px; color:#F82249; text-transform:uppercase; margin-bottom:4px;">
                      {{ $isQuote ? 'CHỨNG TỪ BÁO GIÁ' : 'CHỨNG TỪ HÓA ĐƠN' }}
                    </div>
                    <div style="font-size:18px; font-weight:800; color:#ffffff; margin-bottom:6px;">
                      {{ $docTitle }}
                    </div>
                    <div style="display:inline-block; background-color:rgba(255,255,255,0.12); color:#ffffff; font-family:monospace; font-size:13px; font-weight:700; padding:4px 10px; border-radius:6px;">
                      #{{ $docCode }}
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- INTRO MESSAGE + STATUS PILL -->
          <tr>
            <td style="padding:24px 32px 16px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td valign="middle">
                    <div style="font-size:15px; font-weight:700; color:#0A1128; margin-bottom:6px;">
                      Kính chào {{ $customer['name'] ?: 'Quý khách hàng' }},
                    </div>
                    <div style="font-size:13.5px; color:#475569; line-height:1.6;">
                      {{ $introMessage }}
                    </div>
                  </td>
                  <td valign="top" align="right" style="padding-left:12px; white-space:nowrap;">
                    <span style="display:inline-block; background-color:{{ $statusBadge['bg'] }}; color:{{ $statusBadge['color'] }}; border:1px solid {{ $statusBadge['border'] }}; font-size:12px; font-weight:700; padding:5px 12px; border-radius:999px;">
                      {{ $statusBadge['label'] }}
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- 2-COLUMN CUSTOMER & DOCUMENT META CARD -->
          <tr>
            <td style="padding:0 32px 20px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
                <tr>
                  <td valign="top" style="width:56%; padding:16px 18px; border-right:1px solid #e2e8f0;">
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:8px;">
                      Thông tin khách hàng &amp; nhận hàng
                    </div>
                    <div style="font-size:13.5px; font-weight:700; color:#0A1128; margin-bottom:4px;">
                      {{ $customer['name'] ?: 'Khách hàng' }}
                    </div>
                    @if(!empty($customer['phone']))
                      <div style="font-size:12.5px; color:#334155; margin-bottom:3px;">SĐT / Zalo: <strong>{{ $customer['phone'] }}</strong></div>
                    @endif
                    @if(!empty($customer['email']))
                      <div style="font-size:12.5px; color:#334155; margin-bottom:3px;">Email: {{ $customer['email'] }}</div>
                    @endif
                    @if(!empty($customer['address']))
                      <div style="font-size:12.5px; color:#334155; line-height:1.45;">Địa chỉ: {{ $customer['address'] }}</div>
                    @endif
                  </td>
                  <td valign="top" style="width:44%; padding:16px 18px;">
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:8px;">
                      Chi tiết chứng từ
                    </div>
                    <div style="font-size:12.5px; color:#334155; margin-bottom:4px;">
                      Mã chứng từ: <strong style="color:#0A1128; font-family:monospace;">#{{ $docCode }}</strong>
                    </div>
                    <div style="font-size:12.5px; color:#334155; margin-bottom:4px;">
                      Ngày phát hành: <strong>{{ $issuedAt }}</strong>
                    </div>
                    @if(!empty($shipping['carrier']) || !empty($shipping['tracking']))
                      <div style="font-size:12.5px; color:#334155; margin-top:6px; padding-top:6px; border-top:1px dashed #cbd5e1;">
                        Vận chuyển: <strong>{{ $shipping['carrier'] ?: 'Chành xe / Giao hàng' }}</strong>
                        @if(!empty($shipping['tracking']))
                          <br>Mã vận đơn: <strong style="font-family:monospace;">{{ $shipping['tracking'] }}</strong>
                        @endif
                      </div>
                    @endif
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- ITEMS TABLE -->
          <tr>
            <td style="padding:0 32px 20px 32px;">
              <div style="font-size:12px; font-weight:700; color:#0A1128; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:10px;">
                Danh mục phụ tùng / sản phẩm ({{ count($items) }} mục)
              </div>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                <thead>
                  <tr style="background-color:#f8fafc;">
                    <th align="center" style="padding:10px 8px; font-size:11.5px; font-weight:700; color:#475569; border-bottom:1px solid #e2e8f0; width:36px;">STT</th>
                    <th align="left" style="padding:10px 10px; font-size:11.5px; font-weight:700; color:#475569; border-bottom:1px solid #e2e8f0;">Mã &amp; Tên phụ tùng</th>
                    <th align="center" style="padding:10px 8px; font-size:11.5px; font-weight:700; color:#475569; border-bottom:1px solid #e2e8f0; width:46px;">SL</th>
                    <th align="right" style="padding:10px 10px; font-size:11.5px; font-weight:700; color:#475569; border-bottom:1px solid #e2e8f0; width:112px;">Đơn giá</th>
                    <th align="right" style="padding:10px 12px; font-size:11.5px; font-weight:700; color:#475569; border-bottom:1px solid #e2e8f0; width:120px;">Thành tiền</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($items as $idx => $item)
                    <tr>
                      <td align="center" valign="top" style="padding:11px 8px; font-size:12.5px; color:#64748b; border-bottom:1px solid #f1f5f9;">
                        {{ $idx + 1 }}
                      </td>
                      <td valign="top" style="padding:11px 10px; border-bottom:1px solid #f1f5f9;">
                        <div style="font-size:13px; font-weight:700; color:#0A1128; line-height:1.4;">{{ $item['name'] }}</div>
                        @if(!empty($item['code']) && $item['code'] !== 'N/A')
                          <div style="font-size:11.5px; color:#0284c7; font-family:monospace; margin-top:2px;">Mã: {{ $item['code'] }}</div>
                        @endif
                        @if(!empty($item['model']))
                          <div style="font-size:11.5px; color:#64748b; margin-top:2px;">Model: {{ $item['model'] }}</div>
                        @endif
                      </td>
                      <td align="center" valign="top" style="padding:11px 8px; font-size:13px; font-weight:600; color:#0A1128; border-bottom:1px solid #f1f5f9;">
                        {{ $item['qty'] }}
                      </td>
                      <td align="right" valign="top" style="padding:11px 10px; font-size:12.5px; color:#334155; border-bottom:1px solid #f1f5f9; white-space:nowrap;">
                        {{ $item['price'] > 0 ? number_format($item['price'], 0, ',', '.') . ' đ' : 'Liên hệ' }}
                      </td>
                      <td align="right" valign="top" style="padding:11px 12px; font-size:13px; font-weight:700; color:#0A1128; border-bottom:1px solid #f1f5f9; white-space:nowrap;">
                        {{ $item['subtotal'] > 0 ? number_format($item['subtotal'], 0, ',', '.') . ' đ' : 'Liên hệ' }}
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </td>
          </tr>

          <!-- FINANCIAL SUMMARY -->
          <tr>
            <td style="padding:0 32px 22px 32px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px 20px;">
                <tr>
                  <td style="padding:5px 0; font-size:13px; color:#475569;">Tạm tính tiền hàng</td>
                  <td align="right" style="padding:5px 0; font-size:13.5px; font-weight:600; color:#0A1128;">
                    {{ number_format($summary['subtotal'], 0, ',', '.') }} đ
                  </td>
                </tr>
                <tr>
                  <td style="padding:5px 0; font-size:13px; color:#475569;">Cước vận chuyển</td>
                  <td align="right" style="padding:5px 0; font-size:13px; font-weight:600; color:#0f766e;">
                    @if($summary['freight_collect'])
                      Khách tự thanh toán chành xe
                    @elseif($summary['shipping_fee'] > 0)
                      {{ number_format($summary['shipping_fee'], 0, ',', '.') }} đ
                    @else
                      Miễn phí
                    @endif
                  </td>
                </tr>
                <tr>
                  <td style="padding:10px 0 6px 0; border-top:1px solid #cbd5e1; font-size:14.5px; font-weight:700; color:#0A1128;">
                    Tổng giá trị đơn hàng
                  </td>
                  <td align="right" style="padding:10px 0 6px 0; border-top:1px solid #cbd5e1; font-size:17px; font-weight:800; color:#F82249;">
                    {{ number_format($summary['grand_total'], 0, ',', '.') }} đ
                  </td>
                </tr>
                @if($summary['deposit_required'] > 0)
                  <tr>
                    <td style="padding:4px 0; font-size:13px; color:#475569;">Tiền cọc yêu cầu</td>
                    <td align="right" style="padding:4px 0; font-size:13.5px; font-weight:700; color:#0A1128;">
                      {{ number_format($summary['deposit_required'], 0, ',', '.') }} đ
                    </td>
                  </tr>
                @endif
                @if($summary['paid'] > 0)
                  <tr>
                    <td style="padding:4px 0; font-size:13px; color:#475569;">Đã thanh toán / Đã cọc</td>
                    <td align="right" style="padding:4px 0; font-size:13.5px; font-weight:700; color:#0f766e;">
                      {{ number_format($summary['paid'], 0, ',', '.') }} đ
                    </td>
                  </tr>
                @endif
                @if(!$isQuote)
                  <tr>
                    <td style="padding:6px 0 0 0; border-top:1px dashed #cbd5e1; font-size:13.5px; font-weight:700; color:#0A1128;">
                      Còn lại cần thanh toán (COD)
                    </td>
                    <td align="right" style="padding:6px 0 0 0; border-top:1px dashed #cbd5e1; font-size:15px; font-weight:800; color:{{ $summary['remaining'] > 0 ? '#F82249' : '#0f766e' }};">
                      {{ $summary['remaining'] > 0 ? number_format($summary['remaining'], 0, ',', '.') . ' đ' : 'Đã thanh toán đủ' }}
                    </td>
                  </tr>
                @endif
              </table>
            </td>
          </tr>

          <!-- BANK TRANSFER BOX (KHI BÁO GIÁ CHỜ CỌC / CÒN SỐ DƯ) -->
          @if(!empty($bank['account_no']) && ($isQuote || $summary['remaining'] > 0))
            <tr>
              <td style="padding:0 32px 22px 32px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:14px 18px;">
                  <tr>
                    <td>
                      <div style="font-size:11.5px; font-weight:700; color:#0369a1; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                        Thông tin chuyển khoản thanh toán
                      </div>
                      <div style="font-size:12.5px; color:#0c4a6e; line-height:1.65;">
                        Ngân hàng: <strong>{{ $bank['bank_name'] }}</strong><br>
                        Số tài khoản: <strong style="font-family:monospace; font-size:13.5px;">{{ $bank['account_no'] }}</strong><br>
                        Chủ tài khoản: <strong>{{ $bank['account_name'] }}</strong><br>
                        Nội dung CK: <strong style="font-family:monospace;">{{ trim(($bank['prefix'] ?: 'JPM') . ' ' . $docCode) }}</strong>
                      </div>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          @endif

          <!-- PRIMARY CTA BUTTON -->
          @if(!empty($ctaUrl))
            <tr>
              <td align="center" style="padding:4px 32px 28px 32px;">
                <a href="{{ $ctaUrl }}" target="_blank" style="display:inline-block; background-color:#F82249; color:#ffffff; text-decoration:none; font-size:14px; font-weight:700; padding:12px 28px; border-radius:8px;">
                  {{ $ctaLabel }}
                </a>
                <div style="font-size:11.5px; color:#94a3b8; margin-top:10px;">
                  Hoặc mở trực tiếp liên kết: <a href="{{ $ctaUrl }}" style="color:#0284c7; text-decoration:none;">{{ $ctaUrl }}</a>
                </div>
              </td>
            </tr>
          @endif

          <!-- FOOTER -->
          <tr>
            <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
              <div style="font-size:12.5px; font-weight:700; color:#0A1128; margin-bottom:4px;">
                {{ $company['name'] }}
              </div>
              <div style="font-size:11.5px; color:#64748b; line-height:1.6;">
                Email này được gửi tự động từ hệ thống quản trị {{ $company['name'] }}.<br>
                Cần hỗ trợ kỹ thuật hoặc tra cứu mã phụ tùng OEM? Gọi ngay <strong>{{ $company['hotline'] }}</strong> hoặc trả lời trực tiếp email này ({{ $company['email'] }}).
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
