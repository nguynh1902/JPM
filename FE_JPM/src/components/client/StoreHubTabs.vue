<template>
  <div class="store-hub-tabs-bar">
    <div class="container">
      <div class="store-hub-tabs-inner">
        <nav class="store-hub-segmented" aria-label="Phân khu cửa hàng">
          <button
            type="button"
            class="store-hub-tab-btn"
            :class="{ active: activeMode === 'products' }"
            @click="switchMode('products')"
          >
            <i class="bi bi-bag-check store-hub-tab-icon"></i>
            <span>Sản phẩm phổ thông</span>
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
            <i class="bi bi-gear-wide-connected store-hub-tab-icon"></i>
            <span>Phụ tùng động cơ</span>
            <span
              v-if="showOemCount"
              class="store-hub-tab-count"
            >{{ oemCount }}</span>
          </button>
        </nav>

        <div class="store-hub-hint d-none d-lg-flex align-items-center gap-2">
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
    return 'Sản phẩm thương mại, dầu nhớt, thiết bị hàng hải có giá niêm yết';
  }
  return 'Tra cứu mã linh kiện chính hãng, sơ đồ rã máy theo model động cơ';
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
  padding: 12px 0;
  position: relative;
  z-index: 20;
}

.store-hub-tabs-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.store-hub-segmented {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background-color: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 4px;
  max-width: 100%;
  overflow-x: auto;
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.store-hub-segmented::-webkit-scrollbar {
  display: none;
}

.store-hub-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.02rem;
  font-weight: 600;
  letter-spacing: -0.01em;
  color: #475569;
  background: transparent;
  border: none;
  border-radius: 7px;
  padding: 9px 18px;
  white-space: nowrap;
  cursor: pointer;
  transition: background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
}

.store-hub-tab-icon {
  font-size: 0.98rem;
  color: #64748b;
  transition: color 0.2s ease;
}

.store-hub-tab-btn:hover {
  color: var(--heading-color, #0A1128);
}

.store-hub-tab-btn:hover .store-hub-tab-icon {
  color: var(--heading-color, #0A1128);
}

.store-hub-tab-btn.active {
  background-color: #ffffff;
  color: var(--heading-color, #0A1128);
  font-weight: 700;
  box-shadow: 0 1px 3px rgba(10, 17, 40, 0.08), 0 1px 2px rgba(10, 17, 40, 0.04);
}

.store-hub-tab-btn.active .store-hub-tab-icon {
  color: var(--jpm-color-red-marine, #F82249);
}

.store-hub-tab-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.76rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: var(--jpm-radius-badge, 6px);
  background-color: #e2e8f0;
  color: #334155;
  line-height: 1.2;
  font-variant-numeric: tabular-nums;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.store-hub-tab-btn.active .store-hub-tab-count {
  background-color: rgba(248, 34, 73, 0.12);
  color: var(--jpm-color-red-marine, #F82249);
}

.store-hub-hint {
  font-size: 0.82rem;
  color: #64748b;
  font-weight: 500;
  white-space: nowrap;
}

.store-hub-hint i {
  color: #94a3b8;
  font-size: 0.92rem;
}

@media (max-width: 575.98px) {
  .store-hub-tabs-bar {
    padding: 10px 0;
  }
  .store-hub-segmented {
    width: 100%;
    display: flex;
  }
  .store-hub-tab-btn {
    flex: 1 1 0;
    justify-content: center;
    font-size: 0.92rem;
    padding: 8px 10px;
  }
}
</style>
