<template>
  <div class="cua-hang-hub-page main-page">
    <!-- HERO BANNER CỬA HÀNG THỐNG NHẤT (CỐ ĐỊNH KHÔNG CHỚP KHI CHUYỂN TAB) -->
    <div class="store-hero-banner position-relative overflow-hidden" :class="{ 'banner-no-img': !storeBannerUrl }">
      <img
        v-if="storeBannerUrl"
        :src="storeBannerUrl"
        alt=""
        aria-hidden="true"
        class="store-banner-bg-img"
        @error="onStoreBannerError"
      />
      <div class="store-banner-overlay"></div>

      <div v-if="!storeBannerUrl" class="banner-placeholder-pattern">
        <i class="bi bi-compass"></i>
      </div>

      <div class="container h-100 position-relative z-2">
        <div class="row h-100 align-items-center">
          <div class="col-12 col-md-9 col-lg-7 store-banner-content py-4 py-lg-0">
            <div class="d-inline-flex align-items-center gap-2 store-banner-badge mb-2">
              <span class="badge-dot"></span>
              <span>JPM MARINE STORE</span>
              <span class="badge-divider">•</span>
              <span class="badge-sub">CHÍNH HÃNG NHẬT BẢN</span>
            </div>

            <h1 class="store-banner-title mb-2">
              <template v-if="settings?.store_banner_title">
                {{ settings.store_banner_title }}
              </template>
              <template v-else>
                Cửa hàng <span class="text-danger">phụ tùng</span>
              </template>
            </h1>

            <p class="store-banner-subtitle mb-0">
              {{ settings?.store_banner_subtitle || 'Khám phá hệ sinh thái sản phẩm phổ thông, phụ tùng động cơ thủy và sơ đồ kỹ thuật chính hãng từ các thương hiệu dẫn đầu.' }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- THANH CHUYỂN PHÂN KHU CỬA HÀNG (SEGMENTED SWITCH) -->
    <StoreHubTabs
      :active-mode="activeMode"
      :keyword="hubState.keyword"
      :store-count="hubState.storeCount"
      :oem-count="hubState.oemCount"
    />

    <!-- NỘI DUNG TỪNG PHÂN KHU (CHUYỂN TẠI CHỖ TRONG CÙNG 1 HUB) -->
    <SanPham
      v-if="activeMode === 'products'"
      embedded
      @update:hub-state="handleHubState"
    />
    <KetQuaTraCuu
      v-else
      embedded
      @update:hub-state="handleHubState"
    />
  </div>
</template>

<script setup>
import { computed, reactive, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useSiteSettings } from '../../../composables/useSiteSettings';
import { useHeroBanner } from '../../../composables/useHeroBanner';
import StoreHubTabs from '../../../components/client/StoreHubTabs.vue';
import SanPham from './SanPham.vue';
import KetQuaTraCuu from './KetQuaTraCuu.vue';

const route = useRoute();
const { settings } = useSiteSettings();
const { bannerUrl: storeBannerUrl, onBannerImgError: onStoreBannerError } = useHeroBanner(
  settings,
  'store_banner_image',
  '/client/image/tracuu_banner.png'
);

const activeMode = computed(() => {
  if (route.path.startsWith('/tra-cuu') || route.meta?.storeMode === 'oem') {
    return 'oem';
  }
  return 'products';
});

const hubState = reactive({
  keyword: String(route.query.keyword || ''),
  storeCount: null,
  oemCount: null,
});

watch(
  () => route.query.keyword,
  (kw) => {
    hubState.keyword = String(kw || '');
    if (!hubState.keyword.trim()) {
      hubState.storeCount = null;
      hubState.oemCount = null;
    }
  }
);

const handleHubState = (payload) => {
  if (!payload) return;
  hubState.keyword = String(payload.keyword ?? '');
  hubState.storeCount = payload.storeCount ?? null;
  hubState.oemCount = payload.oemCount ?? null;
};
</script>

<style scoped>
.cua-hang-hub-page {
  background-color: #f8fafc;
  min-height: 100vh;
}
</style>
