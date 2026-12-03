/**
 * Chuẩn hóa nhãn loại thì (VD: "2", "2 Thì", "4 Thì" -> "2 Thì" / "4 Thì").
 */
export function formatStrokeLabel(stroke) {
  if (!stroke) return '';
  const num = String(stroke).replace(/[^0-9]/g, '');
  return num ? `${num} Thì` : String(stroke).trim();
}

/**
 * Nhóm danh sách model động cơ theo loại thì (2 Thì, 4 Thì...) để JpmSelect hiển thị dạng phân cấp 2 cấp.
 * Các model không khai báo loại thì sẽ nằm phẳng ở cấp ngoài.
 */
export function groupModelsByStroke(models = []) {
  if (!Array.isArray(models) || models.length === 0) return [];

  const groupsMap = new Map();
  const ungrouped = [];

  models.forEach((m) => {
    const rawStroke = String(m?.loai_nhip ?? '').trim();
    const label = formatStrokeLabel(rawStroke);
    if (!label) {
      ungrouped.push(m);
      return;
    }

    const numKey = parseInt(label.replace(/[^0-9]/g, ''), 10);
    const key = Number.isFinite(numKey) ? `stroke-${numKey}` : `stroke-${label.toLowerCase()}`;
    if (!groupsMap.has(key)) {
      groupsMap.set(key, {
        isGroup: true,
        id: key,
        label,
        sortOrder: Number.isFinite(numKey) ? numKey : 999,
        children: [],
      });
    }
    groupsMap.get(key).children.push(m);
  });

  const sortedGroups = Array.from(groupsMap.values())
    .sort((a, b) => a.sortOrder - b.sortOrder || a.label.localeCompare(b.label, 'vi'))
    .map(({ sortOrder, ...rest }) => rest);

  return [...sortedGroups, ...ungrouped];
}
