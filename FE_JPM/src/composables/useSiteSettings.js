import { computed, onMounted, onUnmounted } from 'vue';
import { useQuery, useQueryClient } from '@tanstack/vue-query';
import axiosClient from '../api/axiosClient';
import { parseCompanyBranches } from '../utils/googleMaps';

// Bộ dữ liệu cấu hình dự phòng an toàn (Graceful Fallback)
// Tuyệt đối đảm bảo giao diện không bao giờ bị lỗi nếu API tạm thời gián đoạn
export const DEFAULT_SETTINGS = {
  homepage_youtube_url: 'https://www.youtube.com/watch?v=5CVzOqvqI38',
  homepage_youtube_id: '5CVzOqvqI38',
  homepage_hero_title: 'JPM MARINE',
  homepage_hero_subtitle: 'PHỤ TÙNG TÀU THUYỀN NHẬT BẢN',
  store_banner_image: '/client/image/shop_banner.png',
  store_banner_title: 'Cửa Hàng Phụ Tùng',
  store_banner_subtitle: 'Khám phá hệ sinh thái phụ tùng động cơ thủy, dầu nhớt và vật tư hàng hải chính hãng từ các thương hiệu dẫn đầu.',
  lookup_banner_image: '/client/image/tracuu_banner.png',
  lookup_banner_title: 'Tra Cứu Phụ Tùng',
  lookup_banner_subtitle: 'Tra cứu chính xác phụ tùng thay thế, sơ đồ rã máy chi tiết và mã kỹ thuật tiêu chuẩn cho từng model động cơ thủy của bạn.',
  news_banner_image: '/client/image/news_banner.png',
  news_banner_title: 'Tin Tức & Cẩm Nang',
  news_banner_subtitle: 'Tổng hợp những kiến thức chuyên sâu về vận hành tàu thuyền, cẩm nang bảo dưỡng động cơ thủy và xu hướng công nghệ hàng hải.',
  support_banner_image: '/client/image/hotro_banner.png',
  support_banner_title: 'Trung Tâm Hỗ Trợ & Kỹ Thuật',
  support_banner_subtitle: 'Đồng hành cùng mọi hải trình của bạn. Đội ngũ kỹ sư và chuyên viên JPM Marine luôn sẵn sàng tư vấn tra cứu mã phụ tùng OEM và hỗ trợ 24/7.',
  company_name: 'JPM Marine',
  company_address: '137/2 Đ.Phan Anh - Q.Bình Tân - TP.Hồ Chí Minh',
  company_map_embed: 'https://www.google.com/maps/place/Linh+Ki%E1%BB%87n+Cano-T%C3%A0u+Thu%E1%BB%B7+Nh%E1%BA%ADt+B%E1%BA%A3n/@10.7651704,106.6229355,17z/data=!4m14!1m7!3m6!1s0x31752d005a2f4c87:0xb03ab93b181af507!2zTGluaCBLaeG7h24gQ2Fuby1Uw6B1IFRodeG7tyBOaOG6rXQgQuG6o24!8m2!3d10.7651704!4d106.6229355!16s%2Fg%2F11wxsxlt_y!3m5!1s0x31752d005a2f4c87:0xb03ab93b181af507!8m2!3d10.7651704!4d106.6229355!16s%2Fg%2F11wxsxlt_y?entry=ttu',
  company_branches: '',
  company_hotline: '0357 993 134',
  company_email: 'tauthuyennhatbanjpvn@gmail.com',
  business_hours: 'Thứ 2 - Thứ 7: 08:00 - 17:30 (Chủ nhật nghỉ)',
  social_facebook: 'https://www.facebook.com/profile.php?id=61551777271332&mibextid=wwXIfr&rdid=9hcdbYOTV77YdCgO&share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F18WWmNL1nX%2F%3Fmibextid%3DwwXIfr',
  social_youtube: 'https://www.youtube.com/@linhkien-cano-tauthuynhatban?app=desktop',
  social_zalo: 'https://zalo.me/0357993134',
  social_instagram: 'https://www.instagram.com/linhkiencano_tauthuynhatban?cnvx=MW82ODJuNnEwc3Z6NQ%3D%3D',
  social_tiktok: 'https://www.tiktok.com/@tauthuyennhatban',
  footer_about_text: 'Nhà phân phối phụ tùng động cơ thủy gắn ngoài hàng đầu tại Việt Nam. Uy tín, chất lượng và đồng hành cùng bạn trên mọi hành trình vươn khơi.',
  copyright_text: '© 2026 JPM Marine. Bảo lưu mọi quyền.'
};

export const SETTINGS_SYNC_STORAGE_KEY = 'jpm_settings_updated_at';
export const SETTINGS_SYNC_EVENT = 'jpm:settings-updated';

export function notifySiteSettingsUpdated() {
  try {
    localStorage.setItem(SETTINGS_SYNC_STORAGE_KEY, String(Date.now()));
    window.dispatchEvent(new Event(SETTINGS_SYNC_EVENT));
  } catch (_) {}
}

export function useSiteSettings() {
  const queryClient = useQueryClient();

  const handleSync = () => {
    queryClient.invalidateQueries({ queryKey: ['public-site-settings-v2'] });
  };

  const handleStorageSync = (e) => {
    if (e.key === SETTINGS_SYNC_STORAGE_KEY) {
      handleSync();
    }
  };

  onMounted(() => {
    window.addEventListener(SETTINGS_SYNC_EVENT, handleSync);
    window.addEventListener('storage', handleStorageSync);
  });

  onUnmounted(() => {
    window.removeEventListener(SETTINGS_SYNC_EVENT, handleSync);
    window.removeEventListener('storage', handleStorageSync);
  });

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['public-site-settings-v2'],
    queryFn: async () => {
      const response = await axiosClient.get('/public/cau-hinh');
      return response.data?.data || response.data || {};
    },
    staleTime: 1000 * 60 * 5, // 5 phút
    gcTime: 1000 * 60 * 60,   // 60 phút
    refetchOnWindowFocus: true,
    retry: 2
  });

  const settings = computed(() => {
    if (!data.value || Object.keys(data.value).length === 0) {
      return DEFAULT_SETTINGS;
    }
    const merged = {
      ...DEFAULT_SETTINGS,
      ...data.value,
      homepage_hero_subtitle:
        !data.value.homepage_hero_subtitle || data.value.homepage_hero_subtitle === 'PHỤ TÙNG CHÍNH HÃNG'
          ? DEFAULT_SETTINGS.homepage_hero_subtitle
          : data.value.homepage_hero_subtitle,
      homepage_youtube_id: data.value.homepage_youtube_id || DEFAULT_SETTINGS.homepage_youtube_id,
      store_banner_image: data.value.store_banner_image || DEFAULT_SETTINGS.store_banner_image,
      news_banner_image: data.value.news_banner_image || DEFAULT_SETTINGS.news_banner_image,
      lookup_banner_image: data.value.lookup_banner_image || DEFAULT_SETTINGS.lookup_banner_image,
      support_banner_image: data.value.support_banner_image || DEFAULT_SETTINGS.support_banner_image
    };

    // Đồng bộ địa chỉ trụ sở chính từ company_branches nếu đã cấu hình nhiều cơ sở
    const branches = parseCompanyBranches(merged);
    const primary = branches.find((b) => b.is_primary) || branches[0];
    if (primary?.address) {
      merged.company_address = primary.address;
    }
    if (primary?.map_url) {
      merged.company_map_embed = primary.map_url;
    }

    return merged;
  });

  return {
    settings,
    isLoading,
    isError,
    refetch
  };
}
