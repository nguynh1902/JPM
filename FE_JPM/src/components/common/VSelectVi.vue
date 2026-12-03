<script>
import { defineComponent, h } from 'vue';
import Multiselect from '@vueform/multiselect';

/**
 * Wrapper cho @vueform/multiselect với bộ chữ mặc định tiếng Việt
 * cho các trạng thái rỗng/tìm kiếm/chọn nhiều trên toàn bộ Admin.
 */
export default defineComponent({
  name: 'VSelectVi',
  inheritAttrs: false,
  props: {
    noOptionsText: {
      type: [String, Object],
      default: 'Danh sách trống',
    },
    noResultsText: {
      type: [String, Object],
      default: 'Không tìm thấy kết quả',
    },
    multipleLabel: {
      type: Function,
      default: (values) =>
        Array.isArray(values) && values.length > 0
          ? `Đã chọn ${values.length} mục`
          : 'Chưa chọn mục nào',
    },
  },
  setup(props, { attrs, slots, expose }) {
    let innerRef = null;

    expose({
      clear: (...args) => innerRef?.clear?.(...args),
      open: (...args) => innerRef?.open?.(...args),
      close: (...args) => innerRef?.close?.(...args),
      focus: (...args) => innerRef?.focus?.(...args),
      blur: (...args) => innerRef?.blur?.(...args),
    });

    return () =>
      h(
        Multiselect,
        {
          ...attrs,
          ref: (el) => {
            innerRef = el;
          },
          noOptionsText: props.noOptionsText,
          noResultsText: props.noResultsText,
          multipleLabel: props.multipleLabel,
        },
        slots
      );
  },
});
</script>
