import { describe, it, expect } from 'vitest';
import { ref } from 'vue';
import { useHeroBanner } from '@/composables/useHeroBanner';

describe('useHeroBanner composable', () => {
  it('resolves configured banner path and falls back to default when custom image errors', () => {
    const settings = ref({
      news_banner_image: 'uploads/banners/missing-news.png',
    });

    const { bannerUrl, onBannerImgError } = useHeroBanner(
      settings,
      'news_banner_image',
      '/client/image/news_banner.png'
    );

    expect(bannerUrl.value).toContain('/uploads/banners/missing-news.png');

    // Khi ảnh custom 404 -> tự động quay về ảnh mặc định trong /client/image/news_banner.png
    onBannerImgError();
    expect(bannerUrl.value).toBe('/client/image/news_banner.png');
  });

  it('normalizes relative client/image paths without prepending backend storage', () => {
    const settings = ref({
      news_banner_image: 'client/image/news_banner.png',
    });

    const { bannerUrl } = useHeroBanner(
      settings,
      'news_banner_image',
      '/client/image/news_banner.png'
    );

    expect(bannerUrl.value).toBe('/client/image/news_banner.png');
  });
});
