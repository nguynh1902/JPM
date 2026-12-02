<template>
  <div class="store-hub-tabs-bar">
    <div class="container">
      <div class="store-hub-tabs-inner">
        <nav class="store-hub-nav" aria-label="Phân khu cửa hàng">
          <button
            type="button"
            class="store-hub-tab-btn"
            :class="{ active: activeMode === 'products' }"
            @click="switchMode('products')"
          >
            <span>Thiết bị &amp; Vật tư</span>
            <span
              v-if="showStoreCount"
              class="store-hub-tab-count"
            >{{ storeCount }}</span>
          </button>

          <button
            type="button"
            class="store-hub-tab-btn"
            :class="{ active: activeMode === 'oem' }"
            @click="switchMode('oem')"
          >
            <span>Phụ tùng &amp; Sơ đồ OEM</span>
            <span
              v-if="showOemCount"
              class="store-hub-tab-count"
            >{{ oemCount }}</span>
          </button>
        </nav>

        <div class="store-hub-hint d-none d-md-flex align-items-center gap-2">
          <i class="bi" :class="activeMode === 'products' ? 'bi-bag-check' : 'bi-diagram-3'"></i>
          <span>{{ modeHint }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';

const props = defineProps({
  activeMode: {
    type: String,
    required: true,
    validator: (val) => ['products', 'oem'].includes(val),
  },
  keyword: {
    type: String,
    default: '',
  },
  storeCount: {
    type: Number,
    default: null,
  },
  oemCount: {
    type: Number,
    default: null,
  },
});

const router = useRouter();

const normalizedKeyword = computed(() => String(props.keyword || '').trim());
const showStoreCount = computed(() => props.storeCount !== null && props.storeCount !== undefined && normalizedKeyword.value !== '');
const showOemCount = computed(() => props.oemCount !== null && props.oemCount !== undefined && normalizedKeyword.value !== '');

const modeHint = computed(() => {
  if (props.activeMode === 'products') {
    return 'Sản phẩm thương mại, dầu nhớt & thiết bị hàng hải có giá niêm yết';
  }
  return 'Tra cứu mã linh kiện chính hãng & sơ đồ rã máy theo model động cơ';
});

const switchMode = (targetMode) => {
  if (targetMode === props.activeMode) return;
  const query = normalizedKeyword.value ? { keyword: normalizedKeyword.value } : {};
  router.push({
    path: targetMode === 'products' ? '/san-pham' : '/tra-cuu',
    query,
  });
};
</script>

<style scoped>
.store-hub-tabs-bar {
  background-color: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  position: relative;
  z-index: 20;
}

.store-hub-tabs-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.store-hub-nav {
  display: flex;
  align-items: center;
  gap: 6px;
  overflow-x: auto;
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.store-hub-nav::-webkit-scrollbar {
  display: none;
}

.store-hub-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 0.94rem;
  font-weight: 600;
  color: #64748b;
  background: transparent;
  border: none;
  border-bottom: 2.5px solid transparent;
  padding: 13px 16px 11px;
  white-space: nowrap;
  cursor: pointer;
  transition: color 0.2s ease, border-color 0.2s ease;
  margin-bottom: -1px;
}

.store-hub-tab-btn:first-child {
  padding-left: 4px;
}

.store-hub-tab-btn:hover {
  color: var(--heading-color, #0A1128);
}

.store-hub-tab-btn.active {
  color: var(--jpm-color-red-marine, #F82249);
  font-weight: 700;
  border-bottom-color: var(--jpm-color-red-marine, #F82249);
}

.store-hub-tab-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: var(--jpm-radius-badge, 6px);
  background-color: #f1f5f9;
  color: #475569;
  line-height: 1.2;
  font-variant-numeric: tabular-nums;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.store-hub-tab-btn.active .store-hub-tab-count {
  background-color: rgba(248, 34, 73, 0.12);
  color: var(--jpm-color-red-marine, #F82249);
}

.store-hub-hint {
  font-size: 0.8rem;
  color: #64748b;
  font-weight: 500;
  white-space: nowrap;
}

.store-hub-hint i {
  color: #94a3b8;
  font-size: 0.9rem;
}

@media (max-width: 575.98px) {
  .store-hub-tab-btn {
    font-size: 0.88rem;
    padding: 11px 12px 10px;
  }
}
</style>
