/**
 * Chuẩn hóa mã phụ tùng / model khi lọc client-side:
 * Bỏ qua khác biệt dấu gạch (-), khoảng trắng, dấu chấm (.), gạch dưới (_), gạch chéo (/).
 */
export function normalizeSearchCode(value) {
  return String(value ?? '')
    .toLowerCase()
    .replace(/[\s\-_./\\,]+/g, '');
}

export function matchesSearchQuery(query, ...fields) {
  const rawQuery = String(query ?? '').trim().toLowerCase();
  if (!rawQuery) return true;

  const cleanQuery = normalizeSearchCode(rawQuery);
  return fields.some((field) => {
    const rawField = String(field ?? '').toLowerCase();
    if (!rawField) return false;
    if (rawField.includes(rawQuery)) return true;
    if (!cleanQuery) return false;
    return normalizeSearchCode(rawField).includes(cleanQuery);
  });
}
