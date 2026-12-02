import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import StoreHubTabs from '@/components/client/StoreHubTabs.vue';

const mockPush = vi.fn();

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: mockPush }),
}));

describe('StoreHubTabs.vue', () => {
  beforeEach(() => {
    mockPush.mockClear();
  });

  it('highlights the active mode tab and navigates between store and OEM modes preserving keyword', async () => {
    const wrapper = mount(StoreHubTabs, {
      props: {
        activeMode: 'products',
        keyword: '8M0182225',
        storeCount: 2,
        oemCount: 5,
      },
    });

    const buttons = wrapper.findAll('.store-hub-tab-btn');
    expect(buttons).toHaveLength(2);
    expect(buttons[0].classes()).toContain('active');
    expect(buttons[1].classes()).not.toContain('active');
    expect(buttons[0].find('.store-hub-tab-count').text()).toBe('2');
    expect(buttons[1].find('.store-hub-tab-count').text()).toBe('5');

    await buttons[1].trigger('click');
    expect(mockPush).toHaveBeenCalledWith({
      path: '/tra-cuu',
      query: { keyword: '8M0182225' },
    });
  });

  it('navigates from OEM mode back to commercial store without query when keyword is blank', async () => {
    const wrapper = mount(StoreHubTabs, {
      props: {
        activeMode: 'oem',
        keyword: '   ',
        storeCount: 3,
        oemCount: 1,
      },
    });

    const buttons = wrapper.findAll('.store-hub-tab-btn');
    expect(buttons[1].classes()).toContain('active');
    expect(wrapper.findAll('.store-hub-tab-count')).toHaveLength(0);

    await buttons[0].trigger('click');
    expect(mockPush).toHaveBeenCalledWith({
      path: '/san-pham',
      query: {},
    });
  });
});
