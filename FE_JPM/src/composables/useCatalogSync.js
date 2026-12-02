export const CATALOG_SYNC_STORAGE_KEY = 'jpm_catalog_updated_at';
export const CATALOG_SYNC_EVENT = 'jpm:catalog-updated';

let localSyncToken = Date.now();

/**
 * Token phiên bản cho mọi request GET /public/* để phá triệt để disk cache cũ của trình duyệt
 * (Backend CachePublicApiResponse tự bỏ qua tham số _cv nên server cache vẫn HIT bình thường).
 */
export function getCatalogSyncToken() {
  try {
    const stored = Number(localStorage.getItem(CATALOG_SYNC_STORAGE_KEY) || 0);
    if (stored > localSyncToken) {
      localSyncToken = stored;
    }
  } catch (_) {}
  return String(localSyncToken);
}

export function bumpCatalogSyncToken() {
  localSyncToken = Math.max(localSyncToken, Date.now()) + 1;
  return String(localSyncToken);
}

export function notifyCatalogUpdated() {
  const next = bumpCatalogSyncToken();
  try {
    localStorage.setItem(CATALOG_SYNC_STORAGE_KEY, next);
    window.dispatchEvent(new Event(CATALOG_SYNC_EVENT));
  } catch (_) {}
}

/**
 * Lắng nghe tín hiệu cập nhật dữ liệu từ Admin (cùng tab hoặc khác tab)
 * để vô hiệu hóa query cache Client ngay lập tức.
 */
export function bindCatalogSyncListener(onSync) {
  const handleStorage = (e) => {
    if (e.key === CATALOG_SYNC_STORAGE_KEY) {
      const next = Number(e.newValue || 0);
      if (next > localSyncToken) {
        localSyncToken = next;
      }
      onSync();
    }
  };

  window.addEventListener(CATALOG_SYNC_EVENT, onSync);
  window.addEventListener('storage', handleStorage);

  return () => {
    window.removeEventListener(CATALOG_SYNC_EVENT, onSync);
    window.removeEventListener('storage', handleStorage);
  };
}
