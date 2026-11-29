const ALLOWED_MAP_HOSTS = new Set([
  'www.google.com',
  'google.com',
  'maps.google.com',
  'www.google.com.vn',
  'google.com.vn',
]);

/**
 * Tách và xác thực URL Google Maps từ link trình duyệt (/maps/place/...), link nhúng (/maps/embed),
 * hoặc nguyên thẻ <iframe src="..."></iframe>.
 * Trả về chuỗi URL sạch (https://...), chuỗi rỗng nếu input rỗng, hoặc null nếu không hợp lệ.
 */
export function extractGoogleMapsUrl(raw) {
  const input = String(raw || '').trim();
  if (!input) return '';

  let candidate = input;
  if (input.toLowerCase().includes('<iframe')) {
    const match = input.match(/src\s*=\s*["']([^"']+)["']/i);
    if (match && match[1]) {
      candidate = match[1].trim().replace(/&amp;/g, '&');
    }
  }
  if (candidate.startsWith('//')) {
    candidate = 'https:' + candidate;
  }

  try {
    const parsed = new URL(candidate);
    const protocolOk = parsed.protocol === 'https:' || parsed.protocol === 'http:';
    const hostOk = ALLOWED_MAP_HOSTS.has(parsed.hostname.toLowerCase());
    const pathOk = parsed.pathname.toLowerCase().includes('/maps');
    if (protocolOk && hostOk && pathOk) {
      return candidate.replace(/^http:\/\//i, 'https://');
    }
  } catch (_) {
    return null;
  }
  return null;
}

/**
 * Chuyển bất kỳ URL Google Maps hợp lệ nào (kể cả link /maps/place/... copy từ thanh địa chỉ)
 * sang URL nhúng iframe an toàn (không bị chặn X-Frame-Options).
 */
export function toGoogleMapsEmbedUrl(raw, fallbackAddress = '') {
  const cleanUrl = extractGoogleMapsUrl(raw);

  if (cleanUrl) {
    const lower = cleanUrl.toLowerCase();
    // Nếu đã là link embed chuẩn hoặc đã có output=embed -> giữ nguyên
    if (lower.includes('/maps/embed') || lower.includes('output=embed')) {
      return cleanUrl;
    }

    // Ưu tiên tọa độ ghim chính xác !3dLAT!4dLNG (chính xác hơn tâm khung nhìn @LAT,LNG)
    const pinMatch = cleanUrl.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/);
    const atMatch = cleanUrl.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(?:,(\d+(?:\.\d+)?)z)?/);

    const lat = pinMatch?.[1] || atMatch?.[1];
    const lng = pinMatch?.[2] || atMatch?.[2];
    const zoom = atMatch?.[3] ? Math.min(20, Math.max(12, Math.round(Number(atMatch[3])))) : 17;

    if (lat && lng) {
      return `https://maps.google.com/maps?q=${lat},${lng}&ll=${lat},${lng}&z=${zoom}&hl=vi&output=embed`;
    }

    // Fallback theo tên địa điểm trong /maps/place/<name>/
    const placeMatch = cleanUrl.match(/\/maps\/place\/([^/]+)/i);
    if (placeMatch && placeMatch[1]) {
      const placeName = decodeURIComponent(placeMatch[1].replace(/\+/g, ' '));
      return `https://maps.google.com/maps?q=${encodeURIComponent(placeName)}&z=16&hl=vi&output=embed`;
    }
  }

  const addr = String(fallbackAddress || '').trim();
  if (!addr) {
    return 'https://maps.google.com/maps?q=TP+Ho+Chi+Minh&t=&z=14&hl=vi&ie=UTF8&iwloc=&output=embed';
  }
  return `https://maps.google.com/maps?q=${encodeURIComponent(addr)}&t=&z=16&hl=vi&ie=UTF8&iwloc=&output=embed`;
}

/**
 * Tạo link mở trực tiếp Google Maps để khách bấm "Chỉ đường".
 */
export function toGoogleMapsDirectionsUrl(raw, fallbackAddress = '') {
  const cleanUrl = extractGoogleMapsUrl(raw);
  if (cleanUrl && !cleanUrl.toLowerCase().includes('/maps/embed') && !cleanUrl.toLowerCase().includes('output=embed')) {
    return cleanUrl;
  }
  const addr = String(fallbackAddress || '').trim();
  if (addr) {
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(addr)}`;
  }
  return 'https://www.google.com/maps';
}

/**
 * Parse danh sách cơ sở từ settings (hỗ trợ cả JSON string lẫn mảng, tự fallback về 1 trụ sở chính).
 */
export function parseCompanyBranches(settings) {
  const raw = settings?.company_branches;
  let parsed = [];
  if (Array.isArray(raw)) {
    parsed = raw;
  } else if (typeof raw === 'string' && raw.trim()) {
    try {
      const decoded = JSON.parse(raw);
      if (Array.isArray(decoded)) parsed = decoded;
    } catch (_) {
      parsed = [];
    }
  }

  const valid = parsed
    .filter((b) => b && (String(b.name || '').trim() || String(b.address || '').trim()))
    .map((b, idx) => ({
      name: String(b.name || `Cơ sở ${idx + 1}`).trim(),
      address: String(b.address || '').trim(),
      hotline: String(b.hotline || '').trim(),
      map_url: String(b.map_url || '').trim(),
      is_primary: Boolean(b.is_primary),
    }));

  if (valid.length > 0) {
    if (!valid.some((b) => b.is_primary)) {
      valid[0].is_primary = true;
    }
    return valid;
  }

  return [
    {
      name: 'Trụ sở chính',
      address: String(settings?.company_address || '').trim(),
      hotline: String(settings?.company_hotline || '').trim(),
      map_url: String(settings?.company_map_embed || '').trim(),
      is_primary: true,
    },
  ];
}
