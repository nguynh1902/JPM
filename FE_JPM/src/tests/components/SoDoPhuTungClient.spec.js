import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createTestingPinia } from '@pinia/testing';
import { VueQueryPlugin, QueryClient } from '@tanstack/vue-query';
import { createRouter, createMemoryHistory } from 'vue-router';
import SoDoPhuTung from '@/views/client/guest/SoDoPhuTung.vue';
import axiosClient from '@/api/axiosClient';

vi.mock('@/api/axiosClient', () => ({
  default: {
    get: vi.fn(),
  },
}));

describe('Client SoDoPhuTung.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('mounts cleanly, renders the active diagram image, and retries once if image errors', async () => {
    axiosClient.get
      .mockResolvedValueOnce({
        data: {
          model: {
            id: 1,
            ma_model: 'MERC-300-V8',
            ten_model: '300HP V8 2B529482 & Up',
            thuong_hieu: { code: 'MER', name: 'MERCURY' },
          },
          diagrams: [
            {
              id: 10,
              hinh_anh: 'uploads/so_do/sodo_old.jpg',
              nhom_phu_tung: { ten_nhom: 'Accent Panel' },
              chi_tiets: [
                {
                  id: 100,
                  ref_number: 1,
                  qty: 1,
                  phu_tung: {
                    ma_phu_tung: '8M0142205',
                    ten_phu_tung: 'ACCENT COWL ASSEMBLY Redline Red',
                    gia_ban: 1200000,
                    is_gia_lien_he: false,
                  },
                },
              ],
            },
          ],
        },
      })
      .mockResolvedValueOnce({
        data: {
          model: {
            id: 1,
            ma_model: 'MERC-300-V8',
            ten_model: '300HP V8 2B529482 & Up',
            thuong_hieu: { code: 'MER', name: 'MERCURY' },
          },
          diagrams: [
            {
              id: 10,
              hinh_anh: 'uploads/so_do/sodo_test_new.webp',
              nhom_phu_tung: { ten_nhom: 'Accent Panel' },
              chi_tiets: [
                {
                  id: 100,
                  ref_number: 1,
                  qty: 1,
                  phu_tung: {
                    ma_phu_tung: '8M0142205',
                    ten_phu_tung: 'ACCENT COWL ASSEMBLY Redline Red',
                    gia_ban: 1200000,
                    is_gia_lien_he: false,
                  },
                },
              ],
            },
          ],
        },
      });

    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        {
          path: '/thuong-hieu/:brand/:type/:year/:model/so-do',
          component: SoDoPhuTung,
        },
      ],
    });
    await router.push('/thuong-hieu/mer/LDC01/2018/MERC-300-V8/so-do');
    await router.isReady();

    const queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    const wrapper = mount(SoDoPhuTung, {
      global: {
        plugins: [
          router,
          createTestingPinia(),
          [VueQueryPlugin, { queryClient }],
        ],
        stubs: {
          Teleport: true,
          'router-link': { template: '<a><slot /></a>' },
        },
      },
    });

    await flushPromises();
    await flushPromises();

    expect(wrapper.text()).toContain('Sơ đồ chi tiết');
    expect(wrapper.text()).toContain('Accent Panel');
    expect(wrapper.text()).toContain('8M0142205');
    const img = wrapper.find('img[alt="Sơ đồ phân rã"]');
    expect(img.exists()).toBe(true);
    expect(img.attributes('src')).toContain('sodo_old.jpg');

    await img.trigger('error');
    await flushPromises();
    await flushPromises();

    expect(axiosClient.get).toHaveBeenCalledTimes(2);
    expect(wrapper.find('img[alt="Sơ đồ phân rã"]').attributes('src')).toContain('sodo_test_new.webp');
  });
});
