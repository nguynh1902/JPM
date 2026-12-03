import { describe, it, expect, vi } from 'vitest';
import { reactive, ref } from 'vue';
import { mount } from '@vue/test-utils';
import CuaHangHub from '@/views/client/guest/CuaHangHub.vue';

const routeState = reactive({
  path: '/san-pham',
  meta: {},
  query: {},
});

vi.mock('vue-router', () => ({
  useRoute: () => routeState,
  useRouter: () => ({ push: vi.fn() }),
}));

vi.mock('@/composables/useSiteSettings', () => ({
  useSiteSettings: () => ({
    settings: ref({
      store_banner_image: '/client/image/shop_banner.png',
      store_banner_title: 'Cửa Hàng Phụ Tùng',
      store_banner_subtitle: 'Mô tả cửa hàng',
      lookup_banner_image: '/client/image/tracuu_banner.png',
      lookup_banner_title: 'Tra Cứu Phụ Tùng',
      lookup_banner_subtitle: 'Mô tả tra cứu',
    }),
  }),
}));

vi.mock('@/views/client/guest/SanPham.vue', () => ({
  default: { name: 'SanPham', template: '<div data-testid="san-pham-stub" />' },
}));

vi.mock('@/views/client/guest/KetQuaTraCuu.vue', () => ({
  default: { name: 'KetQuaTraCuu', template: '<div data-testid="tra-cuu-stub" />' },
}));

describe('CuaHangHub.vue banner switching', () => {
  it('displays shop banner for /san-pham and switches to lookup banner for /tra-cuu', async () => {
    routeState.path = '/san-pham';
    routeState.meta = {};
    const wrapper = mount(CuaHangHub, {
      global: {
        stubs: {
          StoreHubTabs: true,
        },
      },
    });

    expect(wrapper.find('.store-banner-bg-img').attributes('src')).toBe('/client/image/shop_banner.png');
    expect(wrapper.find('.store-banner-title').text()).toContain('Cửa Hàng Phụ Tùng');
    expect(wrapper.find('.store-banner-badge').text()).toContain('JPM MARINE STORE');

    routeState.path = '/tra-cuu';
    routeState.meta = { storeMode: 'oem' };
    await wrapper.vm.$nextTick();

    expect(wrapper.find('.store-banner-bg-img').attributes('src')).toBe('/client/image/tracuu_banner.png');
    expect(wrapper.find('.store-banner-title').text()).toContain('Tra Cứu Phụ Tùng');
    expect(wrapper.find('.store-banner-badge').text()).toContain('JPM MARINE DIAGNOSTICS');
  });
});
