import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import VSelectVi from '@/components/common/VSelectVi.vue';

describe('VSelectVi.vue', () => {
  it('renders Vietnamese empty list message by default when options are empty', async () => {
    const wrapper = mount(VSelectVi, {
      props: {
        modelValue: null,
        options: [],
        placeholder: '-- Không có (Cấp 1 - Nhóm chính) --',
      },
    });

    await wrapper.find('.multiselect').trigger('mousedown');
    expect(wrapper.text()).toContain('Danh sách trống');
    expect(wrapper.text()).not.toContain('The list is empty');
  });

  it('renders Vietnamese no-results message when search does not match', async () => {
    const wrapper = mount(VSelectVi, {
      props: {
        modelValue: null,
        options: [{ value: 1, label: 'Dầu nhớt' }],
        searchable: true,
      },
    });

    const input = wrapper.find('.multiselect-search');
    await input.setValue('khong-ton-tai');
    expect(wrapper.text()).toContain('Không tìm thấy kết quả');
    expect(wrapper.text()).not.toContain('No results found');
  });

  it('renders Vietnamese summary label in multiple mode', () => {
    const wrapper = mount(VSelectVi, {
      props: {
        modelValue: [1, 2],
        mode: 'multiple',
        options: [
          { value: 1, label: 'Mục 1' },
          { value: 2, label: 'Mục 2' },
        ],
      },
    });

    expect(wrapper.text()).toContain('Đã chọn 2 mục');
  });
});
