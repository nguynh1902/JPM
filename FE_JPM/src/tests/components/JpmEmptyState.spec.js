import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import JpmEmptyState from '@/components/common/JpmEmptyState.vue';

describe('JpmEmptyState.vue', () => {
  it.each(['garage', 'parts', 'orders', 'address', 'search', 'diagram', 'news', 'cart'])(
    'renders unified monochrome slate line-art SVG for variant "%s"',
    (variant) => {
      const wrapper = mount(JpmEmptyState, {
        props: {
          variant,
          title: `Tiêu đề ${variant}`,
          description: `Mô tả ${variant}`,
        },
      });

      expect(wrapper.find('.jpm-empty-art svg').exists()).toBe(true);
      expect(wrapper.find('.jpm-empty-title').text()).toBe(`Tiêu đề ${variant}`);
      expect(wrapper.find('.jpm-empty-desc').text()).toBe(`Mô tả ${variant}`);
    }
  );
});
