<template>
  <div class="jpm-select-container" :class="{ 'is-active': isOpen }" ref="selectContainerRef">
    <!-- Nhãn phía trên nếu có -->
    <label v-if="label" class="filter-label mb-2 d-flex align-items-center justify-content-between">
      <span>{{ label }}</span>
      <span v-if="loading" class="spinner-border spinner-border-sm text-danger ms-2" role="status"></span>
    </label>

    <div
      class="custom-select-wrapper position-relative"
      :class="{ 'z-active': isOpen, 'is-disabled': disabled }"
    >
      <!-- Khung hiển thị giá trị được chọn (Toggle Box) -->
      <div
        class="custom-select-box d-flex align-items-center justify-content-between"
        :class="{
          'is-focused': isOpen,
          'has-value': hasSelectedValue,
          'is-disabled': disabled,
          'is-loading': loading,
          'has-error': !!error
        }"
        tabindex="0"
        role="combobox"
        :aria-expanded="isOpen"
        :aria-disabled="disabled"
        @click="toggleDropdown"
        @keydown="handleKeyDown"
      >
        <!-- Text giá trị đang chọn hoặc Placeholder -->
        <span class="select-display-text text-truncate">
          <template v-if="loading">
            <span class="text-muted"><i class="bi bi-arrow-repeat spin me-1"></i>Đang tải...</span>
          </template>
          <template v-else-if="hasSelectedValue">
            {{ selectedOptionLabel }}
          </template>
          <template v-else>
            <span class="text-placeholder">{{ placeholder }}</span>
          </template>
        </span>

        <!-- Icon bên phải: Mũi tên [v] -->
        <div class="select-actions d-flex align-items-center ms-2">
          <i
            class="bi bi-chevron-down select-arrow"
            :class="{ 'rotated': isOpen }"
          ></i>
        </div>
      </div>

      <!-- Menu Dropdown Xổ Xuống -->
      <transition name="dropdown-fade">
        <div
          v-if="isOpen && !disabled"
          ref="dropdownPanelRef"
          class="custom-dropdown-panel position-absolute"
          :class="{ 'align-right': alignRight, 'is-fit-longest': fitLongestOption }"
          role="listbox"
        >
          <!-- Ô tìm kiếm nếu searchable = true -->
          <div v-if="isSearchVisible" class="dropdown-search-box p-2 border-bottom">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white border-end-0">
                <i class="bi bi-search text-muted"></i>
              </span>
              <input
                ref="searchInputRef"
                v-model="searchQuery"
                type="text"
                class="form-control border-start-0 ps-0"
                placeholder="Tìm kiếm..."
                @click.stop
                @keydown.stop="handleSearchKeyDown"
              />
              <button
                v-if="searchQuery"
                class="btn btn-outline-secondary border-start-0"
                type="button"
                @click.stop="searchQuery = ''"
              >
                <i class="bi bi-x"></i>
              </button>
            </div>
          </div>
          <!-- Danh sách Options -->
          <ul class="jpm-select-options custom-dropdown-list list-unstyled mb-0 custom-scrollbar">
            <!-- Mục Tất cả / Bỏ chọn nếu có allOptionLabel -->
            <li
              v-if="allOptionLabel && !searchQuery"
              class="dropdown-item-option"
              :class="{ 'active': !hasSelectedValue }"
              @click="handleSelect('')"
            >
              {{ allOptionLabel }}
            </li>

            <!-- Trạng thái không có kết quả -->
            <li v-if="filteredOptions.length === 0" class="dropdown-item-empty text-center py-3 text-muted">
              <i class="bi bi-inbox d-block mb-1" style="font-size: 1.25rem;"></i>
              <span>{{ emptyText || 'Không tìm thấy dữ liệu' }}</span>
            </li>

            <!-- Các Options hợp lệ (hỗ trợ cả option phẳng và nhóm phân cấp 2 tầng) -->
            <template
              v-for="(opt, idx) in filteredOptions"
              :key="isGroupOption(opt) ? ('grp-' + opt.id) : getOptionValue(opt)"
            >
              <li v-if="isGroupOption(opt)" class="dropdown-group-wrapper">
                <div
                  class="dropdown-group-row d-flex align-items-center justify-content-between"
                  :class="{ 'is-group-active': isGroupChildSelected(opt) }"
                  @click.stop="toggleGroup(opt)"
                >
                  <span class="option-label">{{ getOptionLabel(opt) }}</span>
                  <i
                    class="bi bi-chevron-right dropdown-group-chevron ms-auto"
                    :class="{ expanded: isGroupExpanded(opt) }"
                  ></i>
                </div>

                <ul v-if="isGroupExpanded(opt)" class="dropdown-child-list list-unstyled mb-0">
                  <li
                    v-for="child in opt.children"
                    :key="getOptionValue(child)"
                    class="dropdown-item-option dropdown-child-option d-flex align-items-center gap-2"
                    :class="{
                      'active': isOptionSelected(child),
                      'disabled': child.disabled
                    }"
                    @click.stop="!child.disabled && handleSelect(child)"
                  >
                    <span class="dropdown-child-dot"></span>
                    <div class="option-text-wrap me-auto">
                      <span class="option-label">{{ getOptionLabel(child) }}</span>
                      <small v-if="child.subtitle" class="option-subtitle d-block text-muted">{{ child.subtitle }}</small>
                    </div>
                    <span v-if="child.badge" class="badge bg-light text-dark jpm-badge-sm">{{ child.badge }}</span>
                  </li>
                </ul>
              </li>

              <li
                v-else
                class="dropdown-item-option d-flex align-items-center justify-content-between"
                :class="{
                  'active': isOptionSelected(opt),
                  'highlighted': highlightedIndex === idx,
                  'disabled': opt.disabled
                }"
                @click="!opt.disabled && handleSelect(opt)"
                @mouseenter="highlightedIndex = idx"
              >
                <div class="option-text-wrap me-2">
                  <span class="option-label">{{ getOptionLabel(opt) }}</span>
                  <small v-if="opt.subtitle" class="option-subtitle d-block text-muted">{{ opt.subtitle }}</small>
                </div>
                <span v-if="opt.badge" class="badge bg-light text-dark jpm-badge-sm">{{ opt.badge }}</span>
              </li>
            </template>
          </ul>
        </div>
      </transition>
    </div>

    <!-- Thông báo lỗi nếu có -->
    <div v-if="error" class="error-feedback text-danger mt-1 small">
      <i class="bi bi-exclamation-circle me-1"></i>{{ error }}
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';

const props = defineProps({
  modelValue: {
    type: [String, Number, null],
    default: ''
  },
  options: {
    type: Array,
    default: () => []
  },
  placeholder: {
    type: String,
    default: 'Vui lòng chọn...'
  },
  label: {
    type: String,
    default: ''
  },
  allOptionLabel: {
    type: String,
    default: ''
  },
  valueKey: {
    type: String,
    default: 'id'
  },
  labelKey: {
    type: String,
    default: 'name'
  },
  disabled: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  },
  searchable: {
    type: Boolean,
    default: false
  },
  clearable: {
    type: Boolean,
    default: true
  },
  error: {
    type: String,
    default: ''
  },
  emptyText: {
    type: String,
    default: 'Không có dữ liệu'
  },
  fitLongestOption: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['update:modelValue', 'change', 'clear']);

const selectContainerRef = ref(null);
const dropdownPanelRef = ref(null);
const searchInputRef = ref(null);
const isOpen = ref(false);
const alignRight = ref(false);
const searchQuery = ref('');
const highlightedIndex = ref(-1);
const expandedGroups = ref({});

function isGroupOption(opt) {
  return Boolean(opt && typeof opt === 'object' && opt.isGroup === true && Array.isArray(opt.children));
}

function isGroupChildSelected(grp) {
  return isGroupOption(grp) && grp.children.some(ch => isOptionSelected(ch));
}

function isGroupExpanded(grp) {
  if (searchQuery.value.trim()) return true;
  if (expandedGroups.value[grp.id] !== undefined) {
    return expandedGroups.value[grp.id];
  }
  return isGroupChildSelected(grp);
}

function toggleGroup(grp) {
  expandedGroups.value[grp.id] = !isGroupExpanded(grp);
  nextTick(() => {
    updateDropdownAlignment();
  });
}

// ─── HELPERS ĐỌC OPTIONS ĐA DẠNG ──────────────────────────────
function getOptionValue(opt) {
  if (opt === null || opt === undefined) return '';
  if (typeof opt === 'string' || typeof opt === 'number') return opt;
  if (opt.value !== undefined) return opt.value;
  if (opt[props.valueKey] !== undefined) return opt[props.valueKey];
  return opt.id !== undefined ? opt.id : '';
}

function getOptionLabel(opt) {
  if (opt === null || opt === undefined) return '';
  if (typeof opt === 'string' || typeof opt === 'number') return String(opt);
  if (opt.label !== undefined) return opt.label;
  if (opt[props.labelKey] !== undefined) return String(opt[props.labelKey]);
  return opt.name || opt.ten_loai_dong_co || opt.ten_model || opt.ten_danh_muc || String(getOptionValue(opt));
}

function isOptionSelected(opt) {
  const val = getOptionValue(opt);
  return String(val) === String(props.modelValue);
}

// ─── COMPUTED ────────────────────────────────────────────────
const hasSelectedValue = computed(() => {
  return props.modelValue !== '' && props.modelValue !== null && props.modelValue !== undefined;
});

const selectedOptionLabel = computed(() => {
  if (!hasSelectedValue.value) return '';
  for (const opt of props.options) {
    if (isGroupOption(opt)) {
      const childMatch = opt.children.find(ch => String(getOptionValue(ch)) === String(props.modelValue));
      if (childMatch) return getOptionLabel(childMatch);
    } else if (String(getOptionValue(opt)) === String(props.modelValue)) {
      return getOptionLabel(opt);
    }
  }
  return String(props.modelValue);
});

const isSearchVisible = computed(() => {
  return props.searchable === true;
});

const filteredOptions = computed(() => {
  if (!searchQuery.value.trim()) return props.options;
  const q = searchQuery.value.toLowerCase().trim();
  const res = [];
  for (const opt of props.options) {
    if (isGroupOption(opt)) {
      const matchedChildren = opt.children.filter(ch => {
        const label = getOptionLabel(ch).toLowerCase();
        const sub = ch.subtitle ? ch.subtitle.toLowerCase() : '';
        return label.includes(q) || sub.includes(q);
      });
      if (matchedChildren.length > 0) {
        res.push({ ...opt, children: matchedChildren });
      }
    } else {
      const label = getOptionLabel(opt).toLowerCase();
      const sub = opt.subtitle ? opt.subtitle.toLowerCase() : '';
      if (label.includes(q) || sub.includes(q)) {
        res.push(opt);
      }
    }
  }
  return res;
});

// ─── ACTIONS ─────────────────────────────────────────────────
function updateDropdownAlignment() {
  if (typeof window === 'undefined' || !dropdownPanelRef.value || !selectContainerRef.value) return;
  const containerRect = selectContainerRef.value.getBoundingClientRect();
  const panelWidth = dropdownPanelRef.value.offsetWidth;
  const viewportWidth = window.innerWidth;
  // Nếu menu bung sang phải bị tràn khỏi mép màn hình và bung sang trái đủ chỗ -> neo sang mép phải
  if (containerRect.left + panelWidth > viewportWidth - 16 && containerRect.right - panelWidth >= 16) {
    alignRight.value = true;
  } else {
    alignRight.value = false;
  }
}

function toggleDropdown() {
  if (props.disabled || props.loading) return;
  isOpen.value = !isOpen.value;
  if (isOpen.value) {
    alignRight.value = false;
    searchQuery.value = '';
    highlightedIndex.value = -1;
    nextTick(() => {
      updateDropdownAlignment();
      if (isSearchVisible.value) {
        searchInputRef.value?.focus();
      }
    });
  }
}

function closeDropdown() {
  isOpen.value = false;
  alignRight.value = false;
  searchQuery.value = '';
  highlightedIndex.value = -1;
}

function handleSelect(opt) {
  const val = opt === '' ? '' : getOptionValue(opt);
  emit('update:modelValue', val);
  emit('change', opt === '' ? null : opt);
  closeDropdown();
}

function handleClear() {
  emit('update:modelValue', '');
  emit('clear');
  emit('change', null);
}

// ─── KEYBOARD NAVIGATION ─────────────────────────────────────
function handleKeyDown(e) {
  if (props.disabled) return;

  if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault();
    toggleDropdown();
  } else if (e.key === 'Escape') {
    closeDropdown();
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    if (!isOpen.value) {
      toggleDropdown();
    } else if (highlightedIndex.value < filteredOptions.value.length - 1) {
      highlightedIndex.value++;
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (highlightedIndex.value > 0) {
      highlightedIndex.value--;
    }
  }
}

function handleSearchKeyDown(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    if (highlightedIndex.value >= 0 && highlightedIndex.value < filteredOptions.value.length) {
      handleSelect(filteredOptions.value[highlightedIndex.value]);
    } else if (filteredOptions.value.length === 1) {
      handleSelect(filteredOptions.value[0]);
    }
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    if (highlightedIndex.value < filteredOptions.value.length - 1) {
      highlightedIndex.value++;
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (highlightedIndex.value > 0) {
      highlightedIndex.value--;
    }
  } else if (e.key === 'Escape') {
    closeDropdown();
  }
}

// ─── CLICK OUTSIDE LISTENER ──────────────────────────────────
function handleClickOutside(event) {
  if (selectContainerRef.value && !selectContainerRef.value.contains(event.target)) {
    closeDropdown();
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside);
});

// Khi cha đổi giá trị hoặc loading, tự reset search
watch(() => props.options, () => {
  highlightedIndex.value = -1;
});
</script>

<style scoped>
.jpm-select-container {
  position: relative;
  width: 100%;
}

.jpm-select-container.is-active {
  z-index: 1050;
}

.custom-select-wrapper {
  position: relative;
}

.custom-select-wrapper.z-active {
  z-index: 1050;
}

.custom-select-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 12px;
  height: var(--jpm-control-height, 37px);
  border-radius: var(--jpm-radius-control, 7px);
  border: 1px solid var(--jpm-neutral-200, #E2E8F0);
  background-color: var(--jpm-neutral-0, #FFFFFF);
  cursor: pointer;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  font-size: 0.96rem;
  font-weight: 500;
  color: var(--jpm-neutral-900, #0F172A);
  font-family: var(--default-font, 'Inter', sans-serif);
  outline: none;
  user-select: none;
}

.custom-select-box:hover:not(.is-disabled) {
  border-color: var(--jpm-neutral-300, #CBD5E1);
}

.custom-select-box.is-focused {
  border-color: var(--jpm-color-red-marine, #F82249);
  box-shadow: 0 0 0 3px rgba(248, 34, 73, 0.12);
}

.custom-select-box.has-value {
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 500;
}

.custom-select-box.is-disabled {
  background-color: var(--jpm-neutral-100, #F1F5F9);
  color: var(--jpm-neutral-400, #94A3B8);
  cursor: not-allowed;
  opacity: 0.7;
}

.custom-select-box.has-error {
  border-color: var(--accent-color, #F82249);
}

.text-placeholder {
  color: var(--jpm-neutral-500, #64748B);
  font-weight: 500;
}

.select-display-text {
  font-weight: 500;
}

.select-arrow {
  font-size: 0.75rem;
  color: var(--jpm-neutral-500, #64748B);
  transition: transform 0.25s ease;
}

.select-arrow.rotated {
  transform: rotate(180deg);
  color: var(--jpm-color-red-marine, #F82249);
}

/* Panel Menu Dropdown (Tự động giãn ngang theo tên dài nhất, không cắt dấu ...) */
.custom-dropdown-panel {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  min-width: 100%;
  width: max-content;
  max-width: min(640px, calc(100vw - 32px));
  background-color: var(--jpm-neutral-0, #FFFFFF);
  border: 1px solid var(--jpm-neutral-200, #E2E8F0);
  border-radius: var(--jpm-radius-control, 8px);
  box-shadow: 0 10px 28px -6px rgba(10, 17, 40, 0.12) !important;
  overflow: hidden;
  z-index: 1060;
}

.custom-dropdown-panel.align-right {
  left: auto;
  right: 0;
}

/* Đảm bảo danh sách options bên trong Panel luôn có padding & pill đồng bộ chuẩn Cửa Hàng */
.custom-dropdown-panel > .jpm-select-options,
.custom-dropdown-panel > .custom-dropdown-list {
  position: static !important;
  top: auto !important;
  left: auto !important;
  right: auto !important;
  bottom: auto !important;
  width: 100% !important;
  min-width: 0 !important;
  max-width: 100% !important;
  border: none !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  background: transparent !important;
  margin: 0 !important;
  padding: 6px !important;
  max-height: 368px !important; /* Hiển thị gọn danh sách thương hiệu không dư thanh cuộn */
  overflow-y: auto !important;
  overflow-x: hidden !important;
  scrollbar-gutter: stable;
  display: flex !important;
  flex-direction: column !important;
  gap: 3px !important;
  list-style: none !important;
}

.custom-dropdown-panel.is-fit-longest {
  min-width: 100%;
  width: max-content !important;
  max-width: calc(100vw - 24px) !important;
}

.custom-dropdown-panel.is-fit-longest > .jpm-select-options,
.custom-dropdown-panel.is-fit-longest > .custom-dropdown-list {
  width: 100% !important;
  min-width: 100% !important;
  max-width: 100% !important;
  overflow-x: auto !important;
}

.dropdown-item-option {
  padding: 8px 12px;
  font-family: var(--default-font, 'Inter', sans-serif);
  font-size: 0.88rem;
  font-weight: 500;
  color: #475569;
  border-radius: var(--jpm-radius-control, 8px);
  cursor: pointer;
  transition: color 0.15s ease;
  line-height: 1.35;
  white-space: nowrap;
}

.dropdown-item-option .option-text-wrap {
  min-width: 0;
  white-space: nowrap;
}

.dropdown-item-option .option-label {
  font-weight: inherit;
  color: inherit;
  white-space: nowrap;
}

@media (max-width: 575.98px) {
  .custom-dropdown-panel:not(.is-fit-longest) {
    width: 100%;
    max-width: 100%;
  }
  .custom-dropdown-panel:not(.is-fit-longest) .dropdown-item-option,
  .custom-dropdown-panel:not(.is-fit-longest) .dropdown-item-option .option-text-wrap,
  .custom-dropdown-panel:not(.is-fit-longest) .dropdown-item-option .option-label {
    white-space: normal;
    word-break: break-word;
  }
}

.dropdown-item-option:hover,
.dropdown-item-option.highlighted {
  background-color: #f1f5f9;
  color: var(--jpm-color-navy-dark, #0A1128);
}

.dropdown-item-option:hover .option-label,
.dropdown-item-option.highlighted .option-label {
  color: var(--jpm-color-navy-dark, #0A1128);
}

.dropdown-item-option.active {
  background-color: rgba(248, 34, 73, 0.08);
  color: var(--jpm-color-red-marine, #F82249);
  font-weight: 600;
}

.dropdown-item-option.active .option-label {
  color: var(--jpm-color-red-marine, #F82249);
  font-weight: 600;
}

.dropdown-item-option.active:hover,
.dropdown-item-option.active.highlighted {
  background-color: rgba(248, 34, 73, 0.12);
  color: var(--jpm-color-red-marine, #F82249);
}

.dropdown-item-option.disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

/* Phân cấp nhóm 2 tầng trong Dropdown (đồng bộ cây danh mục bên Sản phẩm) */
.dropdown-group-wrapper {
  display: flex;
  flex-direction: column;
  width: 100%;
}

.dropdown-group-row {
  padding: 8px 12px;
  font-family: var(--default-font, 'Inter', sans-serif);
  font-size: 0.88rem;
  font-weight: 600;
  color: #334155;
  border-radius: var(--jpm-radius-control, 8px);
  cursor: pointer;
  white-space: nowrap;
  gap: 10px;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.dropdown-group-row:hover {
  background-color: #f1f5f9;
  color: var(--jpm-color-navy-dark, #0A1128);
}

.dropdown-group-row.is-group-active {
  background-color: #f8fafc;
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 700;
}

.dropdown-group-chevron {
  font-size: 0.76rem;
  color: inherit;
  opacity: 0.7;
  flex-shrink: 0;
  transition: transform 0.2s ease, opacity 0.15s ease;
}

.dropdown-group-row:hover .dropdown-group-chevron {
  opacity: 1;
}

.dropdown-group-chevron.expanded {
  transform: rotate(90deg);
}

.custom-dropdown-panel ul.dropdown-child-list {
  display: flex !important;
  flex-direction: column !important;
  gap: 2px !important;
  width: auto !important;
  min-width: 0 !important;
  max-width: 100% !important;
  align-self: stretch !important;
  margin: 3px 0 5px 12px !important;
  padding: 0 0 0 10px !important;
  border: none !important;
  border-left: 1.5px solid #e2e8f0 !important;
  position: static !important;
  max-height: none !important;
  overflow: visible !important;
}

.dropdown-child-option {
  padding: 7px 10px;
  font-size: 0.85rem;
}

.dropdown-child-dot {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: currentColor;
  opacity: 0.55;
  flex-shrink: 0;
}

.dropdown-child-option.active .dropdown-child-dot {
  opacity: 1;
}

.option-subtitle {
  font-size: 0.75rem;
}

.jpm-badge-sm {
  font-size: 0.7rem;
  border-radius: var(--jpm-radius-badge, 6px);
  padding: 2px 6px;
}

/* Scrollbar tinh chỉnh (reset kế thừa scrollbar-color từ parent để WebKit 5px luôn áp dụng) */
.custom-scrollbar {
  scrollbar-width: auto !important;
  scrollbar-color: auto !important;
}
@supports (-moz-appearance: none) {
  .custom-scrollbar {
    scrollbar-width: thin !important;
    scrollbar-color: var(--jpm-neutral-300, #CBD5E1) transparent !important;
  }
}
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
  height: 5px;
}
.custom-scrollbar::-webkit-scrollbar-button {
  display: none;
  width: 0;
  height: 0;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: var(--jpm-neutral-300, #CBD5E1);
  border-radius: var(--jpm-radius-badge, 6px);
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: var(--jpm-neutral-400, #94A3B8);
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}

/* Animation mở đóng */
.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}
.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.spin {
  display: inline-block;
  animation: spin 1s linear infinite;
}
@keyframes spin {
  100% {
    transform: rotate(360deg);
  }
}
</style>
