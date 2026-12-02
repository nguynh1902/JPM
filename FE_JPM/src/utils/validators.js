const ALLOWED_IMAGE_MIMES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const ALLOWED_IMAGE_EXTS = new Set(['jpg', 'jpeg', 'png', 'webp']);

export function normalizePhoneDigits(value) {
  return String(value ?? '').replace(/[\s.\-()]/g, '').replace(/^\+/, '');
}

export function isValidPhone(value) {
  const digits = normalizePhoneDigits(value);
  return /^[0-9]{9,15}$/.test(digits);
}

export function isValidEmail(value) {
  const trimmed = String(value ?? '').trim();
  if (!trimmed || trimmed.length > 150) return false;
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(trimmed);
}

export function isValidHttpUrl(value) {
  const trimmed = String(value ?? '').trim();
  if (!trimmed) return false;
  try {
    const u = new URL(trimmed);
    return u.protocol === 'http:' || u.protocol === 'https:';
  } catch (_) {
    return false;
  }
}

/**
 * Kiểm tra chặt chẽ MIME, phần mở rộng và dung lượng file ảnh trước khi nén/tải lên.
 * Cấm tuyệt đối SVG/PDF/EXE/file quá dung lượng.
 */
export function validateImageFile(file, options = {}) {
  const maxSizeMB = options.maxSizeMB ?? 5;
  const maxBytes = maxSizeMB * 1024 * 1024;

  if (!file) {
    return { valid: false, message: 'Vui lòng chọn tệp hình ảnh.' };
  }

  const ext = String(file.name || '').split('.').pop()?.toLowerCase() || '';
  const mime = String(file.type || '').toLowerCase();

  if (!ALLOWED_IMAGE_EXTS.has(ext) || (mime && !ALLOWED_IMAGE_MIMES.has(mime))) {
    return {
      valid: false,
      message: 'Chỉ chấp nhận tệp hình ảnh định dạng JPG, PNG hoặc WebP.',
    };
  }

  if (file.size > maxBytes) {
    return {
      valid: false,
      message: `Dung lượng ảnh vượt quá giới hạn tối đa ${maxSizeMB}MB.`,
    };
  }

  return { valid: true, message: '' };
}
