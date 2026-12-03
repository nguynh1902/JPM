<template>
  <div class="shop-catalog-page main-page" :class="{ 'is-embedded': embedded }">

    <!-- HERO BANNER CỬA HÀNG DÀI NGANG FULL MÀN HÌNH -->
    <div v-if="!embedded" class="store-hero-banner position-relative overflow-hidden" :class="{ 'banner-no-img': !storeBannerUrl }">
      <img
        v-if="storeBannerUrl"
        :src="storeBannerUrl"
        alt=""
        aria-hidden="true"
        class="store-banner-bg-img"
        @error="onStoreBannerError"
      />
      <!-- Lớp phủ Gradient làm trắng bên trái mềm mại -->
      <div class="store-banner-overlay"></div>

      <!-- Nội dung chữ bên trái -->
      <div class="container h-100 position-relative z-2">
        <div class="row h-100 align-items-center">
          <div class="col-12 col-md-9 col-lg-7 store-banner-content py-4 py-lg-0">
            <!-- Badge thương hiệu cao cấp -->
            <div class="d-inline-flex align-items-center gap-2 store-banner-badge mb-2">
              <span class="badge-dot"></span>
              <span>JPM MARINE STORE</span>
              <span class="badge-divider">•</span>
              <span class="badge-sub">CHÍNH HÃNG NHẬT BẢN</span>
            </div>
            
            <!-- Tiêu đề lớn -->
            <h1 class="store-banner-title mb-2">
              <template v-if="settings.store_banner_title">
                {{ settings.store_banner_title }}
              </template>
              <template v-else>
                Cửa hàng <span class="text-danger">phụ tùng</span>
              </template>
            </h1>

            <!-- Dòng chữ nhỏ mô tả bên dưới -->
            <p class="store-banner-subtitle mb-0">
              {{ settings.store_banner_subtitle || 'Khám phá hệ sinh thái phụ tùng động cơ thủy, dầu nhớt và vật tư hàng hải chính hãng từ các thương hiệu dẫn đầu.' }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- STORE HUB TABS: CHUYỂN NHANH GIỮA SẢN PHẨM PHỔ THÔNG VÀ PHỤ TÙNG ĐỘNG CƠ -->
    <StoreHubTabs
      v-if="!embedded"
      active-mode="products"
      :keyword="searchKeyword"
      :store-count="storeMatchCount"
      :oem-count="oemMatchCount"
    />

    <section id="products-section" class="section pb-5 pt-4">
      <div class="container">

        <!-- MAIN CONTENT: SPLIT LAYOUT -->
        <div class="jpm-split-layout mt-1">
          
          <!-- SIDEBAR -->
          <div class="jpm-split-sidebar mb-4 mb-lg-0">
            <div class="card sticky-sidebar catalog-sidebar-card">
              <div class="catalog-sidebar-header">
                <h3 class="catalog-sidebar-title mb-0">Bộ lọc</h3>
                <button 
                  type="button"
                  class="btn-reset-sidebar-filter" 
                  :class="{ 'is-hidden': !(selectedCategories.length > 0 || searchInput) }"
                  @click="resetFilters"
                >
                  Xóa lọc
                </button>
              </div>
                
              <div class="catalog-sidebar-body custom-scrollbar">
                <!-- TÌM KIẾM SẢN PHẨM -->
                <div class="search-input-box mb-3">
                  <i class="bi bi-search search-input-icon"></i>
                  <input 
                    type="text" 
                    class="search-input-field" 
                    placeholder="Tìm tên hoặc mã..." 
                    v-model="searchInput" 
                    @keyup.enter="performSearch"
                  >
                  <button 
                    v-if="searchInput" 
                    type="button" 
                    class="btn-clear-search" 
                    @click="searchInput = ''; searchKeyword = ''"
                    title="Xóa tìm kiếm"
                  >
                    <i class="bi bi-x-circle-fill"></i>
                  </button>
                </div>

                <!-- DANH MỤC THIẾT BỊ -->
                <div class="sidebar-category-section">
                  <div class="sidebar-section-title mb-2">
                    Danh mục thiết bị
                  </div>
                  <div v-if="isLoadingCategories" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-danger"></div>
                  </div>
                  <div v-else class="catalog-nav-list">
                    <!-- Nút Tất Cả Sản Phẩm -->
                    <button
                      type="button"
                      class="catalog-nav-btn"
                      :class="{ active: selectedCategories.length === 0 }"
                      @click="selectAllCategories"
                    >
                      <span class="catalog-nav-text">Tất cả sản phẩm</span>
                      <i class="bi bi-chevron-right catalog-nav-arrow ms-auto"></i>
                    </button>

                    <!-- Danh mục 2 cấp lấy từ API -->
                    <div v-for="parent in parentCategories" :key="parent.id" class="catalog-parent-group">
                      <button
                        type="button"
                        class="catalog-parent-row"
                        :class="{
                          active: selectedCategories.includes(parent.slug),
                          'is-parent-active': !selectedCategories.includes(parent.slug) && isParentOrChildActive(parent)
                        }"
                        @click="selectParentCategory(parent)"
                      >
                        <span class="catalog-nav-text" :title="parent.ten_danh_muc">{{ parent.ten_danh_muc }}</span>
                        <i
                          v-if="parent.children.length > 0"
                          class="bi bi-chevron-down catalog-parent-chevron ms-auto"
                          :class="{ expanded: isParentExpanded(parent) }"
                        ></i>
                        <i v-else class="bi bi-chevron-right catalog-nav-arrow ms-auto"></i>
                      </button>

                      <div v-if="parent.children.length > 0 && isParentExpanded(parent)" class="catalog-child-list">
                        <button
                          v-for="child in parent.children"
                          :key="child.id"
                          type="button"
                          class="catalog-child-btn"
                          :class="{ active: selectedCategories.includes(child.slug) }"
                          @click="selectCategory(child.slug)"
                        >
                          <span class="catalog-child-dot"></span>
                          <span class="catalog-nav-text" :title="child.ten_danh_muc">{{ child.ten_danh_muc }}</span>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- PRODUCT GRID -->
          <div class="jpm-split-content pl-lg-4">
            
            
            
            <!-- GROUPED MODE (Default, no filters) -->
            <div v-if="isGroupedMode">
              <div v-if="isLoadingGrouped" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                <div class="col" v-for="i in 8" :key="i">
                  <ProductCard :loading="true" />
                </div>
              </div>
              <div v-else-if="groupedCategories.length > 0">
                <div v-for="cat in groupedCategories" :key="cat.id" class="mb-5">
                  <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                    <h4 class="jpm-section-heading">{{ cat.ten_danh_muc }}</h4>
                    <button type="button" class="jpm-more-link" @click="viewCategory(cat.slug)">
                      Xem thêm <i class="bi bi-arrow-right"></i>
                    </button>
                  </div>
                  
                  <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                    <div class="col" v-for="prod in (cat.products ? cat.products.slice(0, 4) : [])" :key="prod.id">
                      <ProductCard :product="prod" />
                    </div>
                  </div>
                </div>
              </div>
              <JpmEmptyState
                v-else
                variant="parts"
                title="Chưa Có Sản Phẩm Nào"
                description="Danh mục sản phẩm hiện đang được cập nhật."
                class="my-4"
              />
            </div>

            <!-- FILTERED MODE (With search or category selected) -->
            <div v-else>
              <!-- Thanh điều khiển: Tiêu đề + Dropdown Sắp xếp -->
              <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom gap-2">
                <h4 class="jpm-section-heading">
                  <template v-if="selectedCategories.length === 1 && !searchKeyword">
                    {{ getCategoryName(selectedCategories[0]) }}
                  </template>
                  <template v-else-if="selectedCategories.length > 1 && !searchKeyword">
                    Bộ lọc ({{ selectedCategories.length }} danh mục)
                  </template>
                  <template v-else-if="searchKeyword">
                    Kết quả: "{{ searchKeyword }}"
                  </template>
                  <template v-else>
                    Tất cả sản phẩm
                  </template>
                </h4>

                <!-- Dropdown Sắp Xếp Chuẩn Luxury (Đồng bộ 100% qua JpmSelect) -->
                <div class="d-flex align-items-center gap-2">
                  <span class="text-muted small fw-medium text-nowrap d-none d-sm-inline">Sắp xếp:</span>
                  <JpmSelect
                    v-model="sortBy"
                    :options="sortOptions"
                    valueKey="value"
                    labelKey="label"
                    placeholder="Sắp xếp"
                    style="min-width: 175px;"
                  />
                </div>
              </div>
              
              <!-- Loading Skeleton -->
              <div v-if="isLoadingProducts" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                <div class="col" v-for="i in 8" :key="i">
                  <ProductCard :loading="true" />
                </div>
              </div>

              <!-- Grid -->
              <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3" v-else-if="products.length > 0">
                <div class="col" v-for="prod in products" :key="prod.id">
                  <ProductCard :product="prod" />
                </div>
              </div>
              
              <!-- Empty State (Không nằm trong Card) -->
              <JpmEmptyState
                v-else
                variant="parts"
                title="Chưa có sản phẩm phù hợp"
                description="Rất tiếc, hiện chưa có sản phẩm nào phù hợp với bộ lọc bạn đã chọn."
                class="my-4"
              >
                <template #action>
                  <div class="d-flex flex-wrap align-items-center justify-content-center gap-2">
                    <router-link
                      v-if="searchKeyword && (oemMatchCount || 0) > 0"
                      :to="{ path: '/tra-cuu', query: { keyword: searchKeyword.trim() } }"
                      class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2"
                    >
                      <span>Xem {{ oemMatchCount }} kết quả bên Phụ tùng động cơ</span>
                      <i class="bi bi-arrow-right"></i>
                    </router-link>
                    <button
                      type="button"
                      class="btn btn-reset-filters"
                      @click="resetFilters"
                    >
                      <i class="bi bi-arrow-counterclockwise me-1"></i> Xóa bộ lọc
                    </button>
                  </div>
                </template>
              </JpmEmptyState>
              
              <!-- Pagination -->
              <nav v-if="totalPages > 1" class="mt-5 pt-3">
                <ul class="pagination justify-content-center border-0 gap-2 m-0 p-0">
                  <li class="page-item" :class="{ disabled: currentPage === 1 }">
                    <button 
                      class="page-link shadow-none jpm-pagination-btn d-flex align-items-center justify-content-center" 
                      :disabled="currentPage === 1"
                      @click="currentPage--"
                      title="Trang trước"
                    >
                      <i class="bi bi-chevron-left"></i>
                    </button>
                  </li>
                  <li class="page-item" v-for="page in totalPages" :key="page">
                    <button 
                      class="page-link shadow-none jpm-pagination-btn d-flex align-items-center justify-content-center" 
                      :class="{ 'active': currentPage === page }"
                      @click="currentPage = page"
                    >
                      {{ page }}
                    </button>
                  </li>
                  <li class="page-item" :class="{ disabled: currentPage === totalPages }">
                    <button 
                      class="page-link shadow-none jpm-pagination-btn d-flex align-items-center justify-content-center" 
                      :disabled="currentPage === totalPages"
                      @click="currentPage++"
                      title="Trang tiếp"
                    >
                      <i class="bi bi-chevron-right"></i>
                    </button>
                  </li>
                </ul>
              </nav>
            </div>

          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { useQuery } from '@tanstack/vue-query';
import axiosClient from '../../../api/axiosClient';
import { useRoute, useRouter } from 'vue-router';
import { useCartStore } from '../../../stores/cartStore';
import { createToaster } from '../../../utils/notify';
import { useSiteSettings } from '../../../composables/useSiteSettings';
import { useHeroBanner } from '../../../composables/useHeroBanner';
import ProductCard from '../../../components/client/ProductCard.vue';
import JpmSelect from '../../../components/client/JpmSelect.vue';
import JpmEmptyState from '../../../components/common/JpmEmptyState.vue';
import StoreHubTabs from '../../../components/client/StoreHubTabs.vue';

const props = defineProps({
  embedded: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['update:hub-state']);

const route = useRoute();
const router = useRouter();
const cartStore = useCartStore();
const toaster = createToaster({ position: 'top-right', duration: 3000 });
const { settings } = useSiteSettings();

// Simple debounce function
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

const searchInput = ref(route.query.keyword || '');
const searchKeyword = ref(route.query.keyword || '');
const selectedCategories = ref(route.query.danh_muc ? (Array.isArray(route.query.danh_muc) ? route.query.danh_muc : [route.query.danh_muc]) : []);
const sortBy = ref(route.query.sort || 'newest');
const currentPage = ref(parseInt(route.query.page) || 1);

// Sort Options for JpmSelect
const sortOptions = [
  { value: 'newest', label: 'Mới nhất' },
  { value: 'price_asc', label: 'Giá: Thấp đến cao' },
  { value: 'price_desc', label: 'Giá: Cao đến thấp' },
];

// Computed property for mode
const isGroupedMode = computed(() => {
  return selectedCategories.value.length === 0 && !searchKeyword.value;
});

// Fetch Categories
const { data: categoriesData, isLoading: isLoadingCategories } = useQuery({
  queryKey: ['publicCategories'],
  queryFn: async () => {
    const res = await axiosClient.get('/public/danh-muc-san-pham');
    return res.data || [];
  },
  staleTime: 5 * 60 * 1000,
});
const categories = computed(() => categoriesData.value || []);

const parentCategories = computed(() => {
  const list = categories.value || [];
  const parents = list.filter(c => !c.parent_id);
  const parentIds = new Set(parents.map(p => p.id));
  const tree = parents.map(p => ({
    ...p,
    children: list.filter(ch => ch.parent_id === p.id)
  }));
  const orphans = list.filter(c => c.parent_id && !parentIds.has(c.parent_id));
  orphans.forEach(o => tree.push({ ...o, children: [] }));
  return tree;
});

const expandedParents = ref({});
const isParentExpanded = (parent) => {
  if (expandedParents.value[parent.id] !== undefined) {
    return expandedParents.value[parent.id];
  }
  return selectedCategories.value.includes(parent.slug) ||
    parent.children.some(ch => selectedCategories.value.includes(ch.slug));
};
const isParentOrChildActive = (parent) => {
  return selectedCategories.value.includes(parent.slug) ||
    parent.children.some(ch => selectedCategories.value.includes(ch.slug));
};

// Fetch Grouped Data (when no filter is applied)
const { data: groupedData, isLoading: isLoadingGrouped } = useQuery({
  queryKey: ['publicGroupedProducts'],
  queryFn: async () => {
    const res = await axiosClient.get('/public/danh-muc-san-pham/grouped');
    return res.data || [];
  },
  enabled: isGroupedMode,
  staleTime: 5 * 60 * 1000,
});
const groupedCategories = computed(() => groupedData.value || []);


// Fetch Products (when filter is applied)
const fetchProducts = async () => {
  const params = {
    page: currentPage.value,
    sort: sortBy.value,
    per_page: 16,
  };
  if (selectedCategories.value.length > 0) params.danh_muc = selectedCategories.value.join(',');
  if (searchKeyword.value) params.keyword = searchKeyword.value;

  const res = await axiosClient.get('/public/san-pham', { params });
  return res.data || res;
};

const { data: productsData, isLoading: isLoadingProducts, refetch } = useQuery({
  queryKey: computed(() => ['publicProducts', searchKeyword.value, [...selectedCategories.value], sortBy.value, currentPage.value]),
  queryFn: fetchProducts,
  keepPreviousData: true,
  enabled: computed(() => !isGroupedMode.value) // only fetch flat products if filters are active
});

const products = computed(() => {
    if (!productsData.value) return [];
    return productsData.value.data ? productsData.value.data : (Array.isArray(productsData.value) ? productsData.value : []);
});
const totalPages = computed(() => productsData.value?.last_page || 1);

const storeMatchCount = computed(() => {
  if (!searchKeyword.value.trim()) return null;
  if (isLoadingProducts.value && !productsData.value) return null;
  return Number(productsData.value?.total ?? products.value.length);
});

const { data: oemProbeCount } = useQuery({
  queryKey: computed(() => ['storeHubOemProbe', searchKeyword.value.trim()]),
  queryFn: async () => {
    const kw = searchKeyword.value.trim();
    const [partsRes, diagRes] = await Promise.all([
      axiosClient.get('/public/tra-cuu', { params: { keyword: kw, per_page: 1 } }),
      axiosClient.get('/public/tra-cuu-so-do', { params: { keyword: kw, per_page: 1 } }),
    ]);
    const partsTotal = Number(partsRes?.data?.total ?? 0);
    const diagsTotal = Number(diagRes?.data?.total ?? diagRes?.total ?? 0);
    return partsTotal + diagsTotal;
  },
  enabled: computed(() => !!searchKeyword.value.trim()),
  staleTime: 60 * 1000,
});
const oemMatchCount = computed(() => (searchKeyword.value.trim() ? (oemProbeCount.value ?? null) : null));

watch(
  [searchKeyword, storeMatchCount, oemMatchCount],
  () => {
    emit('update:hub-state', {
      keyword: searchKeyword.value,
      storeCount: storeMatchCount.value,
      oemCount: oemMatchCount.value,
    });
  },
  { immediate: true }
);

const syncUrl = () => {
  const query = { ...route.query };

  if (searchKeyword.value) query.keyword = searchKeyword.value;
  else delete query.keyword;

  if (selectedCategories.value.length === 1) {
    query.danh_muc = selectedCategories.value[0];
  } else if (selectedCategories.value.length > 1) {
    query.danh_muc = [...selectedCategories.value];
  } else {
    delete query.danh_muc;
  }

  if (sortBy.value !== 'newest') query.sort = sortBy.value;
  else delete query.sort;

  if (currentPage.value > 1) query.page = currentPage.value;
  else delete query.page;

  router.replace({ query });
};

watch([searchKeyword, selectedCategories, sortBy], () => {
  currentPage.value = 1;
  syncUrl();
});

watch(currentPage, () => {
  syncUrl();
});

watch(() => route.query.danh_muc, (newVal) => {
  const incoming = newVal ? (Array.isArray(newVal) ? newVal : [newVal]) : [];
  if (JSON.stringify(incoming) !== JSON.stringify(selectedCategories.value)) {
    selectedCategories.value = incoming;
  }
});

watch(() => route.query.keyword, (newVal) => {
  const kw = newVal || '';
  if (kw !== searchKeyword.value) {
    searchInput.value = kw;
    searchKeyword.value = kw;
  }
});

const resetFilters = () => {
  searchInput.value = '';
  searchKeyword.value = '';
  selectedCategories.value = [];
  expandedParents.value = {};
  sortBy.value = 'newest';
  currentPage.value = 1;
};

const performSearch = () => {
  if (searchKeyword.value !== searchInput.value) {
    searchKeyword.value = searchInput.value;
  }
};

const viewCategory = (slug) => {
  selectedCategories.value = [slug];
  window.scrollTo({ top: 0, behavior: 'smooth' });
};

const selectAllCategories = () => {
  selectedCategories.value = [];
  expandedParents.value = {};
};

const selectCategory = (slug) => {
  selectedCategories.value = [slug];
};

const selectParentCategory = (parent) => {
  const hasChildren = Array.isArray(parent.children) && parent.children.length > 0;
  if (hasChildren) {
    expandedParents.value[parent.id] = !isParentExpanded(parent);
  }
  selectedCategories.value = [parent.slug];
};

const getCategoryName = (catIdOrSlug) => {
  const cat = categories.value.find(c => c.id == catIdOrSlug || c.slug === catIdOrSlug);
  if (!cat) return '';
  if (cat.parent_id) {
    const parent = categories.value.find(p => p.id === cat.parent_id);
    if (parent) return `${parent.ten_danh_muc} › ${cat.ten_danh_muc}`;
  }
  return cat.ten_danh_muc;
};

// Auto-search when typing (debounced)
watch(searchInput, debounce((newVal) => {
  searchKeyword.value = newVal;
}, 500));

const { bannerUrl: storeBannerUrl, onBannerImgError: onStoreBannerError } = useHeroBanner(
  settings,
  'store_banner_image',
  '/client/image/tracuu_banner.png'
);
</script>

<style scoped>
/* Nút Xem thêm chuẩn: Tuyệt đối không gạch chân khi hover, icon mũi tên trượt nhẹ */
.btn-see-more,
.btn-see-more:hover,
.btn-see-more:focus,
.btn-see-more:active {
  text-decoration: none !important;
  color: var(--jpm-color-red-marine, #F82249) !important;
  box-shadow: none !important;
}

.btn-see-more i {
  transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.btn-see-more:hover i {
  transform: translateX(3px);
}
/* Hero Banner .store-hero-banner kế thừa 100% chuẩn hệ thống từ main.css */

/* ── SHOP PAGE LUXURY SLATE BACKGROUND ── */
.shop-catalog-page {
  background-color: #f8fafc;
  min-height: 100vh;
}

.shop-catalog-page.is-embedded {
  min-height: auto;
}

/* ── PAGE TITLE (MATCHING GIO HANG) ── */
.jpm-page-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--heading-color, #0A1128);
  letter-spacing: -0.3px;
}

/* ── LUXURY CUSTOM SELECT & DROPDOWN (ĐỒNG BỘ 100% THƯƠNG HIỆU) ── */
.custom-select-wrapper {
  position: relative;
  display: inline-block;
}

.custom-select-wrapper.z-active {
  z-index: 1050;
}

.custom-select-box.shop-sort-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 12px;
  height: var(--jpm-control-height, 37px);
  min-width: 145px;
  border-radius: var(--jpm-radius-control, 7px);
  border: 1px solid #e2e8f0;
  background: #ffffff;
  box-shadow: none;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 0.92rem;
  font-weight: 500;
  color: #1e293b;
  font-family: var(--default-font, sans-serif);
  user-select: none;
}

.custom-select-box.shop-sort-box:hover {
  border-color: #cbd5e1;
}

.custom-select-box.shop-sort-box.is-focused {
  border-color: #f82249 !important;
  box-shadow: 0 0 0 3px rgba(248, 34, 73, 0.12) !important;
  outline: 0 !important;
}

.select-arrow {
  transition: transform 0.2s ease;
  font-size: 11px;
  color: #94a3b8;
  margin-left: 8px;
  flex-shrink: 0;
}

.select-arrow.rotated,
.custom-select-box.shop-sort-box.is-focused .select-arrow {
  transform: rotate(180deg);
  color: #f82249;
}

.custom-dropdown-list {
  position: absolute;
  min-width: 100%;
  width: max-content;
  max-width: 220px;
  top: calc(100% + 4px);
  list-style: none;
  margin: 0;
  padding: 6px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 10px 28px -6px rgba(10, 17, 40, 0.12) !important;
  display: flex;
  flex-direction: column;
  gap: 3px;
  z-index: 1055;
}

.custom-dropdown-list.align-right {
  right: 0;
  left: auto;
}

.custom-dropdown-list li {
  padding: 8px 12px;
  font-size: 0.88rem;
  font-weight: 500;
  color: #475569;
  border-radius: 8px;
  cursor: pointer;
  transition: background-color 0.15s ease, color 0.15s ease;
  white-space: nowrap;
}

.custom-dropdown-list li:hover {
  background: #f1f5f9;
  color: #0A1128;
}

.custom-dropdown-list li.active {
  background: rgba(248, 34, 73, 0.08);
  color: #f82249;
  font-weight: 600;
}

/* ── SIDEBAR LUXURY STYLING (Kế thừa từ main.css, chỉ giữ giới hạn chiều cao cuộn riêng trang Cửa Hàng) ── */
.catalog-sidebar-card {
  max-height: calc(100vh - 106px);
}

.shop-catalog-page .catalog-nav-btn:hover,
.shop-catalog-page .catalog-nav-btn.active:hover {
  transform: none;
}

.catalog-parent-group {
  display: flex;
  flex-direction: column;
}

.catalog-parent-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  width: 100%;
  padding: 8px 12px;
  border: 1px solid transparent;
  background: transparent;
  border-radius: var(--jpm-radius-control, 8px);
  color: #475569;
  font-family: var(--default-font, 'Inter', sans-serif);
  font-weight: 500;
  font-size: 0.88rem;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
}

.catalog-parent-row:hover {
  background: #f1f5f9;
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 600;
}

.catalog-parent-row.is-parent-active {
  background: #f8fafc;
  border-color: #e2e8f0;
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 700;
}

.catalog-parent-row.active,
.catalog-parent-row.active:hover {
  background: rgba(248, 34, 73, 0.08);
  border-color: rgba(248, 34, 73, 0.2);
  color: var(--accent-color, #F82249);
  font-weight: 700;
}

.catalog-parent-row:hover .catalog-nav-arrow {
  opacity: 0.6;
  transform: translateX(0);
}

.catalog-parent-row.active .catalog-nav-arrow {
  opacity: 1;
  transform: translateX(0);
  color: var(--accent-color, #F82249) !important;
}

.catalog-parent-chevron {
  font-size: 0.78rem;
  color: inherit;
  opacity: 0.72;
  flex-shrink: 0;
  transition: transform 0.2s ease, opacity 0.15s ease;
}

.catalog-parent-row:hover .catalog-parent-chevron,
.catalog-parent-row.active .catalog-parent-chevron {
  opacity: 1;
}

.catalog-parent-chevron.expanded {
  transform: rotate(180deg);
}

.catalog-child-list {
  display: flex;
  flex-direction: column;
  gap: 3px;
  margin: 4px 0 6px 14px;
  padding-left: 10px;
  border-left: 1.5px solid #e2e8f0;
}

.catalog-child-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  text-align: left;
  background: transparent;
  border: 1px solid transparent;
  border-radius: var(--jpm-radius-control, 8px);
  padding: 7px 12px;
  font-size: 0.85rem;
  font-weight: 500;
  color: #475569;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.catalog-child-btn:hover {
  background: #f1f5f9;
  color: #0A1128;
  font-weight: 600;
}

.catalog-child-btn.active {
  background: rgba(248, 34, 73, 0.08);
  border-color: rgba(248, 34, 73, 0.2);
  color: #f82249;
  font-weight: 700;
}

.catalog-child-dot {
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: currentColor;
  opacity: 0.55;
  flex-shrink: 0;
}

.catalog-child-btn.active .catalog-child-dot {
  opacity: 1;
}

/* ── LUXURY EMPTY STATE ── */
.empty-icon-circle {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: #f1f5f9;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  font-size: 1.85rem;
  transition: all 0.3s ease;
}

.empty-state-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-weight: 700;
  font-size: 1.15rem;
  color: #0A1128;
  letter-spacing: -0.2px;
}

.empty-state-desc {
  max-width: 440px;
  font-size: 0.92rem;
  color: #64748b;
  line-height: 1.5;
}

.btn-reset-filters {
  background-color: #f82249 !important;
  border: 1px solid #f82249 !important;
  color: #ffffff !important;
  border-radius: 8px !important;
  font-size: 0.88rem !important;
  font-weight: 600 !important;
  padding: 8px 22px !important;
  transition: all 0.2s ease;
}

.btn-reset-filters:hover {
  background-color: var(--jpm-btn-red-hover, #FF3B5F) !important;
  border-color: var(--jpm-btn-red-hover, #FF3B5F) !important;
  box-shadow: none !important;
  transform: translateY(-1px) !important;
}

.btn-reset-filters:active {
  background-color: var(--jpm-btn-red-active, #D9163A) !important;
  border-color: var(--jpm-btn-red-active, #D9163A) !important;
  transform: translateY(0) !important;
  box-shadow: none !important;
}

.btn-reset-filters:focus {
  box-shadow: 0 0 0 3px rgba(248, 34, 73, 0.15) !important;
}

/* ── PAGINATION BUTTONS ── */
.jpm-pagination-btn {
  width: 38px;
  height: 38px;
  border-radius: 8px !important;
  border: 1px solid #e2e8f0 !important;
  background-color: #ffffff;
  color: #475569;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
}
.jpm-pagination-btn:hover:not(:disabled):not(.active) {
  background-color: #f8fafc;
  border-color: #cbd5e1 !important;
  color: #1e293b;
}
.jpm-pagination-btn.active {
  background-color: #f82249 !important;
  border-color: #f82249 !important;
  color: #ffffff !important;
  box-shadow: none !important;
}
.page-item.disabled .jpm-pagination-btn,
.jpm-pagination-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background-color: #f8fafc;
}

/* ── SLEEK SCROLLBAR ── */
.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f8fafc;
}
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: #f8fafc;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: var(--jpm-radius-badge, 6px);
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

@media (max-width: 991.98px) {
  .catalog-sidebar-card {
    max-height: 360px;
  }
}

@media (max-width: 767.98px) {
  .catalog-sidebar-card {
    max-height: 300px;
  }
  .jpm-pagination-btn {
    width: 34px;
    height: 34px;
  }
}

@media (max-width: 575.98px) {
  .custom-select-box.shop-sort-box {
    min-width: 125px;
    padding: 0 10px;
  }
  .jpm-pagination-btn {
    width: 31px;
    height: 31px;
  }
}
</style>

<style>
.premium-product-card:hover .action-overlay {
  opacity: 1 !important;
  transform: translateX(0) !important;
}
</style>






