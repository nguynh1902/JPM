import { computed, ref, watch } from 'vue';
import { getImageUrl } from '../utils/imageUrl';

/**
 * Resolve banner image URL với fallback tự động về ảnh mặc định trong /client/image/
 * nếu URL cấu hình tùy chỉnh từ DB bị lỗi/404.
 */
export function useHeroBanner(settingsRef, settingKey, defaultPath) {
  const customFailed = ref(false);
  const defaultFailed = ref(false);

  const normalizeBannerPath = (path) => {
    if (!path) return '';
    const str = String(path).trim();
    if (!str) return '';
    if (str.startsWith('/assets/')) return str;
    if (str.startsWith('client/')) return `/${str}`;
    return getImageUrl(str);
  };

  watch(
    () => settingsRef?.value?.[settingKey],
    () => {
      customFailed.value = false;
      defaultFailed.value = false;
    }
  );

  const configuredUrl = computed(() => normalizeBannerPath(settingsRef?.value?.[settingKey]));
  const fallbackUrl = normalizeBannerPath(defaultPath);

  const bannerUrl = computed(() => {
    if (configuredUrl.value && !customFailed.value) {
      return configuredUrl.value;
    }
    if (fallbackUrl && !defaultFailed.value) {
      return fallbackUrl;
    }
    return '';
  });

  const onBannerImgError = () => {
    if (configuredUrl.value && configuredUrl.value !== fallbackUrl && !customFailed.value) {
      customFailed.value = true;
      return;
    }
    defaultFailed.value = true;
  };

  return {
    bannerUrl,
    onBannerImgError,
  };
}
