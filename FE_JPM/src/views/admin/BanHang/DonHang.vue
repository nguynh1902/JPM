<template>
  <div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4">
      <span class="text-muted fw-light">Kinh Doanh &amp; Khách Hàng /</span> Yêu Cầu &amp; Đơn Khách
    </h4>

    <div class="nav-align-top mb-4">
      <!-- SNEAT ADMIN STANDARD NAV PILLS (Tinh gọn, hạn chế icon rườm rà) -->
      <ul class="nav nav-pills mb-3 gap-2 flex-wrap pt-2" style="column-gap: 0.75rem !important;" role="tablist">
        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'all' }"
            @click="switchTab('all')"
            role="tab"
            title="Toàn bộ báo giá và đơn hàng"
          >
            <span>Tất Cả</span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'pending_quotes' }"
            @click="switchTab('pending_quotes')"
            role="tab"
            title="Yêu cầu báo giá mới từ khách"
          >
            <span>Chờ Báo Giá</span>
            <span v-if="countPendingQuotes > 0" class="tab-count-badge ms-2">{{ countPendingQuotes }}</span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'quoted_quotes' }"
            @click="switchTab('quoted_quotes')"
            role="tab"
            title="Báo giá đã gửi, đang chờ khách chốt đơn hoặc đặt cọc"
          >
            <span>Đã Báo Giá</span>
            <span v-if="countQuotedQuotes > 0" class="tab-count-badge ms-2">{{ countQuotedQuotes }}</span>
            <span v-if="countReportedDeposits > 0" class="badge bg-primary text-white ms-2" style="font-size: 0.68rem;">
              {{ countReportedDeposits }} báo cọc
            </span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'processing' }"
            @click="switchTab('processing')"
            role="tab"
            title="Đơn hàng đã xác nhận cọc hoặc duyệt lên đơn, đang chuẩn bị hàng / đặt Nhật"
          >
            <span>Đang Xử Lý</span>
            <span v-if="countProcessing > 0" class="tab-count-badge ms-2">{{ countProcessing }}</span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'shipping' }"
            @click="switchTab('shipping')"
            role="tab"
            title="Đơn hàng đã bàn giao vận chuyển (ViettelPost / Chành xe), đang trên đường giao"
          >
            <span>Đang Giao</span>
            <span v-if="countShipping > 0" class="tab-count-badge ms-2">{{ countShipping }}</span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'completed' }"
            @click="switchTab('completed')"
            role="tab"
            title="Đơn hàng hoàn tất và đối soát 100%"
          >
            <span>Hoàn Thành</span>
          </button>
        </li>

        <li class="nav-item">
          <button 
            type="button"
            class="nav-link d-flex align-items-center" 
            :class="{ active: currentTab === 'cancelled' }"
            @click="switchTab('cancelled')"
            role="tab"
            title="Yêu cầu hoặc đơn hàng đã bị hủy"
          >
            <span>Đã Hủy</span>
          </button>
        </li>
      </ul>

      <!-- MAIN CONTENT AREA (Chuẩn Sneat Admin) -->
      <div>
        <div class="card">
          <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark">{{ tabTitle }}</h5>
            <button 
              v-if="canProcessOrders"
              type="button" 
              class="btn btn-primary shadow-sm d-flex align-items-center"
              @click="openCreateOrderModal"
              title="Lên đơn hàng hoặc tạo báo giá mới cho khách Zalo / tại quầy"
            >
              <i class="bx bx-plus me-1 fs-5"></i>
              <span class="fw-semibold">Lên Đơn Mới (Zalo / Quầy)</span>
            </button>
          </div>

          <!-- Bộ lọc (Filters) chuẩn Admin Sneat -->
          <div class="card-body pt-3 pb-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <div class="flex-grow-1">
                <input 
                  type="text" 
                  class="form-control" 
                  placeholder="Tìm kiếm mã giao dịch, tên khách hàng, số điện thoại..." 
                  v-model="searchQuery"
                >
              </div>
              <div style="width: 200px;" class="flex-shrink-0" v-if="currentTab === 'all'">
                <v-select
                  v-model="typeFilter"
                  :options="[
                    { value: 'all', label: 'Tất cả phân loại' },
                    { value: 'quote', label: 'Chỉ Báo Giá' },
                    { value: 'order', label: 'Chỉ Đơn Hàng' }
                  ]"
                  placeholder="Phân loại"
                  :can-clear="false"
                />
              </div>
              <button class="btn btn-secondary text-nowrap flex-shrink-0" @click="searchQuery = ''; typeFilter = 'all'">
                Đặt lại
              </button>
              <template v-if="currentTab === 'processing'">
                <button
                  v-if="selectedOrderIds.length > 0"
                  type="button"
                  class="btn btn-outline-secondary text-nowrap flex-shrink-0"
                  @click="selectedOrderIds = []"
                >
                  Bỏ chọn ({{ selectedOrderIds.length }})
                </button>
                <button 
                  type="button" 
                  class="btn btn-primary text-nowrap shadow-sm flex-shrink-0" 
                  :disabled="isExportingPO"
                  @click="exportJapanPO" 
                  title="Xuất file Excel (.xlsx) gom đơn đặt hàng nhà cung cấp Nhật"
                >
                  <span v-if="isExportingPO" class="spinner-border spinner-border-sm me-1" role="status"></span>
                  <i v-else class="bx bx-download me-1"></i>
                  <span>{{ selectedOrderIds.length > 0 ? `Xuất Excel PO (${selectedOrderIds.length} đơn)` : 'Xuất Excel Đặt Hàng Nhật (PO)' }}</span>
                </button>
              </template>
            </div>
          </div>

          <!-- Bảng dữ liệu (Table) chuẩn Admin Sneat -->
          <div class="table-responsive text-nowrap custom-scroll" style="height: calc(100vh - 270px); min-height: 400px; overflow-y: auto;">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th v-if="currentTab === 'processing'" class="text-center" style="width: 40px;">
                    <input
                      type="checkbox"
                      class="form-check-input"
                      :checked="isAllProcessingSelected"
                      :disabled="selectableProcessingOrderIds.length === 0"
                      @change="toggleSelectAllProcessing"
                      title="Chọn tất cả đơn hàng đang hiển thị"
                    />
                  </th>
                  <th class="text-center text-uppercase" style="width: 5%">STT</th>
                  <th class="text-uppercase" style="width: 16%">Mã Giao Dịch</th>
                  <th class="text-uppercase" style="width: 21%">Khách Hàng</th>
                  <th class="text-uppercase" style="width: 13%">Thời Gian</th>
                  <th class="text-end text-uppercase" style="width: 13%">Tổng Tiền</th>
                  <th class="text-end text-uppercase" style="width: 13%">Đã Thu / Cọc</th>
                  <th class="text-center text-uppercase" style="width: 11%">Trạng Thái</th>
                  <th class="text-center text-uppercase" style="width: 8%; min-width: 100px;">Hành Động</th>
                </tr>
              </thead>
              <tbody class="table-border-bottom-0">
                <tr v-for="(item, index) in filteredTabList" :key="item._type + item.id">
                  <td v-if="currentTab === 'processing'" class="text-center">
                    <input
                      v-if="item._type === 'order'"
                      type="checkbox"
                      class="form-check-input"
                      :value="item.id"
                      v-model="selectedOrderIds"
                      title="Chọn đơn hàng này để xuất Excel PO"
                    />
                  </td>
                  <td class="text-center"><strong>{{ index + 1 }}</strong></td>
                  <td>
                    <div class="d-flex align-items-center gap-1">
                      <span class="fw-bold text-primary">{{ item.code }}</span>
                      <button type="button" class="btn btn-sm btn-icon p-0 text-muted" @click="copyText(item.code, 'Đã copy mã!')" title="Sao chép mã">
                        <i class="bx bx-copy" style="font-size: 0.85rem;"></i>
                      </button>
                    </div>
                  </td>
                  <td>
                    <span class="fw-bold text-dark d-block mb-1">{{ item.customer_name }}</span>
                    <div class="text-muted" style="font-size: 0.8rem;">
                      {{ item.customer_phone }}
                    </div>
                    <div v-if="item.address" class="text-muted text-truncate mt-1" style="font-size: 0.75rem; max-width: 220px;" :title="item.address">
                      {{ item.address }}
                    </div>
                  </td>
                  <td>
                    <span class="d-block text-dark fw-medium mb-1" style="font-size: 0.85rem;">
                      {{ item.date }}
                    </span>
                    <span class="text-muted" style="font-size: 0.75rem;">
                      {{ item.time }}
                    </span>
                  </td>
                  <td class="text-end">
                    <span class="fw-bold text-danger">{{ formatCurrency(item.total_amount) }}</span>
                    <div v-if="item.freight_collect" class="text-muted" style="font-size: 0.72rem;">(Chưa gồm cước)</div>
                  </td>
                  <td class="text-end">
                    <!-- Phân loại Đơn Hàng -->
                    <template v-if="item._type === 'order'">
                      <span v-if="item.paid_amount > 0" class="fw-bold text-primary">{{ formatCurrency(item.paid_amount) }}</span>
                      <span v-else-if="item.deposit_required > 0" class="fw-bold text-dark">{{ formatCurrency(item.deposit_required) }}</span>
                      <span v-else class="text-muted fw-bold d-block text-center">-</span>
                    </template>

                    <!-- Phân loại Báo Giá -->
                    <template v-else>
                      <span v-if="item.status === 0" class="text-muted fw-bold d-block text-center">-</span>
                      <span v-else-if="item.da_thu > 0" class="fw-bold text-primary">{{ formatCurrency(item.da_thu) }}</span>
                      <span v-else-if="item.deposit_required > 0" class="fw-bold text-dark">{{ formatCurrency(item.deposit_required) }}</span>
                      <span v-else class="text-muted fw-bold d-block text-center">-</span>
                    </template>
                  </td>
                  <td class="text-center">
                    <!-- Trạng thái Báo Giá -->
                    <template v-if="item._type === 'quote'">
                      <span v-if="item.status === 0" class="badge badge-custom bg-pastel-warning">CHỜ BÁO GIÁ</span>
                      <template v-else-if="item.status === 1">
                        <span v-if="item.da_bao_chuyen_khoan && Number(item.da_thu || 0) === 0" class="badge badge-custom" style="background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd;">KHÁCH BÁO ĐÃ CỌC</span>
                        <span v-else-if="item.khach_da_chot && item.deposit_required > 0 && Number(item.da_thu || 0) === 0" class="badge badge-custom bg-pastel-warning">ĐÃ CHỐT · CHỜ CỌC</span>
                        <span v-else-if="item.khach_da_chot" class="badge badge-custom bg-pastel-info">KHÁCH ĐÃ CHỐT</span>
                        <span v-else class="badge badge-custom bg-pastel-info">ĐÃ BÁO GIÁ</span>
                      </template>
                      <span v-else-if="item.status === 2" class="badge badge-custom bg-pastel-warning">ĐANG XỬ LÝ</span>
                      <span v-else-if="item.status === 3" class="badge badge-custom bg-pastel-danger">ĐÃ HỦY</span>
                      <span v-else-if="item.status === 4" class="badge badge-custom bg-pastel-success">HOÀN THÀNH</span>
                      <span v-else class="badge badge-custom bg-pastel-secondary">KHÁC</span>
                    </template>
                    <!-- Trạng thái Đơn Hàng -->
                    <template v-else>
                      <template v-if="item.status === 0">
                        <span v-if="item.da_bao_chuyen_khoan && Number(item.paid_amount || 0) === 0" class="badge badge-custom" style="background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd;">KHÁCH BÁO ĐÃ CỌC</span>
                        <span v-else-if="item.deposit_required > 0 && Number(item.paid_amount || 0) === 0" class="badge badge-custom bg-pastel-warning">CHỜ CỌC</span>
                        <span v-else class="badge badge-custom bg-pastel-info">CHỜ DUYỆT</span>
                      </template>
                      <span v-else-if="item.status === 1" class="badge badge-custom bg-pastel-warning">ĐANG XỬ LÝ</span>
                      <span v-else-if="item.status === 2" class="badge badge-custom bg-pastel-info">ĐANG GIAO HÀNG</span>
                      <span v-else-if="item.status === 3" class="badge badge-custom bg-pastel-success">HOÀN THÀNH</span>
                      <span v-else-if="item.status === 4" class="badge badge-custom bg-pastel-danger">ĐÃ HỦY</span>
                      <span v-else class="badge badge-custom bg-pastel-secondary">KHÁC</span>
                    </template>
                  </td>
                  <td class="text-center">
                    <div class="d-flex justify-content-center gap-2">
                      <!-- Nút Xử lý / Xem chi tiết -->
                      <button 
                        type="button" 
                        class="action-btn text-primary" 
                        @click="handleAction(item)" 
                        data-bs-toggle="modal" 
                        :data-bs-target="item._type === 'quote' ? '#quoteModal' : '#orderModal'" 
                        :title="canProcessOrders ? (item._type === 'quote' && item.status === 0 ? 'Báo giá' : 'Xử lý') : 'Xem chi tiết'"
                      >
                        <i :class="canProcessOrders ? 'bx bx-edit-alt' : 'bx bx-show'"></i>
                      </button>

                      <!-- Nút Copy Link Báo Giá / Đơn Hàng (Chỉ hiển thị ở tab ĐÃ BÁO GIÁ để gửi khách) -->
                      <button 
                        v-if="(item._type === 'quote' && item.status === 1 && item.token) || (item._type === 'order' && item.status === 0)" 
                        type="button" 
                        class="action-btn text-info" 
                        @click="copyQuoteLink(item)" 
                        :title="item._type === 'quote' ? 'Sao chép link báo giá gửi khách' : 'Sao chép link tra cứu đơn gửi khách'"
                      >
                        <i class="bx bx-link"></i>
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="filteredTabList.length === 0">
                  <td :colspan="currentTab === 'processing' ? 9 : 8" class="text-center py-5 text-muted">
                    <i class="bx bx-folder-open text-secondary fs-1 d-block mb-2"></i>
                    Không có dữ liệu
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="card-footer py-3 border-top">
            <span class="text-muted fw-medium">Tổng cộng: {{ (filteredTabList && filteredTabList.length) ? filteredTabList.length : 0 }} mục</span>
          </div>
        </div>
      </div>
    </div>
    <!-- Modal Chi Tiết & Báo Giá (Từ YeuCauBaoGia) -->
    <div class="modal fade tx-modal" id="quoteModal" tabindex="-1" aria-hidden="true" ref="quoteModal">
      <div class="modal-dialog modal-xl mt-3 mt-lg-4" style="max-width: 1400px; width: 95%;" role="document">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
          <div class="modal-header bg-white border-bottom px-4 py-3">
            <div class="d-flex align-items-center flex-wrap gap-2">
              <h4 class="modal-title fw-bold text-dark mb-0 fs-4">
                Báo Giá Yêu Cầu - <span class="text-primary font-monospace">{{ selectedQuote?.code }}</span>
              </h4>
              <template v-if="selectedQuote">
                <span v-if="selectedQuote.status === 0" class="badge badge-custom bg-pastel-warning">CHỜ BÁO GIÁ</span>
                <template v-else-if="selectedQuote.status === 1">
                  <span v-if="selectedQuote.da_bao_chuyen_khoan && Number(selectedQuote.da_thu || 0) === 0" class="badge badge-custom" style="background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd;">KHÁCH BÁO ĐÃ CỌC</span>
                  <span v-else-if="selectedQuote.khach_da_chot && selectedQuote.deposit_required > 0 && Number(selectedQuote.da_thu || 0) === 0" class="badge badge-custom bg-pastel-warning">ĐÃ CHỐT · CHỜ CỌC</span>
                  <span v-else-if="selectedQuote.khach_da_chot" class="badge badge-custom bg-pastel-info">KHÁCH ĐÃ CHỐT</span>
                  <span v-else class="badge badge-custom bg-pastel-info">ĐÃ BÁO GIÁ</span>
                </template>
                <span v-else-if="selectedQuote.status === 2" class="badge badge-custom bg-pastel-warning">ĐANG XỬ LÝ</span>
                <span v-else-if="selectedQuote.status === 3" class="badge badge-custom bg-pastel-danger">ĐÃ HỦY</span>
                <span v-else-if="selectedQuote.status === 4" class="badge badge-custom bg-pastel-success">HOÀN THÀNH</span>
              </template>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" ref="quoteModalCloseBtn"></button>
          </div>
          <form @submit.prevent="saveQuote">
            <div class="modal-body tx-modal-body" v-if="selectedQuote">
              <div
                v-if="selectedQuote.status === 1 && selectedQuote.da_bao_chuyen_khoan && Number(selectedQuote.da_thu || 0) <= 0"
                class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3"
              >
                <div class="d-flex align-items-center gap-2 small">
                  <i class="bx bx-transfer-alt fs-5"></i>
                  <span>
                    <strong>Khách hàng đã báo chuyển khoản cọc</strong>
                    <template v-if="selectedQuote.thoi_gian_bao_coc"> lúc {{ formatReportDateTime(selectedQuote.thoi_gian_bao_coc) }}</template>
                    <template v-if="selectedQuote.receipt_image"> (đã đính kèm ảnh biên lai ở cột Biên Lai Cọc)</template>.
                    Vui lòng kiểm tra tài khoản ngân hàng rồi bấm <strong>Đã Cọc &amp; Lên Đơn</strong>.
                  </span>
                </div>
                <button
                  v-if="canProcessOrders"
                  type="button"
                  class="btn btn-sm btn-reject-deposit fw-semibold"
                  @click="rejectDepositReport(selectedQuote, 'quote')"
                >
                  Chưa nhận được tiền
                </button>
              </div>
              <div
                v-else-if="selectedQuote.status === 1 && selectedQuote.khach_da_chot && Number(selectedQuote.da_thu || 0) <= 0"
                class="alert alert-info d-flex align-items-center gap-2 mb-3 py-2 px-3 small"
              >
                <i class="bx bx-check-circle fs-5"></i>
                <span>
                  <strong>Khách đã đồng ý chốt đơn</strong>
                  <template v-if="selectedQuote.thoi_gian_khach_chot"> lúc {{ formatReportDateTime(selectedQuote.thoi_gian_khach_chot) }}</template>
                  — đang chờ khách quét QR chuyển khoản đặt cọc.
                </span>
              </div>
              <div class="row g-3 align-items-stretch">
                <!-- Cột 1 (Trái): Card Thông tin Khách Hàng & Ghi chú -->
                <div class="col-lg-3 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-user text-primary me-1 align-middle"></i> Thông Tin Khách Hàng</span>
                    </div>
                    <div class="tx-card-body">
                      <div class="pb-3 mb-3 border-bottom">
                        <div class="fw-bold mb-1" style="font-size: 0.98rem; color: #0f172a;">{{ selectedQuote.customer_name }}</div>
                        <div class="small mb-1" style="color: #334155;">
                          <i class="bx bx-phone me-1 text-primary"></i>
                          <span class="font-monospace fw-semibold">{{ selectedQuote.customer_phone || 'Chưa có SĐT' }}</span>
                        </div>
                        <div class="small text-break" style="color: #475569;" v-if="selectedQuote.customer_email">
                          <i class="bx bx-envelope me-1 text-primary"></i>{{ selectedQuote.customer_email }}
                        </div>
                        <div class="mt-3">
                          <label class="form-label text-dark small mb-1 fw-bold">Địa Chỉ Giao Hàng <span class="text-danger">*</span></label>
                          <textarea 
                            v-if="!isQuoteReadOnly"
                            class="form-control form-control-sm" 
                            rows="2"
                            style="resize: none;"
                            v-model="selectedQuote.address" 
                            placeholder="Số nhà, đường, bến tàu, chành xe..."
                          ></textarea>
                          <div v-else class="tx-readonly-note py-2 px-2 small">
                            {{ selectedQuote.address || 'Chưa cung cấp địa chỉ' }}
                          </div>
                        </div>
                      </div>

                      <!-- Thông Tin Vận Chuyển -->
                      <div class="mb-3 p-2 bg-light border rounded" v-if="selectedQuote.status === 2">
                        <div class="fw-bold mb-2 text-uppercase" style="font-size: 0.72rem; color: #334155;">
                          <i class="bx bx-package me-1 text-primary"></i>Thông Tin Vận Chuyển
                        </div>
                        <div class="mb-2">
                          <label class="form-label text-dark small mb-1 fw-semibold">Đơn vị vận chuyển <span class="text-danger">*</span></label>
                          <input 
                            type="text" 
                            class="form-control form-control-sm" 
                            v-model="selectedQuote.ten_don_vi_van_chuyen" 
                            placeholder="ViettelPost, GHTK, Chành xe..."
                          />
                        </div>
                        <div class="mb-1">
                          <label class="form-label text-dark small mb-1 fw-semibold">Mã vận đơn <span class="text-danger">*</span></label>
                          <input 
                            type="text" 
                            class="form-control form-control-sm font-monospace fw-bold" 
                            v-model="selectedQuote.ma_van_don" 
                            placeholder="Nhập mã vận đơn..."
                          />
                        </div>
                      </div>

                      <div class="mb-3 p-2 bg-light border rounded" v-else-if="selectedQuote.status >= 3 && (selectedQuote.ten_don_vi_van_chuyen || selectedQuote.ma_van_don)">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <span class="fw-bold text-uppercase" style="font-size: 0.72rem; color: #334155;">Vận Chuyển</span>
                          <span class="badge bg-label-info" style="font-size: 0.65rem;">
                            {{ selectedQuote.status === 4 ? 'Đã Giao Xong' : 'Đang Vận Chuyển' }}
                          </span>
                        </div>
                        <div class="small text-dark mb-1">
                          <span class="text-muted">Đơn vị:</span> 
                          <span class="fw-bold ms-1">{{ selectedQuote.ten_don_vi_van_chuyen || 'Chành xe / Giao trực tiếp' }}</span>
                        </div>
                        <div class="small text-dark d-flex align-items-center justify-content-between">
                          <div>
                            <span class="text-muted">Mã vận đơn:</span> 
                            <span class="fw-bold text-primary font-monospace ms-1">{{ selectedQuote.ma_van_don || 'Chưa có mã' }}</span>
                          </div>
                          <button 
                            v-if="selectedQuote.ma_van_don" 
                            type="button" 
                            class="btn btn-sm btn-icon btn-link p-0 text-primary" 
                            @click="copyText(selectedQuote.ma_van_don, 'Đã sao chép mã vận đơn!')"
                            title="Sao chép mã vận đơn"
                          >
                            <i class="bx bx-copy"></i>
                          </button>
                        </div>
                      </div>

                      <div class="mb-3 flex-grow-1 d-flex flex-column">
                        <label class="form-label text-dark small mb-1 fw-bold">Ghi Chú Của Khách Hàng <span class="text-muted fw-normal">(Chỉ đọc)</span></label>
                        <div class="tx-readonly-note flex-grow-1 custom-scroll overflow-auto" style="min-height: 110px; max-height: 220px;">
                          {{ selectedQuote.customer_notes || 'Không có ghi chú từ khách hàng.' }}
                        </div>
                      </div>

                      <div class="mt-auto">
                        <label class="form-label text-dark small mb-1 fw-bold">Ghi Chú Zalo (Nội Bộ)</label>
                        <textarea v-if="!isQuoteReadOnly" class="form-control form-control-sm" rows="2" style="resize: none;" v-model="selectedQuote.zalo_notes" placeholder="Ghi chú kết quả thương lượng Zalo..."></textarea>
                        <div v-else class="tx-readonly-note py-2 px-2 small">{{ selectedQuote.zalo_notes || 'N/A' }}</div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Cột 2 (Giữa): Card Danh sách Phụ Tùng -->
                <div class="col-lg-6 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-list-ul text-primary me-1 align-middle"></i> Chi Tiết Sản Phẩm Cần Báo Giá</span>
                      <span class="badge bg-label-primary">{{ selectedQuote.items?.length || 0 }} sản phẩm</span>
                    </div>
                    <div class="tx-card-body p-0">
                      <div class="table-responsive custom-scroll flex-grow-1" style="max-height: 520px; overflow-y: auto;">
                        <table class="table table-hover mb-0 tx-items-table">
                          <thead class="sticky-top">
                            <tr>
                              <th class="text-center" style="width: 7%">STT</th>
                              <th style="width: 39%">Tên Phụ Tùng &amp; Mã OEM</th>
                              <th class="text-center" style="width: 10%">SL</th>
                              <th class="text-end" style="width: 24%">Đơn Giá (VNĐ)</th>
                              <th class="text-end" style="width: 20%">Thành Tiền</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr v-if="!selectedQuote.items || selectedQuote.items.length === 0">
                              <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bx bx-folder-open text-secondary fs-2 d-block mb-1"></i>
                                Không có dữ liệu
                              </td>
                            </tr>
                            <tr v-for="(detail, idx) in selectedQuote.items" :key="idx">
                              <td class="text-center align-middle fw-semibold text-muted">{{ idx + 1 }}</td>
                              <td class="align-middle">
                                <div class="fw-semibold mb-1" style="font-size: 0.88rem; color: #0f172a; line-height: 1.38;">{{ detail.part_name }}</div>
                                <div style="font-size: 0.79rem; line-height: 1.35;">
                                  <span style="color: #94a3b8;">Mã:</span> <span class="font-monospace fw-bold" style="color: #0284c7;">{{ detail.part_code || 'N/A' }}</span>
                                </div>
                                <div v-if="detail.model_may" style="font-size: 0.73rem; line-height: 1.35; margin-top: 2px;">
                                  <span style="color: #94a3b8;">Model:</span> <span style="color: #64748b; font-weight: 500;">{{ detail.model_may }}</span>
                                </div>
                              </td>
                              <td class="text-center align-middle">
                                <span class="fw-bold text-dark">{{ detail.qty }}</span>
                              </td>
                              <td class="align-middle" style="min-width: 150px;">
                                <input 
                                  v-if="!isQuoteReadOnly" 
                                  type="number" 
                                  class="form-control form-control-sm text-end fw-bold" 
                                  :value="detail.price ? detail.price : ''" 
                                  @input="detail.price = $event.target.value === '' ? 0 : Number($event.target.value)" 
                                  min="0"
                                  placeholder="0" 
                                />
                                <span v-else class="fw-bold text-dark d-block text-end">{{ formatCurrency(detail.price || 0) }}</span>
                              </td>
                              <td class="text-end fw-bold text-danger align-middle">
                                {{ formatCurrency(detail.qty * (detail.price || 0)) }}
                                <div v-if="detail.qty > 1" class="text-muted fw-semibold" style="font-size: 0.74rem;">
                                  x{{ detail.qty }} cái
                                </div>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Cột 3 (Phải): Card Tổng Hợp Chi Phí & Thanh Toán -->
                <div class="col-lg-3 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-receipt text-primary me-1 align-middle"></i> Tổng Hợp Chi Phí</span>
                    </div>
                    <div class="tx-card-body justify-content-between">
                      <div>
                        <!-- Tạm Tính -->
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                          <span class="text-dark fw-semibold" style="font-size: 0.88rem;">Tạm Tính</span>
                          <span class="fw-bold text-dark fs-6">{{ formatCurrency(calculateTotal(selectedQuote.items)) }}</span>
                        </div>

                        <!-- Phí Vận Chuyển -->
                        <div class="mb-3 pb-3 border-bottom">
                          <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                            <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Phí Vận Chuyển</label>
                            <div style="width: 145px;" v-if="!isQuoteReadOnly">
                              <input 
                                type="number" 
                                class="form-control form-control-sm text-end text-danger fw-bold" 
                                :value="selectedQuote.shipping_fee ? selectedQuote.shipping_fee : ''" 
                                @input="selectedQuote.shipping_fee = $event.target.value === '' ? 0 : Number($event.target.value)" 
                                min="0"
                                :disabled="selectedQuote.freight_collect" 
                                placeholder="0"
                              >
                            </div>
                            <span v-else class="fw-bold text-danger fs-6">
                              {{ selectedQuote.freight_collect ? 'Khách trả cước' : formatCurrency(selectedQuote.shipping_fee || 0) }}
                            </span>
                          </div>
                          <div class="d-flex justify-content-between align-items-center" v-if="!isQuoteReadOnly">
                            <div class="form-check form-switch mb-0">
                              <input class="form-check-input" type="checkbox" id="freightCollectQuote" v-model="selectedQuote.freight_collect" @change="selectedQuote.freight_collect ? selectedQuote.shipping_fee = 0 : null">
                              <label class="form-check-label text-dark fw-medium" for="freightCollectQuote" style="font-size: 0.8rem;">Khách trả cước</label>
                            </div>
                            <span v-if="!selectedQuote.freight_collect && selectedQuote.shipping_fee > 0" class="text-danger fw-semibold" style="font-size: 0.76rem;">
                              {{ formatCurrency(selectedQuote.shipping_fee) }}
                            </span>
                          </div>
                        </div>

                        <!-- Yêu Cầu Cọc -->
                        <div class="mb-3 pb-3 border-bottom">
                          <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                            <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Yêu Cầu Cọc</label>
                            <div style="width: 145px;" v-if="!isQuoteReadOnly">
                              <input 
                                type="number" 
                                class="form-control form-control-sm text-end text-danger fw-bold" 
                                :class="{ 'is-invalid': isQuoteDepositExceeded }"
                                :value="selectedQuote.deposit_required ? selectedQuote.deposit_required : ''" 
                                @input="handleDepositInput(selectedQuote, 'deposit_required', $event, quoteGrandTotal)" 
                                min="0"
                                :max="quoteGrandTotal"
                                placeholder="0" 
                              >
                            </div>
                            <span v-else class="fw-bold text-danger fs-6">{{ formatCurrency(selectedQuote.deposit_required || 0) }}</span>
                          </div>
                          <div v-if="!isQuoteReadOnly && isQuoteDepositExceeded" class="text-end text-danger fw-semibold" style="font-size: 0.74rem;">
                            Không được vượt quá tổng đơn ({{ formatCurrency(quoteGrandTotal) }})
                          </div>
                          <div v-else-if="!isQuoteReadOnly && selectedQuote.deposit_required > 0" class="text-end">
                            <span class="text-danger fw-semibold" style="font-size: 0.76rem;">
                              {{ formatCurrency(selectedQuote.deposit_required) }}
                            </span>
                          </div>
                        </div>

                        <!-- Đã Thu (Cọc): chỉ hiển thị khi báo giá đã xác nhận cọc hoặc có số tiền đã thu -->
                        <div class="mb-3 pb-3 border-bottom" v-if="selectedQuote && (selectedQuote.status === 2 || selectedQuote.status === 4 || Number(selectedQuote.da_thu || 0) > 0)">
                          <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                            <label class="text-dark fw-semibold mb-0" style="font-size: 0.85rem;">Đã Thu (Cọc)</label>
                            <span class="fw-bold text-danger fs-6">{{ formatCurrency(selectedQuote.da_thu || 0) }}</span>
                          </div>
                        </div>

                        <!-- KHU VỰC BIÊN LAI CHUYỂN TIỀN (2 CỘT: CỌC & THU COD) -->
                        <div class="mt-2 mb-3" v-if="selectedQuote && selectedQuote.status >= 1">
                          <input type="file" ref="quoteReceiptSlot1" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="onFileSelected($event, 'quote', 1)">
                          <input type="file" ref="quoteReceiptSlot2" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="onFileSelected($event, 'quote', 2)">

                          <div class="row g-2">
                            <div class="col-6">
                              <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                                Biên Lai Cọc
                              </div>
                              <div 
                                class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                                :style="{
                                  height: '100px',
                                  cursor: selectedQuote.receipt_image || !isQuoteReceiptReadOnly ? 'pointer' : 'default',
                                  borderStyle: !selectedQuote.receipt_image ? 'dashed' : 'solid',
                                  borderColor: !selectedQuote.receipt_image ? '#cbd5e1' : ''
                                }"
                                @paste="onPasteReceipt($event, 'quote', 1)"
                                @click="!selectedQuote.receipt_image && !isQuoteReceiptReadOnly ? triggerAddReceiptSlot('quote', 1) : null"
                                tabindex="0"
                                :title="selectedQuote.receipt_image ? 'Nhấp để xem phóng to' : (isQuoteReceiptReadOnly ? 'Không có ảnh biên lai' : 'Nhấp để tải ảnh hoặc Ctrl+V để dán')"
                              >
                                <div v-if="uploadingKey === 'quote_1'" class="text-center">
                                  <span class="spinner-border spinner-border-sm text-primary"></span>
                                  <div class="text-muted small mt-1" style="font-size: 0.65rem;">Đang tải...</div>
                                </div>
                                <template v-else-if="selectedQuote.receipt_image">
                                  <img 
                                    :src="getImageUrl(selectedQuote.receipt_image)" 
                                    alt="Biên lai cọc" 
                                    class="rounded" 
                                    style="max-height: 90px; max-width: 100%; object-fit: contain;" 
                                    @click.stop="openReceiptViewer(selectedQuote.receipt_image)" 
                                    title="Nhấp để xem phóng to"
                                  />
                                  <button 
                                    v-if="!isQuoteReceiptReadOnly" 
                                    type="button" 
                                    class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                    @click.stop="removeReceipt('quote', 1)" 
                                    style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                    title="Xóa ảnh"
                                  >
                                    <i class="bx bx-trash" style="font-size: 13px;"></i>
                                  </button>
                                </template>
                                <div v-else class="text-center text-muted">
                                  <i v-if="!isQuoteReceiptReadOnly" class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                                  <span style="font-size: 0.68rem;">{{ isQuoteReceiptReadOnly ? 'Không có ảnh' : 'Biên lai cọc' }}</span>
                                </div>
                              </div>
                            </div>

                            <div class="col-6">
                              <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                                Biên Lai Thu COD
                              </div>
                              <div 
                                class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                                :style="{
                                  height: '100px',
                                  cursor: selectedQuote.receipt_image_2 || !isQuoteReceiptReadOnly ? 'pointer' : 'default',
                                  borderStyle: !selectedQuote.receipt_image_2 ? 'dashed' : 'solid',
                                  borderColor: !selectedQuote.receipt_image_2 ? '#cbd5e1' : ''
                                }"
                                @paste="onPasteReceipt($event, 'quote', 2)"
                                @click="!selectedQuote.receipt_image_2 && !isQuoteReceiptReadOnly ? triggerAddReceiptSlot('quote', 2) : null"
                                tabindex="0"
                                :title="selectedQuote.receipt_image_2 ? 'Nhấp để xem phóng to' : (isQuoteReceiptReadOnly ? 'Không có ảnh biên lai' : 'Nhấp để tải ảnh hoặc Ctrl+V để dán')"
                              >
                                <div v-if="uploadingKey === 'quote_2'" class="text-center">
                                  <span class="spinner-border spinner-border-sm text-primary"></span>
                                  <div class="text-muted small mt-1" style="font-size: 0.65rem;">Đang tải...</div>
                                </div>
                                <template v-else-if="selectedQuote.receipt_image_2">
                                  <img 
                                    :src="getImageUrl(selectedQuote.receipt_image_2)" 
                                    alt="Biên lai thu COD" 
                                    class="rounded" 
                                    style="max-height: 90px; max-width: 100%; object-fit: contain;" 
                                    @click.stop="openReceiptViewer(selectedQuote.receipt_image_2)" 
                                    title="Nhấp để xem phóng to"
                                  />
                                  <button 
                                    v-if="!isQuoteReceiptReadOnly" 
                                    type="button" 
                                    class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                    @click.stop="removeReceipt('quote', 2)" 
                                    style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                    title="Xóa ảnh"
                                  >
                                    <i class="bx bx-trash" style="font-size: 13px;"></i>
                                  </button>
                                </template>
                                <div v-else class="text-center text-muted">
                                  <i v-if="!isQuoteReceiptReadOnly" class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                                  <span style="font-size: 0.68rem;">{{ isQuoteReceiptReadOnly ? 'Không có ảnh' : 'Biên lai thu COD' }}</span>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Cụm Tổng Cộng & Thu COD ở đáy -->
                      <div class="tx-summary-box mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                          <span class="fw-bold text-dark" style="font-size: 0.9rem;">Tổng Cộng</span>
                          <span class="fw-bold text-danger fs-5">{{ formatCurrency(calculateTotal(selectedQuote.items) + (selectedQuote.freight_collect ? 0 : (selectedQuote.shipping_fee || 0))) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2" style="border-top: 1px dashed #fca5a5;">
                          <span class="text-dark fw-bold" style="font-size: 0.9rem;">Thu COD</span>
                          <span class="fw-bold fs-5" style="color: #0f172a;">
                            {{ formatCurrency(Math.max(0, (calculateTotal(selectedQuote.items) + (selectedQuote.freight_collect ? 0 : (selectedQuote.shipping_fee || 0))) - Math.max(selectedQuote.da_thu || 0, selectedQuote.deposit_required || 0))) }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer tx-modal-footer bg-white border-top px-4 py-3 d-flex align-items-center flex-wrap gap-2">
              <button 
                type="button" 
                class="btn btn-outline-danger me-auto" 
                v-if="canProcessOrders && selectedQuote && selectedQuote.status < 2" 
                :disabled="isMutating"
                @click.prevent="cancelQuoteFromModal(selectedQuote)"
                title="Hủy yêu cầu báo giá này"
              >
                <i class="bx bx-x-circle"></i>
                <span>Hủy Đơn</span>
              </button>

              <div class="d-flex align-items-center flex-wrap gap-2 ms-auto">
                <!-- Nhóm tiện ích chứng từ & chia sẻ -->
                <template v-if="selectedQuote && selectedQuote.status >= 1 && selectedQuote.token">
                  <button 
                    type="button" 
                    class="btn tx-btn-utility" 
                    @click.prevent="openOrderQuote({ quote_token: selectedQuote.token })"
                    title="Mở trang xem phiếu báo giá"
                  >
                    <i class="bx bx-file"></i>
                    <span>Xem Báo Giá</span>
                  </button>

                  <button 
                    type="button" 
                    class="btn tx-btn-utility" 
                    v-if="selectedQuote.status === 1 || selectedQuote.status === 2"
                    @click.prevent="copyQuoteLink(selectedQuote)"
                    title="Sao chép link báo giá gửi khách"
                  >
                    <i class="bx bx-link"></i>
                    <span>Copy link</span>
                  </button>

                  <button 
                    type="button" 
                    class="btn tx-btn-utility" 
                    v-if="selectedQuote.status === 1"
                    @click.prevent="openVietQrModal(selectedQuote)"
                    title="Xem mã VietQR chuyển tiền cọc"
                  >
                    <i class="bx bx-qr-scan"></i>
                    <span>Mã VietQR</span>
                  </button>

                  <span class="tx-footer-divider d-none d-sm-inline-block" aria-hidden="true"></span>
                </template>

                <!-- Nhóm điều hướng & xử lý nghiệp vụ chính -->
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>

                <template v-if="canProcessOrders && selectedQuote && selectedQuote.status === 0 && !isQuoteReadOnly">
                  <button 
                    type="button" 
                    class="btn btn-outline-primary" 
                    :disabled="isMutating"
                    @click.prevent="saveDraftQuote"
                  >
                    Lưu Tạm
                  </button>
                  <button 
                    type="button" 
                    class="btn btn-primary shadow-sm" 
                    :disabled="isMutating"
                    @click.prevent="sendQuoteToCustomer"
                  >
                    <i class="bx bx-send"></i>
                    <span>Báo Giá</span>
                  </button>
                </template>

                <template v-else-if="canProcessOrders && selectedQuote && selectedQuote.status === 1">
                  <button 
                    type="button" 
                    class="btn btn-primary shadow-sm" 
                    :disabled="isMutating"
                    @click.prevent="confirmDepositFromModal(selectedQuote)"
                    title="Xác nhận khách đã cọc & chuyển sang tab Đang Xử Lý"
                  >
                    <i class="bx bx-check-circle"></i>
                    <span>{{ Number(selectedQuote.deposit_required || 0) > 0 ? 'Đã Cọc & Lên Đơn' : 'Xác Nhận Lên Đơn' }}</span>
                  </button>
                </template>

                <button 
                  type="button" 
                  class="btn btn-primary shadow-sm" 
                  v-if="canProcessOrders && selectedQuote && selectedQuote.status === 2"
                  :disabled="isMutating"
                  @click.prevent="startShippingBtn(selectedQuote)"
                  title="Đã gom xong hàng -> Bắt đầu giao hàng"
                >
                  <i class="bx bx-package"></i>
                  <span>Xuất Kho &amp; Giao Hàng</span>
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Chi Tiết Đơn Hàng -->
    <div class="modal fade tx-modal" id="orderModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-xl mt-3 mt-lg-4" style="max-width: 1400px; width: 95%;" role="document">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
          <div class="modal-header bg-white border-bottom px-4 py-3">
            <div class="d-flex align-items-center flex-wrap gap-2">
              <h4 class="modal-title fw-bold text-dark mb-0 fs-4">
                Chi Tiết Đơn Hàng - <span class="text-primary font-monospace">{{ selectedOrder?.code }}</span>
              </h4>
              <template v-if="selectedOrder">
                <template v-if="selectedOrder.status === 0">
                  <span v-if="selectedOrder.da_bao_chuyen_khoan && Number(selectedOrder.paid_amount || 0) === 0" class="badge badge-custom" style="background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd;">KHÁCH BÁO ĐÃ CỌC</span>
                  <span v-else-if="selectedOrder.deposit_required > 0 && Number(selectedOrder.paid_amount || 0) === 0" class="badge badge-custom bg-pastel-warning">CHỜ CỌC</span>
                  <span v-else class="badge badge-custom bg-pastel-info">CHỜ DUYỆT</span>
                </template>
                <span v-else-if="selectedOrder.status === 1" class="badge badge-custom bg-pastel-warning">ĐANG XỬ LÝ</span>
                <span v-else-if="selectedOrder.status === 2" class="badge badge-custom bg-pastel-info">ĐANG GIAO HÀNG</span>
                <span v-else-if="selectedOrder.status === 3" class="badge badge-custom bg-pastel-success">HOÀN THÀNH</span>
                <span v-else-if="selectedOrder.status === 4" class="badge badge-custom bg-pastel-danger">ĐÃ HỦY</span>
              </template>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" ref="orderModalCloseBtn"></button>
          </div>
          <div class="modal-body tx-modal-body" v-if="selectedOrder">
            <div
              v-if="selectedOrder.status === 0 && selectedOrder.da_bao_chuyen_khoan && Number(selectedOrder.paid_amount || 0) <= 0"
              class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3"
            >
              <div class="d-flex align-items-center gap-2 small">
                <i class="bx bx-transfer-alt fs-5"></i>
                <span>
                  <strong>Khách hàng đã báo chuyển khoản cọc</strong>
                  <template v-if="selectedOrder.thoi_gian_bao_coc"> lúc {{ formatReportDateTime(selectedOrder.thoi_gian_bao_coc) }}</template>
                  <template v-if="selectedOrder.receipt_image"> (đã đính kèm ảnh biên lai ở cột Biên Lai Cọc)</template>.
                  Vui lòng kiểm tra tài khoản ngân hàng rồi bấm <strong>Đã Cọc &amp; Lên Đơn</strong>.
                </span>
              </div>
              <button
                v-if="canProcessOrders"
                type="button"
                class="btn btn-sm btn-reject-deposit fw-semibold"
                @click="rejectDepositReport(selectedOrder, 'order')"
              >
                Chưa nhận được tiền
              </button>
            </div>
            <div class="row g-3 align-items-stretch">
              <!-- Cột 1 (Trái): Card Thông tin Khách Hàng -->
              <div class="col-lg-3 col-12">
                <div class="tx-card">
                  <div class="tx-card-header">
                    <span><i class="bx bx-user text-primary me-1 align-middle"></i> Thông Tin Khách Hàng</span>
                  </div>
                  <div class="tx-card-body">
                    <div class="pb-3 mb-3 border-bottom">
                      <div class="fw-bold mb-1" style="font-size: 0.98rem; color: #0f172a;">{{ selectedOrder.customer_name }}</div>
                      <div class="small mb-1" style="color: #334155;">
                        <i class="bx bx-phone me-1 text-primary"></i>
                        <span class="font-monospace fw-semibold">{{ selectedOrder.customer_phone || 'Chưa có SĐT' }}</span>
                      </div>
                      <div class="small text-break" style="color: #475569;" v-if="selectedOrder.customer_email">
                        <i class="bx bx-envelope me-1 text-primary"></i>{{ selectedOrder.customer_email }}
                      </div>
                      <div class="mt-3">
                        <label class="form-label text-dark small mb-1 fw-bold">Địa Chỉ Giao Hàng <span class="text-danger">*</span></label>
                        <textarea 
                          v-if="!isOrderAddressReadOnly"
                          ref="orderAddressInput"
                          class="form-control form-control-sm" 
                          :class="{ 'border-warning': !String(selectedOrder.address || '').trim() }"
                          rows="2"
                          style="resize: none;"
                          v-model="selectedOrder.address" 
                          placeholder="Số nhà, đường, phường/xã, bến tàu, chành xe..."
                        ></textarea>
                        <div v-if="!isOrderAddressReadOnly && !String(selectedOrder.address || '').trim()" class="text-warning-emphasis mt-1" style="font-size: 0.74rem;">
                          <i class="bx bx-error-circle me-1"></i>Chưa có địa chỉ giao hàng — vui lòng bổ sung trước khi lưu hoặc xuất kho.
                        </div>
                        <div v-else-if="isOrderAddressReadOnly" class="tx-readonly-note py-2 px-2 small">
                          {{ selectedOrder.address || 'Chưa có địa chỉ' }}
                        </div>
                      </div>
                    </div>

                    <!-- Thông Tin Vận Chuyển -->
                    <div class="mb-3 p-2 bg-light border rounded" v-if="selectedOrder.status === 1">
                      <div class="fw-bold mb-2 text-uppercase" style="font-size: 0.72rem; color: #334155;">
                        <i class="bx bx-package me-1 text-primary"></i>Thông Tin Vận Chuyển
                      </div>
                      <div class="mb-2">
                        <label class="form-label text-dark small mb-1 fw-semibold">Đơn vị vận chuyển <span class="text-danger">*</span></label>
                        <input 
                          type="text" 
                          class="form-control form-control-sm" 
                          v-model="selectedOrder.ten_don_vi_van_chuyen" 
                          placeholder="ViettelPost, GHTK, Chành xe..."
                        />
                      </div>
                      <div class="mb-1">
                        <label class="form-label text-dark small mb-1 fw-semibold">Mã vận đơn <span class="text-danger">*</span></label>
                        <input 
                          type="text" 
                          class="form-control form-control-sm font-monospace fw-bold" 
                          v-model="selectedOrder.ma_van_don" 
                          placeholder="Nhập mã vận đơn..."
                        />
                      </div>
                    </div>

                    <div class="mb-3 p-2 bg-light border rounded" v-else-if="selectedOrder.status >= 2 || selectedOrder.ten_don_vi_van_chuyen || selectedOrder.ma_van_don">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase" style="font-size: 0.72rem; color: #334155;">Vận Chuyển</span>
                        <span class="badge bg-label-info" style="font-size: 0.65rem;">
                          {{ selectedOrder.status === 3 ? 'Đã Giao Xong' : 'Đang Vận Chuyển' }}
                        </span>
                      </div>
                      <div class="small text-dark mb-1">
                        <span class="text-muted">Đơn vị:</span> 
                        <span class="fw-bold ms-1">{{ selectedOrder.ten_don_vi_van_chuyen || 'Chành xe / Giao trực tiếp' }}</span>
                      </div>
                      <div class="small text-dark d-flex align-items-center justify-content-between">
                        <div>
                          <span class="text-muted">Mã vận đơn:</span> 
                          <span class="fw-bold text-primary font-monospace ms-1">{{ selectedOrder.ma_van_don || 'Chưa có mã' }}</span>
                        </div>
                        <button 
                          v-if="selectedOrder.ma_van_don" 
                          type="button" 
                          class="btn btn-sm btn-icon btn-link p-0 text-primary" 
                          @click="copyText(selectedOrder.ma_van_don, 'Đã sao chép mã vận đơn!')"
                          title="Sao chép mã vận đơn"
                        >
                          <i class="bx bx-copy"></i>
                        </button>
                      </div>
                    </div>

                    <!-- Ghi Chú Khách Hàng -->
                    <div class="flex-grow-1 d-flex flex-column">
                      <label class="form-label text-dark small mb-1 fw-bold">Ghi Chú Của Khách Hàng <span class="text-muted fw-normal">(Chỉ đọc)</span></label>
                      <div class="tx-readonly-note flex-grow-1 custom-scroll overflow-auto" style="min-height: 120px; max-height: 240px;">
                        {{ selectedOrder.customer_notes || 'Không có ghi chú.' }}
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Cột 2 (Giữa): Card Sản Phẩm Trong Đơn -->
              <div class="col-lg-6 col-12">
                <div class="tx-card">
                  <div class="tx-card-header">
                    <span><i class="bx bx-list-ul text-primary me-1 align-middle"></i> Sản Phẩm Trong Đơn</span>
                    <span class="badge bg-label-primary">{{ selectedOrder.items?.length || 0 }} sản phẩm</span>
                  </div>
                  <div class="tx-card-body p-0">
                    <div class="table-responsive custom-scroll flex-grow-1" style="max-height: 520px; overflow-y: auto;">
                      <table class="table table-hover mb-0 tx-items-table">
                        <thead class="sticky-top">
                          <tr>
                            <th class="text-center" style="width: 7%">STT</th>
                            <th style="width: 40%">Tên Phụ Tùng &amp; Mã OEM</th>
                            <th class="text-center" style="width: 11%">SL</th>
                            <th class="text-end" style="width: 21%">Đơn Giá</th>
                            <th class="text-end" style="width: 21%">Thành Tiền</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr v-if="!selectedOrder.items || selectedOrder.items.length === 0">
                            <td colspan="5" class="text-center py-5 text-muted">
                              <i class="bx bx-folder-open text-secondary fs-2 d-block mb-1"></i>
                              Không có dữ liệu
                            </td>
                          </tr>
                          <tr v-for="(detail, idx) in selectedOrder.items" :key="idx">
                            <td class="text-center align-middle fw-semibold text-muted">{{ idx + 1 }}</td>
                            <td class="align-middle">
                              <div class="fw-semibold mb-1" style="font-size: 0.88rem; color: #0f172a; line-height: 1.38;">{{ detail.part_name }}</div>
                              <div style="font-size: 0.79rem; line-height: 1.35;">
                                <span style="color: #94a3b8;">Mã:</span> <span class="font-monospace fw-bold" style="color: #0284c7;">{{ detail.part_code || 'N/A' }}</span>
                              </div>
                              <div v-if="detail.model_may" style="font-size: 0.73rem; line-height: 1.35; margin-top: 2px;">
                                <span style="color: #94a3b8;">Model:</span> <span style="color: #64748b; font-weight: 500;">{{ detail.model_may }}</span>
                              </div>
                            </td>
                            <td class="text-center align-middle">
                              <span class="fw-bold text-dark">{{ detail.qty }}</span>
                            </td>
                            <td class="text-end align-middle fw-semibold text-dark">{{ formatCurrency(detail.price) }}</td>
                            <td class="text-end fw-bold text-danger align-middle">
                              {{ formatCurrency(detail.qty * (detail.price || 0)) }}
                              <div v-if="detail.qty > 1" class="text-muted fw-semibold" style="font-size: 0.74rem;">
                                x{{ detail.qty }} cái
                              </div>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Cột 3 (Phải): Card Chi Phí & Thanh Toán -->
              <div class="col-lg-3 col-12">
                <div class="tx-card">
                  <div class="tx-card-header">
                    <span><i class="bx bx-receipt text-primary me-1 align-middle"></i> Tổng Hợp Chi Phí</span>
                  </div>
                  <div class="tx-card-body justify-content-between">
                    <div>
                      <!-- Tạm Tính -->
                      <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="text-dark fw-semibold" style="font-size: 0.88rem;">Tạm Tính</span>
                        <span class="fw-bold text-dark fs-6">{{ formatCurrency(calculateTotal(selectedOrder.items)) }}</span>
                      </div>

                      <!-- Phí Vận Chuyển -->
                      <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                          <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Phí Vận Chuyển</label>
                          <div style="width: 145px;" v-if="!isOrderInfoReadOnly">
                            <input 
                              type="number" 
                              class="form-control form-control-sm text-end text-danger fw-bold" 
                              :value="selectedOrder.shipping_fee ? selectedOrder.shipping_fee : ''" 
                              @input="selectedOrder.shipping_fee = $event.target.value === '' ? 0 : Number($event.target.value)" 
                              min="0"
                              :disabled="selectedOrder.freight_collect" 
                              placeholder="0"
                            >
                          </div>
                          <span v-else class="fw-bold text-danger fs-6">
                            {{ selectedOrder.freight_collect ? 'Khách trả cước' : formatCurrency(selectedOrder.shipping_fee || 0) }}
                          </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" v-if="!isOrderInfoReadOnly">
                          <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="freightCollectOrder" v-model="selectedOrder.freight_collect" @change="selectedOrder.freight_collect ? selectedOrder.shipping_fee = 0 : null">
                            <label class="form-check-label text-dark fw-medium" for="freightCollectOrder" style="font-size: 0.8rem;">Khách trả cước</label>
                          </div>
                          <span v-if="!selectedOrder.freight_collect && selectedOrder.shipping_fee > 0" class="text-danger fw-semibold" style="font-size: 0.76rem;">
                            {{ formatCurrency(selectedOrder.shipping_fee) }}
                          </span>
                        </div>
                      </div>

                      <!-- Yêu Cầu Cọc -->
                      <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                          <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Yêu Cầu Cọc</label>
                          <div style="width: 145px;" v-if="!isOrderInfoReadOnly">
                            <input 
                              type="number" 
                              class="form-control form-control-sm text-end text-danger fw-bold" 
                              :class="{ 'is-invalid': isOrderDepositExceeded }"
                              :value="selectedOrder.deposit_required ? selectedOrder.deposit_required : ''" 
                              @input="handleDepositInput(selectedOrder, 'deposit_required', $event, orderGrandTotal)" 
                              min="0"
                              :max="orderGrandTotal"
                              placeholder="0" 
                            >
                          </div>
                          <span v-else class="fw-bold text-danger fs-6">{{ formatCurrency(selectedOrder.deposit_required || 0) }}</span>
                        </div>
                        <div v-if="!isOrderInfoReadOnly && isOrderDepositExceeded" class="text-end text-danger fw-semibold" style="font-size: 0.74rem;">
                          Không được vượt quá tổng đơn ({{ formatCurrency(orderGrandTotal) }})
                        </div>
                        <div v-else-if="!isOrderInfoReadOnly && selectedOrder.deposit_required > 0" class="text-end">
                          <span class="text-danger fw-semibold" style="font-size: 0.76rem;">
                            {{ formatCurrency(selectedOrder.deposit_required) }}
                          </span>
                        </div>
                      </div>

                      <!-- Đã Thu / Đã Thanh Toán: chỉ hiển thị khi đơn đã xác nhận cọc (status >= 1) -->
                      <div class="mb-3 pb-3 border-bottom" v-if="selectedOrder && isOrderInfoReadOnly">
                        <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                          <label class="text-dark fw-semibold mb-0" style="font-size: 0.85rem;">
                            {{ selectedOrder.status === 3 || (orderGrandTotal > 0 && Number(selectedOrder.paid_amount || 0) >= orderGrandTotal) ? 'Đã Thanh Toán' : 'Đã Thu (Cọc)' }}
                          </label>
                          <span :class="selectedOrder.status === 3 ? 'fw-bold text-primary fs-6' : 'fw-bold text-danger fs-6'">{{ formatCurrency(selectedOrder.paid_amount || 0) }}</span>
                        </div>
                      </div>

                      <!-- KHU VỰC BIÊN LAI CHUYỂN TIỀN (2 CỘT: CỌC & THU COD) -->
                      <div class="mt-2 mb-3">
                        <input type="file" ref="orderReceiptSlot1" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="onFileSelected($event, 'order', 1)">
                        <input type="file" ref="orderReceiptSlot2" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="onFileSelected($event, 'order', 2)">

                        <div class="row g-2">
                          <div class="col-6">
                            <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                              Biên Lai Cọc
                            </div>
                            <div 
                              class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                              :style="{
                                height: '100px',
                                cursor: selectedOrder.receipt_image || !isOrderReceiptReadOnly ? 'pointer' : 'default',
                                borderStyle: !selectedOrder.receipt_image ? 'dashed' : 'solid',
                                borderColor: !selectedOrder.receipt_image ? '#cbd5e1' : ''
                              }"
                              @paste="onPasteReceipt($event, 'order', 1)"
                              @click="!selectedOrder.receipt_image && !isOrderReceiptReadOnly ? triggerAddReceiptSlot('order', 1) : null"
                              tabindex="0"
                              :title="selectedOrder.receipt_image ? 'Nhấp để xem phóng to' : (isOrderReceiptReadOnly ? 'Không có ảnh biên lai' : 'Nhấp để tải ảnh hoặc Ctrl+V để dán')"
                            >
                              <div v-if="uploadingKey === 'order_1'" class="text-center">
                                <span class="spinner-border spinner-border-sm text-primary"></span>
                                <div class="text-muted small mt-1" style="font-size: 0.65rem;">Đang tải...</div>
                              </div>
                              <template v-else-if="selectedOrder.receipt_image">
                                <img 
                                  :src="getImageUrl(selectedOrder.receipt_image)" 
                                  alt="Biên lai cọc" 
                                  class="rounded" 
                                  style="max-height: 90px; max-width: 100%; object-fit: contain;" 
                                  @click.stop="openReceiptViewer(selectedOrder.receipt_image)" 
                                  title="Nhấp để xem phóng to"
                                />
                                <button 
                                  v-if="!isOrderReceiptReadOnly" 
                                  type="button" 
                                  class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                  @click.stop="removeReceipt('order', 1)" 
                                  style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                  title="Xóa ảnh"
                                >
                                  <i class="bx bx-trash" style="font-size: 13px;"></i>
                                </button>
                              </template>
                              <div v-else class="text-center text-muted">
                                <i v-if="!isOrderReceiptReadOnly" class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                                <span style="font-size: 0.68rem;">{{ isOrderReceiptReadOnly ? 'Không có ảnh' : 'Biên lai cọc' }}</span>
                              </div>
                            </div>
                          </div>

                          <div class="col-6">
                            <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                              Biên Lai Thu COD
                            </div>
                            <div 
                              class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                              :style="{
                                height: '100px',
                                cursor: selectedOrder.receipt_image_2 || !isOrderReceiptReadOnly ? 'pointer' : 'default',
                                borderStyle: !selectedOrder.receipt_image_2 ? 'dashed' : 'solid',
                                borderColor: !selectedOrder.receipt_image_2 ? '#cbd5e1' : ''
                              }"
                              @paste="onPasteReceipt($event, 'order', 2)"
                              @click="!selectedOrder.receipt_image_2 && !isOrderReceiptReadOnly ? triggerAddReceiptSlot('order', 2) : null"
                              tabindex="0"
                              :title="selectedOrder.receipt_image_2 ? 'Nhấp để xem phóng to' : (isOrderReceiptReadOnly ? 'Không có ảnh biên lai' : 'Nhấp để tải ảnh hoặc Ctrl+V để dán')"
                            >
                              <div v-if="uploadingKey === 'order_2'" class="text-center">
                                <span class="spinner-border spinner-border-sm text-primary"></span>
                                <div class="text-muted small mt-1" style="font-size: 0.65rem;">Đang tải...</div>
                              </div>
                              <template v-else-if="selectedOrder.receipt_image_2">
                                <img 
                                  :src="getImageUrl(selectedOrder.receipt_image_2)" 
                                  alt="Biên lai thu COD" 
                                  class="rounded" 
                                  style="max-height: 90px; max-width: 100%; object-fit: contain;" 
                                  @click.stop="openReceiptViewer(selectedOrder.receipt_image_2)" 
                                  title="Nhấp để xem phóng to"
                                />
                                <button 
                                  v-if="!isOrderReceiptReadOnly" 
                                  type="button" 
                                  class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                  @click.stop="removeReceipt('order', 2)" 
                                  style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                  title="Xóa ảnh"
                                >
                                  <i class="bx bx-trash" style="font-size: 13px;"></i>
                                </button>
                              </template>
                              <div v-else class="text-center text-muted">
                                <i v-if="!isOrderReceiptReadOnly" class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                                <span style="font-size: 0.68rem;">{{ isOrderReceiptReadOnly ? 'Không có ảnh' : 'Biên lai thu COD' }}</span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- Cụm Tổng Cộng & Thu COD ở đáy -->
                    <div class="tx-summary-box mt-3">
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark" style="font-size: 0.9rem;">Tổng Cộng</span>
                        <span class="fw-bold text-danger fs-5">{{ formatCurrency(calculateTotal(selectedOrder.items) + (selectedOrder.freight_collect ? 0 : (selectedOrder.shipping_fee || 0))) }}</span>
                      </div>
                      <div class="d-flex justify-content-between align-items-center pt-2" style="border-top: 1px dashed #fca5a5;">
                        <span class="text-dark fw-bold" style="font-size: 0.9rem;">
                          {{ selectedOrder.status === 3 ? 'Còn Lại (COD)' : 'Thu COD' }}
                        </span>
                        <span v-if="selectedOrder.status === 3" class="fw-bold text-primary fs-6">
                          Đã thanh toán đủ
                        </span>
                        <span v-else class="fw-bold fs-5" style="color: #0f172a;">
                          {{ formatCurrency(Math.max(0, (calculateTotal(selectedOrder.items) + (selectedOrder.freight_collect ? 0 : (selectedOrder.shipping_fee || 0))) - (selectedOrder.paid_amount || 0))) }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer tx-modal-footer bg-white border-top px-4 py-3 d-flex align-items-center flex-wrap gap-2">
            <button 
              type="button" 
              class="btn btn-outline-danger me-auto" 
              v-if="selectedOrder && selectedOrder.status < 2" 
              @click.prevent="handleCancel(selectedOrder)"
              title="Hủy đơn hàng này"
            >
              <i class="bx bx-x-circle"></i>
              <span>Hủy Đơn</span>
            </button>

            <div class="d-flex align-items-center flex-wrap gap-2 ms-auto">
              <!-- Nhóm tiện ích chia sẻ & chứng từ (Xem Báo Giá gốc kể cả đơn đã hủy; Copy link & In Hóa Đơn khi đơn đang hiệu lực) -->
              <template v-if="selectedOrder && ((selectedOrder.status < 4 && (hasOrderInvoice || selectedOrder.status === 0)) || selectedOrder.quote_token)">
                <button 
                  type="button" 
                  class="btn tx-btn-utility" 
                  v-if="selectedOrder.quote_token"
                  @click.prevent="openOrderQuote(selectedOrder)" 
                  title="Mở trang báo giá gốc của đơn hàng này"
                >
                  <i class="bx bx-file"></i>
                  <span>Xem Báo Giá</span>
                </button>
                <button 
                  type="button" 
                  class="btn tx-btn-utility" 
                  v-if="selectedOrder.status < 4 && (hasOrderInvoice || selectedOrder.status === 0)"
                  @click.prevent="copyQuoteLink(selectedOrder)" 
                  :title="selectedOrder.status === 0 ? 'Sao chép link đơn hàng gửi khách' : 'Sao chép link hóa đơn gửi khách'"
                >
                  <i class="bx bx-link"></i>
                  <span>Copy link</span>
                </button>
                <button 
                  type="button" 
                  class="btn tx-btn-utility" 
                  v-if="selectedOrder.status === 0"
                  @click="openVietQrModal(selectedOrder)" 
                  title="Xem mã VietQR"
                >
                  <i class="bx bx-qr-scan"></i>
                  <span>Mã VietQR</span>
                </button>
                <button 
                  type="button" 
                  class="btn tx-btn-utility" 
                  v-if="selectedOrder.status < 4 && hasOrderInvoice"
                  @click="printOrder"
                >
                  <i class="bx bx-printer"></i>
                  <span>In Hóa Đơn</span>
                </button>

                <span class="tx-footer-divider d-none d-sm-inline-block" aria-hidden="true"></span>
              </template>

              <!-- Nhóm điều hướng & xử lý nghiệp vụ chính -->
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
              <button type="button" class="btn btn-outline-primary" :disabled="isMutating" @click="saveOrder" v-if="(!isOrderInfoReadOnly || !isOrderAddressReadOnly) && canEditOrders">
                {{ selectedOrder && selectedOrder.status === 1 && hasDraftOrderShipping ? 'Lưu & Tạo Hóa Đơn' : 'Lưu' }}
              </button>
              <button 
                type="button" 
                class="btn btn-primary shadow-sm" 
                v-if="canProcessOrders && selectedOrder && selectedOrder.status === 0" 
                :disabled="isMutating"
                @click="confirmDepositBtn(selectedOrder)"
                title="Khách đã cọc -> Bắt đầu lên đơn xử lý"
              >
                <i class="bx bx-check-circle"></i>
                <span>{{ Number(selectedOrder.deposit_required || 0) > 0 ? 'Đã Cọc & Lên Đơn' : 'Xác Nhận Lên Đơn' }}</span>
              </button>
              <button 
                type="button" 
                class="btn btn-primary shadow-sm" 
                v-if="canProcessOrders && selectedOrder && selectedOrder.status === 1" 
                :disabled="isMutating"
                @click="startShippingBtn(selectedOrder)" 
                title="Đã gom xong hàng -> Bắt đầu giao hàng"
              >
                <i class="bx bx-package"></i>
                <span>Xuất Kho &amp; Giao Hàng</span>
              </button>
              <button 
                type="button" 
                class="btn btn-primary shadow-sm" 
                v-if="canProcessOrders && selectedOrder && selectedOrder.status === 2" 
                :disabled="isMutating"
                @click="completeOrderBtn(selectedOrder)" 
                title="Khách hàng đã nhận hàng & chuyển tiền -> Hoàn thành đơn"
              >
                <i class="bx bx-check-double"></i>
                <span>Hoàn Thành Đơn</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal 1: Hiển Thị Mã VietQR Cho Admin & Thu Ngân -->
    <div class="modal fade" id="adminVietQrModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md" style="margin-top: clamp(44px, 9vh, 96px);" role="document">
        <div class="modal-content border-0 shadow-lg">
          <div class="modal-header bg-primary text-white py-3">
            <h5 class="modal-title fw-bold text-white mb-0">
              <i class="bx bx-qr-scan me-2"></i>Mã VietQR Napas247 - {{ adminVietQr?.quote_code ? 'Tiền Cọc Báo Giá' : 'Đơn Hàng' }}
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-center p-4">
            <div v-if="isLoadingQr" class="py-5">
              <div class="spinner-border text-primary" role="status"></div>
              <p class="text-muted mt-2">Đang kết nối cổng VietQR...</p>
            </div>
            <div v-else-if="adminVietQr">
              <div class="bg-white p-3 rounded-4 shadow-sm border d-inline-block mb-3">
                <img :src="adminVietQr.qr_url" alt="VietQR" class="img-fluid" style="max-width: 250px; border-radius: 8px;">
                <div v-if="adminVietQr.account_name || adminVietQr.account_no" class="mt-1 lh-sm">
                  <div class="fw-bold text-dark" style="font-size: 0.82rem;">{{ adminVietQr.account_name }}</div>
                  <div class="font-monospace fw-semibold text-secondary" style="font-size: 0.84rem;">{{ adminVietQr.account_no }}</div>
                </div>
              </div>
              <div class="text-start bg-light p-3 rounded-3 border">
                <div class="d-flex justify-content-between py-1 border-bottom small">
                  <span class="text-muted">Ngân Hàng:</span>
                  <span class="fw-bold text-dark">{{ adminVietQr.bank_name }} ({{ adminVietQr.bank_id }})</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                  <span class="text-muted">Số Tài Khoản:</span>
                  <div class="d-flex align-items-center gap-1">
                    <span class="fw-bold text-primary">{{ adminVietQr.account_no }}</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" @click="copyText(adminVietQr.account_no, 'Đã copy STK')">
                      <i class="bx bx-copy"></i>
                    </button>
                  </div>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                  <span class="text-muted">Chủ Tài Khoản:</span>
                  <span class="fw-bold text-dark">{{ adminVietQr.account_name }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                  <span class="text-muted">Số Tiền:</span>
                  <span class="fw-bold text-danger fs-6">{{ adminVietQr.amount_formatted }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                  <span class="text-muted">Cú Pháp Chuyển:</span>
                  <div class="d-flex align-items-center gap-1">
                    <span class="fw-bold text-dark bg-white px-2 py-0 rounded border">{{ adminVietQr.transfer_content }}</span>
                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-1" @click="copyText(adminVietQr.transfer_content, 'Đã copy nội dung')">
                      <i class="bx bx-copy"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer py-2">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal 2: Gửi Tin Nhắn Chành Xe (ZNS / SMS) Cho Chủ Tàu & Tài Xế -->
    <div class="modal fade" id="adminShippingModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
          <div class="modal-header bg-info text-white py-3">
            <h5 class="modal-title fw-bold text-white mb-0">
              Gửi Thông Tin Chành Xe & Xuất Bến (Zalo ZNS / SMS)
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form @submit.prevent="sendShippingNotice">
            <div class="modal-body p-4" v-if="shippingOrder">
              <div class="alert alert-primary py-2 px-3 small mb-3">
                <i class="bx bx-info-circle me-1"></i> Đơn hàng: <strong>#{{ shippingOrder.code }}</strong> - Khách nhận: <strong>{{ shippingOrder.customer_name }} ({{ shippingOrder.customer_phone }})</strong>
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-bold">Tên Nhà Xe / Chành Xe <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" v-model="shippingForm.ten_nha_xe" placeholder="VD: Chành xe Tô Châu, Phương Trang..." required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold">Biển Số Xe <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" v-model="shippingForm.bien_so_xe" placeholder="VD: 68C-123.45">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold">Tên Tài Xế <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" v-model="shippingForm.ten_tai_xe" placeholder="VD: Bác tài Nguyễn Văn Hùng">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold">Số Điện Thoại Tài Xế <span class="text-danger">*</span></label>
                  <input type="tel" class="form-control" v-model="shippingForm.sdt_tai_xe" placeholder="VD: 0918123456">
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-bold">Số Kiện Hàng <span class="text-danger">*</span></label>
                  <input type="number" class="form-control" v-model.number="shippingForm.so_kien_hang" min="1" required>
                </div>
                <div class="col-md-8">
                  <label class="form-label fw-bold">Địa Điểm / Bến Trả Hàng <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" v-model="shippingForm.dia_diem_tra_hang" placeholder="VD: Cảng cá Tắc Cậu, Rạch Giá, Kiên Giang">
                </div>
              </div>

              <hr class="my-4">

              <div class="bg-light p-3 rounded-3 border">
                <h6 class="fw-bold mb-2 text-dark small text-uppercase">Tùy Chọn Kênh Gửi Thông Báo</h6>
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" id="notifyCust" v-model="shippingForm.notify_customer">
                  <label class="form-check-label" for="notifyCust">
                    <strong>Gửi SMS Brandname / Zalo ZNS cho Khách hàng / Chủ tàu</strong> (Kèm tên nhà xe, biển số, SĐT bác tài để ra nhận hàng).
                  </label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="notifyDriv" v-model="shippingForm.notify_driver" :disabled="!shippingForm.sdt_tai_xe">
                  <label class="form-check-label" for="notifyDriv">
                    <strong>Gửi SMS điều phối giao hàng cho Bác tài chành xe</strong> (Kèm mã đơn, tên và SĐT chủ tàu để liên hệ khi tới bến cảng).
                  </label>
                </div>
              </div>
            </div>
            <div class="modal-footer py-2">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
              <button type="submit" class="btn btn-info text-white shadow-sm" :disabled="isSendingShipping">
                <span v-if="isSendingShipping" class="spinner-border spinner-border-sm me-1" role="status"></span>
                <i v-else class="bx bx-paper-plane me-1"></i>
                {{ isSendingShipping ? 'Đang gửi...' : 'Gửi Thông Báo Ngay' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Cập Nhật Vận Đơn Giao Hàng -->
    <div class="modal fade" id="viettelPostModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
          <div class="modal-header bg-primary text-white py-3">
            <h5 class="modal-title fw-bold text-white mb-0">
              Cập Nhật Vận Đơn Giao Hàng
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form @submit.prevent="saveViettelPostShipping">
            <div class="modal-body p-4" v-if="viettelPostOrder">
              <div class="alert alert-primary py-2 px-3 small mb-3">
                <i class="bx bx-info-circle me-1"></i> Đơn hàng: <strong>#{{ viettelPostOrder.code }}</strong> - Người nhận: <strong>{{ viettelPostOrder.customer_name }} ({{ viettelPostOrder.customer_phone }})</strong>
                <div class="mt-1 text-muted" v-if="viettelPostOrder.address">{{ viettelPostOrder.address }}</div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold">Đơn Vị Vận Chuyển <span class="text-danger">*</span></label>
                <input type="text" class="form-control" v-model="viettelPostForm.ten_don_vi_van_chuyen" placeholder="VD: ViettelPost, Giao Hàng Nhanh, Chành xe...">
              </div>

              <div class="mb-3">
                <label class="form-label fw-bold">Mã Vận Đơn / Ghi Chú Chành Xe <span class="text-danger">*</span></label>
                <input type="text" class="form-control" v-model="viettelPostForm.ma_van_don" placeholder="VD: VP123456789VN, GHN987654, Chành xe Tô Châu...">
                <small class="text-muted">Nhập mã vận đơn hoặc số xe/chành xe (hoặc để trống nếu tự giao).</small>
              </div>

              <div class="bg-light p-3 rounded-3 border">
                <div class="d-flex justify-content-between py-1 small">
                  <span class="text-muted">Tổng đơn hàng:</span>
                  <span class="fw-bold">{{ formatCurrency(viettelPostOrder.total_amount) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                  <span class="text-muted">Khách đã đặt cọc:</span>
                  <span class="fw-bold text-primary">{{ formatCurrency(viettelPostOrder.paid_amount || 0) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-top mt-1 pt-1">
                  <span class="fw-bold text-dark">Số tiền thu COD khi giao hàng:</span>
                  <span class="fw-bold text-danger fs-6">{{ formatCurrency(Math.max(0, viettelPostOrder.total_amount - (viettelPostOrder.paid_amount || 0))) }}</span>
                </div>
              </div>
            </div>
            <div class="modal-footer py-2">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
              <button type="submit" class="btn btn-primary px-4 shadow-sm" :disabled="isSavingViettelPost">
                <span v-if="isSavingViettelPost" class="spinner-border spinner-border-sm me-1" role="status"></span>
                <i v-else class="bx bx-check me-1"></i>
                Lưu & Chuyển Sang Đang Giao
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Phóng To Xem Biên Lai / Ảnh Chuyển Khoản -->
    <div class="modal fade" id="receiptViewerModal" tabindex="-1" aria-hidden="true" ref="receiptViewerModal">
      <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
          <div class="modal-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="modal-title fw-bold text-dark mb-0 d-flex align-items-center gap-2">
              <i class="bx bx-receipt text-primary fs-5"></i>
              Ảnh Chụp Màn Hình Chuyển Khoản / Biên Lai
            </h6>
            <div class="d-flex align-items-center gap-2">
              <a 
                v-if="viewingReceiptImage" 
                :href="getImageUrl(viewingReceiptImage)" 
                target="_blank" 
                class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                title="Mở tab mới để phóng to kích thước gốc"
              >
                <i class="bx bx-link-external"></i> Mở tab mới
              </a>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
          </div>
          <div class="modal-body p-2 text-center bg-dark" style="min-height: 350px; display: flex; align-items: center; justify-content: center;">
            <img 
              v-if="viewingReceiptImage" 
              :src="getImageUrl(viewingReceiptImage)" 
              alt="Ảnh chuyển khoản ngân hàng" 
              class="img-fluid rounded" 
              style="max-height: 80vh; max-width: 100%; object-fit: contain; box-shadow: 0 4px 20px rgba(0,0,0,0.5);"
            >
          </div>
          <div class="modal-footer py-2 px-3 bg-light border-top d-flex justify-content-between align-items-center">
            <span class="text-muted small">
              <i class="bx bx-info-circle me-1"></i>Kiểm tra đối soát mã giao dịch, số tiền và tên người gửi
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Đóng</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Lên Đơn Hàng / Báo Giá Mới (Zalo / Tại Quầy) -->
    <div class="modal fade tx-modal" id="createOrderModal" tabindex="-1" aria-hidden="true" ref="createOrderModal">
      <div class="modal-dialog modal-xl mt-3 mt-lg-4 modal-dialog-scrollable" style="max-width: 1400px; width: 95%;" role="document">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
          <div class="modal-header bg-white border-bottom px-4 py-3">
            <h4 class="modal-title fw-bold text-dark mb-0 fs-4">
              Báo Giá Yêu Cầu - <span class="text-primary">Tạo Mới (Zalo / Quầy)</span>
            </h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form @submit.prevent spellcheck="false">
            <div class="modal-body tx-modal-body">
              <div class="row g-3 align-items-stretch">
                <!-- Cột 1 (Trái): Card Thông tin Khách Hàng -->
                <div class="col-lg-3 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-user text-primary me-1 align-middle"></i> Thông Tin Khách Hàng</span>
                    </div>
                    <div class="tx-card-body">
                  
                  <div class="mb-3">
                    <!-- Tên khách -->
                    <div class="mb-2">
                      <label class="form-label text-dark small mb-1 fw-bold">Họ Tên Khách Hàng <span class="text-danger">*</span></label>
                      <input 
                        type="text" 
                        class="form-control form-control-sm text-dark fw-bold" 
                        placeholder="Nhập họ tên khách hàng..." 
                        v-model="createOrderForm.khach_hang_ten" 
                        required
                      />
                    </div>

                    <!-- SĐT -->
                    <div class="mb-2">
                      <label class="form-label text-dark small mb-1 fw-bold">Số Điện Thoại <span class="text-danger">*</span></label>
                      <input 
                        type="text" 
                        class="form-control form-control-sm text-dark" 
                        placeholder="Nhập số điện thoại..." 
                        v-model="createOrderForm.khach_hang_sdt" 
                        required
                      />
                    </div>

                    <!-- Email -->
                    <div class="mb-2">
                      <label class="form-label text-dark small mb-1 fw-semibold">Email (nếu có)</label>
                      <input 
                        type="email" 
                        class="form-control form-control-sm text-dark" 
                        placeholder="Nhập email..." 
                        v-model="createOrderForm.khach_hang_email" 
                      />
                    </div>
                    
                    <div class="mt-2">
                      <label class="form-label text-dark small mb-1 fw-bold">Địa Chỉ Giao Hàng</label>
                      <textarea 
                        class="form-control form-control-sm text-dark" 
                        rows="2"
                        v-model="createOrderForm.dia_chi_giao_hang" 
                        placeholder="Nhập địa chỉ giao hàng..."
                      ></textarea>
                    </div>
                  </div>

                  <!-- Thông Tin Vận Chuyển -->
                  <div class="mb-3 p-2 bg-light border rounded">
                    <h6 class="fw-bold mb-2 text-uppercase" style="font-size: 0.72rem; color: #566a7f; letter-spacing: 0.04em;">
                      Thông Tin Vận Chuyển (nếu có)
                    </h6>
                    <div class="mb-2">
                      <label class="form-label text-dark small mb-1 fw-semibold">Đơn vị vận chuyển</label>
                      <input 
                        type="text" 
                        class="form-control form-control-sm text-dark bg-white" 
                        v-model="createOrderForm.ten_don_vi_van_chuyen" 
                        placeholder="Nhập đơn vị vận chuyển..."
                      />
                    </div>
                    <div class="mb-1">
                      <label class="form-label text-dark small mb-1 fw-semibold">Mã vận đơn</label>
                      <input 
                        type="text" 
                        class="form-control form-control-sm text-primary fw-bold bg-white" 
                        v-model="createOrderForm.ma_van_don" 
                        placeholder="Nhập mã vận đơn..."
                      />
                    </div>
                  </div>

                  <h6 class="fw-bold mb-2 text-uppercase" style="font-size: 0.75rem; color: #566a7f; letter-spacing: 0.04em;">Ghi Chú (Khách Hàng)</h6>
                  <div class="mb-3">
                    <textarea 
                      class="form-control form-control-sm text-dark" 
                      rows="2"
                      v-model="createOrderForm.ghi_chu_khach_hang" 
                      placeholder="Nhập yêu cầu từ khách hàng..."
                    ></textarea>
                  </div>

                      <div class="mt-auto">
                        <label class="form-label text-dark small mb-1 fw-bold">Ghi Chú Zalo (Nội Bộ)</label>
                        <textarea 
                          class="form-control form-control-sm" 
                          rows="2" 
                          style="resize: none;"
                          v-model="createOrderForm.ghi_chu_zalo" 
                          placeholder="Nhập ghi chú nội bộ..."
                        ></textarea>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Cột 2 (Giữa): Card Danh sách Sản Phẩm & Phụ Tùng -->
                <div class="col-lg-6 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-list-ul text-primary me-1 align-middle"></i> Chi Tiết Sản Phẩm / Phụ Tùng</span>
                      <button type="button" class="btn btn-sm btn-outline-primary" @click="addCreateOrderItem">
                        <i class="bx bx-plus me-1"></i>Thêm Dòng
                      </button>
                    </div>
                    <div class="tx-card-body p-0">
                      <!-- Bảng danh sách sản phẩm & phụ tùng (Gõ trực tiếp Mã hoặc Tên để tìm trong kho hoặc tự nhập tay) -->
                      <div class="table-responsive custom-scroll flex-grow-1" style="max-height: 520px; overflow-y: auto;" @scroll="closePartDropdown">
                        <table class="table table-hover table-sm mb-0 tx-items-table">
                          <thead class="sticky-top">
                            <tr>
                              <th class="text-center" style="width: 6%">STT</th>
                              <th style="width: 44%">Sản Phẩm / Phụ Tùng (Mã · Tên · Model)</th>
                              <th class="text-center" style="width: 11%">SL</th>
                              <th class="text-end" style="width: 21%">Đơn Giá (VNĐ)</th>
                              <th class="text-end" style="width: 18%">Thành Tiền</th>
                            </tr>
                          </thead>
                      <tbody>
                        <tr v-for="(detail, idx) in createOrderForm.chi_tiet" :key="idx">
                          <td class="text-center align-middle fw-semibold text-muted">
                            {{ idx + 1 }}
                          </td>
                          <td class="align-middle" style="min-width: 280px;">
                            <input 
                              type="text" 
                              class="form-control form-control-sm fw-semibold text-dark" 
                              style="font-size: 0.84rem;" 
                              placeholder="Gõ mã SKU hoặc tên sản phẩm / phụ tùng *" 
                              v-model="detail.search_text"
                              autocomplete="off"
                              @focus="openPartDropdown(idx, $event)"
                              @input="onPartInput(idx, $event)"
                              @keydown="onPartKeydown($event)"
                              @blur="scheduleClosePartDropdown"
                              required
                            />
                            <div v-if="detail.item_type !== 'san_pham'" class="mt-1">
                              <input 
                                type="text" 
                                class="form-control form-control-sm text-dark" 
                                style="font-size: 0.78rem;" 
                                placeholder="Model máy (tùy chọn — bỏ qua nếu không phải phụ tùng theo máy)" 
                                v-model="detail.model_may"
                                :list="detail.available_models && detail.available_models.length ? 'create-model-list-' + idx : undefined"
                              />
                              <datalist v-if="detail.available_models && detail.available_models.length" :id="'create-model-list-' + idx">
                                <option v-for="m in detail.available_models" :key="m" :value="m"></option>
                              </datalist>
                            </div>
                            <div v-else class="mt-1 text-muted" style="font-size: 0.74rem;">
                              <i class="bx bx-package me-1"></i>Sản phẩm phổ thông (không gắn model máy)
                            </div>
                          </td>
                          <td class="text-center align-middle">
                            <input 
                              type="number" 
                              class="form-control form-control-sm text-center fw-bold" 
                              v-model.number="detail.so_luong" 
                              min="1" 
                              required
                            />
                          </td>
                          <td class="align-middle" style="min-width: 135px;">
                            <input 
                              type="number" 
                              class="form-control form-control-sm text-end fw-bold text-dark" 
                              :value="detail.don_gia ? detail.don_gia : ''" 
                              @input="detail.don_gia = $event.target.value === '' ? 0 : Number($event.target.value)" 
                              min="0"
                              placeholder="0" 
                            />
                          </td>
                          <td class="text-end fw-bold text-danger align-middle">
                            {{ formatCurrency(detail.so_luong * (detail.don_gia || 0)) }}
                            <div v-if="detail.so_luong > 1" class="text-muted fw-semibold" style="font-size: 0.74rem;">
                              x{{ detail.so_luong }} cái
                            </div>
                            <div class="mt-1" v-if="createOrderForm.chi_tiet.length > 1">
                              <button 
                                type="button" 
                                class="btn btn-xs btn-link p-0 text-danger" 
                                @click="removeCreateOrderItem(idx)" 
                                title="Xóa dòng này"
                              >
                                <i class="bx bx-trash" style="font-size: 13px;"></i> Xóa
                              </button>
                            </div>
                          </td>
                        </tr>
                        </tbody>
                      </table>
                    </div>
                    </div>
                  </div>
                </div>

                <!-- Cột 3 (Phải): Card Tổng Hợp Chi Phí & Thanh Toán -->
                <div class="col-lg-3 col-12">
                  <div class="tx-card">
                    <div class="tx-card-header">
                      <span><i class="bx bx-receipt text-primary me-1 align-middle"></i> Tổng Hợp Chi Phí</span>
                    </div>
                    <div class="tx-card-body justify-content-between">
                      <div>
                        <!-- Tạm Tính -->
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                          <span class="text-dark fw-semibold" style="font-size: 0.88rem;">Tạm Tính</span>
                          <span class="fw-bold text-dark fs-6">{{ formatCurrency(createFormSubtotal) }}</span>
                        </div>

                        <!-- Phí Vận Chuyển -->
                        <div class="mb-3 pb-2 border-bottom">
                          <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                            <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Phí Vận Chuyển</label>
                            <div style="width: 145px;">
                              <input 
                                type="number" 
                                class="form-control form-control-sm text-end text-danger fw-bold" 
                                :value="createOrderForm.phi_van_chuyen ? createOrderForm.phi_van_chuyen : ''" 
                                @input="createOrderForm.phi_van_chuyen = $event.target.value === '' ? 0 : Number($event.target.value)" 
                                min="0" 
                                placeholder="0"
                              />
                            </div>
                          </div>
                          <div v-if="createOrderForm.phi_van_chuyen > 0" class="text-end">
                            <span class="text-danger fw-semibold" style="font-size: 0.76rem;">
                              {{ formatCurrency(createOrderForm.phi_van_chuyen) }}
                            </span>
                          </div>
                        </div>

                        <!-- Yêu Cầu Cọc -->
                        <div class="mb-3 pb-2 border-bottom">
                          <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                            <label class="text-dark fw-semibold mb-0 text-nowrap" style="font-size: 0.88rem;">Yêu Cầu Cọc</label>
                            <div style="width: 145px;">
                              <input 
                                type="number" 
                                class="form-control form-control-sm text-end text-danger fw-bold" 
                                :class="{ 'is-invalid': isCreateDepositExceeded }"
                                :value="createOrderForm.tien_coc_yeu_cau ? createOrderForm.tien_coc_yeu_cau : ''" 
                                @input="handleDepositInput(createOrderForm, 'tien_coc_yeu_cau', $event, createFormGrandTotal)" 
                                min="0" 
                                :max="createFormGrandTotal"
                                placeholder="0"
                              />
                            </div>
                          </div>
                          <div v-if="isCreateDepositExceeded" class="text-end text-danger fw-semibold" style="font-size: 0.74rem;">
                            Không được vượt quá tổng đơn ({{ formatCurrency(createFormGrandTotal) }})
                          </div>
                          <div v-else-if="createOrderForm.tien_coc_yeu_cau > 0" class="text-end">
                            <span class="text-danger fw-semibold" style="font-size: 0.76rem;">
                              {{ formatCurrency(createOrderForm.tien_coc_yeu_cau) }}
                            </span>
                          </div>
                        </div>

                    <!-- KHU VỰC BIÊN LAI CHUYỂN TIỀN (2 CỘT: CỌC & THU COD) -->
                    <div class="mt-3 pt-2 border-top mb-3">
                      <input type="file" ref="createReceiptSlot1" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="handleUploadCreateReceipt($event, 'anh_chuyen_khoan')">
                      <input type="file" ref="createReceiptSlot2" class="d-none" accept="image/*,.jpg,.jpeg,.png,.webp,.gif,.svg,.bmp,.avif,.heic,.heif,.tiff,.tif,.ico,.jfif" @change="handleUploadCreateReceipt($event, 'anh_chuyen_khoan_2')">

                      <div class="row g-2">
                        <!-- Biên lai cọc -->
                        <div class="col-6">
                          <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                            Biên Lai Cọc
                          </div>
                          <div 
                            class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                            style="height: 105px; cursor: pointer;"
                            :style="!createOrderForm.anh_chuyen_khoan ? 'border-style: dashed !important; border-color: #94a3b8 !important;' : ''"
                            @click="!createOrderForm.anh_chuyen_khoan ? $refs.createReceiptSlot1.click() : null"
                            tabindex="0"
                            title="Nhấp để tải ảnh"
                          >
                            <template v-if="createOrderForm.anh_chuyen_khoan">
                              <img 
                                :src="getImageUrl(createOrderForm.anh_chuyen_khoan)" 
                                alt="Biên lai cọc" 
                                class="rounded" 
                                style="max-height: 95px; max-width: 100%; object-fit: contain;" 
                                @click.stop="openReceiptViewer(createOrderForm.anh_chuyen_khoan)" 
                                title="Nhấp để xem phóng to"
                              />
                              <button 
                                type="button" 
                                class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                @click.stop="createOrderForm.anh_chuyen_khoan = ''" 
                                style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                title="Xóa ảnh"
                              >
                                <i class="bx bx-trash" style="font-size: 13px;"></i>
                              </button>
                            </template>
                            <div v-else class="text-center text-muted">
                              <i class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                              <span style="font-size: 0.68rem;">Biên lai cọc</span>
                            </div>
                          </div>
                        </div>

                        <!-- Biên lai thu COD -->
                        <div class="col-6">
                          <div class="mb-1 fw-bold text-uppercase" style="font-size: 0.7rem; color: #334155;">
                            Biên Lai Thu COD
                          </div>
                          <div 
                            class="d-flex flex-column justify-content-center align-items-center border rounded bg-light position-relative p-1" 
                            style="height: 105px; cursor: pointer;"
                            :style="!createOrderForm.anh_chuyen_khoan_2 ? 'border-style: dashed !important; border-color: #94a3b8 !important;' : ''"
                            @click="!createOrderForm.anh_chuyen_khoan_2 ? $refs.createReceiptSlot2.click() : null"
                            tabindex="0"
                            title="Nhấp để tải ảnh"
                          >
                            <template v-if="createOrderForm.anh_chuyen_khoan_2">
                              <img 
                                :src="getImageUrl(createOrderForm.anh_chuyen_khoan_2)" 
                                alt="Biên lai thu COD" 
                                class="rounded" 
                                style="max-height: 95px; max-width: 100%; object-fit: contain;" 
                                @click.stop="openReceiptViewer(createOrderForm.anh_chuyen_khoan_2)" 
                                title="Nhấp để xem phóng to"
                              />
                              <button 
                                type="button" 
                                class="btn btn-icon btn-sm bg-white text-danger position-absolute top-0 end-0 m-1 rounded-circle shadow-sm border" 
                                @click.stop="createOrderForm.anh_chuyen_khoan_2 = ''" 
                                style="width: 24px; height: 24px; padding: 0; line-height: 1;" 
                                title="Xóa ảnh"
                              >
                                <i class="bx bx-trash" style="font-size: 13px;"></i>
                              </button>
                            </template>
                            <div v-else class="text-center text-muted">
                              <i class="bx bx-image-add fs-3 d-block text-secondary mb-1"></i>
                              <span style="font-size: 0.68rem;">Biên lai thu COD</span>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                      <!-- Cụm Tổng Cộng & Thu COD ở đáy -->
                      <div class="tx-summary-box mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                          <span class="fw-bold text-dark" style="font-size: 0.9rem;">Tổng Cộng</span>
                          <span class="fw-bold text-danger fs-5">{{ formatCurrency(createFormGrandTotal) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2" style="border-top: 1px dashed #fca5a5;">
                          <span class="text-dark fw-bold" style="font-size: 0.9rem;">Thu COD</span>
                          <span class="fw-bold fs-5" style="color: #0f172a;">
                            {{ formatCurrency(createFormRemainingCod) }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer tx-modal-footer bg-white border-top px-4 py-3 d-flex justify-content-end align-items-center flex-wrap gap-2">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                Đóng
              </button>
              <button 
                type="button" 
                class="btn btn-outline-primary shadow-sm"
                :disabled="isSubmittingCreateOrder"
                @click.prevent="submitCreateOrder('quote')"
              >
                <i class="bx bx-send"></i>
                <span>Lưu Báo Giá (Gửi Zalo)</span>
              </button>
              <button 
                type="button" 
                class="btn btn-primary shadow-sm"
                :disabled="isSubmittingCreateOrder"
                @click.prevent="submitCreateOrder('deposit')"
              >
                <span v-if="isSubmittingCreateOrder" class="spinner-border spinner-border-sm" role="status"></span>
                <i v-else class="bx bx-check-circle"></i>
                <span>Lên Đơn Trực Tiếp (Đang Xử Lý)</span>
              </button>
            </div>
          </form>

          <!-- Floating Part Autocomplete Dropdown (không bị cắt bởi overflow của table-responsive) -->
          <div
            v-if="partSearchDropdown.visible"
            class="tx-part-dropdown"
            :style="{
              top: partSearchDropdown.top + 'px',
              left: partSearchDropdown.left + 'px',
              width: partSearchDropdown.width + 'px'
            }"
          >
            <div v-if="filteredPartSuggestions.length > 0" class="tx-part-dropdown-list custom-scroll">
              <button
                v-for="(part, pIdx) in filteredPartSuggestions"
                :key="part.uid"
                type="button"
                class="tx-part-option"
                :class="{ active: pIdx === partSearchDropdown.highlightedIndex }"
                @mousedown.prevent="selectPartSuggestion(part)"
              >
                <div class="d-flex align-items-center justify-content-between gap-2 w-100">
                  <div class="text-truncate d-flex align-items-center">
                    <span
                      class="badge me-2"
                      :class="part.item_type === 'phu_tung' ? 'bg-label-info' : 'bg-label-secondary'"
                      style="font-size: 0.65rem;"
                    >{{ part.item_type === 'phu_tung' ? 'Phụ tùng' : 'Phổ thông' }}</span>
                    <span v-if="part.part_code" class="badge bg-label-primary font-monospace me-2">{{ part.part_code }}</span>
                    <span class="fw-semibold text-dark text-truncate">{{ part.part_name }}</span>
                  </div>
                  <span v-if="part.price > 0" class="fw-bold text-danger text-nowrap small">{{ formatCurrency(part.price) }}</span>
                  <span v-else class="text-muted text-nowrap" style="font-size: 0.74rem;">Tự nhập giá</span>
                </div>
              </button>
            </div>
            <div v-else class="px-3 py-2 text-muted small">
              <i class="bx bx-edit-alt me-1"></i>Không tìm thấy trong kho — bạn cứ nhập tay (VD: <code>MÃ - Tên sản phẩm</code> hoặc chỉ tên).
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import vSelect from '@vueform/multiselect';
import axiosClient from '../../../api/axiosClient';
import { useQuery, useQueryClient, useMutation } from '@tanstack/vue-query';
import { useAuthStore } from '../../../stores/authStore';
import { createToaster } from '../../../utils/notify';
import Swal from 'sweetalert2';
import { compressReceipt } from '../../../utils/imageOptimizer';
import { escapeHtml } from '../../../utils/sanitizeHtml';
import { isValidPhone, isValidEmail, validateImageFile } from '../../../utils/validators';

export default {
  name: "DonHang",
  components: {
    vSelect
  },
  setup() {
    const queryClient = useQueryClient();
    const authStore = useAuthStore();
    const toaster = createToaster({ position: "top-right", duration: 3000 });
    
    const { data: rawOrders, isFetching: isFetchingOrders } = useQuery({
      queryKey: ['don-hang'],
      queryFn: async () => {
        if (!navigator.onLine) {
           // window.alert("Bạn đang ngoại tuyến! Dữ liệu có thể không mới nhất.");
        }
        const res = await axiosClient.get('/admin/don-hang');
        return res.data;
      },
      staleTime: 1000 * 60 * 5
    });

    const { data: rawQuotes, isFetching: isFetchingQuotes } = useQuery({
      queryKey: ['yeu-cau-bao-gia'],
      queryFn: async () => {
        const res = await axiosClient.get('/admin/yeu-cau-bao-gia');
        return res.data;
      },
      staleTime: 1000 * 60 * 5
    });

    // Mutation: Xóa Báo Giá
    const deleteQuoteMutation = useMutation({
      mutationFn: async (id) => axiosClient.delete(`/admin/yeu-cau-bao-gia/${id}`),
      onError: (err, id, context) => {
      },
      onSettled: () => queryClient.invalidateQueries({ queryKey: ['yeu-cau-bao-gia'] })
    });

    // Mutation: Xóa Đơn Hàng
    const deleteOrderMutation = useMutation({
      mutationFn: async (id) => axiosClient.delete(`/admin/don-hang/${id}`),
      onError: (err, id, context) => {
      },
      onSettled: () => queryClient.invalidateQueries({ queryKey: ['don-hang'] })
    });

    // Mutation: Lưu Báo Giá
    const saveQuoteMutation = useMutation({
      mutationFn: async ({ id, payload }) => axiosClient.put(`/admin/yeu-cau-bao-gia/${id}`, payload),
      onError: (err, vars, context) => {
      },
      onSettled: () => queryClient.invalidateQueries({ queryKey: ['yeu-cau-bao-gia'] })
    });

    // Mutation: Lưu Đơn Hàng
    const saveOrderMutation = useMutation({
      mutationFn: async ({ id, payload }) => axiosClient.put(`/admin/don-hang/${id}`, payload),
      onError: (err, vars, context) => {
      },
      onSettled: () => queryClient.invalidateQueries({ queryKey: ['don-hang'] })
    });

    return { authStore, queryClient, rawOrders, rawQuotes, isFetchingOrders, isFetchingQuotes, deleteQuoteMutation, deleteOrderMutation, saveQuoteMutation, saveOrderMutation, toaster };
  },
  data() {
    return {
      isMutating: false,
      currentTab: 'all',
      searchQuery: '',
      typeFilter: 'all',
      selectedOrderIds: [],
      invoiceCreatedOrderIds: JSON.parse(localStorage.getItem('jpm_invoice_created_v2') || '[]'),
      isExportingPO: false,
      selectedQuote: null,
      selectedOrder: null,
      // Shipping Modal (Vận Đơn Giao Hàng)
      viettelPostOrder: null,
      viettelPostForm: {
        ma_van_don: "",
        ten_don_vi_van_chuyen: ""
      },
      isSavingViettelPost: false,
      // VietQR Modal
      adminVietQr: null,
      isLoadingQr: false,
      // Shipping Modal
      shippingOrder: null,
      shippingForm: {
        ten_nha_xe: "",
        bien_so_xe: "",
        ten_tai_xe: "",
        sdt_tai_xe: "",
        so_kien_hang: 1,
        dia_diem_tra_hang: "",
        notify_customer: true,
        notify_driver: true
      },
      isSendingShipping: false,
      // Receipt Viewer & Upload
      viewingReceiptImage: null,
      isUploadingReceipt: false,
      uploadingKey: '',
      // Lên đơn thủ công (Zalo / Tại quầy)
      isSubmittingCreateOrder: false,
      partsList: [],
      partSearchDropdown: {
        visible: false,
        rowIndex: -1,
        keyword: '',
        highlightedIndex: 0,
        top: 0,
        left: 0,
        width: 440
      },
      partBlurTimer: null,
      createOrderForm: {
        khach_hang_ten: '',
        khach_hang_sdt: '',
        khach_hang_email: '',
        dia_chi_giao_hang: '',
        ghi_chu_khach_hang: '',
        ghi_chu_zalo: '',
        ten_don_vi_van_chuyen: '',
        ma_van_don: '',
        phi_van_chuyen: 0,
        tien_coc_yeu_cau: 0,
        da_thu: 0,
        anh_chuyen_khoan: '',
        anh_chuyen_khoan_2: '',
        chi_tiet: [
          { search_text: '', item_type: 'custom', ten_phu_tung: '', ma_phu_tung: '', model_may: '', available_models: [], so_luong: 1, don_gia: 0 }
        ]
      }
    };
  },
  watch: {
    '$route.query.tab': {
      immediate: true,
      handler(newTab) {
        const validTabs = ['all', 'pending_quotes', 'quoted_quotes', 'processing', 'shipping', 'completed', 'cancelled'];
        if (newTab && validTabs.includes(String(newTab))) {
          this.currentTab = String(newTab);
        }
      }
    }
  },
  computed: {
    createFormSubtotal() {
      return (this.createOrderForm?.chi_tiet || []).reduce((sum, item) => {
        return sum + (Number(item.so_luong || 1) * Number(item.don_gia || 0));
      }, 0);
    },
    createFormGrandTotal() {
      return this.createFormSubtotal + Number(this.createOrderForm?.phi_van_chuyen || 0);
    },
    quoteGrandTotal() {
      if (!this.selectedQuote) return 0;
      const itemsTotal = this.calculateTotal(this.selectedQuote.items);
      const ship = this.selectedQuote.freight_collect ? 0 : (Number(this.selectedQuote.shipping_fee) || 0);
      return itemsTotal + ship;
    },
    orderGrandTotal() {
      if (!this.selectedOrder) return 0;
      const itemsTotal = this.calculateTotal(this.selectedOrder.items);
      const ship = this.selectedOrder.freight_collect ? 0 : (Number(this.selectedOrder.shipping_fee) || 0);
      return itemsTotal + ship;
    },
    isQuoteDepositExceeded() {
      return Boolean(this.selectedQuote) && Number(this.selectedQuote.deposit_required || 0) > this.quoteGrandTotal;
    },
    isOrderDepositExceeded() {
      return Boolean(this.selectedOrder) && Number(this.selectedOrder.deposit_required || 0) > this.orderGrandTotal;
    },
    isCreateDepositExceeded() {
      return Boolean(this.createOrderForm) && Number(this.createOrderForm.tien_coc_yeu_cau || 0) > this.createFormGrandTotal;
    },
    createFormRemainingCod() {
      const paidOrDeposit = Math.max(
        Number(this.createOrderForm?.da_thu || 0),
        Number(this.createOrderForm?.tien_coc_yeu_cau || 0)
      );
      const rem = this.createFormGrandTotal - paidOrDeposit;
      return rem > 0 ? rem : 0;
    },
    filteredPartSuggestions() {
      if (!this.partSearchDropdown.visible) return [];
      const kw = (this.partSearchDropdown.keyword || '').trim().toLowerCase();
      if (!kw) {
        return this.partsList.slice(0, 12);
      }
      const startsWithCode = [];
      const includesMatch = [];
      for (const p of this.partsList) {
        const code = (p.part_code || '').toLowerCase();
        const name = (p.part_name || '').toLowerCase();
        if (code.startsWith(kw)) {
          startsWithCode.push(p);
        } else if (code.includes(kw) || name.includes(kw)) {
          includesMatch.push(p);
        }
        if (startsWithCode.length + includesMatch.length >= 20) break;
      }
      return [...startsWithCode, ...includesMatch].slice(0, 15);
    },
    canViewOrders() {
      return this.authStore?.isAdmin || this.authStore?.hasPermission('Xem Đơn hàng');
    },
    canApproveOrders() {
      return this.authStore?.isAdmin || this.authStore?.hasPermission('Duyệt Đơn hàng');
    },
    canEditOrders() {
      return this.authStore?.isAdmin || this.authStore?.hasPermission('Sửa Đơn hàng');
    },
    canDeleteOrders() {
      return this.authStore?.isAdmin || this.authStore?.hasPermission('Xóa Đơn hàng');
    },
    canProcessOrders() {
      return this.authStore?.isAdmin || this.canApproveOrders || this.canEditOrders;
    },
    canSendQuote() {
      if (!this.selectedQuote) return false;
      // Nếu đã lưu hoặc đã gửi báo giá trước đó (status >= 1)
      if (this.selectedQuote.status >= 1) return true;
      // Đối với yêu cầu mới (status = 0): Chỉ hiển thị khi đã định giá TOÀN BỘ phụ tùng (> 0) và đã xác định cước vận chuyển
      const items = this.selectedQuote.items || [];
      if (items.length === 0) return false;
      const allItemsPriced = items.every(item => Number(item.price) > 0);
      const hasShipping = (this.selectedQuote.shipping_fee > 0) || Boolean(this.selectedQuote.freight_collect);
      return allItemsPriced && hasShipping;
    },
    // Báo giá đã phát hành cho khách (status >= 1) sẽ khóa chỉnh sửa giá, phí vận chuyển, tiền cọc và thông tin đơn
    isQuoteReadOnly() {
      return !this.canProcessOrders || !this.selectedQuote || Number(this.selectedQuote.status) >= 1;
    },
    isQuoteReceiptReadOnly() {
      return !this.canProcessOrders || !this.selectedQuote || Number(this.selectedQuote.status) === 0 || Number(this.selectedQuote.status) >= 3;
    },
    isOrderReadOnly() {
      return !this.canProcessOrders || (this.selectedOrder && this.selectedOrder.status >= 3);
    },
    // Đơn hàng khi đã xác nhận lên đơn (status >= 1) hoặc khách đã báo chuyển khoản cọc sẽ khóa giá/phí/cọc
    isOrderInfoReadOnly() {
      return !this.canProcessOrders || !this.selectedOrder || Number(this.selectedOrder.status) >= 1 || Boolean(this.selectedOrder.da_bao_chuyen_khoan);
    },
    // Địa chỉ giao hàng vẫn cho phép chỉnh sửa trước khi xuất kho giao hàng (Chờ cọc / Đang xử lý)
    isOrderAddressReadOnly() {
      return !this.canProcessOrders || !this.selectedOrder || Number(this.selectedOrder.status) >= 2;
    },
    hasDraftOrderShipping() {
      if (!this.selectedOrder) return false;
      return Boolean(
        String(this.selectedOrder.ten_don_vi_van_chuyen || '').trim() ||
        String(this.selectedOrder.ma_van_don || '').trim()
      );
    },
    hasOrderInvoice() {
      if (!this.selectedOrder) return false;
      if (Number(this.selectedOrder.status) >= 2) return true;
      const savedCarrier = String(this.selectedOrder._savedCarrier || '').trim();
      const savedTracking = String(this.selectedOrder._savedTracking || '').trim();
      if (!savedCarrier && !savedTracking) return false;
      const id = this.selectedOrder.id;
      return (
        Boolean(savedCarrier && savedTracking) ||
        (Array.isArray(this.invoiceCreatedOrderIds) && this.invoiceCreatedOrderIds.includes(id))
      );
    },
    selectableProcessingOrderIds() {
      if (this.currentTab !== 'processing') return [];
      return (this.filteredTabList || [])
        .filter(item => item._type === 'order')
        .map(item => item.id);
    },
    isAllProcessingSelected() {
      const ids = this.selectableProcessingOrderIds;
      return ids.length > 0 && ids.every(id => this.selectedOrderIds.includes(id));
    },
    // Khu vực biên lai chuyển tiền chỉ khóa khi đơn đã hoàn thành (status 3) hoặc đã hủy (status 4)
    isOrderReceiptReadOnly() {
      return !this.canProcessOrders || !this.selectedOrder || Number(this.selectedOrder.status) >= 3;
    },

    // Tập hợp toàn bộ báo giá đã sinh ra Đơn Hàng chính thức (status >= 1: Đang xử lý / Đang giao / Hoàn thành / Đã hủy)
    // Khi một YCBG đã chuyển sang DonHang, chỉ DonHang đó được hiển thị ở tab tương ứng (không bao giờ hiện bóng YCBG ở tab khác)
    graduatedQuoteLookup() {
      const ids = new Set();
      const codes = new Set();
      this.orders
        .filter(o => Number(o.status) >= 1)
        .forEach(o => {
          if (o.quote_id) ids.add(Number(o.quote_id));
          if (o.quote_code) codes.add(o.quote_code);
          else if (o.customer_notes) {
            const m = o.customer_notes.match(/YCBG-[^\s|\]]+/);
            if (m) codes.add(m[0]);
          }
        });
      return { ids, codes };
    },

    // PIPELINE LISTS
    pendingQuotes() {
      const { ids, codes } = this.graduatedQuoteLookup;
      return this.quotes
        .filter(q => q.status === 0 && !ids.has(Number(q.id)) && !codes.has(q.code))
        .map(q => ({ ...q, _type: 'quote' }))
        .sort((a, b) => b.id - a.id);
    },
    quotedQuotes() {
      const { ids, codes } = this.graduatedQuoteLookup;
      const list = [];
      const quoteCodes = new Set();
      const quoteIds = new Set();
      this.quotes
        .filter(q => q.status === 1 && !ids.has(Number(q.id)) && !codes.has(q.code))
        .forEach(q => {
          list.push({ ...q, _type: 'quote' });
          quoteCodes.add(q.code);
          quoteIds.add(Number(q.id));
        });
      this.orders
        .filter(o => o.status === 0)
        .forEach(o => {
          const matchQuote =
            (o.quote_id && quoteIds.has(Number(o.quote_id))) ||
            (o.quote_code && quoteCodes.has(o.quote_code)) ||
            (o.customer_notes && Array.from(quoteCodes).some(code => o.customer_notes.includes(code)));
          if (!matchQuote) {
            list.push({ ...o, _type: 'order' });
          }
        });
      return list.sort((a, b) => {
        const aRep = a.da_bao_chuyen_khoan && Number((a._type === 'quote' ? a.da_thu : a.paid_amount) || 0) <= 0 ? 1 : 0;
        const bRep = b.da_bao_chuyen_khoan && Number((b._type === 'quote' ? b.da_thu : b.paid_amount) || 0) <= 0 ? 1 : 0;
        if (aRep !== bRep) return bRep - aRep;
        return b.id - a.id;
      });
    },
    processingOrders() {
      const { ids, codes } = this.graduatedQuoteLookup;
      const list = [];
      this.orders.filter(o => o.status === 1).forEach(o => {
        list.push({ ...o, _type: 'order' });
      });
      // Chỉ giữ các phiếu YCBG (status 2) cũ chưa có DonHang liên kết ở bất kỳ trạng thái nào (>= 1)
      this.quotes.filter(q => q.status === 2).forEach(q => {
        if (!ids.has(Number(q.id)) && !codes.has(q.code)) {
          list.push({ ...q, _type: 'quote' });
        }
      });
      return list.sort((a, b) => {
        const aRep = a.da_bao_chuyen_khoan && Number((a._type === 'quote' ? a.da_thu : a.paid_amount) || 0) <= 0 ? 1 : 0;
        const bRep = b.da_bao_chuyen_khoan && Number((b._type === 'quote' ? b.da_thu : b.paid_amount) || 0) <= 0 ? 1 : 0;
        if (aRep !== bRep) return bRep - aRep;
        return b.id - a.id;
      });
    },
    shippingOrders() {
      const list = [];
      this.orders.filter(o => o.status === 2).forEach(o => {
        list.push({ ...o, _type: 'order' });
      });
      return list.sort((a, b) => {
        const aRep = a.da_bao_chuyen_khoan && Number((a._type === 'quote' ? a.da_thu : a.paid_amount) || 0) <= 0 ? 1 : 0;
        const bRep = b.da_bao_chuyen_khoan && Number((b._type === 'quote' ? b.da_thu : b.paid_amount) || 0) <= 0 ? 1 : 0;
        if (aRep !== bRep) return bRep - aRep;
        return b.id - a.id;
      });
    },
    completedOrders() {
      const { ids, codes } = this.graduatedQuoteLookup;
      const list = [];
      // Ưu tiên hiển thị Đơn Hàng chính thức (DH-...) để giữ đủ thông tin vận chuyển, biên lai & hóa đơn
      this.orders.filter(o => o.status === 3).forEach(o => {
        list.push({ ...o, _type: 'order' });
      });
      this.quotes.filter(q => q.status === 4).forEach(q => {
        if (!ids.has(Number(q.id)) && !codes.has(q.code)) {
          list.push({ ...q, _type: 'quote' });
        }
      });
      return list.sort((a, b) => {
        const aTs = a.created_at_ts || 0;
        const bTs = b.created_at_ts || 0;
        if (bTs !== aTs) return bTs - aTs;
        return b.id - a.id;
      });
    },
    cancelledItems() {
      const { ids, codes } = this.graduatedQuoteLookup;
      const list = [];
      this.orders.filter(o => o.status === 4).forEach(o => {
        list.push({ ...o, _type: 'order' });
      });
      this.quotes.filter(q => q.status === 3).forEach(q => {
        if (!ids.has(Number(q.id)) && !codes.has(q.code)) {
          list.push({ ...q, _type: 'quote' });
        }
      });
      return list.sort((a, b) => {
        const aTs = a.created_at_ts || 0;
        const bTs = b.created_at_ts || 0;
        if (bTs !== aTs) return bTs - aTs;
        return b.id - a.id;
      });
    },
    allTransactionsList() {
      // Hợp nhất đúng các bản ghi đại diện từ từng giai đoạn để không bao giờ bị trùng dòng YCBG + DH
      const combined = [
        ...this.pendingQuotes,
        ...this.quotedQuotes,
        ...this.processingOrders,
        ...this.shippingOrders,
        ...this.completedOrders,
        ...this.cancelledItems
      ];
      const seen = new Set();
      const deduped = combined.filter(item => {
        const key = `${item._type}_${item.id}`;
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
      });
      return deduped.sort((a, b) => {
        const aRep = a.da_bao_chuyen_khoan && Number((a._type === 'quote' ? a.da_thu : a.paid_amount) || 0) <= 0 ? 1 : 0;
        const bRep = b.da_bao_chuyen_khoan && Number((b._type === 'quote' ? b.da_thu : b.paid_amount) || 0) <= 0 ? 1 : 0;
        if (aRep !== bRep) return bRep - aRep;
        const aTs = a.created_at_ts || 0;
        const bTs = b.created_at_ts || 0;
        if (bTs !== aTs) return bTs - aTs;
        return b.id - a.id;
      });
    },

    // COUNTS
    countPendingQuotes() {
      return this.pendingQuotes.length;
    },
    countQuotedQuotes() {
      return this.quotedQuotes.length;
    },
    countReportedDeposits() {
      return this.quotedQuotes.filter(
        item => item.da_bao_chuyen_khoan && Number((item._type === 'quote' ? item.da_thu : item.paid_amount) || 0) <= 0
      ).length;
    },
    countProcessing() {
      return this.processingOrders.length;
    },
    countShipping() {
      return this.shippingOrders.length;
    },
    countCompleted() {
      return this.completedOrders.length;
    },
    countCancelled() {
      return this.cancelledItems.length;
    },
    countAll() {
      return this.allTransactionsList.length;
    },

    // ACTIVE TAB DATA
    currentTabList() {
      switch (this.currentTab) {
        case 'pending_quotes':
          return this.pendingQuotes;
        case 'quoted_quotes':
          return this.quotedQuotes;
        case 'processing':
          return this.processingOrders;
        case 'shipping':
          return this.shippingOrders;
        case 'completed':
          return this.completedOrders;
        case 'cancelled':
          return this.cancelledItems;
        case 'all':
          return this.allTransactionsList;
        default:
          return [];
      }
    },
    filteredTabList() {
      let list = this.currentTabList;
      if (this.typeFilter && this.typeFilter !== 'all') {
        list = list.filter(item => item._type === this.typeFilter);
      }
      if (this.searchQuery) {
        const s = this.searchQuery.toLowerCase().trim();
        list = list.filter(item => 
          (item.code && String(item.code).toLowerCase().includes(s)) ||
          (item.customer_name && String(item.customer_name).toLowerCase().includes(s)) ||
          (item.customer_phone && String(item.customer_phone).includes(s))
        );
      }
      return list;
    },

    // DYNAMIC TAB METADATA
    tabTitle() {
      switch (this.currentTab) {
        case 'pending_quotes': return 'Danh Sách Yêu Cầu Chờ Báo Giá';
        case 'quoted_quotes': return 'Danh Sách Đang Chờ Khách Chốt Giá & Cọc';
        case 'processing': return 'Đơn Hàng Đang Xử Lý';
        case 'shipping': return 'Đơn Hàng Đang Vận Chuyển';
        case 'completed': return 'Danh Sách Đơn Hàng Hoàn Thành';
        case 'cancelled': return 'Danh Sách Giao Dịch Đã Hủy';
        case 'all': return 'Toàn Bộ Giao Dịch & Báo Giá';
        default: return 'Danh Sách Giao Dịch';
      }
    },
    tabIcon() {
      switch (this.currentTab) {
        case 'pending_quotes': return 'bx bx-time-five';
        case 'quoted_quotes': return 'bx bx-send';
        case 'processing': return 'bx bx-package';
        case 'shipping': return 'bx bxs-truck';
        case 'completed': return 'bx bx-check-circle';
        case 'cancelled': return 'bx bx-x-circle';
        case 'all': return 'bx bx-list-ul';
        default: return 'bx bx-receipt';
      }
    },
    tabDescription() {
      switch (this.currentTab) {
        case 'pending_quotes': return 'Khách hàng vừa gửi yêu cầu, cần nhân sự kinh doanh kiểm tra linh kiện và gửi giá';
        case 'quoted_quotes': return 'Báo giá đã hoàn tất gửi cho khách, đang chờ khách phản hồi hoặc đặt cọc giữ hàng';
        case 'processing': return 'Đơn hàng đã nhận cọc, đang gom phụ tùng, đóng kiện xuất kho hoặc lên đơn Nhật';
        case 'shipping': return 'Đơn hàng đã bàn giao cho bên vận chuyển (ViettelPost / Chành xe), đang trên đường giao tới khách';
        case 'completed': return 'Đơn hàng khách đã nhận thành công và đối soát thanh toán đủ 100%';
        case 'cancelled': return 'Các yêu cầu báo giá hoặc đơn hàng đã bị khách hủy hoặc nhân viên hủy bỏ';
        case 'all': return 'Tra cứu tổng thể lịch sử giao dịch và yêu cầu báo giá trên toàn hệ thống';
        default: return '';
      }
    },

    quotes() {
      return (this.rawQuotes || []).map(item => {
        const d = new Date(item.created_at);
        return {
          id: item.id,
          code: item.ma_yeu_cau,
          status: item.trang_thai,
          total_amount: item.tong_tien,
          shipping_fee: Number(item.phi_van_chuyen) || 0,
          freight_collect: item.khach_tu_tra_cuoc == 1,
          deposit_required: Number(item.tien_coc_yeu_cau) || 0,
          da_thu: Number(item.da_thu) || 0,
          created_at_ts: d.getTime() || 0,
          date: d.toLocaleDateString('vi-VN'),
          time: d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
          customer_name: item.khach_hang_ten || 'Khách Vãng Lai',
          customer_phone: item.khach_hang_sdt || '',
          customer_email: item.khach_hang_email || '',
          customer_notes: item.ghi_chu_khach_hang || '',
          zalo_notes: item.ghi_chu_zalo || '',
          token: item.token,
          ma_van_don: item.ma_van_don || '',
          ten_don_vi_van_chuyen: item.ten_don_vi_van_chuyen || '',
          address: item.dia_chi_giao_hang || item.dia_chi_text || (item.dia_chi ? item.dia_chi.dia_chi_cu_the : '') || '',
          receipt_image: item.anh_chuyen_khoan || '',
          receipt_image_2: item.anh_chuyen_khoan_2 || '',
          khach_da_chot: Boolean(item.khach_da_chot),
          thoi_gian_khach_chot: item.thoi_gian_khach_chot || null,
          da_bao_chuyen_khoan: Boolean(item.da_bao_chuyen_khoan),
          thoi_gian_bao_coc: item.thoi_gian_bao_coc || null,
          items: (item.chi_tiet || []).map(i => ({
            id: i.id,
            part_name: i.ten_phu_tung || '',
            part_code: i.ma_phu_tung || '',
            model_may: i.model_may || '',
            qty: i.so_luong || 0,
            price: Number(i.don_gia || 0)
          }))
        };
      });
    },
    orders() {
      const quotesByCode = {};
      const quotesById = {};
      (this.rawQuotes || []).forEach(q => {
        if (q.ma_yeu_cau) quotesByCode[q.ma_yeu_cau] = q;
        if (q.id) quotesById[q.id] = q;
      });
      return (this.rawOrders || []).map(item => {
        const d = new Date(item.created_at);
        const matchedCode = item.quote_code
          || item.yeu_cau_bao_gia?.ma_yeu_cau
          || (item.ghi_chu_khach_hang ? item.ghi_chu_khach_hang.match(/YCBG-[^\s|\]]+/)?.[0] : null)
          || null;
        const linkedQuote = (item.yeu_cau_bao_gia_id ? quotesById[item.yeu_cau_bao_gia_id] : null)
          || (matchedCode ? quotesByCode[matchedCode] : null)
          || null;
        return {
          id: item.id,
          code: item.ma_don_hang,
          quote_id: item.quote_id || item.yeu_cau_bao_gia_id || linkedQuote?.id || null,
          quote_code: matchedCode || linkedQuote?.ma_yeu_cau || null,
          quote_token: item.quote_token || item.yeu_cau_bao_gia?.token || linkedQuote?.token || null,
          status: item.trang_thai,
          payment_status: item.trang_thai_thanh_toan || 0,
          order_type: item.loai_don || 'b2c',
          total_amount: item.tong_tien,
          shipping_fee: Number(item.phi_van_chuyen) || 0,
          freight_collect: item.khach_tu_tra_cuoc == 1,
          deposit_required: Number(item.tien_coc_yeu_cau) || 0,
          paid_amount: Number(item.da_thu) || 0,
          ma_van_don: item.ma_van_don || '',
          ten_don_vi_van_chuyen: item.ten_don_vi_van_chuyen || '',
          created_at_ts: d.getTime() || 0,
          date: d.toLocaleDateString('vi-VN'),
          time: d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }),
          customer_name: item.khach_hang_ten || item.khach_hang?.ho_ten || 'Khách Lẻ',
          customer_phone: item.khach_hang_sdt || item.khach_hang?.so_dien_thoai || '',
          customer_email: item.khach_hang_email || item.khach_hang?.user?.email || '',
          customer_notes: item.ghi_chu_khach_hang || '',
          address: item.dia_chi_text || (item.dia_chi ? item.dia_chi.dia_chi_cu_the : '') || '',
          receipt_image: item.anh_chuyen_khoan || '',
          receipt_image_2: item.anh_chuyen_khoan_2 || '',
          khach_da_chot: Boolean(item.khach_da_chot),
          thoi_gian_khach_chot: item.thoi_gian_khach_chot || null,
          da_bao_chuyen_khoan: Boolean(item.da_bao_chuyen_khoan),
          thoi_gian_bao_coc: item.thoi_gian_bao_coc || null,
          items: (item.chi_tiet || []).map(i => ({
            id: i.id,
            part_name: i.ten_phu_tung || (i.phu_tung ? i.phu_tung.ten_phu_tung : (i.san_pham ? i.san_pham.ten_san_pham : 'Sản phẩm ID: ' + i.id_san_pham)),
            part_code: i.ma_phu_tung || (i.phu_tung ? i.phu_tung.ma_phu_tung : (i.san_pham ? i.san_pham.ma_san_pham : (i.loai_san_pham === 'phu_tung' ? 'PT-' + i.id_san_pham : 'SP-' + i.id_san_pham))),
            model_may: i.model_may || '',
            qty: i.so_luong || 0,
            price: Number(i.don_gia || 0),
            in_stock: Number(i.phu_tung ? i.phu_tung.so_luong_ton : (i.san_pham ? i.san_pham.so_luong_ton : 0)) >= Number(i.so_luong || 0)
          }))
        };
      });
    },
    
    
  },
  methods: {
    switchTab(tabKey) {
      this.currentTab = tabKey;
      this.selectedOrderIds = [];
    },
    toggleSelectAllProcessing() {
      const ids = this.selectableProcessingOrderIds;
      if (this.isAllProcessingSelected) {
        this.selectedOrderIds = this.selectedOrderIds.filter(id => !ids.includes(id));
      } else {
        this.selectedOrderIds = Array.from(new Set([...this.selectedOrderIds, ...ids]));
      }
    },
    refreshData() {
      this.queryClient.invalidateQueries({ queryKey: ['yeu-cau-bao-gia'] });
      this.queryClient.invalidateQueries({ queryKey: ['don-hang'] });
    },
    openCreateOrderModal() {
      this.resetCreateOrderForm();
      this.fetchPartsForCreateOrder();
      // eslint-disable-next-line no-undef
      const modalEl = document.getElementById('createOrderModal');
      if (modalEl) {
        // eslint-disable-next-line no-undef
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
      }
    },
    resetCreateOrderForm() {
      this.closePartDropdown();
      this.createOrderForm = {
        khach_hang_ten: '',
        khach_hang_sdt: '',
        khach_hang_email: '',
        dia_chi_giao_hang: '',
        ghi_chu_khach_hang: '',
        ghi_chu_zalo: '',
        ten_don_vi_van_chuyen: '',
        ma_van_don: '',
        phi_van_chuyen: 0,
        tien_coc_yeu_cau: 0,
        da_thu: 0,
        anh_chuyen_khoan: '',
        anh_chuyen_khoan_2: '',
        chi_tiet: [
          { search_text: '', item_type: 'custom', ten_phu_tung: '', ma_phu_tung: '', model_may: '', available_models: [], so_luong: 1, don_gia: 0 }
        ]
      };
    },
    async fetchPartsForCreateOrder() {
      if (this.partsList.length === 0) {
        try {
          const [partsRes, productsRes] = await Promise.all([
            axiosClient.get('/admin/phu-tung?all=true').catch(() => null),
            axiosClient.get('/admin/san-pham?all=true').catch(() => null)
          ]);
          const partsData = partsRes?.data?.data || partsRes?.data || [];
          const productsData = productsRes?.data?.data || productsRes?.data || [];

          const mappedParts = (Array.isArray(partsData) ? partsData : [])
            .filter(p => Number(p.trang_thai ?? 1) === 1)
            .map(p => ({
              uid: `pt_${p.id}`,
              item_type: 'phu_tung',
              part_name: p.ten_phu_tung,
              part_code: p.ma_phu_tung || '',
              price: p.is_gia_lien_he ? 0 : Number(p.gia_ban || 0),
              models: Array.isArray(p.models) ? p.models : []
            }));

          const mappedProducts = (Array.isArray(productsData) ? productsData : [])
            .filter(s => Number(s.trang_thai ?? 1) === 1)
            .map(s => ({
              uid: `sp_${s.id}`,
              item_type: 'san_pham',
              part_name: s.ten_san_pham,
              part_code: s.ma_san_pham || '',
              price: s.is_gia_lien_he ? 0 : Number(s.gia_ban || 0),
              models: []
            }));

          this.partsList = [...mappedParts, ...mappedProducts];
        } catch (e) {
          console.error("Lỗi tải danh sách sản phẩm/phụ tùng:", e);
        }
      }
    },
    openPartDropdown(rowIndex, event) {
      if (this.partBlurTimer) {
        clearTimeout(this.partBlurTimer);
        this.partBlurTimer = null;
      }
      const el = event?.currentTarget || event?.target;
      const rect = el ? el.getBoundingClientRect() : null;
      const row = this.createOrderForm?.chi_tiet?.[rowIndex];
      this.partSearchDropdown = {
        visible: true,
        rowIndex,
        keyword: row?.search_text || '',
        highlightedIndex: 0,
        top: rect ? rect.bottom + 4 : 0,
        left: rect ? rect.left : 0,
        width: rect ? Math.max(rect.width, 440) : 440
      };
    },
    onPartInput(rowIndex, event) {
      const el = event?.target;
      const rect = el ? el.getBoundingClientRect() : null;
      const row = this.createOrderForm?.chi_tiet?.[rowIndex];
      if (row) {
        row.item_type = 'custom';
        row.ma_phu_tung = '';
        row.ten_phu_tung = '';
        row.available_models = [];
      }
      this.partSearchDropdown = {
        visible: true,
        rowIndex,
        keyword: el?.value || '',
        highlightedIndex: 0,
        top: rect ? rect.bottom + 4 : this.partSearchDropdown.top,
        left: rect ? rect.left : this.partSearchDropdown.left,
        width: rect ? Math.max(rect.width, 440) : this.partSearchDropdown.width
      };
    },
    onPartKeydown(event) {
      if (!this.partSearchDropdown.visible) return;
      const list = this.filteredPartSuggestions;
      if (event.key === 'Escape') {
        this.closePartDropdown();
        return;
      }
      if (list.length === 0) return;
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        this.partSearchDropdown.highlightedIndex =
          (this.partSearchDropdown.highlightedIndex + 1) % list.length;
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        this.partSearchDropdown.highlightedIndex =
          (this.partSearchDropdown.highlightedIndex - 1 + list.length) % list.length;
      } else if (event.key === 'Enter') {
        event.preventDefault();
        const picked = list[this.partSearchDropdown.highlightedIndex] || list[0];
        if (picked) this.selectPartSuggestion(picked);
      }
    },
    selectPartSuggestion(part) {
      const idx = this.partSearchDropdown.rowIndex;
      const row = this.createOrderForm?.chi_tiet?.[idx];
      if (row && part) {
        row.item_type = part.item_type || 'phu_tung';
        row.ma_phu_tung = part.part_code || '';
        row.ten_phu_tung = part.part_name || '';
        row.search_text = part.part_code ? `${part.part_code} - ${part.part_name}` : (part.part_name || '');
        row.available_models = Array.isArray(part.models) ? part.models : [];
        if (row.item_type === 'san_pham') {
          row.model_may = '';
        } else if (row.available_models.length === 1 && !row.model_may) {
          row.model_may = row.available_models[0];
        }
        if (part.price > 0) {
          row.don_gia = part.price;
        }
      }
      this.closePartDropdown();
    },
    scheduleClosePartDropdown() {
      this.partBlurTimer = setTimeout(() => {
        this.closePartDropdown();
      }, 160);
    },
    closePartDropdown() {
      if (this.partSearchDropdown) {
        this.partSearchDropdown.visible = false;
        this.partSearchDropdown.rowIndex = -1;
      }
    },
    addCreateOrderItem() {
      this.createOrderForm.chi_tiet.push({
        search_text: '',
        item_type: 'custom',
        ten_phu_tung: '',
        ma_phu_tung: '',
        model_may: '',
        available_models: [],
        so_luong: 1,
        don_gia: 0
      });
    },
    removeCreateOrderItem(index) {
      if (this.createOrderForm.chi_tiet.length <= 1) {
        this.createOrderForm.chi_tiet = [{ search_text: '', item_type: 'custom', ten_phu_tung: '', ma_phu_tung: '', model_may: '', available_models: [], so_luong: 1, don_gia: 0 }];
      } else {
        this.createOrderForm.chi_tiet.splice(index, 1);
      }
    },
    resolveCreateItemFields(item) {
      if (item.item_type && item.item_type !== 'custom' && item.ten_phu_tung) {
        return {
          ten_phu_tung: item.ten_phu_tung.trim(),
          ma_phu_tung: item.ma_phu_tung?.trim() || 'N/A',
          model_may: item.item_type === 'san_pham' ? null : (item.model_may?.trim() || null)
        };
      }
      const raw = (item.search_text || '').trim();
      if (!raw) {
        return { ten_phu_tung: '', ma_phu_tung: 'N/A', model_may: null };
      }
      const dashIdx = raw.indexOf(' - ');
      if (dashIdx > 0 && dashIdx < 40) {
        const codePart = raw.slice(0, dashIdx).trim();
        const namePart = raw.slice(dashIdx + 3).trim();
        if (codePart && namePart) {
          return {
            ten_phu_tung: namePart,
            ma_phu_tung: codePart,
            model_may: item.model_may?.trim() || null
          };
        }
      }
      return {
        ten_phu_tung: raw,
        ma_phu_tung: item.ma_phu_tung?.trim() || 'N/A',
        model_may: item.model_may?.trim() || null
      };
    },
    setDepositPercent(percent) {
      const sub = this.createFormSubtotal;
      this.createOrderForm.tien_coc_yeu_cau = Math.round((sub * percent) / 100);
      if (this.createOrderForm.da_thu === 0) {
        this.createOrderForm.da_thu = this.createOrderForm.tien_coc_yeu_cau;
      }
    },
    async handleUploadCreateReceipt(e, key) {
      const file = e.target.files?.[0];
      if (!file) return;

      const check = validateImageFile(file, { maxSizeMB: 5 });
      if (!check.valid) {
        this.toaster.warning(check.message);
        if (e.target) e.target.value = '';
        return;
      }

      let uploadFile = file;
      try {
        const { file: optimizedFile } = await compressReceipt(file);
        uploadFile = optimizedFile;
      } catch (compErr) {
        this.toaster.error('Không thể xử lý tệp ảnh biên lai. Vui lòng chọn ảnh JPG, PNG hoặc WebP hợp lệ.');
        if (e.target) e.target.value = '';
        return;
      }

      const formData = new FormData();
      formData.append('file', uploadFile);
      try {
        const res = await axiosClient.post('/admin/sales/upload-bien-lai', formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });
        const url = res.data?.url || res.url;
        if (url) {
          if (key === 'anh_chuyen_khoan') {
            this.createOrderForm.anh_chuyen_khoan = url;
          } else {
            this.createOrderForm.anh_chuyen_khoan_2 = url;
          }
          this.toaster.success('Đã tải ảnh biên lai.');
        }
      } catch (err) {
        this.toaster.error(err?.response?.data?.message || 'Không thể tải ảnh biên lai. Vui lòng thử lại.');
      } finally {
        if (e.target) e.target.value = '';
      }
    },
    async submitCreateOrder(actionType) {
      if (this.isSubmittingCreateOrder) return;
      if (!this.createOrderForm.khach_hang_ten?.trim()) {
        this.toaster.warning('Vui lòng nhập họ tên khách hàng.');
        return;
      }
      if (!this.createOrderForm.khach_hang_sdt?.trim()) {
        this.toaster.warning('Vui lòng nhập số điện thoại.');
        return;
      }
      if (!isValidPhone(this.createOrderForm.khach_hang_sdt)) {
        this.toaster.warning('Số điện thoại không hợp lệ (9–11 chữ số).');
        return;
      }
      const trimmedEmail = this.createOrderForm.khach_hang_email?.trim() || '';
      if (trimmedEmail && !isValidEmail(trimmedEmail)) {
        this.toaster.warning('Email khách hàng không đúng định dạng.');
        return;
      }
      const resolvedItems = (this.createOrderForm.chi_tiet || [])
        .map(item => ({
          ...this.resolveCreateItemFields(item),
          so_luong: Math.max(1, Math.floor(Number(item.so_luong) || 1)),
          don_gia: Math.max(0, Number(item.don_gia) || 0)
        }))
        .filter(item => item.ten_phu_tung && item.ten_phu_tung.trim());
      if (resolvedItems.length === 0) {
        this.toaster.warning('Vui lòng nhập ít nhất 1 sản phẩm hoặc phụ tùng.');
        return;
      }

      const shippingFee = Math.max(0, Number(this.createOrderForm.phi_van_chuyen) || 0);
      this.createOrderForm.phi_van_chuyen = shippingFee;

      let targetStatus = 0;
      const depRequired = Math.max(0, Number(this.createOrderForm.tien_coc_yeu_cau) || 0);
      if (depRequired < 0 || depRequired > this.createFormGrandTotal) {
        this.toaster.warning(`Số tiền cọc yêu cầu không được vượt quá tổng đơn (${this.formatCurrency(this.createFormGrandTotal)}).`);
        return;
      }
      if ((actionType === 'quote' || actionType === 'quoted' || actionType === 'deposit') && this.createFormSubtotal <= 0) {
        this.toaster.warning('Vui lòng nhập đơn giá cho sản phẩm hoặc phụ tùng.');
        return;
      }
      let daThuValue = Math.max(0, Number(this.createOrderForm.da_thu) || 0);
      if (actionType === 'deposit') {
        targetStatus = 2; // Đã Cọc & Xử Lý
        daThuValue = depRequired > 0 ? depRequired : this.createFormGrandTotal;
      } else if (daThuValue > 0) {
        targetStatus = 2; // Đã Cọc & Xử Lý
      } else if (actionType === 'quote' || actionType === 'quoted') {
        targetStatus = 1; // Đã Báo Giá
      }

      const payload = {
        khach_hang_ten: this.createOrderForm.khach_hang_ten.trim(),
        khach_hang_sdt: this.createOrderForm.khach_hang_sdt.trim(),
        khach_hang_email: trimmedEmail || null,
        dia_chi_giao_hang: this.createOrderForm.dia_chi_giao_hang?.trim() || null,
        ghi_chu_khach_hang: this.createOrderForm.ghi_chu_khach_hang?.trim() || null,
        ghi_chu_zalo: this.createOrderForm.ghi_chu_zalo?.trim() || null,
        ten_don_vi_van_chuyen: this.createOrderForm.ten_don_vi_van_chuyen?.trim() || null,
        ma_van_don: this.createOrderForm.ma_van_don?.trim() || null,
        phi_van_chuyen: shippingFee,
        tien_coc_yeu_cau: depRequired,
        da_thu: daThuValue,
        anh_chuyen_khoan: this.createOrderForm.anh_chuyen_khoan || null,
        anh_chuyen_khoan_2: this.createOrderForm.anh_chuyen_khoan_2 || null,
        trang_thai: targetStatus,
        chi_tiet: resolvedItems
      };

      this.isSubmittingCreateOrder = true;
      try {
        await axiosClient.post('/admin/yeu-cau-bao-gia', payload);
        this.toaster.success(targetStatus === 2 ? 'Đã lên đơn hàng và chuyển sang tab Đang Xử Lý.' : 'Đã tạo yêu cầu báo giá.');
        
        // eslint-disable-next-line no-undef
        const modalEl = document.getElementById('createOrderModal');
        if (modalEl) {
          // eslint-disable-next-line no-undef
          const modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        }

        this.refreshData();

        if (targetStatus === 2) {
          this.switchTab('processing');
        } else if (targetStatus === 1) {
          this.switchTab('quoted_quotes');
        } else {
          this.switchTab('pending_quotes');
        }
      } catch (err) {
        console.error("Lỗi khi tạo đơn:", err);
        this.toaster.error(err.response?.data?.message || 'Có lỗi xảy ra khi tạo đơn hàng!');
      } finally {
        this.isSubmittingCreateOrder = false;
      }
    },
    async copyQuoteLink(item) {
      if (!item) return;
      const isQuote = item._type === 'quote' || (item.code && String(item.code).startsWith('YCBG'));
      if (isQuote) {
        if (item.status === 0 && this.selectedQuote && this.selectedQuote.id === item.id) {
          const saved = await this.saveQuoteSilent();
          if (!saved) return;
          item = this.selectedQuote;
        }
        if (!item.token) {
          this.toaster.warning('Báo giá này chưa có liên kết tra cứu.');
          return;
        }
        const link = `${window.location.origin}/bao-gia/${item.token}`;
        navigator.clipboard.writeText(link).then(() => {
          this.toaster.success('Đã sao chép liên kết báo giá.');
        });
      } else {
        const phone = item.customer_phone || '';
        const link = `${window.location.origin}/don-hang/${item.code}${phone ? '?phone=' + encodeURIComponent(phone) : ''}`;
        navigator.clipboard.writeText(link).then(() => {
          this.toaster.success('Đã sao chép liên kết hóa đơn đơn hàng gửi khách.');
        });
      }
    },
    quickOpenZalo(item) {
      const phone = (item.customer_phone || '').replace(/[^0-9]/g, '');
      if (!phone) {
        this.toaster.warning('Khách hàng chưa có số điện thoại để gửi Zalo.');
        return;
      }
      const link = item.token ? `${window.location.origin}/bao-gia/${item.token}` : '';
      const total = (item.items && item.items.length > 0) ? this.calculateTotal(item.items) : (item.total_amount || 0);
      const deposit = item.deposit_required || 0;
      const shipping = item.freight_collect ? 0 : (item.shipping_fee || 0);
      
      let msg = `Chào ${item.customer_name || 'Quý khách'}, JPM Marine đã gửi bảng báo giá cho yêu cầu [${item.code}]:\n`;
      msg += `• Tiền phụ tùng: ${this.formatCurrency(total)}\n`;
      if (shipping > 0) {
        msg += `• Cước vận chuyển: ${this.formatCurrency(shipping)}\n`;
        msg += `• Tổng cộng đơn hàng: ${this.formatCurrency(total + shipping)}\n`;
      } else if (item.freight_collect) {
        msg += `• Cước vận chuyển: Khách thanh toán cước trực tiếp cho bên giao hàng\n`;
        msg += `• Tổng tiền phụ tùng: ${this.formatCurrency(total)}\n`;
      }
      if (deposit > 0) {
        msg += `• Tiền cọc giữ hàng (đặt Nhật): ${this.formatCurrency(deposit)}\n`;
        msg += `• Số tiền còn lại thu COD khi nhận hàng: ${this.formatCurrency(Math.max(0, (total + shipping) - deposit))}\n`;
      }
      if (link) {
        msg += `• Link xem chi tiết và quét QR cọc: ${link}\n`;
      }
      msg += `(Báo giá có hiệu lực trong 72 giờ theo tỷ giá JPY hiện hành). Trân trọng cảm ơn Quý khách!`;

      window.open(`https://zalo.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank');
    },
    handleAction(item) {
      if (item._type === 'quote') {
        this.openQuoteModal(item);
      } else {
        this.openOrderModal(item);
      }
    },
    async handleCancel(item) {
      if (!item) return;
      const isQuote = item.record_type === 'quote' || item._type === 'quote';
      const label = isQuote ? 'yêu cầu báo giá' : 'đơn hàng';
      
      const result = await Swal.fire({
        title: `Hủy ${isQuote ? 'Yêu Cầu Báo Giá' : 'Đơn Hàng'}?`,
        html: `Bạn có chắc chắn muốn hủy ${label} mã <b class="text-nowrap font-monospace text-primary">${item.code}</b>?<div class="mt-2 small text-muted">Giao dịch sẽ được chuyển về tab <b>Đã Hủy</b> để lưu trữ lịch sử, không bị xóa mất dữ liệu.</div>`,
        icon: 'warning',
        iconColor: '#f82249',
        showCancelButton: true,
        confirmButtonText: 'Có, hủy đơn',
        cancelButtonText: 'Quay lại',
        reverseButtons: true,
        animation: false,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        try {
          if (isQuote) {
            const res = await axiosClient.put(`/admin/yeu-cau-bao-gia/${item.id}`, { trang_thai: 3 });
            if (res?.success || res?.data?.success) {
              this.toaster.success('Đã hủy báo giá và chuyển vào mục Đã Hủy!');
              this.closeModal('quoteModal');
              this.refreshData();
              this.switchTab('cancelled');
            }
          } else {
            const res = await axiosClient.put(`/admin/don-hang/${item.id}`, { status: 4 });
            if (res?.success || res?.data?.success) {
              this.toaster.success('Đã hủy đơn hàng và hoàn kho thành công!');
              this.closeModal('orderModal');
              this.refreshData();
              this.switchTab('cancelled');
            }
          }
        } catch (err) {
          const msg = err?.response?.data?.message || 'Không thể hủy giao dịch này.';
          this.toaster.error(msg);
        }
      }
    },
    handleDelete(item) {
      return this.handleCancel(item);
    },
    openOrderQuote(order) {
      const token = order?.quote_token;
      if (!token) {
        this.toaster.warning('Đơn hàng này không có trang báo giá gốc.');
        return;
      }
      const routeData = this.$router.resolve(`/bao-gia/${token}`);
      window.open(routeData.href, '_blank');
    },
    async printOrder() {
      if (!this.selectedOrder?.id) {
        this.toaster.warning('Không tìm thấy mã đơn hàng để in hóa đơn.');
        return;
      }
      const routeData = this.$router.resolve(`/portal/don-hang/${this.selectedOrder.id}/hoa-don`);
      const popup = window.open('about:blank', '_blank');
      if (Number(this.selectedOrder.status) < 2) {
        await this.saveOrderSilent();
      }
      if (popup && !popup.closed) {
        popup.location.href = routeData.href;
      } else {
        this.closeModal('orderModal');
        this.$router.push(`/portal/don-hang/${this.selectedOrder.id}/hoa-don`);
      }
    },
    async saveOrderSilent() {
      if (!this.selectedOrder?.id || !navigator.onLine) return false;
      const trimmedAddr = String(this.selectedOrder.address || '').trim();
      const trimmedCarrier = String(this.selectedOrder.ten_don_vi_van_chuyen || '').trim();
      const trimmedTracking = String(this.selectedOrder.ma_van_don || '').trim();
      try {
        const payload = {
          ...(trimmedAddr ? { address: trimmedAddr, dia_chi_text: trimmedAddr } : {}),
          ten_don_vi_van_chuyen: trimmedCarrier,
          ma_van_don: trimmedTracking,
          anh_chuyen_khoan: this.selectedOrder.receipt_image,
          receipt_image: this.selectedOrder.receipt_image,
          anh_chuyen_khoan_2: this.selectedOrder.receipt_image_2,
          receipt_image_2: this.selectedOrder.receipt_image_2
        };
        await this.saveOrderMutation.mutateAsync({ id: this.selectedOrder.id, payload });
        return true;
      } catch (_) {
        return false;
      }
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      if (isNaN(d.getTime())) return dateStr;
      return d.toLocaleString('vi-VN');
    },
    async openZaloMessage() {
      if (!this.selectedQuote) return;
      if (this.selectedQuote.status === 0) {
        const saved = await this.saveQuoteSilent();
        if (!saved) return;
      }
      this.quickOpenZalo(this.selectedQuote);
    },
    async exportJapanPO() {
      const ids = Array.isArray(this.selectedOrderIds) ? [...this.selectedOrderIds] : [];
      if (this.selectableProcessingOrderIds.length === 0 && ids.length === 0) {
        this.toaster.warning('Hiện không có đơn hàng Đang Xử Lý nào để xuất Excel PO.');
        return;
      }

      this.isExportingPO = true;
      try {
        const payload = ids.length > 0 ? { order_ids: ids } : {};
        const res = await axiosClient.post('/admin/don-hang/xuat-excel-po-nhat', payload, {
          responseType: 'blob'
        });
        const blobData = res?.data !== undefined ? res.data : res;
        const blob = new Blob([blobData], {
          type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        const dateStr = new Date().toISOString().slice(0, 10);
        link.setAttribute('download', `JPM_PO_Nhat_${dateStr}.xlsx`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);

        const count = ids.length > 0 ? ids.length : this.selectableProcessingOrderIds.length;
        this.toaster.success(`Đã xuất file Excel PO (.xlsx) cho ${count} đơn hàng.`);
        if (ids.length > 0) {
          this.selectedOrderIds = [];
        }
      } catch (err) {
        let msg = 'Không thể xuất file Excel đặt hàng Nhật.';
        const errBlob = err?.response?.data;
        if (errBlob instanceof Blob) {
          try {
            const text = await errBlob.text();
            const parsed = JSON.parse(text);
            if (parsed?.message) msg = parsed.message;
          } catch (_) {}
        } else if (err?.response?.data?.message) {
          msg = err.response.data.message;
        }
        this.toaster.warning(msg);
      } finally {
        this.isExportingPO = false;
      }
    },
    copyMagicLink() {
      if (!this.selectedQuote || !this.selectedQuote.token) {
        this.toaster.warning('Báo giá này chưa có liên kết tra cứu.');
        return;
      }
      const link = `${window.location.origin}/tra-cuu-bao-gia/${this.selectedQuote.token}`;
      const msg = `Chào JPM Marine đã gửi báo giá cho đơn hàng ${this.selectedQuote.code}. Anh/chị xem và chốt đơn tại đây nhé:\n${link}`;
      navigator.clipboard.writeText(msg).then(() => {
        this.toaster.success('Đã sao chép liên kết gửi khách qua Zalo.');
      });
    },
    async adminChotDon() {
      const result = await Swal.fire({
        title: 'Xác nhận lên đơn từ báo giá?',
        html: `Chuyển yêu cầu báo giá <b class="text-nowrap font-monospace text-primary">${this.selectedQuote?.code || ''}</b> thành đơn hàng chính thức (khách đã xác nhận qua Zalo / trực tiếp)?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Tạo đơn ngay',
        cancelButtonText: 'Đóng',
        reverseButtons: true,
        animation: false,
        customClass: {
            popup: 'swal-shift-up',
            confirmButton: 'btn btn-primary px-4 shadow-sm',
            cancelButton: 'btn btn-outline-secondary px-4'
          },
        buttonsStyling: false
      });
      if (result.isConfirmed) {
        try {
          const res = await axiosClient.post(`/admin/yeu-cau-bao-gia/${this.selectedQuote.id}/chuyen-don`);
          if (res?.success || res?.data?.success) {
            this.toaster.success(res?.message || res?.data?.message || 'Tạo đơn hàng thành công!');
            // Close modal implicitly via reload/invalidation
            this.queryClient.invalidateQueries({ queryKey: ['yeu-cau-bao-gia'] });
            this.queryClient.invalidateQueries({ queryKey: ['don-hang'] });
            this.$refs.quoteModalCloseBtn?.click();
          }
        } catch (err) {
          const msg = err.response?.data?.message || 'Không thể tạo đơn.';
          this.toaster.error(msg);
        }
      }
    },
    async cancelQuoteFromModal(quote) {
      if (!quote) return;
      const result = await Swal.fire({
        title: 'Hủy Yêu Cầu Báo Giá?',
        html: `Bạn có chắc chắn muốn hủy yêu cầu <b class="text-nowrap font-monospace text-primary">${quote.code}</b>?<div class="mt-2 small text-muted">Đơn yêu cầu này sẽ chuyển sang trạng thái <b>Đã Hủy</b>.</div>`,
        icon: 'warning',
        iconColor: '#f82249',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý hủy',
        cancelButtonText: 'Quay lại',
        reverseButtons: true,
        animation: false,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        try {
          const res = await axiosClient.put(`/admin/yeu-cau-bao-gia/${quote.id}`, { trang_thai: 3 });
          if (res?.success || res?.data?.success) {
            this.toaster.success('Đã hủy yêu cầu báo giá thành công!');
            this.closeModal('quoteModal');
            this.refreshData();
            this.switchTab('cancelled');
          }
        } catch (err) {
          const msg = err.response?.data?.message || 'Không thể hủy báo giá.';
          this.toaster.error(msg);
        }
      }
    },
    async deleteQuote(item) {
      const result = await Swal.fire({
        title: 'Xóa Yêu Cầu Báo Giá?',
        html: `Bạn có chắc chắn muốn xóa mã <b class="text-nowrap font-monospace text-primary">${item.code}</b>?`,
        icon: 'warning',
        iconColor: '#f82249',
        showCancelButton: true,
        confirmButtonText: 'Có, xóa',
        cancelButtonText: 'Hủy',
        reverseButtons: true,
        animation: false,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        this.deleteQuoteMutation.mutate(item.id, {
          onSuccess: () => this.toaster.success('Yêu cầu báo giá đã được xóa thành công!'),
          onError: (err) => {
            const msg = err?.response?.data?.message || 'Không thể xóa báo giá này.';
            this.toaster.error(msg);
          }
        });
      }
    },
    async deleteOrder(item) {
      const result = await Swal.fire({
        title: 'Xóa Đơn Hàng?',
        html: `Bạn có chắc chắn muốn xóa đơn mã <b class="text-nowrap font-monospace text-primary">${item.code}</b>?`,
        icon: 'warning',
        iconColor: '#f82249',
        showCancelButton: true,
        confirmButtonText: 'Có, xóa',
        cancelButtonText: 'Hủy',
        reverseButtons: true,
        animation: false,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        this.deleteOrderMutation.mutate(item.id, {
          onSuccess: () => this.toaster.success('Đơn hàng đã được xóa thành công!'),
          onError: (err) => {
            const msg = err?.response?.data?.message || 'Không thể xóa đơn hàng này.';
            this.toaster.error(msg);
          }
        });
      }
    },
    formatCurrency(value) {
      if (!value) return "0 đ";
      return new Intl.NumberFormat("vi-VN", { style: "currency", currency: "VND" }).format(value);
    },
    formatVND(value) {
      return this.formatCurrency(value);
    },
    openQuoteModal(item) {
      this.selectedQuote = JSON.parse(JSON.stringify(item));
    },
    openOrderModal(item) {
      const copy = JSON.parse(JSON.stringify(item));
      copy._savedCarrier = String(copy.ten_don_vi_van_chuyen || '').trim();
      copy._savedTracking = String(copy.ma_van_don || '').trim();
      this.selectedOrder = copy;
    },
    calculateTotal(items) {
      if (!items || items.length === 0) return 0;
      return items.reduce((total, item) => total + (item.qty * (item.price || 0)), 0);
    },
    handleDepositInput(targetObj, field, event, maxAllowed) {
      if (!targetObj) return;
      const raw = event?.target?.value ?? '';
      if (raw === '') {
        targetObj[field] = 0;
        return;
      }
      let val = Number(raw);
      if (Number.isNaN(val) || val < 0) {
        val = 0;
        if (event?.target) event.target.value = '0';
      }
      const cap = Math.max(0, Number(maxAllowed || 0));
      if (val > cap) {
        val = cap;
        if (event?.target) event.target.value = cap > 0 ? String(cap) : '';
        this.toaster.warning(
          cap > 0
            ? `Tiền cọc tối đa bằng Tổng Cộng (${this.formatCurrency(cap)})!`
            : 'Vui lòng nhập đơn giá sản phẩm trước khi nhập tiền cọc!'
        );
      }
      targetObj[field] = val;
    },
    sanitizeLineItems(items) {
      if (!Array.isArray(items)) return [];
      return items.map(item => ({
        ...item,
        qty: Math.max(1, Math.floor(Number(item.qty) || 1)),
        price: Math.max(0, Number(item.price) || 0)
      }));
    },
    async saveDraftQuote() {
      if (!this.selectedQuote || this.isMutating) return;
      this.selectedQuote.items = this.sanitizeLineItems(this.selectedQuote.items);
      const shippingFee = this.selectedQuote.freight_collect ? 0 : Math.max(0, Number(this.selectedQuote.shipping_fee) || 0);
      this.selectedQuote.shipping_fee = shippingFee;
      const itemsSubtotal = (this.selectedQuote.items && this.selectedQuote.items.length > 0)
        ? this.calculateTotal(this.selectedQuote.items)
        : Math.max(0, Number(this.selectedQuote.total_amount) || 0);
      // tong_tien luôn là tạm tính tiền hàng (không cộng dồn phí vận chuyển vào tong_tien)
      this.selectedQuote.total_amount = itemsSubtotal;

      const depositReq = Math.max(0, Number(this.selectedQuote.deposit_required || 0));
      this.selectedQuote.deposit_required = depositReq;
      if (depositReq > this.quoteGrandTotal) {
        this.toaster.error(`Tiền cọc không được vượt quá Tổng Cộng (${this.formatCurrency(this.quoteGrandTotal)})!`);
        return;
      }

      // Giữ nguyên trạng thái hiện tại của báo giá khi lưu nháp/lưu thay đổi
      let newStatus = this.selectedQuote.status;

      this.isMutating = true;
      try {
        const payload = {
            tong_tien: itemsSubtotal,
            trang_thai: newStatus,
            ghi_chu_zalo: this.selectedQuote.zalo_notes,
            dia_chi_giao_hang: this.selectedQuote.address,
            address: this.selectedQuote.address,
            anh_chuyen_khoan: this.selectedQuote.receipt_image,
            receipt_image: this.selectedQuote.receipt_image,
            anh_chuyen_khoan_2: this.selectedQuote.receipt_image_2,
            receipt_image_2: this.selectedQuote.receipt_image_2,
            shipping_fee: shippingFee,
            freight_collect: this.selectedQuote.freight_collect ? 1 : 0,
            deposit_required: depositReq,
            da_thu: Math.max(0, Number(this.selectedQuote.da_thu) || 0),
            chi_tiet: this.selectedQuote.items
        };
        await this.saveQuoteMutation.mutateAsync({ id: this.selectedQuote.id, payload });
        this.closeModal('quoteModal');
        this.toaster.success('Đã lưu thông tin báo giá.');
      } catch (error) {
        console.error("Lỗi lưu báo giá:", error);
        const msg = error?.response?.data?.message || 'Không thể lưu thông tin báo giá.';
        this.toaster.error(msg);
      } finally {
        this.isMutating = false;
      }
    },
    async sendQuoteToCustomer() {
      if (!this.selectedQuote || this.isMutating) return;

      this.selectedQuote.items = this.sanitizeLineItems(this.selectedQuote.items);
      const itemsTotal = this.calculateTotal(this.selectedQuote.items);
      if (itemsTotal <= 0) {
        this.toaster.warning('Vui lòng nhập đơn giá cho phụ tùng trước khi gửi báo giá.');
        return;
      }

      const shippingFee = this.selectedQuote.freight_collect ? 0 : Math.max(0, Number(this.selectedQuote.shipping_fee) || 0);
      this.selectedQuote.shipping_fee = shippingFee;
      const depositReq = Math.max(0, Number(this.selectedQuote.deposit_required || 0));
      this.selectedQuote.deposit_required = depositReq;

      if (depositReq > this.quoteGrandTotal) {
        this.toaster.warning(`Tiền cọc không được vượt quá tổng cộng (${this.formatCurrency(this.quoteGrandTotal)}).`);
        return;
      }

      // tong_tien là tạm tính tiền hàng, không cộng phí vận chuyển để tránh cộng trùng
      this.selectedQuote.total_amount = itemsTotal;

      this.isMutating = true;
      try {
        const payload = {
            tong_tien: itemsTotal,
            trang_thai: 1, // Đã Báo Giá
            ghi_chu_zalo: this.selectedQuote.zalo_notes,
            dia_chi_giao_hang: this.selectedQuote.address,
            address: this.selectedQuote.address,
            anh_chuyen_khoan: this.selectedQuote.receipt_image,
            receipt_image: this.selectedQuote.receipt_image,
            anh_chuyen_khoan_2: this.selectedQuote.receipt_image_2,
            receipt_image_2: this.selectedQuote.receipt_image_2,
            shipping_fee: shippingFee,
            freight_collect: this.selectedQuote.freight_collect ? 1 : 0,
            deposit_required: depositReq,
            da_thu: Math.max(0, Number(this.selectedQuote.da_thu) || 0),
            chi_tiet: this.selectedQuote.items
        };
        await this.saveQuoteMutation.mutateAsync({ id: this.selectedQuote.id, payload });
        this.selectedQuote.status = 1; // Chuyển sang Đã Báo Giá
        this.closeModal('quoteModal');

        // Chuyển tab sang "Đã Báo Giá"
        this.currentTab = 'quoted_quotes';

        this.toaster.success('Đã gửi báo giá cho khách hàng.');
      } catch (error) {
        console.error("Lỗi gửi báo giá:", error);
        const msg = error?.response?.data?.message || 'Không thể gửi báo giá lúc này.';
        this.toaster.error(msg);
      } finally {
        this.isMutating = false;
      }
    },
    async saveQuote() {
      return this.saveDraftQuote();
    },
    async saveQuoteSilent() {
      if (!this.selectedQuote) return false;
      this.selectedQuote.items = this.sanitizeLineItems(this.selectedQuote.items);
      const shippingFee = this.selectedQuote.freight_collect ? 0 : Math.max(0, Number(this.selectedQuote.shipping_fee) || 0);
      this.selectedQuote.shipping_fee = shippingFee;
      const itemsSubtotal = (this.selectedQuote.items && this.selectedQuote.items.length > 0)
        ? this.calculateTotal(this.selectedQuote.items)
        : Math.max(0, Number(this.selectedQuote.total_amount) || 0);
      this.selectedQuote.total_amount = itemsSubtotal;

      const depositReq = Math.max(0, Number(this.selectedQuote.deposit_required || 0));
      if (depositReq > this.quoteGrandTotal) {
        this.toaster.error(`Tiền cọc không được vượt quá Tổng Cộng (${this.formatCurrency(this.quoteGrandTotal)})!`);
        return false;
      }

      try {
        const payload = {
            tong_tien: itemsSubtotal,
            trang_thai: this.selectedQuote.status,
            ghi_chu_zalo: this.selectedQuote.zalo_notes,
            dia_chi_giao_hang: this.selectedQuote.address,
            address: this.selectedQuote.address,
            anh_chuyen_khoan: this.selectedQuote.receipt_image,
            receipt_image: this.selectedQuote.receipt_image,
            anh_chuyen_khoan_2: this.selectedQuote.receipt_image_2,
            receipt_image_2: this.selectedQuote.receipt_image_2,
            shipping_fee: shippingFee,
            freight_collect: this.selectedQuote.freight_collect ? 1 : 0,
            deposit_required: depositReq,
            da_thu: Math.max(0, Number(this.selectedQuote.da_thu) || 0),
            chi_tiet: this.selectedQuote.items
        };
        await this.saveQuoteMutation.mutateAsync({ id: this.selectedQuote.id, payload });
        return true;
      } catch (error) {
        console.error("Lỗi tự động lưu báo giá:", error);
        return false;
      }
    },
    async saveOrder() {
      if (!this.selectedOrder || this.isMutating) return;
      const trimmedAddr = String(this.selectedOrder.address || '').trim();
      if (Number(this.selectedOrder.status) < 2 && !trimmedAddr) {
        this.toaster.warning('Vui lòng nhập địa chỉ giao hàng.');
        this.$nextTick(() => this.$refs.orderAddressInput?.focus());
        return;
      }

      let itemsSubtotal = Math.max(0, Number(this.selectedOrder.total_amount) || 0);
      let shippingFee = this.selectedOrder.freight_collect ? 0 : Math.max(0, Number(this.selectedOrder.shipping_fee) || 0);
      let depositReq = Math.max(0, Number(this.selectedOrder.deposit_required || 0));

      if (!this.isOrderInfoReadOnly) {
        this.selectedOrder.items = this.sanitizeLineItems(this.selectedOrder.items);
        if (this.selectedOrder.items && this.selectedOrder.items.length > 0) {
          itemsSubtotal = this.calculateTotal(this.selectedOrder.items);
        }
        // tong_tien / total_amount chỉ lưu tiền hàng (không cộng trùng phí vận chuyển)
        this.selectedOrder.total_amount = itemsSubtotal;
        this.selectedOrder.shipping_fee = shippingFee;
        this.selectedOrder.deposit_required = depositReq;

        if (depositReq > this.orderGrandTotal) {
          this.toaster.warning(`Tiền cọc không được vượt quá tổng cộng (${this.formatCurrency(this.orderGrandTotal)}).`);
          return;
        }
      }

      this.isMutating = true;
      try {
        if (!navigator.onLine) {
          throw new Error("Offline Mode");
        }
        
        const trimmedCarrier = String(this.selectedOrder.ten_don_vi_van_chuyen || '').trim();
        const trimmedTracking = String(this.selectedOrder.ma_van_don || '').trim();

        const payload = this.isOrderInfoReadOnly
          ? {
              address: trimmedAddr,
              dia_chi_text: trimmedAddr,
              ten_don_vi_van_chuyen: trimmedCarrier,
              ma_van_don: trimmedTracking,
              anh_chuyen_khoan: this.selectedOrder.receipt_image,
              receipt_image: this.selectedOrder.receipt_image,
              anh_chuyen_khoan_2: this.selectedOrder.receipt_image_2,
              receipt_image_2: this.selectedOrder.receipt_image_2
            }
          : {
              status: this.selectedOrder.status,
              payment_status: this.selectedOrder.payment_status,
              total_amount: itemsSubtotal,
              shipping_fee: shippingFee,
              order_type: typeof this.selectedOrder.order_type === 'object' ? this.selectedOrder.order_type.value : this.selectedOrder.order_type,
              deposit_required: depositReq,
              paid_amount: Math.max(0, Number(this.selectedOrder.paid_amount) || 0),
              freight_collect: this.selectedOrder.freight_collect ? 1 : 0,
              address: trimmedAddr,
              dia_chi_text: trimmedAddr,
              ten_don_vi_van_chuyen: trimmedCarrier,
              ma_van_don: trimmedTracking,
              anh_chuyen_khoan: this.selectedOrder.receipt_image,
              receipt_image: this.selectedOrder.receipt_image,
              anh_chuyen_khoan_2: this.selectedOrder.receipt_image_2,
              receipt_image_2: this.selectedOrder.receipt_image_2
            };
        await this.saveOrderMutation.mutateAsync({ id: this.selectedOrder.id, payload });
        localStorage.removeItem('draft_order_' + this.selectedOrder.id);
        this.selectedOrder._savedCarrier = trimmedCarrier;
        this.selectedOrder._savedTracking = trimmedTracking;
        this.selectedOrder.ten_don_vi_van_chuyen = trimmedCarrier;
        this.selectedOrder.ma_van_don = trimmedTracking;

        if (Number(this.selectedOrder.status) === 1 && (trimmedCarrier || trimmedTracking)) {
          this.markInvoiceCreated(this.selectedOrder.id);
          this.toaster.success('Đã lưu thông tin và tạo hóa đơn thành công!');
        } else {
          if (Number(this.selectedOrder.status) === 1) {
            this.clearInvoiceCreated(this.selectedOrder.id);
          }
          this.closeModal('orderModal');
          this.toaster.success('Cập nhật đơn hàng thành công!');
        }
      } catch (error) {
        if (!navigator.onLine || !error?.response) {
          console.warn("Mất mạng, lưu nháp Offline...", error);
          localStorage.setItem('draft_order_' + this.selectedOrder.id, JSON.stringify(this.selectedOrder));
          this.toaster.warning('Mất kết nối mạng! Thay đổi đã được lưu nháp cục bộ.');
        } else {
          const msg = error?.response?.data?.message || 'Không thể cập nhật đơn hàng lúc này.';
          this.toaster.error(msg);
        }
      } finally {
        this.isMutating = false;
      }
    },

    markInvoiceCreated(orderId) {
      if (!orderId) return;
      if (!this.invoiceCreatedOrderIds.includes(orderId)) {
        this.invoiceCreatedOrderIds = [...this.invoiceCreatedOrderIds, orderId];
        localStorage.setItem('jpm_invoice_created_v2', JSON.stringify(this.invoiceCreatedOrderIds));
      }
    },
    clearInvoiceCreated(orderId) {
      if (!orderId) return;
      if (this.invoiceCreatedOrderIds.includes(orderId)) {
        this.invoiceCreatedOrderIds = this.invoiceCreatedOrderIds.filter(id => id !== orderId);
        localStorage.setItem('jpm_invoice_created_v2', JSON.stringify(this.invoiceCreatedOrderIds));
      }
    },
    closeModal(modalId) {
      const modalEl = document.getElementById(modalId);
      if (modalEl) {
        // eslint-disable-next-line no-undef
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
      }
      const closeBtn = document.querySelector(`#${modalId} .btn-close`);
      if (closeBtn) closeBtn.click();
    },

    copyText(text, msg) {
      if (!text) return;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(text);
      }
      this.toaster.success(msg || 'Đã sao chép!');
    },

    async confirmDepositBtn(item) {
      const depositAmt = item.deposit_required || item.tien_coc_yeu_cau || 0;
      const result = await Swal.fire({
        title: depositAmt > 0 ? 'Xác nhận nhận cọc?' : 'Xác nhận lên đơn?',
        html: depositAmt > 0 
          ? `Xác nhận đã nhận đủ <b>${this.formatCurrency(depositAmt)}</b> tiền cọc cho mã <b class="text-nowrap font-monospace text-primary">${item.code}</b>?<div class="mt-2 small text-muted">Đơn sẽ chuyển sang tab <b>Đang Xử Lý</b> để tiến hành chuẩn bị &amp; lên đơn hàng.</div>`
          : `Xác nhận duyệt và lên đơn <b class="text-nowrap font-monospace text-primary">${item.code}</b>?<div class="mt-2 small text-muted">Đơn sẽ chuyển sang tab <b>Đang Xử Lý</b> để chuẩn bị giao hàng.</div>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: depositAmt > 0 ? 'Xác nhận đã cọc' : 'Xác nhận lên đơn',
        cancelButtonText: 'Đóng',
        reverseButtons: true,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-primary px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        try {
          const endpoint = item._type === 'quote'
            ? `/admin/yeu-cau-bao-gia/${item.id}/xac-nhan-coc`
            : `/admin/don-hang/${item.id}/xac-nhan-coc`;
          const res = await axiosClient.post(endpoint, { 
            amount: depositAmt,
            dia_chi_giao_hang: item.address,
            address: item.address,
            dia_chi_text: item.address,
            anh_chuyen_khoan: item.receipt_image,
            receipt_image: item.receipt_image,
            anh_chuyen_khoan_2: item.receipt_image_2,
            receipt_image_2: item.receipt_image_2
          });
          if (res?.success || res?.data?.success) {
            this.toaster.success(res?.message || res?.data?.message || 'Đã xác nhận nhận cọc thành công! Đơn đã chuyển sang tab Đang Xử Lý.');
            this.closeModal('quoteModal');
            this.closeModal('orderModal');
            this.refreshData();
            this.switchTab('processing');
          }
        } catch (err) {
          this.toaster.error(err?.response?.data?.message || 'Không thể xác nhận cọc.');
        }
      }
    },

    toggleDepositCollected(mode) {
      if (mode === 'quote' && this.selectedQuote) {
        if (Number(this.selectedQuote.da_thu || 0) > 0) {
          this.selectedQuote.da_thu = 0;
        } else {
          const dep = Number(this.selectedQuote.deposit_required || 0);
          const total = this.calculateTotal(this.selectedQuote.items) + (this.selectedQuote.freight_collect ? 0 : (this.selectedQuote.shipping_fee || 0));
          this.selectedQuote.da_thu = dep > 0 ? dep : total;
        }
      } else if (mode === 'order' && this.selectedOrder) {
        if (Number(this.selectedOrder.paid_amount || 0) > 0) {
          this.selectedOrder.paid_amount = 0;
        } else {
          const dep = Number(this.selectedOrder.deposit_required || 0);
          const total = this.calculateTotal(this.selectedOrder.items) + (this.selectedOrder.freight_collect ? 0 : (this.selectedOrder.shipping_fee || 0));
          this.selectedOrder.paid_amount = dep > 0 ? dep : total;
        }
      } else if (mode === 'create' && this.createOrderForm) {
        if (Number(this.createOrderForm.da_thu || 0) > 0) {
          this.createOrderForm.da_thu = 0;
        } else {
          const dep = Number(this.createOrderForm.tien_coc_yeu_cau || 0);
          this.createOrderForm.da_thu = dep > 0 ? dep : this.createFormGrandTotal;
        }
      }
    },

    async confirmDepositFromModal(quote) {
      if (!quote) return;
      await this.confirmDepositBtn(quote);
    },

    formatReportDateTime(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      if (Number.isNaN(d.getTime())) return '';
      return d.toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' });
    },

    async rejectDepositReport(item, mode) {
      if (!item) return;
      const result = await Swal.fire({
        title: 'Chưa nhận được tiền cọc?',
        html: `Đặt lại mã <b class="text-nowrap font-monospace text-primary">${item.code}</b> về trạng thái chờ khách chuyển khoản cọc?`,
        icon: 'warning',
        iconColor: '#f82249',
        showCancelButton: true,
        confirmButtonText: 'Đúng, chưa nhận được',
        cancelButtonText: 'Đóng',
        reverseButtons: true,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });
      if (!result.isConfirmed) return;

      try {
        const endpoint = mode === 'quote'
          ? `/admin/yeu-cau-bao-gia/${item.id}/tu-choi-bao-coc`
          : `/admin/don-hang/${item.id}/tu-choi-bao-coc`;
        await axiosClient.post(endpoint);
        item.da_bao_chuyen_khoan = false;
        item.thoi_gian_bao_coc = null;
        this.toaster.info('Đã chuyển lại trạng thái chờ khách chuyển cọc.');
        this.refreshData();
      } catch (err) {
        this.toaster.error(err?.response?.data?.message || 'Không thể cập nhật trạng thái.');
      }
    },

    async startShippingBtn(item) {
      if (!item) return;
      let targetOrder = item;
      if (item._type === 'quote') {
        const found = this.orders.find(o => o.customer_notes && o.customer_notes.includes(item.code));
        if (found) {
          targetOrder = { ...found };
          if (item.ten_don_vi_van_chuyen) targetOrder.ten_don_vi_van_chuyen = item.ten_don_vi_van_chuyen;
          if (item.ma_van_don) targetOrder.ma_van_don = item.ma_van_don;
          if (item.address) targetOrder.address = item.address;
        }
      }

      const trimmedAddr = (targetOrder.address || '').trim();
      if (!trimmedAddr) {
        await Swal.fire({
          title: 'Chưa có địa chỉ giao hàng!',
          text: 'Vui lòng nhập Địa Chỉ Giao Hàng cho khách trước khi xuất kho giao hàng.',
          icon: 'warning',
          iconColor: '#d97706',
          confirmButtonText: 'Quay lại nhập địa chỉ',
          customClass: {
            popup: 'swal-shift-up',
            confirmButton: 'btn btn-primary px-4 shadow-sm'
          },
          buttonsStyling: false
        });
        this.$nextTick(() => this.$refs.orderAddressInput?.focus());
        return;
      }

      const carrier = (targetOrder.ten_don_vi_van_chuyen || '').trim();
      const tracking = (targetOrder.ma_van_don || '').trim();
      const code = targetOrder.code || targetOrder.ma_don_hang || targetOrder.ma_yeu_cau;
      const isMissingShippingInfo = !carrier || !tracking;

      let missingLabel = '';
      if (!carrier && !tracking) {
        missingLabel = 'Chưa nhập <b>Đơn vị vận chuyển</b> và <b>Mã vận đơn</b>.';
      } else if (!tracking) {
        missingLabel = 'Chưa nhập <b>Mã vận đơn</b>.';
      } else if (!carrier) {
        missingLabel = 'Chưa nhập <b>Đơn vị vận chuyển</b>.';
      }

      const safeCode = escapeHtml(code);
      const safeAddr = escapeHtml(trimmedAddr);
      const safeCarrier = escapeHtml(carrier);
      const safeTracking = escapeHtml(tracking);

      const result = await Swal.fire({
        title: isMissingShippingInfo ? 'Chưa nhập đủ thông tin vận chuyển?' : 'Xác nhận xuất kho & giao hàng?',
        html: isMissingShippingInfo
          ? `<div class="text-start small bg-warning-subtle text-dark p-3 rounded border border-warning-subtle mb-2">
               <div class="fw-bold mb-1">${missingLabel}</div>
               <div>Nếu gửi qua đơn vị vận chuyển, bạn nên quay lại bổ sung mã vận đơn. Nếu gửi chành xe / giao trực tiếp (không có mã vận đơn), bạn vẫn có thể tiếp tục xuất kho ngay.</div>
             </div>
             <div class="text-start bg-light p-2 rounded border small">
               <div class="mb-1"><b>Mã đơn:</b> <span class="font-monospace text-primary">${safeCode}</span></div>
               <div class="mb-1"><b>Địa chỉ giao:</b> ${safeAddr}</div>
               <div class="mb-1"><b>Đơn vị vận chuyển:</b> ${safeCarrier || '<span class="text-muted">Giao trực tiếp / Chành xe</span>'}</div>
               <div><b>Mã vận đơn:</b> ${safeTracking || '<span class="text-muted">Không có mã</span>'}</div>
             </div>`
          : `Hệ thống sẽ tự lưu thông tin, tạo hóa đơn và chuyển đơn <b class="text-nowrap font-monospace text-primary">${safeCode}</b> sang tab <b>Đang Giao</b>.
             <div class="mt-2 text-start bg-light p-2 rounded border small">
               <div class="mb-1"><b>Địa chỉ giao:</b> ${safeAddr}</div>
               <div class="mb-1"><b>Đơn vị vận chuyển:</b> ${safeCarrier}</div>
               <div><b>Mã vận đơn:</b> <span class="text-danger fw-bold font-monospace">${safeTracking}</span></div>
             </div>`,
        icon: isMissingShippingInfo ? 'warning' : 'question',
        iconColor: isMissingShippingInfo ? '#d97706' : undefined,
        showCancelButton: true,
        confirmButtonText: isMissingShippingInfo ? 'Vẫn xuất kho giao hàng' : 'Xác nhận xuất kho',
        cancelButtonText: isMissingShippingInfo ? 'Quay lại nhập bổ sung' : 'Kiểm tra lại',
        reverseButtons: true,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: isMissingShippingInfo ? 'btn btn-warning text-dark fw-semibold px-4 shadow-sm' : 'btn btn-primary px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (!result.isConfirmed) return;

      try {
        const orderId = targetOrder.id;
        const payload = {
          ma_van_don: tracking,
          ten_don_vi_van_chuyen: carrier || 'Giao trực tiếp / Chành xe',
          dia_chi_text: trimmedAddr,
          status: 2
        };
        const res = await axiosClient.post(`/admin/don-hang/${orderId}/cap-nhat-van-chuyen`, payload);
        if (res?.success || res?.data?.success) {
          this.markInvoiceCreated(orderId);
          this.toaster.success('Đã lưu đơn, tạo hóa đơn và chuyển sang Đang Giao!');
          this.closeModal('orderModal');
          this.closeModal('quoteModal');
          this.refreshData();
          this.switchTab('shipping');
        }
      } catch (err) {
        this.toaster.error(err?.response?.data?.message || 'Không thể xuất kho giao hàng.');
      }
    },

    openViettelPostModal(order) {
      if (!order) return;
      this.viettelPostOrder = order;
      this.viettelPostForm = {
        ma_van_don: order.ma_van_don || '',
        ten_don_vi_van_chuyen: order.ten_don_vi_van_chuyen || ''
      };
      this.closeModal('orderModal');
      this.closeModal('quoteModal');
      this.$nextTick(() => {
        // eslint-disable-next-line no-undef
        const el = document.getElementById('viettelPostModal');
        if (el) {
          const modalEl = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
          modalEl.show();
        }
      });
    },

    async saveViettelPostShipping() {
      if (!this.viettelPostOrder) return;
      this.isSavingViettelPost = true;
      try {
        let orderId = this.viettelPostOrder.id;
        if (this.viettelPostOrder._type === 'quote') {
          const linked = this.orders.find(o => o.customer_notes && o.customer_notes.includes(this.viettelPostOrder.code));
          if (linked) {
            orderId = linked.id;
          }
        }
        const payload = {
          ma_van_don: this.viettelPostForm.ma_van_don ? this.viettelPostForm.ma_van_don.trim() : 'Giao chành xe / Giao trực tiếp',
          ten_don_vi_van_chuyen: this.viettelPostForm.ten_don_vi_van_chuyen ? this.viettelPostForm.ten_don_vi_van_chuyen.trim() : 'Chành xe',
          status: 2
        };
        const res = await axiosClient.post(`/admin/don-hang/${orderId}/cap-nhat-van-chuyen`, payload);
        if (res?.success || res?.data?.success) {
          this.toaster.success('Đã cập nhật vận chuyển và chuyển đơn sang tab Đang Giao!');
          this.closeModal('viettelPostModal');
          this.refreshData();
          this.switchTab('shipping');
        }
      } catch (err) {
        this.toaster.error(err?.response?.data?.message || 'Không thể cập nhật vận chuyển.');
      } finally {
        this.isSavingViettelPost = false;
      }
    },

    async completeOrderBtn(order) {
      if (!order) return;
      const isQuote = order._type === 'quote' || (order.code && String(order.code).startsWith('YCBG'));
      const paidAmt = Number(order.paid_amount ?? order.da_thu ?? 0);
      const totalAmt = Number(order.total_amount || 0) + (order.freight_collect ? 0 : Number(order.shipping_fee || 0));
      const codAmt = Math.max(0, totalAmt - paidAmt);
      const code = order.code || order.ma_yeu_cau || order.ma_don_hang;
      const carrier = order.ten_don_vi_van_chuyen || 'Đơn vị vận chuyển';

      const result = await Swal.fire({
        title: 'Xác nhận hoàn thành đơn?',
        html: `${escapeHtml(carrier)} đã giao hàng thành công và đã thu đủ số tiền còn lại <b>${this.formatCurrency(codAmt)}</b> cho đơn <b class="text-nowrap font-monospace text-primary">${escapeHtml(code)}</b>?<div class="mt-2 small text-muted">Đơn hàng sẽ chuyển sang tab <b>Hoàn Thành</b> và ghi nhận đủ 100% doanh thu.</div>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Hoàn tất đơn',
        cancelButtonText: 'Đóng',
        reverseButtons: true,
        customClass: {
          popup: 'swal-shift-up',
          confirmButton: 'btn btn-primary px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4'
        },
        buttonsStyling: false
      });

      if (result.isConfirmed) {
        try {
          const endpoint = isQuote 
            ? `/admin/yeu-cau-bao-gia/${order.id}/hoan-thanh` 
            : `/admin/don-hang/${order.id}/hoan-thanh`;
          const res = await axiosClient.post(endpoint);
          if (res?.success || res?.data?.success) {
            this.toaster.success(res?.message || res?.data?.message || 'Đơn hàng đã được đánh dấu Hoàn Thành!');
            this.closeModal('orderModal');
            this.closeModal('quoteModal');
            this.refreshData();
            this.switchTab('completed');
          }
        } catch (err) {
          this.toaster.error(err?.response?.data?.message || 'Không thể hoàn thành đơn hàng.');
        }
      }
    },

    async openVietQrModal(item) {
      if (!item) return;
      this.isLoadingQr = true;
      this.adminVietQr = null;
      // eslint-disable-next-line no-undef
      const modalEl = new bootstrap.Modal(document.getElementById('adminVietQrModal'));
      modalEl.show();
      try {
        const isQuote = item._type === 'quote' || (item.code && item.code.startsWith('YCBG'));
        const endpoint = isQuote ? `/public/vietqr/bao-gia/${item.code}` : `/public/vietqr/don-hang/${item.code}`;
        const res = await axiosClient.get(endpoint);
        const payload = res?.qr_url ? res : res?.data;
        if (payload && (res.success || payload.success || payload.qr_url)) {
          this.adminVietQr = payload;
          this.currentVietQr = payload;
        }
      } catch (e) {
        this.toaster.error('Không thể tạo mã VietQR cho yêu cầu này.');
      } finally {
        this.isLoadingQr = false;
      }
    },

    openShippingModal(order) {
      if (!order) return;
      this.shippingOrder = order;
      this.shippingForm = {
        ten_nha_xe: 'Chành Xe Tô Châu',
        bien_so_xe: '',
        ten_tai_xe: '',
        sdt_tai_xe: '',
        so_kien_hang: 1,
        dia_diem_tra_hang: order.address || 'Bến tàu Rạch Giá, Kiên Giang',
        notify_customer: true,
        notify_driver: true
      };
      // eslint-disable-next-line no-undef
      const modalEl = new bootstrap.Modal(document.getElementById('adminShippingModal'));
      modalEl.show();
    },

    async sendShippingNotice() {
      if (!this.shippingOrder) return;
      if (!this.shippingForm.ten_nha_xe) {
        this.toaster.warning('Vui lòng nhập tên nhà xe / chành xe');
        return;
      }
      this.isSendingShipping = true;
      try {
        const res = await axiosClient.post(`/admin/thong-bao/gui-chanh-xe/${this.shippingOrder.id}`, this.shippingForm);
        if (res?.success || res?.data?.success) {
          this.toaster.success('Đã gửi thông báo xuất bến qua Zalo ZNS / SMS Brandname cho chủ tàu và chành xe.');
          // eslint-disable-next-line no-undef
          const modalEl = bootstrap.Modal.getInstance(document.getElementById('adminShippingModal'));
          if (modalEl) modalEl.hide();
        }
      } catch (err) {
        this.toaster.error(err.response?.data?.message || 'Có lỗi xảy ra khi gửi thông báo');
      } finally {
        this.isSendingShipping = false;
      }
    },

    openReceiptViewer(imgUrl) {
      if (!imgUrl) return;
      this.viewingReceiptImage = this.getImageUrl(imgUrl);
      // eslint-disable-next-line no-undef
      const modalEl = new bootstrap.Modal(document.getElementById('receiptViewerModal'));
      modalEl.show();
    },

    triggerAddReceiptSlot(type, slot) {
      if (type === 'quote') {
        if (slot === 1) this.$refs.quoteReceiptSlot1?.click();
        else this.$refs.quoteReceiptSlot2?.click();
      } else {
        if (slot === 1) this.$refs.orderReceiptSlot1?.click();
        else this.$refs.orderReceiptSlot2?.click();
      }
    },

    async onFileSelected(event, type, slot = 1) {
      const file = event.target.files?.[0];
      if (!file) return;
      await this.uploadReceiptFile(file, type, slot);
      event.target.value = '';
    },

    async onPasteReceipt(event, type, slot = 1) {
      const items = (event.clipboardData || event.originalEvent?.clipboardData)?.items;
      if (!items) return;
      for (const item of items) {
        if (item.type && item.type.indexOf('image') !== -1) {
          event.preventDefault();
          const file = item.getAsFile();
          if (file) {
            await this.uploadReceiptFile(file, type, slot);
            break;
          }
        }
      }
    },

    async uploadReceiptFile(file, type, slot = 1) {
      const targetObj = type === 'quote' ? this.selectedQuote : this.selectedOrder;
      const id = targetObj?.id;
      if (!id) return;
      const check = validateImageFile(file, { maxSizeMB: 5 });
      if (!check.valid) {
        this.toaster.warning(check.message);
        return;
      }
      this.uploadingKey = `${type}_${slot}`;
      this.isUploadingReceipt = true;
      try {
        let uploadFile = file;
        try {
          const { file: optimizedFile } = await compressReceipt(file);
          uploadFile = optimizedFile;
        } catch (compErr) {
          this.toaster.error('Không thể xử lý tệp ảnh biên lai. Vui lòng chọn ảnh JPG, PNG hoặc WebP hợp lệ.');
          return;
        }

        const formData = new FormData();
        formData.append('file', uploadFile);
        formData.append('type', type);
        formData.append('id', id);
        formData.append('slot', slot);

        const res = await axiosClient.post('/admin/sales/upload-bien-lai', formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });

        const url = res?.url || res?.data?.url;
        if (url) {
          const prop = slot === 2 ? 'receipt_image_2' : 'receipt_image';
          if (type === 'quote' && this.selectedQuote) {
            this.selectedQuote[prop] = url;
          } else if (type === 'order' && this.selectedOrder) {
            this.selectedOrder[prop] = url;
          }
          const label = slot === 1 ? 'Ảnh cọc' : 'Ảnh chuyển tiền còn lại';
          this.toaster.success(`Đã tải lên ${label} thành công!`);
          this.refreshData();
        } else {
          this.toaster.error(res?.message || 'Không thể tải ảnh lên.');
        }
      } catch (err) {
        console.error('Lỗi upload biên lai:', err);
        this.toaster.error(err?.response?.data?.message || 'Lỗi khi tải ảnh biên lai!');
      } finally {
        this.uploadingKey = '';
        this.isUploadingReceipt = false;
      }
    },

    async removeReceipt(type, slot = 1) {
      const targetObj = type === 'quote' ? this.selectedQuote : this.selectedOrder;
      const id = targetObj?.id;
      if (!id) return;

      const slotLabel = slot === 1 ? 'ảnh chuyển cọc' : 'ảnh chuyển tiền còn lại';
      const result = await Swal.fire({
        title: 'Gỡ ảnh biên lai?',
        text: `Bạn chắc chắn muốn gỡ ${slotLabel} này?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý gỡ',
        cancelButtonText: 'Hủy',
        customClass: {
          confirmButton: 'btn btn-danger px-4 shadow-sm',
          cancelButton: 'btn btn-outline-secondary px-4 me-3'
        },
        buttonsStyling: false
      });

      if (!result.isConfirmed) return;

      try {
        await axiosClient.post('/admin/sales/remove-bien-lai', { type, id, slot });
        const prop = slot === 2 ? 'receipt_image_2' : 'receipt_image';
        if (type === 'quote' && this.selectedQuote) {
          this.selectedQuote[prop] = '';
        } else if (type === 'order' && this.selectedOrder) {
          this.selectedOrder[prop] = '';
        }
        this.toaster.success(`Đã gỡ ${slotLabel}!`);
        this.refreshData();
      } catch (err) {
        this.toaster.error('Không thể gỡ ảnh biên lai.');
      }
    }
  }
};
</script>

<style scoped>
.action-btn {
  background: transparent;
  border: none;
  font-size: 1.25rem;
  padding: 0.25rem;
  line-height: 1;
  border-radius: 0.375rem;
  transition: all 0.2s ease;
}
.action-btn:hover {
  background-color: rgba(67, 89, 113, 0.08);
}
.custom-scroll::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}
.custom-scroll::-webkit-scrollbar-thumb {
  background: #d9dee3;
  border-radius: 10px;
}
.custom-scroll::-webkit-scrollbar-track {
  background: transparent;
}
/* Ẩn mũi tên tăng giảm số mặc định của trình duyệt để ô input sạch sẽ */
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { 
  -webkit-appearance: none; 
  margin: 0; 
}
input[type=number] {
  -moz-appearance: textfield;
}
/* Cố định tiêu đề bảng khi cuộn danh sách phụ tùng */
.table-sticky-header thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background-color: #f5f5f9 !important;
  box-shadow: inset 0 -1px 0 #d9dee3;
}

/* ==========================================================================
   ENTERPRISE TRANSACTION MODALS (#quoteModal, #orderModal, #createOrderModal)
   Nền canvas xám nhẹ tách biệt 3 Card trắng, viền input sắc nét, chỉ đọc vs nhập liệu rõ ràng
   ========================================================================== */
.tx-modal-body {
  background-color: #f1f4f9;
  padding: 1.15rem 1.35rem;
}

.tx-card {
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 0.5rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
  height: 100%;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.tx-card-header {
  background-color: #f8fafc;
  border-bottom: 1px solid #cbd5e1;
  padding: 0.68rem 1rem;
  font-size: 0.76rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #334155;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}

.tx-card-body {
  padding: 1rem;
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
}

/* Viền input / textarea rõ nét hẳn trên nền Card trắng */
.tx-modal .form-control,
.tx-modal .multiselect {
  border: 1.5px solid #94a3b8 !important;
  background-color: #ffffff !important;
  color: #0f172a !important;
  font-weight: 500;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.tx-modal .form-control::placeholder {
  color: #94a3b8 !important;
  font-weight: 400;
}

.tx-modal .form-control:hover:not(:disabled):not([readonly]) {
  border-color: #475569 !important;
}

.tx-modal .form-control:focus {
  border-color: #17a2b8 !important;
  box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.16) !important;
}

.tx-modal .form-control:disabled {
  background-color: #f1f5f9 !important;
  border-color: #cbd5e1 !important;
  color: #64748b !important;
  cursor: not-allowed;
}

/* Khối Ghi Chú Khách Hàng (Chỉ đọc) tách biệt hoàn toàn với ô textarea nhập liệu */
.tx-readonly-note {
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 0.375rem;
  padding: 0.7rem 0.85rem;
  color: #1e293b;
  font-size: 0.85rem;
  white-space: pre-wrap;
  line-height: 1.55;
}


.tx-items-table thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background-color: #f1f5f9 !important;
  color: #334155 !important;
  font-size: 0.74rem !important;
  font-weight: 700 !important;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  padding: 0.65rem 0.75rem !important;
  border-bottom: 1.5px solid #cbd5e1 !important;
}

.tx-items-table tbody td {
  padding: 0.72rem 0.75rem !important;
  border-bottom: 1px solid #e2e8f0;
  font-variant-numeric: tabular-nums;
}

/* Khối Tổng Cộng nổi bật, sắc nét */
.tx-summary-box {
  background-color: #fff5f5;
  border: 1.5px solid #fecaca;
  border-radius: 0.5rem;
  padding: 0.85rem 1rem;
  font-variant-numeric: tabular-nums;
}
/* Ẩn placeholder khi focus để con trỏ chuột không đè lên số 0 */
input:focus::placeholder,
textarea:focus::placeholder {
  color: transparent !important;
  opacity: 0 !important;
}
input:focus::-webkit-input-placeholder {
  color: transparent !important;
  opacity: 0 !important;
}
input:focus::-moz-placeholder {
  color: transparent !important;
  opacity: 0 !important;
}
.btn-reject-deposit {
  background-color: #ffffff;
  color: #f82249;
  border: 1px solid #f82249;
  transition: all 0.15s ease;
}
.btn-reject-deposit:hover,
.btn-reject-deposit:focus {
  background-color: #f82249;
  border-color: #f82249;
  color: #ffffff;
  box-shadow: 0 2px 6px 0 rgba(248, 34, 73, 0.22);
}
.tx-part-dropdown {
  position: fixed;
  z-index: 2050;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 0.5rem;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
  overflow: hidden;
  max-width: 92vw;
}
.tx-part-dropdown-list {
  max-height: 260px;
  overflow-y: auto;
  padding: 4px;
}
.tx-part-option {
  display: flex;
  width: 100%;
  text-align: left;
  background: transparent;
  border: none;
  border-radius: 0.375rem;
  padding: 7px 10px;
  font-size: 0.84rem;
  cursor: pointer;
  transition: background-color 0.12s ease;
}
.tx-part-option:hover,
.tx-part-option.active {
  background-color: #eff6ff;
}
.tx-modal-footer .btn {
  height: 38px !important;
  min-height: 38px !important;
  padding: 0 16px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  gap: 6px !important;
  font-size: 0.875rem !important;
  line-height: 1 !important;
  white-space: nowrap !important;
}
.tx-modal-footer .btn i {
  font-size: 1rem;
  line-height: 1;
}
.tx-footer-divider {
  width: 1px;
  height: 22px;
  background-color: #cbd5e1;
  margin: 0 4px;
}
.tx-btn-utility {
  background-color: #f1f5f9 !important;
  border: 1px solid #e2e8f0 !important;
  color: #475569 !important;
}
.tx-btn-utility:hover,
.tx-btn-utility:focus {
  background-color: #e2e8f0 !important;
  border-color: #cbd5e1 !important;
  color: #0f172a !important;
}
</style>



