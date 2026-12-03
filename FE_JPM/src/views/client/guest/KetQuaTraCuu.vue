<template>
  <div class="tra-cuu-results-page main-page" :class="{ 'is-embedded': embedded }" style="position: relative; z-index: 10;">

    <!-- HERO BANNER TRA CỨU DÀI NGANG FULL MÀN HÌNH -->
    <div v-if="!embedded" class="store-hero-banner position-relative overflow-hidden" :class="{ 'banner-no-img': !lookupBannerUrl }">
      <img
        v-if="lookupBannerUrl"
        :src="lookupBannerUrl"
        alt=""
        aria-hidden="true"
        class="store-banner-bg-img"
        @error="onLookupBannerError"
      />
      <!-- Lớp phủ Gradient làm trắng bên trái mềm mại -->
      <div class="store-banner-overlay"></div>

      <!-- Watermark họa tiết kỹ thuật hàng hải tinh tế khi chưa có ảnh -->
      <div v-if="!lookupBannerUrl" class="banner-placeholder-pattern">
        <i class="bi bi-compass"></i>
      </div>

      <!-- Nội dung chữ bên trái -->
      <div class="container h-100 position-relative z-2">
        <div class="row h-100 align-items-center">
          <div class="col-12 col-md-9 col-lg-7 store-banner-content py-4 py-lg-0">
            <!-- Badge thương hiệu cao cấp -->
            <div class="d-inline-flex align-items-center gap-2 store-banner-badge mb-2">
              <span class="badge-dot"></span>
              <span>JPM MARINE DIAGNOSTICS</span>
              <span class="badge-divider">•</span>
              <span class="badge-sub">TRA CỨU & SƠ ĐỒ RÃ MÁY</span>
            </div>
            
            <!-- Tiêu đề lớn -->
            <h1 class="store-banner-title mb-2">
              <template v-if="settings?.lookup_banner_title">
                {{ settings.lookup_banner_title }}
              </template>
              <template v-else>
                Tra cứu <span class="text-danger">phụ tùng</span>
              </template>
            </h1>

            <!-- Dòng chữ nhỏ mô tả bên dưới -->
            <p class="store-banner-subtitle mb-0">
              {{ settings?.lookup_banner_subtitle || 'Tra cứu chính xác phụ tùng thay thế, sơ đồ rã máy chi tiết và mã kỹ thuật tiêu chuẩn cho từng model động cơ thủy của bạn.' }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- STORE HUB TABS: CHUYỂN NHANH GIỮA SẢN PHẨM PHỔ THÔNG VÀ PHỤ TÙNG ĐỘNG CƠ -->
    <StoreHubTabs
      v-if="!embedded"
      active-mode="oem"
      :keyword="filters.keyword"
      :store-count="storeHubStoreCount"
      :oem-count="oemHubCount"
    />

    <section class="section pb-5 inner-page-section">
      <div class="container">

        <!-- SUB HEADER KHI CÓ BỘ LỌC ĐANG CHỌN -->
        <div v-if="!isFilterEmpty" class="row mb-4">
          <div class="col-12">
            <template v-if="filters.dong_co_model_id && !filters.nhom_phu_tung_id && !filters.keyword">
              <h2 class="jpm-page-title">
                Sơ đồ phụ tùng <span class="text-danger">Model {{ modelLabel }}</span>
              </h2>
              <p class="text-muted">
                Hiển thị danh sách các nhóm sơ đồ phụ tùng chi tiết cho model này.
              </p>
            </template>
            <template v-else>
              <h2 class="jpm-page-title">
                Kết quả tra cứu <span class="text-danger">phụ tùng</span>
              </h2>
              <p class="text-muted">
                Tìm thấy <strong class="text-danger">{{ productsTotal }}</strong> phụ tùng và <strong class="text-dark">{{ diagramsTotal }}</strong> sơ đồ nhóm phù hợp.
              </p>
            </template>
          </div>
        </div>

        <!-- MAIN SPLIT LAYOUT -->
        <div class="jpm-split-layout mt-2">

          <!-- BÊN TRÁI: BỘ LỌC SIDEBAR -->
          <div class="jpm-split-sidebar mb-4 mb-lg-0">
            <div class="card sticky-sidebar catalog-sidebar-card">
              
              <!-- 1. HEADER BỘ LỌC CHUẨN LUXURY MINIMALISM -->
              <div class="catalog-sidebar-header">
                <h3 class="catalog-sidebar-title mb-0">Bộ lọc</h3>
                <button 
                  type="button"
                  class="btn-reset-sidebar-filter" 
                  :class="{ 'is-hidden': isFilterEmpty }"
                  @click="resetFilters"
                >
                  Xóa tất cả
                </button>
              </div>

              <div class="catalog-sidebar-body custom-scrollbar">

                <!-- 2. TÌM KIẾM ĐA NĂNG (MÃ PHỤ TÙNG, MODEL, TÊN ĐỒ) -->
                <div class="sidebar-section mb-4">
                  <div class="sidebar-section-title mb-2">Tìm Kiếm Phụ Tùng & Model</div>
                  <div class="search-input-box">
                    <i class="bi bi-search search-input-icon"></i>
                    <input 
                      type="text" 
                      class="search-input-field" 
                      placeholder="Mã SKU, mã model, tên đồ..." 
                      v-model="localKeyword"
                    >
                    <button 
                      v-if="localKeyword" 
                      type="button" 
                      class="btn-clear-search" 
                      @click="localKeyword = ''"
                      title="Xóa tìm kiếm"
                    >
                      <i class="bi bi-x-circle-fill"></i>
                    </button>
                  </div>
                  <div class="form-text text-muted mt-1 small" style="font-size: 0.73rem; line-height: 1.35;">
                    Tìm theo mã phụ tùng, mã model (vd: F250, 300HP) hoặc tên linh kiện.
                  </div>
                </div>

                <!-- 3. TƯƠNG THÍCH ĐỘNG CƠ -->
                <div class="sidebar-section mb-4">
                  <div class="sidebar-section-title mb-2">Tương Thích Động Cơ</div>

                  <!-- Hãng sản xuất -->
                  <JpmSelect
                    class="mb-2"
                    v-model="filters.thuong_hieu_id"
                    :options="filteredBrands"
                    valueKey="id"
                    labelKey="name"
                    placeholder="Tất cả thương hiệu"
                    allOptionLabel="Tất cả thương hiệu"
                    @update:modelValue="onBrandChange"
                  />

                  <!-- Loại động cơ -->
                  <JpmSelect
                    class="mb-2"
                    v-model="filters.loai_dong_co_id"
                    :options="filteredEngineTypes"
                    valueKey="id"
                    labelKey="ten_loai_dong_co"
                    placeholder="Tất cả loại động cơ"
                    allOptionLabel="Tất cả loại động cơ"
                    @update:modelValue="onEngineTypeChange"
                  />

                  <!-- Năm sản xuất -->
                  <JpmSelect
                    class="mb-2"
                    v-model="filters.nam_sx"
                    :options="filteredYears"
                    placeholder="Tất cả các năm"
                    allOptionLabel="Tất cả các năm"
                    @update:modelValue="onYearChange"
                  />

                  <!-- Model (phân cấp theo loại thì 2 Thì / 4 Thì nếu có) -->
                  <JpmSelect
                    v-model="filters.dong_co_model_id"
                    :options="groupedEngineModels"
                    valueKey="id"
                    labelKey="ten_model"
                    placeholder="Tất cả model"
                    allOptionLabel="Tất cả model"
                    :fit-longest-option="true"
                    @update:modelValue="onModelChange"
                  />
                </div>

                <!-- 4. NHÓM PHỤ TÙNG (Tự động dẫn theo từ khóa hoặc thông số động cơ) -->
                <div class="sidebar-category-section">
                  <div class="sidebar-section-title mb-2">Nhóm Phụ Tùng</div>

                  <!-- Khi chưa chọn thông số động cơ và không có từ khóa khớp nhóm -->
                  <div v-if="!canLoadPartGroups" class="text-muted mt-1 small fst-italic">
                    Vui lòng chọn thông số động cơ ở trên hoặc nhập mã để tải nhóm phụ tùng.
                  </div>

                  <!-- Đang tải danh sách nhóm -->
                  <div v-else-if="isFetchingPartGroups && displayedPartGroups.length === 0" class="text-center py-3">
                    <div class="spinner-border spinner-border-sm text-danger"></div>
                  </div>

                  <!-- Danh sách nhóm phụ tùng (Không giới hạn chiều cao, không cuộn) -->
                  <div v-else-if="displayedPartGroups.length > 0" class="catalog-nav-list">
                    <!-- Nút Tất Cả Nhóm Phụ Tùng -->
                    <button
                      type="button"
                      class="catalog-nav-btn"
                      :class="{ active: !filters.nhom_phu_tung_id }"
                      @click="toggleCategory('')"
                    >
                      <span class="catalog-nav-text">Tất cả nhóm phụ tùng</span>
                      <i class="bi bi-chevron-right catalog-nav-arrow ms-auto"></i>
                    </button>

                    <!-- Từng nhóm phụ tùng lấy từ API / Facets -->
                    <button 
                      v-for="cat in displayedPartGroups" 
                      :key="cat.id"
                      type="button"
                      class="catalog-nav-btn"
                      :class="{ active: filters.nhom_phu_tung_id === cat.id }"
                      @click="toggleCategory(cat.id)"
                    >
                      <span class="catalog-nav-text" :title="cat.ten_nhom">{{ cat.ten_nhom }}</span>
                      <i class="bi bi-chevron-right catalog-nav-arrow ms-auto"></i>
                    </button>
                  </div>

                  <!-- Đã chọn thông số nhưng không tìm thấy nhóm nào -->
                  <div v-else class="text-muted mt-1 small fst-italic">
                    Không có nhóm phụ tùng nào cho thông số này.
                  </div>
                </div>

              </div>
            </div>
          </div>

          <!-- BÊN PHẢI: KẾT QUẢ TRA CỨU -->
          <div class="jpm-split-content pl-lg-4">

            <!-- THANH TABS CHUYỂN ĐỔI KẾT QUẢ CHUẨN CLIENT -->
            <nav class="wireframe-tabs d-flex align-items-center gap-3 overflow-x-auto text-nowrap mb-3">
                <button
                  type="button"
                  class="wireframe-tab-btn d-inline-flex align-items-center gap-2"
                  :class="{ active: activeTab === 'all' }"
                  @click="activeTab = 'all'"
                >
                  <span>Tất cả</span>
                  <span class="tab-count-badge">{{ productsTotal + diagramsTotal }}</span>
                </button>
                <button
                  type="button"
                  class="wireframe-tab-btn d-inline-flex align-items-center gap-2"
                  :class="{ active: activeTab === 'products' }"
                  @click="activeTab = 'products'"
                >
                  <span>Phụ tùng OEM</span>
                  <span class="tab-count-badge">{{ productsTotal }}</span>
                </button>
                <button
                  type="button"
                  class="wireframe-tab-btn d-inline-flex align-items-center gap-2"
                  :class="{ active: activeTab === 'diagrams' }"
                  @click="activeTab = 'diagrams'"
                >
                  <span>Sơ đồ nhóm phụ tùng</span>
                  <span class="tab-count-badge">{{ diagramsTotal }}</span>
                </button>
              </nav>

              <!-- DÒNG ACTIVE FILTERS TINH GỌN (KHÔNG BỌC CARD NỔI) -->
              <div class="d-flex flex-wrap align-items-center gap-2 mb-4" v-if="activeFilters.length > 0">
                <span class="text-muted small fw-medium">Đang lọc theo:</span>
                <span class="filter-pill-tag" v-for="(filter, index) in activeFilters" :key="index">
                  <span>{{ filter.label }}</span>
                  <button type="button" class="btn-remove-tag" @click="removeFilter(filter.type)">
                    <i class="bi bi-x"></i>
                  </button>
                </span>
                <button type="button" class="btn-clear-all ms-1" @click="resetFilters">
                  Xóa tất cả
                </button>
              </div>

              <!-- GỢI Ý NHANH KHI CÓ SẢN PHẨM THƯƠNG MẠI KHỚP TỪ KHÓA -->
              <div
                v-if="!isFetchingGlobal && commercialTotal > 0 && !hasEngineSelected && (products.length > 0 || diagramsList.length > 0)"
                class="hub-cross-notice d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"
              >
                <div class="d-flex align-items-center gap-2 text-dark small">
                  <i class="bi bi-bag-check text-danger"></i>
                  <span>
                    Có thêm <strong class="text-danger">{{ commercialTotal }}</strong> sản phẩm khớp từ khóa ở mục <strong>Sản phẩm phổ thông</strong>.
                  </span>
                </div>
                <router-link
                  :to="{ path: '/san-pham', query: { keyword: filters.keyword } }"
                  class="jpm-more-link text-decoration-none"
                >
                  <span>Xem bên Sản phẩm phổ thông</span>
                  <i class="bi bi-arrow-right"></i>
                </router-link>
              </div>

              <!-- LOADING SKELETON -->
              <div v-if="isFetchingGlobal" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                <div class="col" v-for="i in 8" :key="i">
                  <ProductCard :loading="true" />
                </div>
              </div>

              <!-- KẾT QUẢ CHÍNH (HIỂN THỊ CARD PHỤ TÙNG & SƠ ĐỒ THEO THỨ TỰ THÔNG MINH) -->
              <div v-else class="d-flex flex-column gap-4">

                <!-- KHỐI PHỤ TÙNG OEM (PRODUCT CARDS) -->
                <div
                  v-if="activeTab === 'products' || (activeTab === 'all' && products.length > 0)"
                  :class="activeTab === 'all' ? (showProductsFirst ? 'order-1' : 'order-2') : ''"
                >
                  <!-- Chế độ tổng quan: chia theo Nhóm phụ tùng, mỗi nhóm tối đa 2 dòng (8 thẻ) + Xem thêm -->
                  <template v-if="isPartsGroupedMode && groupedProducts.length > 0">
                    <div v-for="group in groupedProducts" :key="group.id" class="mb-4">
                      <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h4 class="jpm-section-heading">{{ group.name }}</h4>
                        <button
                          v-if="group.id !== 'other' && (group.items.length > 8 || (partsPayload?.last_page || 1) > 1)"
                          type="button"
                          class="jpm-more-link"
                          @click="viewPartGroup(group.id)"
                        >
                          Xem thêm <i class="bi bi-arrow-right"></i>
                        </button>
                      </div>

                      <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                        <div class="col" v-for="prod in group.items.slice(0, 8)" :key="prod.id">
                          <ProductCard
                            :product="prod"
                            :detail-route="filters.dong_co_model_id && prod.ma_phu_tung ? `/chi-tiet-phu-tung/${prod.ma_phu_tung}?from_model_id=${filters.dong_co_model_id}` : ''"
                          />
                        </div>
                      </div>
                    </div>
                  </template>

                  <!-- Khi đã lọc nhóm cụ thể hoặc tìm theo từ khóa: hiện đầy đủ tất cả phụ tùng khớp -->
                  <template v-else-if="products.length > 0">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                      <h4 class="jpm-section-heading">
                        {{ selectedPartGroupLabel || 'Phụ tùng OEM' }} ({{ productsTotal }})
                      </h4>
                    </div>

                    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                      <div class="col" v-for="prod in products" :key="prod.id">
                        <ProductCard
                          :product="prod"
                          :detail-route="filters.dong_co_model_id && prod.ma_phu_tung ? `/chi-tiet-phu-tung/${prod.ma_phu_tung}?from_model_id=${filters.dong_co_model_id}` : ''"
                        />
                      </div>
                    </div>
                  </template>

                  <!-- Empty riêng tab Sản phẩm -->
                  <JpmEmptyState
                    v-else-if="activeTab === 'products'"
                    variant="parts"
                    title="Không tìm thấy phụ tùng OEM phù hợp"
                    description="Vui lòng thay đổi từ khóa hoặc bộ lọc động cơ để xem các phụ tùng khác."
                  >
                    <template #action v-if="commercialTotal > 0 && filters.keyword">
                      <router-link
                        :to="{ path: '/san-pham', query: { keyword: filters.keyword } }"
                        class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2"
                      >
                        <span>Xem {{ commercialTotal }} sản phẩm tại Sản phẩm phổ thông</span>
                        <i class="bi bi-arrow-right"></i>
                      </router-link>
                    </template>
                  </JpmEmptyState>
                </div>

                <!-- KHỐI SƠ ĐỒ NHÓM PHỤ TÙNG (EXPLODED DIAGRAMS — PHÂN THEO THƯƠNG HIỆU, MỖI HÃNG 2 DÒNG + XEM THÊM) -->
                <div
                  v-if="activeTab === 'diagrams' || (activeTab === 'all' && diagramsList.length > 0)"
                  :class="activeTab === 'all' ? (showProductsFirst ? 'order-2' : 'order-1') : ''"
                >
                  <template v-if="diagramSections.length > 0">
                    <div v-for="section in diagramSections" :key="section.id" class="mb-4">
                      <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h4 class="jpm-section-heading">{{ section.title }}</h4>
                        <button
                          v-if="section.hasMore"
                          type="button"
                          class="jpm-more-link"
                          @click="viewDiagramBrand(section.id)"
                        >
                          Xem thêm <i class="bi bi-arrow-right"></i>
                        </button>
                      </div>

                      <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-sm-3">
                        <div class="col" v-for="diag in section.items" :key="diag.id">
                          <div
                            class="card h-100 product-card jpm-card position-relative"
                            @click="goToDiagram(diag)"
                            @mouseenter="prefetchDiagram(diag)"
                            style="cursor: pointer;"
                          >
                            <!-- 1. Ảnh sơ đồ -->
                            <div class="card-img-wrapper position-relative overflow-hidden bg-light d-flex align-items-center justify-content-center">
                              <img
                                :src="getDiagramImage(diag.hinh_anh)"
                                class="card-img-top w-100 transition-transform card-img-product"
                                style="aspect-ratio: 4/3; object-fit: cover;"
                                :alt="diag.ten_so_do"
                                @error="$event.target.src = 'https://placehold.co/400x300/f8f9fa/a1acb8?text=JPM+Marine'"
                                loading="lazy"
                                decoding="async"
                              >
                            </div>

                            <!-- 2. Thân Card thông tin -->
                            <div class="card-body text-start p-3 d-flex flex-column bg-white">
                              <!-- Tầng 1: Thương hiệu -->
                              <div class="product-category mb-1 text-truncate" :title="getDiagramBrandName(diag)">
                                {{ getDiagramBrandName(diag) }}
                              </div>

                              <!-- Tầng 2: Tên nhóm phụ tùng -->
                              <h5 class="diagram-card-title mb-1">
                                <span class="text-truncate-2" :title="getDiagramGroupName(diag)">
                                  {{ getDiagramGroupName(diag) }}
                                </span>
                              </h5>

                              <!-- Tầng 3: Model -->
                              <div class="product-sku mb-3 d-flex align-items-center">
                                <template v-if="diag.model">
                                  <span class="sku-label text-muted flex-shrink-0">MODEL:</span>
                                  <span class="sku-code text-truncate" :title="diag.model.ten_model || diag.model.ma_model">
                                    {{ diag.model.ten_model || diag.model.ma_model }}
                                  </span>
                                </template>
                                <template v-else>&nbsp;</template>
                              </div>

                              <!-- Tầng 4: Chân Card -->
                              <div class="mt-auto pt-2 d-flex justify-content-end align-items-center">
                                <span class="diagram-action-link">
                                  <span>Xem sơ đồ</span>
                                  <i class="bi bi-arrow-right"></i>
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </template>

                  <!-- Empty riêng tab Sơ đồ -->
                  <JpmEmptyState
                    v-else-if="activeTab === 'diagrams'"
                    variant="diagram"
                    title="Chưa có sơ đồ nhóm phụ tùng phù hợp"
                    description="Hệ thống đang tiếp tục cập nhật bản vẽ kỹ thuật phân rã cho dòng động cơ này."
                  />
                </div>

                <!-- Empty chung khi cả Phụ tùng OEM và Sơ đồ đều = 0 ở tab Tất cả -->
                <JpmEmptyState
                  v-if="activeTab === 'all' && products.length === 0 && diagramsList.length === 0"
                  variant="search"
                  :title="commercialTotal > 0 ? 'Không có mã phụ tùng OEM khớp — có sản phẩm cửa hàng phù hợp' : 'Không tìm thấy phụ tùng hoặc sơ đồ phù hợp'"
                  :description="commercialTotal > 0 ? 'Từ khóa này khớp với danh mục Sản phẩm phổ thông thay vì phụ tùng OEM theo sơ đồ.' : 'Vui lòng kiểm tra lại mã phụ tùng, tên model hoặc thay đổi bộ lọc bên trái.'"
                >
                  <template #action>
                    <div class="d-flex flex-column align-items-center gap-3">
                      <router-link
                        v-if="commercialTotal > 0 && filters.keyword"
                        :to="{ path: '/san-pham', query: { keyword: filters.keyword } }"
                        class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2"
                      >
                        <span>Xem {{ commercialTotal }} sản phẩm ở Sản phẩm phổ thông</span>
                        <i class="bi bi-arrow-right"></i>
                      </router-link>
                      <div class="border-top pt-4 mx-auto w-100" style="max-width: 560px;">
                        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-3">
                          <div class="rounded-circle d-flex justify-content-center align-items-center flex-shrink-0" style="width: 52px; height: 52px; background-color: rgba(248,34,73,0.1);">
                            <i class="bi bi-headset fs-4" style="color: #f82249;"></i>
                          </div>
                          <div class="text-start">
                            <p class="fw-bold mb-1" style="color: #0A1128; font-size: 0.95rem;">Bạn không tìm thấy phụ tùng mong muốn?</p>
                            <p class="text-muted mb-0" style="font-size: 0.85rem;">JPM Marine hỗ trợ tra cứu và đặt hàng từ nước ngoài — <strong>Tư vấn miễn phí</strong>.</p>
                          </div>
                          <router-link to="/ho-tro" class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center text-uppercase text-nowrap flex-shrink-0" style="letter-spacing: 0.5px;">
                            <i class="bi bi-telephone-fill me-2"></i> Liên Hệ Ngay
                          </router-link>
                        </div>
                      </div>
                    </div>
                  </template>
                </JpmEmptyState>
              </div>

              <!-- Footer Phân Trang -->
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-4 border-top" v-if="(activeTab === 'products' ? products.length : (activeTab === 'diagrams' ? diagramsList.length : (products.length + diagramsList.length))) > 0">
                <span class="text-muted small">
                  <template v-if="activeTab === 'all'">
                    Hiển thị <strong class="text-dark">{{ products.length }}/{{ productsTotal }}</strong> phụ tùng OEM &middot; <strong class="text-dark">{{ diagramsList.length }}/{{ diagramsTotal }}</strong> sơ đồ
                  </template>
                  <template v-else-if="pagination.last_page <= 1">
                    Hiển thị tất cả <strong class="text-dark">{{ pagination.total }}</strong> {{ activeTab === 'products' ? 'phụ tùng OEM' : 'sơ đồ' }}
                  </template>
                  <template v-else>
                    Hiển thị <strong class="text-dark">{{ pagination.from }} - {{ pagination.to }}</strong> trên <strong class="text-dark">{{ pagination.total }}</strong> {{ activeTab === 'products' ? 'phụ tùng OEM' : 'sơ đồ' }}
                  </template>
                </span>
                <ul class="pagination custom-pagination-rounded mb-0" v-if="pagination.last_page > 1">
                  <li class="page-item" :class="{ disabled: pagination.current_page === 1 }">
                    <a class="page-link" href="#" @click.prevent="changePage(pagination.current_page - 1)"><i class="bi bi-chevron-left"></i></a>
                  </li>
                  <li class="page-item" v-for="page in pagination.last_page" :key="page" :class="{ active: pagination.current_page === page }">
                    <a class="page-link" href="#" @click.prevent="changePage(page)">{{ page }}</a>
                  </li>
                  <li class="page-item" :class="{ disabled: pagination.current_page === pagination.last_page }">
                    <a class="page-link" href="#" @click.prevent="changePage(pagination.current_page + 1)"><i class="bi bi-chevron-right"></i></a>
                  </li>
                </ul>
              </div>

          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import { ref, reactive, watch, computed, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useQuery, useQueryClient } from '@tanstack/vue-query';
import axiosClient from '../../../api/axiosClient';
import { useCartStore } from '../../../stores/cartStore';
import { useSiteSettings } from '../../../composables/useSiteSettings';
import { useHeroBanner } from '../../../composables/useHeroBanner';
import { getImageUrl } from '../../../utils/imageUrl';
import { formatStrokeLabel, groupModelsByStroke } from '../../../utils/engineModelGrouping';
import ProductCard from '../../../components/client/ProductCard.vue';
import JpmSelect from '../../../components/client/JpmSelect.vue';
import JpmEmptyState from '../../../components/common/JpmEmptyState.vue';
import StoreHubTabs from '../../../components/client/StoreHubTabs.vue';

export default {
  name: "KetQuaTraCuu",
  components: {
    ProductCard,
    JpmSelect,
    JpmEmptyState,
    StoreHubTabs
  },
  props: {
    embedded: {
      type: Boolean,
      default: false
    }
  },
  emits: ['update:hub-state'],
  setup(props, { emit }) {
    const route = useRoute();
    const router = useRouter();
    const queryClient = useQueryClient();
    const cartStore = useCartStore();
    const { settings } = useSiteSettings();
    const { bannerUrl: lookupBannerUrl, onBannerImgError: onLookupBannerError } = useHeroBanner(
      settings,
      'lookup_banner_image',
      '/client/image/tracuu_banner.png'
    );

    const autoSynced = reactive({
      thuong_hieu_id: false,
      loai_dong_co_id: false,
      loai_nhip: false,
      nam_sx: false,
      dong_co_model_id: false,
    });

    const clearAutoSyncedFilters = () => {
      if (autoSynced.thuong_hieu_id) { filters.thuong_hieu_id = ''; autoSynced.thuong_hieu_id = false; }
      if (autoSynced.loai_dong_co_id) { filters.loai_dong_co_id = ''; autoSynced.loai_dong_co_id = false; }
      if (autoSynced.loai_nhip) { filters.loai_nhip = ''; autoSynced.loai_nhip = false; }
      if (autoSynced.nam_sx) { filters.nam_sx = ''; autoSynced.nam_sx = false; }
      if (autoSynced.dong_co_model_id) { filters.dong_co_model_id = ''; autoSynced.dong_co_model_id = false; }
    };

    const localKeyword = ref(route.query.keyword || "");
    let searchTimeout = null;
    watch(localKeyword, (val) => {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        if ((val || "") !== (filters.keyword || "")) {
          clearAutoSyncedFilters();
          filters.keyword = val;
          filters.page = 1;
        }
      }, 450);
    });

    const filters = reactive({
      keyword: route.query.keyword || "",
      thuong_hieu_id: route.query.brand ? Number(route.query.brand) : '',
      loai_dong_co_id: route.query.engineType ? Number(route.query.engineType) : '',
      loai_nhip: route.query.stroke || "",
      nhom_phu_tung_id: route.query.part ? Number(route.query.part) : '',
      dong_co_model_id: route.query.model ? Number(route.query.model) : '',
      nam_sx: route.query.year ? Number(route.query.year) : "",
      page: route.query.page ? parseInt(route.query.page) : 1,
      per_page: 12
    });

    watch(() => route.query, (newQuery) => {
      if (newQuery.keyword !== undefined && newQuery.keyword !== filters.keyword) {
        clearAutoSyncedFilters();
        localKeyword.value = newQuery.keyword || "";
        filters.keyword = newQuery.keyword || "";
      }
      if (newQuery.brand !== undefined && Number(newQuery.brand || 0) !== Number(filters.thuong_hieu_id || 0)) {
        autoSynced.thuong_hieu_id = false;
        filters.thuong_hieu_id = newQuery.brand ? Number(newQuery.brand) : '';
      }
      if (newQuery.engineType !== undefined && Number(newQuery.engineType || 0) !== Number(filters.loai_dong_co_id || 0)) {
        autoSynced.loai_dong_co_id = false;
        filters.loai_dong_co_id = newQuery.engineType ? Number(newQuery.engineType) : '';
      }
      if (newQuery.stroke !== undefined && (newQuery.stroke || '') !== (filters.loai_nhip || '')) {
        autoSynced.loai_nhip = false;
        filters.loai_nhip = newQuery.stroke || '';
      }
      if (newQuery.part !== undefined) filters.nhom_phu_tung_id = newQuery.part ? Number(newQuery.part) : '';
      if (newQuery.model !== undefined && Number(newQuery.model || 0) !== Number(filters.dong_co_model_id || 0)) {
        autoSynced.dong_co_model_id = false;
        filters.dong_co_model_id = newQuery.model ? Number(newQuery.model) : '';
      }
      if (newQuery.year !== undefined && Number(newQuery.year || 0) !== Number(filters.nam_sx || 0)) {
        autoSynced.nam_sx = false;
        filters.nam_sx = newQuery.year ? Number(newQuery.year) : '';
      }
      if (newQuery.page !== undefined) filters.page = newQuery.page ? parseInt(newQuery.page) : 1;
    }, { deep: true });

    const isFilterEmpty = computed(() => {
      return !filters.keyword && !filters.thuong_hieu_id && !filters.loai_dong_co_id && !filters.loai_nhip && !filters.dong_co_model_id && !filters.nhom_phu_tung_id && !filters.nam_sx;
    });

    const { data: brands } = useQuery({
      queryKey: ['public-brands-v4'],
      queryFn: () => axiosClient.get('/public/thuong-hieu').then(res => res.data?.data || res.data || res),
      staleTime: 1000 * 60 * 30
    });

    const hasEngineSelected = computed(() => {
      return !!(filters.thuong_hieu_id || filters.loai_dong_co_id || filters.loai_nhip || filters.dong_co_model_id || filters.nam_sx);
    });

    const { data: partGroups, isFetching: isFetchingPartGroups } = useQuery({
      queryKey: computed(() => ['public-part-groups', filters.thuong_hieu_id, filters.loai_dong_co_id, filters.loai_nhip, filters.dong_co_model_id, filters.nam_sx]),
      queryFn: () => axiosClient.get('/public/nhom-phu-tung', { params: { thuong_hieu_id: filters.thuong_hieu_id, loai_dong_co_id: filters.loai_dong_co_id, loai_nhip: filters.loai_nhip || undefined, dong_co_model_id: filters.dong_co_model_id, nam_sx: filters.nam_sx } }).then(res => res.data?.data || res.data || res),
      staleTime: 1000 * 60 * 5,
      enabled: hasEngineSelected
    });

    const { data: engineTypes } = useQuery({
      queryKey: computed(() => ['public-engine-types', filters.thuong_hieu_id || 'all']),
      queryFn: () => axiosClient.get('/public/loai-dong-co', { params: { thuong_hieu_id: filters.thuong_hieu_id || undefined } }).then(res => res.data?.data || res.data || res),
      staleTime: 1000 * 60 * 30
    });

    const { data: engineModels } = useQuery({
      queryKey: computed(() => ['public-models-v6', filters.thuong_hieu_id || 'all', filters.loai_dong_co_id || 'all', filters.loai_nhip || 'all', filters.nam_sx || 'all']),
      queryFn: () => axiosClient.get('/public/dong-co-model', { params: { thuong_hieu_id: filters.thuong_hieu_id || undefined, loai_dong_co_id: filters.loai_dong_co_id || undefined, loai_nhip: filters.loai_nhip || undefined, nam_sx: filters.nam_sx || undefined } }).then(res => res.data?.data || res.data || res),
      staleTime: 1000 * 60 * 30
    });

    const { data: years } = useQuery({
      queryKey: computed(() => ['public-years-v6', filters.thuong_hieu_id || 'all', filters.loai_dong_co_id || 'all', filters.loai_nhip || 'all']),
      queryFn: () => axiosClient.get('/public/nam-san-xuat', { params: { thuong_hieu_id: filters.thuong_hieu_id || undefined, loai_dong_co_id: filters.loai_dong_co_id || undefined, loai_nhip: filters.loai_nhip || undefined } }).then(res => res.data?.data || res.data || res),
      staleTime: 1000 * 60 * 30
    });

    const isPartsGroupedMode = computed(() => !filters.keyword && !filters.nhom_phu_tung_id);
    const isDiagramsGroupedMode = computed(() => !filters.keyword && !filters.thuong_hieu_id && !filters.dong_co_model_id && !filters.nhom_phu_tung_id);

    // Diagrams Search Query (bản vẽ sơ đồ phụ tùng của máy)
    const { data: searchDiagrams, isFetching: isFetchingDiagrams } = useQuery({
      queryKey: computed(() => ['tra-cuu-so-do', { ...filters }, isDiagramsGroupedMode.value]),
      queryFn: () => axiosClient.get('/public/tra-cuu-so-do', { params: { ...filters, per_page: isDiagramsGroupedMode.value ? 60 : 16 } }).then(res => res.data || res),
      keepPreviousData: true
    });

    // Parts Search Query (danh sách chi tiết phụ tùng + facets đồng bộ bộ lọc)
    const { data: searchResult, isFetching } = useQuery({
      queryKey: computed(() => ['tra-cuu', { ...filters }, isPartsGroupedMode.value]),
      queryFn: () => axiosClient.get('/public/tra-cuu', { params: { ...filters, per_page: isPartsGroupedMode.value ? 100 : 16 } }),
      keepPreviousData: true
    });

    const partsPayload = computed(() => searchResult.value?.data || searchResult.value || {});
    const searchFacets = computed(() => searchResult.value?.facets || null);

    // Dẫn bộ lọc sidebar theo kết quả tìm kiếm từ khóa
    const filteredBrands = computed(() => {
      const list = Array.isArray(brands.value) ? brands.value : [];
      const facetIds = searchFacets.value?.thuong_hieu_ids;
      if (!filters.keyword || !Array.isArray(facetIds) || facetIds.length === 0) return list;
      const idSet = new Set(facetIds.map(Number));
      if (filters.thuong_hieu_id) idSet.add(Number(filters.thuong_hieu_id));
      const narrowed = list.filter(b => idSet.has(Number(b.id)));
      return narrowed.length > 0 ? narrowed : list;
    });

    const filteredEngineTypes = computed(() => {
      const list = Array.isArray(engineTypes.value) ? engineTypes.value : [];
      const facetIds = searchFacets.value?.loai_dong_co_ids;
      if (!filters.keyword || !Array.isArray(facetIds) || facetIds.length === 0) return list;
      const idSet = new Set(facetIds.map(Number));
      if (filters.loai_dong_co_id) idSet.add(Number(filters.loai_dong_co_id));
      const narrowed = list.filter(e => idSet.has(Number(e.id)));
      return narrowed.length > 0 ? narrowed : list;
    });

    const filteredYears = computed(() => {
      const list = Array.isArray(years.value) ? years.value : [];
      const facetYears = searchFacets.value?.nam_sxs;
      if (!filters.keyword || !Array.isArray(facetYears) || facetYears.length === 0) return list;
      const yrSet = new Set(facetYears.map(Number));
      if (filters.nam_sx) yrSet.add(Number(filters.nam_sx));
      const narrowed = list.filter(y => yrSet.has(Number(y)));
      return narrowed.length > 0 ? narrowed : list;
    });

    const filteredEngineModels = computed(() => {
      const list = Array.isArray(engineModels.value) ? engineModels.value : [];
      const facetIds = searchFacets.value?.dong_co_model_ids;
      if (!filters.keyword || !Array.isArray(facetIds) || facetIds.length === 0) return list;
      const idSet = new Set(facetIds.map(Number));
      if (filters.dong_co_model_id) idSet.add(Number(filters.dong_co_model_id));
      const narrowed = list.filter(m => idSet.has(Number(m.id)));
      return narrowed.length > 0 ? narrowed : list;
    });

    const groupedEngineModels = computed(() => groupModelsByStroke(filteredEngineModels.value));

    const canLoadPartGroups = computed(() => {
      return !!(hasEngineSelected.value || (filters.keyword && searchFacets.value?.nhom_phu_tung?.length > 0));
    });

    const displayedPartGroups = computed(() => {
      const facetGroups = Array.isArray(searchFacets.value?.nhom_phu_tung) ? searchFacets.value.nhom_phu_tung : [];
      if (filters.keyword && facetGroups.length > 0) {
        return facetGroups;
      }
      return Array.isArray(partGroups.value) ? partGroups.value : [];
    });

    // Tự động điền thông số động cơ vào bộ lọc khi tìm từ khóa ra duy nhất 1 thông số tương thích
    watch([searchFacets, isFetching], ([facets, fetching]) => {
      if (fetching || !facets || !filters.keyword) return;

      if (!filters.thuong_hieu_id && Array.isArray(facets.thuong_hieu_ids) && facets.thuong_hieu_ids.length === 1) {
        filters.thuong_hieu_id = Number(facets.thuong_hieu_ids[0]);
        autoSynced.thuong_hieu_id = true;
      }
      if (!filters.loai_dong_co_id && Array.isArray(facets.loai_dong_co_ids) && facets.loai_dong_co_ids.length === 1) {
        filters.loai_dong_co_id = Number(facets.loai_dong_co_ids[0]);
        autoSynced.loai_dong_co_id = true;
      }
      if (!filters.nam_sx && Array.isArray(facets.nam_sxs) && facets.nam_sxs.length === 1) {
        filters.nam_sx = Number(facets.nam_sxs[0]);
        autoSynced.nam_sx = true;
      }
      if (!filters.dong_co_model_id && Array.isArray(facets.dong_co_model_ids) && facets.dong_co_model_ids.length === 1) {
        filters.dong_co_model_id = Number(facets.dong_co_model_ids[0]);
        autoSynced.dong_co_model_id = true;
      }
    });

    const sortBy = ref('newest');
    const sortLabel = computed(() => {
      if (sortBy.value === 'price_asc') return 'Giá thấp đến cao';
      if (sortBy.value === 'price_desc') return 'Giá cao đến thấp';
      return 'Mới nhất';
    });

    const filteredProducts = computed(() => {
      const payload = partsPayload.value;
      const list = Array.isArray(payload?.data)
        ? [...payload.data]
        : (Array.isArray(payload) ? [...payload] : []);
      if (sortBy.value === 'price_asc') {
        return list.sort((a, b) => Number(a.gia_ban || 0) - Number(b.gia_ban || 0));
      }
      if (sortBy.value === 'price_desc') {
        return list.sort((a, b) => Number(b.gia_ban || 0) - Number(a.gia_ban || 0));
      }
      return list;
    });
    const products = filteredProducts;
    const commercialProducts = computed(() => {
      const list = Array.isArray(searchResult.value?.san_phams) ? [...searchResult.value.san_phams] : [];
      if (sortBy.value === 'price_asc') {
        return list.sort((a, b) => Number(a.gia_ban || 0) - Number(b.gia_ban || 0));
      }
      if (sortBy.value === 'price_desc') {
        return list.sort((a, b) => Number(b.gia_ban || 0) - Number(a.gia_ban || 0));
      }
      return list;
    });
    const commercialTotal = computed(() => Number(searchResult.value?.san_phams_total ?? commercialProducts.value.length));
    const diagramsList = computed(() => {
      if (Array.isArray(searchDiagrams.value?.data)) return searchDiagrams.value.data;
      if (Array.isArray(searchDiagrams.value)) return searchDiagrams.value;
      return [];
    });
    const isFetchingGlobal = computed(() => isFetching.value || isFetchingDiagrams.value);

    const productsTotal = computed(() => partsPayload.value?.total ?? (products.value?.length || 0));
    const diagramsTotal = computed(() => searchDiagrams.value?.total ?? (diagramsList.value?.length || 0));

    const storeHubStoreCount = computed(() => {
      if (hasEngineSelected.value || !String(filters.keyword || '').trim()) return null;
      if (isFetching.value && !searchResult.value) return null;
      return commercialTotal.value;
    });
    const oemHubCount = computed(() => {
      if (!String(filters.keyword || '').trim() && isFilterEmpty.value) return null;
      if (isFetchingGlobal.value && !searchResult.value && !searchDiagrams.value) return null;
      return productsTotal.value + diagramsTotal.value;
    });

    watch(
      [() => filters.keyword, storeHubStoreCount, oemHubCount],
      () => {
        emit('update:hub-state', {
          keyword: filters.keyword,
          storeCount: storeHubStoreCount.value,
          oemCount: oemHubCount.value,
        });
      },
      { immediate: true }
    );

    // Nhóm sản phẩm theo Nhóm Phụ Tùng (chuẩn Luxury Minimalism đồng bộ Cửa Hàng)
    const groupedProducts = computed(() => {
      if (!products.value || products.value.length === 0) return [];
      
      const groupsMap = new Map();
      products.value.forEach(prod => {
        const groupId = prod.nhom_phu_tung?.id || prod.nhom_phu_tung_id || 'other';
        const groupName = prod.nhom_phu_tung?.ten_nhom 
          || (displayedPartGroups.value?.find(g => g.id === prod.nhom_phu_tung_id)?.ten_nhom)
          || (groupId === 'other' ? 'Phụ Tùng Khác' : `Nhóm #${groupId}`);
          
        if (!groupsMap.has(groupId)) {
          groupsMap.set(groupId, {
            id: groupId,
            name: groupName,
            items: []
          });
        }
        groupsMap.get(groupId).items.push(
          selectedModelLabel.value
            ? { ...prod, model_may: selectedModelLabel.value }
            : prod
        );
      });
      return Array.from(groupsMap.values());
    });

    const selectedPartGroupLabel = computed(() => {
      if (!filters.nhom_phu_tung_id) return '';
      const cat = displayedPartGroups.value?.find(x => Number(x.id) === Number(filters.nhom_phu_tung_id))
        || partGroups.value?.find(x => Number(x.id) === Number(filters.nhom_phu_tung_id));
      if (cat?.ten_nhom) return cat.ten_nhom;
      const fromProduct = products.value.find(p => Number(p.nhom_phu_tung?.id || p.nhom_phu_tung_id) === Number(filters.nhom_phu_tung_id));
      return fromProduct?.nhom_phu_tung?.ten_nhom || '';
    });

    // Phân nhóm Sơ đồ theo Thương hiệu (2 dòng = 8 thẻ / hãng + Xem thêm để sổ hết)
    const diagramSections = computed(() => {
      if (!diagramsList.value || diagramsList.value.length === 0) return [];
      if (!isDiagramsGroupedMode.value) {
        let title = `Sơ đồ nhóm phụ tùng (${diagramsTotal.value})`;
        if (activeTab.value === 'all' && showProductsFirst.value) {
          title = `Sơ đồ nhóm phụ tùng liên quan (${diagramsTotal.value})`;
        } else if (filters.thuong_hieu_id && brandLabel.value && brandLabel.value !== 'Tất cả') {
          title = `Sơ đồ ${brandLabel.value} (${diagramsTotal.value})`;
        }
        return [{
          id: 'filtered',
          title,
          items: diagramsList.value,
          hasMore: false,
        }];
      }

      const brandMap = new Map();
      diagramsList.value.forEach((diag) => {
        const bId = diag?.model?.thuong_hieu?.id || diag?.model?.thuong_hieu_id || 'other';
        const bName = getDiagramBrandName(diag);
        if (!brandMap.has(bId)) {
          brandMap.set(bId, {
            id: bId,
            title: bName,
            items: [],
          });
        }
        brandMap.get(bId).items.push(diag);
      });

      const lastPage = searchDiagrams.value?.last_page || 1;
      return Array.from(brandMap.values()).map((g) => ({
        id: g.id,
        title: g.title,
        items: g.items.slice(0, 8),
        hasMore: g.id !== 'other' && (g.items.length > 8 || lastPage > 1),
      }));
    });

    const viewPartGroup = (groupId) => {
      if (!groupId || groupId === 'other') return;
      filters.nhom_phu_tung_id = Number(groupId);
      filters.page = 1;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const viewDiagramBrand = (brandId) => {
      if (!brandId || brandId === 'other') return;
      onBrandChange(brandId);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const handleGroupClick = viewPartGroup;

    const selectPartGroup = viewPartGroup;

    const activeTab = ref('all');

    // Khi tìm mã/tên phụ tùng hoặc chọn nhóm -> Hiển thị Card Sản phẩm phụ tùng lên đầu;
    // Khi duyệt theo model máy -> Hiển thị Sơ đồ nhóm phụ tùng lên đầu, kèm Sản phẩm phụ tùng ở dưới
    const showProductsFirst = computed(() => {
      if (products.value.length === 0) return false;
      if (filters.nhom_phu_tung_id) return true;
      if (diagramsList.value.length === 0) return true;
      return searchFacets.value?.keyword_intent === 'part';
    });

    const pagination = computed(() => {
      const showProdPag = activeTab.value === 'products' || (activeTab.value === 'all' && showProductsFirst.value);
      if (showProdPag) {
        const payload = partsPayload.value;
        const total = payload?.total ?? (products.value?.length || 0);
        const perPage = payload?.per_page || 12;
        const curPage = payload?.current_page || 1;
        const from = payload?.from ?? (products.value?.length > 0 ? (curPage - 1) * perPage + 1 : 0);
        const to = payload?.to ?? Math.min(from + (products.value?.length || 0) - 1, total);
        return {
          current_page: curPage,
          last_page: payload?.last_page || 1,
          total,
          from,
          to,
        };
      }
      const total = searchDiagrams.value?.total ?? (diagramsList.value?.length || 0);
      const perPage = searchDiagrams.value?.per_page || 12;
      const curPage = searchDiagrams.value?.current_page || 1;
      const from = searchDiagrams.value?.from ?? (diagramsList.value?.length > 0 ? (curPage - 1) * perPage + 1 : 0);
      const to = searchDiagrams.value?.to ?? Math.min(from + (diagramsList.value?.length || 0) - 1, total);
      return {
        current_page: curPage,
        last_page: searchDiagrams.value?.last_page || 1,
        total,
        from,
        to,
      };
    });

    const activeFilters = computed(() => {
      const active = [];
      if (filters.keyword) {
        active.push({ type: 'keyword', label: `Tìm: "${filters.keyword}"`, value: filters.keyword });
      }
      if (filters.thuong_hieu_id && brands.value) {
        const b = brands.value.find(x => x.id === filters.thuong_hieu_id);
        if (b) active.push({ type: 'brand', label: b.name, value: filters.thuong_hieu_id });
      }
      if (filters.loai_dong_co_id && engineTypes.value) {
        const l = engineTypes.value.find(x => x.id === filters.loai_dong_co_id);
        if (l) active.push({ type: 'engineType', label: l.ten_loai_dong_co, value: filters.loai_dong_co_id });
      }
      if (filters.loai_nhip) {
        active.push({ type: 'stroke', label: formatStrokeLabel(filters.loai_nhip), value: filters.loai_nhip });
      }
      if (filters.dong_co_model_id && engineModels.value) {
        const m = engineModels.value.find(x => x.id === filters.dong_co_model_id);
        if (m) active.push({ type: 'model', label: m.ten_model, value: filters.dong_co_model_id });
      }
      if (filters.nam_sx) {
        active.push({ type: 'year', label: filters.nam_sx, value: filters.nam_sx });
      }
      if (filters.nhom_phu_tung_id) {
        active.push({ type: 'part', label: selectedPartGroupLabel.value || `Nhóm #${filters.nhom_phu_tung_id}`, value: filters.nhom_phu_tung_id });
      }
      return active;
    });

    const openDropdown = ref(null);
    const toggleDropdown = (name) => { openDropdown.value = openDropdown.value === name ? null : name; };

    const onBrandChange = (val) => {
      autoSynced.thuong_hieu_id = false;
      autoSynced.loai_dong_co_id = false;
      autoSynced.loai_nhip = false;
      autoSynced.nam_sx = false;
      autoSynced.dong_co_model_id = false;
      filters.thuong_hieu_id = val ? Number(val) : '';
      filters.loai_dong_co_id = '';
      filters.loai_nhip = '';
      filters.dong_co_model_id = '';
      filters.nam_sx = '';
      filters.nhom_phu_tung_id = '';
      filters.page = 1;
    };

    const onEngineTypeChange = (val) => {
      autoSynced.loai_dong_co_id = false;
      autoSynced.loai_nhip = false;
      autoSynced.dong_co_model_id = false;
      filters.loai_dong_co_id = val ? Number(val) : '';
      filters.loai_nhip = '';
      filters.dong_co_model_id = '';
      filters.nhom_phu_tung_id = '';
      filters.page = 1;
    };

    const onStrokeChange = (val) => {
      autoSynced.loai_nhip = false;
      autoSynced.dong_co_model_id = false;
      filters.loai_nhip = val || '';
      filters.dong_co_model_id = '';
      filters.nhom_phu_tung_id = '';
      filters.page = 1;
    };

    const onYearChange = () => {
      autoSynced.nam_sx = false;
      autoSynced.dong_co_model_id = false;
      filters.dong_co_model_id = '';
      filters.nhom_phu_tung_id = '';
      filters.page = 1;
    };

    const onModelChange = (val) => {
      autoSynced.dong_co_model_id = false;
      const modelId = val ? Number(val) : '';
      filters.dong_co_model_id = modelId;
      filters.nhom_phu_tung_id = '';
      filters.page = 1;

      if (modelId && Array.isArray(engineModels.value)) {
        const matchedModel = engineModels.value.find(m => Number(m.id) === modelId);
        if (matchedModel) {
          if (matchedModel.thuong_hieu_id) {
            filters.thuong_hieu_id = Number(matchedModel.thuong_hieu_id);
            autoSynced.thuong_hieu_id = false;
          }
          if (matchedModel.loai_dong_co_id) {
            filters.loai_dong_co_id = Number(matchedModel.loai_dong_co_id);
            autoSynced.loai_dong_co_id = false;
          }
          const startY = Number(matchedModel.nam_bat_dau ?? matchedModel.nam_san_xuat ?? 0);
          const endY = matchedModel.nam_ket_thuc ? Number(matchedModel.nam_ket_thuc) : startY;
          if (startY > 0) {
            const curY = Number(filters.nam_sx || 0);
            const isInsideRange = curY >= startY && curY <= endY;
            if ((!filters.nam_sx && !matchedModel.nam_ket_thuc) || (filters.nam_sx && !isInsideRange)) {
              filters.nam_sx = startY;
              autoSynced.nam_sx = false;
            }
          }
        }
      }
    };

    const selectOption = (dropdown, value) => {
      if (dropdown === 'brand') {
        filters.thuong_hieu_id = value;
        filters.loai_dong_co_id = '';
        filters.dong_co_model_id = '';
        filters.nam_sx = '';
      } else if (dropdown === 'engineType') {
        filters.loai_dong_co_id = value;
        filters.dong_co_model_id = '';
      } else if (dropdown === 'model') {
        filters.dong_co_model_id = value;
      } else if (dropdown === 'year') {
        filters.nam_sx = value;
      }
      openDropdown.value = null;
    };

    const toggleCategory = (id) => {
      if (!id || filters.nhom_phu_tung_id === id) {
        filters.nhom_phu_tung_id = '';
        filters.page = 1;
        return;
      }
      filters.nhom_phu_tung_id = id;
      filters.page = 1;
    };

    const removeFilter = (type) => {
      if (type === 'keyword') {
        clearAutoSyncedFilters();
        filters.keyword = '';
        localKeyword.value = '';
      }
      else if (type === 'brand') { autoSynced.thuong_hieu_id = false; autoSynced.loai_dong_co_id = false; autoSynced.loai_nhip = false; autoSynced.dong_co_model_id = false; autoSynced.nam_sx = false; filters.thuong_hieu_id = ''; filters.loai_dong_co_id = ''; filters.loai_nhip = ''; filters.dong_co_model_id = ''; filters.nam_sx = ''; }
      else if (type === 'engineType') { autoSynced.loai_dong_co_id = false; autoSynced.loai_nhip = false; autoSynced.dong_co_model_id = false; filters.loai_dong_co_id = ''; filters.loai_nhip = ''; filters.dong_co_model_id = ''; }
      else if (type === 'stroke') { autoSynced.loai_nhip = false; autoSynced.dong_co_model_id = false; filters.loai_nhip = ''; filters.dong_co_model_id = ''; }
      else if (type === 'model') { autoSynced.dong_co_model_id = false; filters.dong_co_model_id = ''; }
      else if (type === 'year') { autoSynced.nam_sx = false; filters.nam_sx = ''; }
      else if (type === 'part') filters.nhom_phu_tung_id = '';
    };

    const resetFilters = () => {
      Object.keys(autoSynced).forEach(k => { autoSynced[k] = false; });
      localKeyword.value = ""; filters.keyword = ""; filters.thuong_hieu_id = ""; filters.loai_dong_co_id = "";
      filters.loai_nhip = ""; filters.nhom_phu_tung_id = ''; filters.dong_co_model_id = ""; filters.nam_sx = ""; filters.page = 1;
      router.replace({ path: route.path, query: {} });
    };

    const changePage = (page) => {
      if (page >= 1 && page <= pagination.value.last_page) {
        filters.page = page;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    };

    watch(filters, (newFilters) => {
      const query = {};
      if (newFilters.keyword) query.keyword = newFilters.keyword;
      if (newFilters.thuong_hieu_id) query.brand = newFilters.thuong_hieu_id;
      if (newFilters.loai_dong_co_id) query.engineType = newFilters.loai_dong_co_id;
      if (newFilters.loai_nhip) query.stroke = newFilters.loai_nhip;
      if (newFilters.dong_co_model_id) query.model = newFilters.dong_co_model_id;
      if (newFilters.nam_sx) query.year = newFilters.nam_sx;
      if (newFilters.nhom_phu_tung_id) query.part = newFilters.nhom_phu_tung_id;
      if (newFilters.page > 1) query.page = newFilters.page;
      router.replace({ path: route.path, query });
    }, { deep: true });

    const brandLabel = computed(() => {
      if (!filters.thuong_hieu_id || !brands.value) return '-- Chọn thương hiệu --';
      const b = brands.value.find(x => x.id === filters.thuong_hieu_id);
      return b ? b.name : '-- Chọn thương hiệu --';
    });
    const engineTypeLabel = computed(() => {
      if (filters.loai_dong_co_id && engineTypes.value) {
        const e = engineTypes.value.find(x => x.id === filters.loai_dong_co_id);
        return e ? e.ten_loai_dong_co : '-- Chọn loại động cơ --';
      }
      return '-- Chọn loại động cơ --';
    });
    const modelLabel = computed(() => {
      if (!filters.dong_co_model_id || !engineModels.value) return '-- Chọn model động cơ --';
      const m = engineModels.value.find(x => x.id === filters.dong_co_model_id);
      return m ? m.ten_model : '-- Chọn model động cơ --';
    });
    const selectedModelLabel = computed(() => {
      if (!filters.dong_co_model_id || !engineModels.value) return '';
      const m = engineModels.value.find(x => x.id === filters.dong_co_model_id);
      if (!m) return '';
      const modelText = String(m.ten_model || m.ma_model || '').trim();
      const b = brands.value?.find(x => x.id === (m.thuong_hieu_id || filters.thuong_hieu_id));
      const brandText = String(b?.name || '').trim();
      if (brandText && modelText && !modelText.toUpperCase().startsWith(brandText.toUpperCase())) {
        return `${brandText} ${modelText}`;
      }
      return modelText || brandText;
    });
    const yearLabel = computed(() => filters.nam_sx || '-- Chọn năm sản xuất --');

    const goToDiagram = (diag) => {
      const diagBrandId = diag.model?.thuong_hieu_id || filters.thuong_hieu_id;
      const diagLoaiId = diag.model?.loai_dong_co_id || filters.loai_dong_co_id;
      const diagNam = diag.model?.nam_bat_dau || diag.model?.nam_san_xuat || filters.nam_sx;

      const brand = brands.value?.find(b => b.id === diagBrandId);
      const engineType = engineTypes.value?.find(e => e.id === diagLoaiId);
      
      const brandSlug = brand ? (brand.slug || brand.name.toLowerCase().replace(/ /g, '-')) : 'all';
      const loaiSlug = engineType ? (engineType.slug || engineType.ten_loai_dong_co.toLowerCase().replace(/ /g, '-')) : 'all';
      const namStr = diagNam || 'all';
      
      const modelCode = diag.model?.ma_model ? String(diag.model.ma_model) : 'all';
      
      router.push({
        name: 'SoDoPhuTung',
        params: {
          brand: brandSlug,
          loai: loaiSlug,
          nam: namStr,
          model: modelCode
        },
        query: {
          diagram_id: diag.id
        }
      });
    };

    const prefetchDiagram = (diag) => {
      const modelCodeRaw = diag.model?.ma_model;
      if (!modelCodeRaw) return;
      const modelCode = decodeURIComponent(encodeURIComponent(modelCodeRaw));
      queryClient.prefetchQuery({
        queryKey: ['clientDiagrams', modelCode],
        queryFn: () => axiosClient.get(`/public/so-do-model/${encodeURIComponent(modelCode)}`),
        staleTime: 1000 * 60 * 5
      });
    };

    const selectSort = (val) => {
      sortBy.value = val;
      openDropdown.value = null;
    };

    const handleClickOutside = (event) => {
      if (!openDropdown.value) return;
      if (!event.target.closest('.custom-select-wrapper')) {
        openDropdown.value = null;
      }
    };

    const getDiagramBrandName = (diag) => {
      if (diag?.model?.thuong_hieu?.name) {
        return diag.model.thuong_hieu.name;
      }
      if (diag?.model?.thuong_hieu_id) {
        const b = brands.value?.find(x => x.id === diag.model.thuong_hieu_id);
        if (b) return b.name;
      }
      if (filters.thuong_hieu_id) {
        const b = brands.value?.find(x => x.id === filters.thuong_hieu_id);
        if (b) return b.name;
      }
      return 'MERCURY';
    };

    const getDiagramGroupName = (diag) => {
      if (!diag) return '';
      if (diag.nhom_phu_tung?.ten_nhom) {
        return diag.nhom_phu_tung.ten_nhom;
      }
      if (diag.ten_so_do) {
        const parts = diag.ten_so_do.split('-');
        if (parts.length > 1) {
          return parts.slice(1).join('-').trim();
        }
        return diag.ten_so_do;
      }
      return 'Sơ đồ nhóm phụ tùng';
    };

    const getDiagramImage = (raw) => {
      if (!raw) return 'https://placehold.co/400x300/f8f9fa/a1acb8?text=JPM+Marine';
      if (raw.startsWith('blob:') || raw.startsWith('http') || raw.startsWith('data:')) return raw;
      const clean = raw.startsWith('/') ? raw.slice(1) : raw;
      const backendBase = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api').replace(/\/api\/?$/, '');
      if (clean.startsWith('storage/') || clean.startsWith('uploads/')) {
        return `${backendBase}/${clean}`;
      }
      return `${backendBase}/storage/${clean}`;
    };

    onMounted(() => {
      document.addEventListener('click', handleClickOutside);
    });

    onUnmounted(() => {
      document.removeEventListener('click', handleClickOutside);
      openDropdown.value = null;
    });

    return {
      settings,
      lookupBannerUrl,
      onLookupBannerError,
      localKeyword,
      filters, brands, partGroups, engineTypes, engineModels,
      filteredBrands, filteredEngineTypes, filteredYears, filteredEngineModels, groupedEngineModels,
      displayedPartGroups, canLoadPartGroups,
      products, filteredProducts, commercialProducts, commercialTotal, diagramsList, pagination, isFetchingGlobal,
      productsTotal, diagramsTotal, storeHubStoreCount, oemHubCount, showProductsFirst,
      isPartsGroupedMode, isDiagramsGroupedMode, selectedPartGroupLabel,
      groupedProducts, diagramSections, selectPartGroup, viewPartGroup, viewDiagramBrand,
      activeTab, searchResult, searchDiagrams,
      sortBy, sortLabel, selectSort, cartStore,
      goToDiagram, prefetchDiagram, getDiagramImage, getDiagramGroupName, getDiagramBrandName,
      resetFilters, changePage, openDropdown, toggleDropdown, selectOption,
      onBrandChange, onEngineTypeChange, onStrokeChange, onYearChange, onModelChange,
      brandLabel, engineTypeLabel, modelLabel, yearLabel, years, activeFilters, removeFilter, toggleCategory, isFilterEmpty,
      hasEngineSelected, isFetchingPartGroups
    };
  },
  methods: {
    addToCart(prod) {
      if (!prod) return;
      this.cartStore.addItem({
        ...prod,
        id: prod.id,
        code: prod.ma_phu_tung,
        name: prod.ten_phu_tung,
        model_may: prod.model_may || null,
        price: Number(prod.gia_ban || 0),
        is_gia_lien_he: Boolean(prod.is_gia_lien_he),
        image: prod.hinh_anh,
        loai_san_pham: 'phu_tung',
        stock: prod.so_luong_ton ?? 99
      }, 1);
      this.$toast?.success(`Đã thêm "${prod.ten_phu_tung}" vào giỏ hàng!`);
    }
  }
};
</script>

<style scoped>
.hover-underline:hover {
  text-decoration: none !important;
}

.hub-cross-notice {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-left: 3px solid var(--jpm-color-red-marine, #F82249);
  border-radius: 8px;
  padding: 10px 14px;
}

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

/* ── TIÊU ĐỀ TRANG & BỐ CỤC ── */
.jpm-page-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--heading-color, #0A1128);
  letter-spacing: -0.3px;
  margin-bottom: 0.35rem;
}

@media (min-width: 992px) {
  .sticky-sidebar {
    position: sticky;
    top: 86px;
    z-index: 100;
  }
}

/* ── SIDEBAR CARD CHUẨN LUXURY MINIMALISM (Kế thừa main.css, giữ overflow: visible cho JpmSelect) ── */
.catalog-sidebar-card {
  overflow: visible !important;
}

.catalog-sidebar-header {
  border-radius: 12px 12px 0 0;
}

.catalog-sidebar-body {
  overflow: visible !important;
}

/* ── CUSTOM SELECT & DROPDOWN ── */
.custom-select-wrapper {
  position: relative;
  width: 100%;
}

.custom-select-wrapper.z-active {
  z-index: 1060;
}

.custom-select-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 12px;
  height: 35px;
  border-radius: var(--jpm-radius-control, 7px);
  border: 1px solid #e2e8f0;
  background: #ffffff;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 0.92rem;
  font-weight: 500;
  color: #1e293b;
  user-select: none;
}

.custom-select-box:hover {
  border-color: #cbd5e1;
}

.custom-select-box.is-focused {
  border-color: #f82249 !important;
  box-shadow: 0 0 0 3px rgba(248, 34, 73, 0.12) !important;
}

.custom-select-box.has-value {
  color: #0A1128;
  font-weight: 600;
}

.select-arrow {
  transition: transform 0.2s ease;
  font-size: 11px;
  color: #94a3b8;
  margin-left: 8px;
  flex-shrink: 0;
}

.select-arrow.rotated,
.custom-select-box.is-focused .select-arrow {
  transform: rotate(180deg);
  color: #f82249;
}

/* Tab switcher pills for EPC results */
.btn-tab-pill {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-weight: 700;
  font-size: 0.88rem;
  padding: 6px 16px;
  border-radius: var(--jpm-radius-control, 8px);
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #64748b;
  display: inline-flex;
  align-items: center;
  transition: all 0.2s ease;
  box-shadow: none;
}

.btn-tab-pill:hover {
  background: #f1f5f9;
  color: #0A1128;
  border-color: #cbd5e1;
}

.btn-tab-pill.active {
  background: #0A1128;
  color: #ffffff;
  border-color: #0A1128;
  box-shadow: 0 2px 8px rgba(10, 17, 40, 0.12);
}

/* Sidebar Dropdown: Hiển thị dạng in-flow để đẩy các mục dưới và đẩy Card xuống một cách tự nhiên */
.jpm-split-sidebar .custom-dropdown-list {
  position: relative;
  top: 0;
  width: 100%;
  max-height: 220px;
  overflow-y: auto;
  overflow-x: hidden;
  margin-top: 6px;
  margin-bottom: 8px;
  list-style: none;
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: none;
  z-index: 1;
}

/* Toolbar Dropdown (Sắp xếp): Nổi tuyệt đối trên Toolbar */
.custom-dropdown-list.align-right {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  left: auto;
  min-width: 170px;
  width: max-content;
  max-height: 240px;
  overflow-y: auto;
  overflow-x: hidden;
  list-style: none;
  margin: 0;
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 10px 28px -6px rgba(10, 17, 40, 0.12) !important;
  z-index: 1065;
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
  overflow: hidden;
  text-overflow: ellipsis;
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

/* Navigation List trong Sidebar kế thừa chuẩn .catalog-nav-* từ main.css */

/* ── TABS CHUYỂN ĐỔI CHUẨN CLIENT (TỐI GIẢN, CAO CẤP) ── */
.wireframe-tabs {
  border-bottom: 1px solid #e2e8f0;
  scrollbar-width: none;
}
.wireframe-tabs::-webkit-scrollbar {
  display: none;
}

.wireframe-tab-btn {
  font-family: var(--heading-font, var(--jpm-font-family));
  background: transparent;
  border: none;
  border-bottom: 2.5px solid transparent;
  padding: 10px 4px;
  font-size: 0.95rem;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  transition: color 0.18s ease, border-color 0.18s ease;
}

.wireframe-tab-btn:hover {
  color: #0A1128;
}

.wireframe-tab-btn.active {
  color: var(--jpm-color-red-marine, #F82249);
  border-bottom-color: var(--jpm-color-red-marine, #F82249);
}

.tab-count-badge {
  font-size: 0.74rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  padding: 2px 7px;
  border-radius: 5px;
  background-color: #f1f5f9;
  color: #64748b;
  line-height: 1.25;
}

.wireframe-tab-btn.active .tab-count-badge {
  background-color: rgba(248, 34, 73, 0.1);
  color: var(--jpm-color-red-marine, #F82249);
}

/* ── ACTIVE FILTER PILL TAGS ── */
.filter-pill-tag {
  background: #f1f5f9;
  color: #0A1128;
  border: 1px solid #e2e8f0;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.btn-remove-tag {
  background: transparent;
  border: none;
  color: #94a3b8;
  padding: 0;
  display: inline-flex;
  align-items: center;
  cursor: pointer;
  font-size: 1rem;
  line-height: 1;
}

.btn-remove-tag:hover {
  color: #f82249;
}

.btn-clear-all {
  background: transparent;
  border: none;
  color: #f82249;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  text-decoration: underline;
}

.btn-clear-all:hover {
  color: var(--jpm-color-red-hover, #D9163A);
}

/* ── PRODUCT CARD (ĐỒNG BỘ 100% TRANG CHỦ & CỬA HÀNG) ── */
.product-card {
  border-radius: 12px;
  border: 1px solid #edf2f7;
  box-shadow: 0 4px 14px rgba(10, 17, 40, 0.03);
  transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s ease;
  overflow: hidden;
  background: #ffffff;
  transform: translate3d(0, 0, 0);
  backface-visibility: hidden;
  will-change: transform;
}

.product-card:hover {
  transform: translate3d(0, -4px, 0);
  box-shadow: 0 12px 24px rgba(10, 17, 40, 0.08);
  border-color: #cbd5e1;
}

.card-img-wrapper {
  background: #f8fafc;
  overflow: hidden;
}

.product-category {
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.6px;
  text-transform: uppercase;
  color: #64748B;
}

.product-card .card-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.4;
  height: 2.8em;
  margin-bottom: 0.25rem;
}

.product-card .card-title a,
.product-card .card-title span {
  color: #0A1128;
  text-decoration: none;
}

.product-card:hover .card-title a,
.product-card:hover .card-title span,
.product-card .card-title a:hover,
.product-card .card-title span:hover {
  color: #0A1128 !important;
}

/* ── DIAGRAM CARD TYPOGRAPHY & ACTION (ĐỒNG BỘ 100% PRODUCT CARD) ── */
.diagram-card-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.4;
  height: 2.8em;
  margin-bottom: 0.25rem;
  color: #0A1128;
}

.diagram-card-title a,
.diagram-card-title span {
  color: #0A1128 !important;
  text-decoration: none;
}

.product-card:hover .diagram-card-title a,
.product-card:hover .diagram-card-title span {
  color: #0A1128 !important;
}

.diagram-action-link {
  font-family: var(--default-font, 'Roboto', sans-serif);
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--jpm-color-red-marine, #F82249) !important;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s ease;
}

.diagram-action-link i {
  font-size: 0.95rem;
  line-height: 1;
  transition: transform 0.2s ease;
}

.product-card:hover .diagram-action-link {
  color: var(--accent-color, #F82249) !important;
}

.product-card:hover .diagram-action-link i {
  transform: translateX(4px);
}

.product-sku {
  font-size: 0.78rem;
  color: #64748b;
  line-height: 1.3;
  min-height: 20px;
}

.sku-label {
  color: #64748B;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  margin-right: 4px;
  flex-shrink: 0;
}

.sku-code {
  font-family: var(--default-font, 'Inter', sans-serif);
  font-size: 0.875rem;
  font-variant-numeric: tabular-nums;
  color: var(--jpm-color-blue-electric) !important;
  font-weight: 700;
  letter-spacing: 0.1px;
  min-width: 0;
  transition: none !important;
}

.product-card:hover .sku-code {
  color: var(--jpm-color-blue-electric) !important;
}

.price-value {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.15rem;
  font-weight: 800;
}

.jpm-badge {
  border-radius: var(--jpm-radius-badge, 6px);
  font-size: 0.72rem;
  font-weight: 600;
  padding: 3px 7px;
  z-index: 2;
}

.btn-cart-action {
  width: 38px;
  height: 38px;
  border-radius: 8px;
  border: 1px solid #edf2f7;
  background: #f8fafc;
  color: #0A1128;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  transition: all 0.2s ease !important;
  box-shadow: none !important;
  padding: 0;
}

.btn-cart-action:hover {
  background: #f82249;
  border-color: #f82249;
  color: #ffffff;
  transform: translateY(-1px) !important;
  box-shadow: none !important;
}

.btn-cart-action:active {
  transform: translateY(0) !important;
  box-shadow: none !important;
}

@media (max-width: 575.98px) {
  .product-card .card-body {
    padding: 8px 10px !important;
  }
  .diagram-card-title {
    font-size: 0.82rem !important;
    line-height: 1.35;
    height: 2.7em;
    margin-bottom: 0.15rem;
  }
  .product-sku {
    font-size: 0.7rem !important;
    margin-bottom: 0.4rem !important;
    min-height: 16px;
  }
  .diagram-action-link {
    font-size: 0.78rem !important;
  }
}

.text-truncate-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  word-break: break-word;
}

/* ── EMPTY STATES ── */
.empty-state-card {
  background: #ffffff;
  border-radius: 12px;
  border: 1px dashed #cbd5e1;
}

.empty-icon-circle {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: rgba(248, 34, 73, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* ── SKELETON ── */
.skeleton-box {
  background: linear-gradient(90deg, #f0f0f0 25%, #e4e4e7 50%, #f0f0f0 75%);
  background-size: 200% 100%;
  animation: shimmer 1.5s infinite;
  border-radius: var(--jpm-radius-badge, 6px);
}

.skeleton-line {
  background: linear-gradient(90deg, #f0f0f0 25%, #e4e4e7 50%, #f0f0f0 75%);
  background-size: 200% 100%;
  animation: shimmer 1.5s infinite;
  border-radius: var(--jpm-radius-badge, 6px);
}

@keyframes shimmer {
  0% { background-position: -200% 0; }
  100% { background-position: 200% 0; }
}

/* ── PHÂN TRANG ── */
.custom-pagination-rounded .page-link {
  border: none;
  margin: 0 3px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #0A1128;
  font-weight: 600;
  border-radius: 8px !important;
  transition: all 0.2s ease;
  background: #f1f5f9;
}

.custom-pagination-rounded .page-item.active .page-link {
  background-color: #f82249;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
}

.custom-pagination-rounded .page-link:hover {
  background-color: #e2e8f0;
  color: #f82249;
}

.custom-pagination-rounded .page-item.disabled .page-link {
  opacity: 0.4;
  pointer-events: none;
}

/* Custom Scrollbar */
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
</style>
