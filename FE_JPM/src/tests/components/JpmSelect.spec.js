import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import JpmSelect from '@/components/client/JpmSelect.vue';
import { groupModelsByStroke } from '@/utils/engineModelGrouping';

describe('JpmSelect.vue', () => {
  const options = [
    { id: 1, name: 'Yamaha' },
    { id: 2, name: 'Honda' },
    { id: 3, name: 'Mercury' },
  ];

  it('renders placeholder when no value is selected', () => {
    const wrapper = mount(JpmSelect, {
      props: {
        modelValue: null,
        options,
        placeholder: 'Chọn thương hiệu',
      },
    });

    expect(wrapper.text()).toContain('Chọn thương hiệu');
    expect(wrapper.find('.custom-dropdown-panel').exists()).toBe(false);
  });

  it('opens dropdown on box click and emits update:modelValue when an option is clicked', async () => {
    const wrapper = mount(JpmSelect, {
      props: {
        modelValue: null,
        options,
        placeholder: 'Chọn thương hiệu',
      },
    });

    const box = wrapper.find('.custom-select-box');
    await box.trigger('click');

    expect(wrapper.find('.custom-dropdown-panel').exists()).toBe(true);

    const items = wrapper.findAll('.dropdown-item-option');
    expect(items.length).toBe(3);
    expect(items[0].text()).toContain('Yamaha');

    await items[0].trigger('click');
    expect(wrapper.emitted('update:modelValue')).toBeTruthy();
    expect(wrapper.emitted('update:modelValue')[0]).toEqual([1]);
  });

  it('filters options with search field when searchable is true', async () => {
    const wrapper = mount(JpmSelect, {
      props: {
        modelValue: null,
        options,
        searchable: true,
      },
    });

    await wrapper.find('.custom-select-box').trigger('click');
    const searchInput = wrapper.find('.dropdown-search-box input');
    expect(searchInput.exists()).toBe(true);

    await searchInput.setValue('Hon');
    const items = wrapper.findAll('.dropdown-item-option');
    expect(items.length).toBe(1);
    expect(items[0].text()).toContain('Honda');
  });

  it('displays correct label for primitive options', () => {
    const wrapper = mount(JpmSelect, {
      props: {
        modelValue: 2024,
        options: [2022, 2023, 2024],
      },
    });

    expect(wrapper.find('.select-display-text').text()).toContain('2024');
  });

  it('supports expandable 2-level stroke groups and selects nested model cleanly', async () => {
    const grouped = groupModelsByStroke([
      { id: 10, ten_model: '300HP V8', loai_nhip: '4 Thì' },
      { id: 11, ten_model: 'F150 2-Stroke', loai_nhip: '2 Thì' },
      { id: 12, ten_model: 'General Auxiliary', loai_nhip: '' },
    ]);

    const wrapper = mount(JpmSelect, {
      props: {
        modelValue: '',
        options: grouped,
        valueKey: 'id',
        labelKey: 'ten_model',
        placeholder: 'Tất cả model',
        allOptionLabel: 'Tất cả model',
      },
    });

    await wrapper.find('.custom-select-box').trigger('click');

    const groupRows = wrapper.findAll('.dropdown-group-row');
    expect(groupRows).toHaveLength(2);
    expect(groupRows[0].text()).toContain('2 Thì');
    expect(groupRows[1].text()).toContain('4 Thì');
    expect(wrapper.findAll('.dropdown-child-option')).toHaveLength(0);

    // Click "4 Thì" to expand nested models without closing the dropdown
    await groupRows[1].trigger('click');
    expect(wrapper.find('.custom-dropdown-panel').exists()).toBe(true);
    const childItems = wrapper.findAll('.dropdown-child-option');
    expect(childItems).toHaveLength(1);
    expect(childItems[0].text()).toContain('300HP V8');

    // Select child model -> emits value and closes dropdown
    await childItems[0].trigger('click');
    expect(wrapper.emitted('update:modelValue')[0]).toEqual([10]);
  });
});
