<template>
  <div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header & Thanh thao tác đồng bộ chuẩn chiều cao mọi trang Admin (py-3 + mb-4) -->
    <div class="d-flex flex-wrap flex-md-nowrap justify-content-between align-items-center gap-2 mb-4 cau-hinh-header">
      <h4 class="fw-bold py-3 mb-0">
        <span class="text-muted fw-light">Quản Trị &amp; Hệ Thống /</span> Cấu Hình Hệ Thống
      </h4>

      <div
        class="align-items-center gap-2 flex-shrink-0 header-actions-slot"
        :class="activeTab === 'cache' ? 'd-none d-md-flex is-hidden-slot' : 'd-flex'"
        :aria-hidden="activeTab === 'cache'"
      >
        <span
          v-if="hasUnsavedChanges"
          class="badge bg-label-warning fw-semibold px-2 py-2"
          style="font-size: 0.76rem;"
        >
          Có thay đổi chưa lưu
        </span>
        <button
          type="button"
          class="btn btn-outline-secondary px-3"
          @click="resetToInitial"
          :disabled="isSubmitting || !hasUnsavedChanges || activeTab === 'cache'"
          :tabindex="activeTab === 'cache' ? -1 : 0"
        >
          Đặt lại
        </button>
        <button
          type="button"
          class="btn btn-primary px-4 shadow-sm"
          @click="saveSettings"
          :disabled="isSubmitting || activeTab === 'cache'"
          :tabindex="activeTab === 'cache' ? -1 : 0"
        >
          <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
          <i v-else class="bx bx-save me-1"></i>
          {{ isSubmitting ? 'Đang Lưu...' : 'Lưu Thay Đổi' }}
        </button>
      </div>
    </div>

    <!-- Navigation Pills chuẩn đồng bộ trang Hồ sơ (Sneat Admin) -->
    <ul class="nav nav-pills flex-column flex-md-row mb-4 gap-1" role="tablist">
      <li class="nav-item" v-for="tab in tabs" :key="tab.key">
        <button
          type="button"
          class="nav-link"
          :class="{ active: activeTab === tab.key }"
          @click="activeTab = tab.key"
          role="tab"
        >
          <i class="bx me-1" :class="tab.icon"></i>{{ tab.label }}
        </button>
      </li>
    </ul>

    <!-- Loading State -->
    <div v-if="isFetching" class="card p-5 text-center mb-4">
      <div class="spinner-border text-primary mx-auto mb-3" role="status">
        <span class="visually-hidden">Đang tải...</span>
      </div>
      <p class="text-muted mb-0">Đang tải dữ liệu cấu hình hệ thống...</p>
    </div>

    <div v-else>
      <!-- TAB 1: DOANH NGHIỆP, CƠ SỞ & MẠNG XÃ HỘI -->
      <div v-show="activeTab === 'company'" class="row g-4">
        <!-- 1A. Thông tin chung -->
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="mb-0 fw-bold text-dark">Thông Tin Doanh Nghiệp</h5>
              <span class="text-muted small">Đồng bộ ra Website, Báo Giá và Hóa Đơn A4</span>
            </div>

            <div class="card-body pt-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="company_name" class="form-label fw-medium text-dark">
                    Tên Doanh Nghiệp <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    id="company_name"
                    class="form-control"
                    placeholder="JPM Marine"
                    v-model="formData.company_name"
                  />
                </div>

                <div class="col-md-6">
                  <label for="company_hotline" class="form-label fw-medium text-dark">
                    Hotline CSKH Chung <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    id="company_hotline"
                    class="form-control"
                    placeholder="0357 993 134"
                    v-model="formData.company_hotline"
                  />
                </div>

                <div class="col-md-6">
                  <label for="company_email" class="form-label fw-medium text-dark">
                    Email Liên Hệ <span class="text-danger">*</span>
                  </label>
                  <input
                    type="email"
                    id="company_email"
                    class="form-control"
                    placeholder="tauthuyennhatbanjpvn@gmail.com"
                    v-model="formData.company_email"
                  />
                </div>

                <div class="col-md-6">
                  <label for="business_hours" class="form-label fw-medium text-dark">
                    Giờ Mở Cửa
                  </label>
                  <input
                    type="text"
                    id="business_hours"
                    class="form-control"
                    placeholder="Thứ 2 - Thứ 7: 08:00 - 17:30"
                    v-model="formData.business_hours"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 1B. Hệ thống Cơ Sở & Bản Đồ (hỗ trợ 1 hoặc nhiều chi nhánh toàn quốc) -->
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 fw-bold text-dark">Hệ Thống Cơ Sở &amp; Bản Đồ</h5>
                <span class="badge bg-label-primary">{{ branches.length }} cơ sở</span>
              </div>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary"
                @click="addBranch"
              >
                <i class="bx bx-plus me-1"></i>Thêm cơ sở
              </button>
            </div>

            <div class="card-body pt-4">
              <!-- Thanh chọn nhanh cơ sở khi có >= 2 cơ sở -->
              <div v-if="branches.length > 1" class="d-flex flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <button
                  v-for="(branch, idx) in branches"
                  :key="idx"
                  type="button"
                  class="btn btn-sm"
                  :class="activeBranchIndex === idx ? 'btn-primary shadow-sm' : 'btn-outline-secondary'"
                  @click="activeBranchIndex = idx"
                >
                  <i v-if="branch.is_primary" class="bx bxs-star me-1"></i>
                  {{ branch.name || `Cơ sở ${idx + 1}` }}
                </button>
              </div>

              <div v-if="activeBranch" class="row g-4">
                <!-- Cột trái: Thông tin cơ sở đang chọn -->
                <div class="col-lg-7">
                  <div class="row g-3">
                    <div class="col-md-7">
                      <label class="form-label fw-medium text-dark">
                        Tên Cơ Sở <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        class="form-control"
                        placeholder="VD: Trụ sở chính TP.HCM"
                        v-model="activeBranch.name"
                      />
                    </div>

                    <div class="col-md-5">
                      <label class="form-label fw-medium text-dark">Hotline Chi Nhánh</label>
                      <input
                        type="text"
                        class="form-control"
                        :placeholder="formData.company_hotline || 'Dùng hotline chung'"
                        v-model="activeBranch.hotline"
                      />
                    </div>

                    <div class="col-12">
                      <label class="form-label fw-medium text-dark">
                        Địa Chỉ Cơ Sở <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        class="form-control"
                        placeholder="137/2 Đ.Phan Anh - Q.Bình Tân - TP.Hồ Chí Minh"
                        v-model="activeBranch.address"
                      />
                    </div>

                    <div class="col-12">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-medium text-dark mb-0">
                          Link Google Maps
                        </label>
                        <button
                          v-if="activeBranch.map_url"
                          type="button"
                          class="btn btn-sm btn-link text-danger p-0 text-decoration-none"
                          @click="activeBranch.map_url = ''"
                        >
                          <i class="bx bx-x"></i> Xóa
                        </button>
                      </div>
                      <input
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': isActiveBranchMapInvalid }"
                        placeholder="Dán link Google Maps hoặc mã <iframe> (để trống = tự theo địa chỉ)"
                        v-model="activeBranch.map_url"
                        @blur="normalizeBranchMapInput(activeBranchIndex)"
                      />
                      <div v-if="isActiveBranchMapInvalid" class="invalid-feedback">
                        Link không phải Google Maps hợp lệ — hãy dán đường dẫn từ Google Maps hoặc mã nhúng iframe.
                      </div>
                    </div>

                    <div v-if="branches.length > 1" class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                      <div>
                        <span v-if="activeBranch.is_primary" class="badge bg-label-primary py-2 px-3">
                          <i class="bx bxs-star me-1"></i>Đang là Trụ sở chính (hiển thị trên Hóa đơn &amp; Báo giá)
                        </span>
                        <button
                          v-else
                          type="button"
                          class="btn btn-sm btn-outline-primary"
                          @click="setPrimaryBranch(activeBranchIndex)"
                        >
                          <i class="bx bx-star me-1"></i>Đặt làm Trụ sở chính
                        </button>
                      </div>
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        @click="removeBranch(activeBranchIndex)"
                      >
                        <i class="bx bx-trash me-1"></i>Xóa cơ sở này
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Cột phải: Live Preview Bản Đồ -->
                <div class="col-lg-5">
                  <div class="border rounded p-3 bg-light h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                      <span class="fw-semibold text-dark small">
                        <i class="bx bx-map text-primary me-1"></i>Xem Trước Bản Đồ
                      </span>
                      <div class="d-flex align-items-center gap-2">
                        <span
                          v-if="isActiveBranchMapInvalid"
                          class="badge bg-label-danger"
                          style="font-size: 0.7rem;"
                        >
                          Link sai
                        </span>
                        <span
                          v-else-if="activeBranchCleanMapUrl"
                          class="badge bg-label-primary"
                          style="font-size: 0.7rem;"
                        >
                          Ghim chính xác
                        </span>
                        <span
                          v-else
                          class="badge bg-label-secondary"
                          style="font-size: 0.7rem;"
                        >
                          Theo địa chỉ
                        </span>
                        <a
                          :href="activeBranchDirectionsUrl"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="small text-primary text-decoration-none"
                          title="Mở trên Google Maps"
                        >
                          <i class="bx bx-link-external"></i>
                        </a>
                      </div>
                    </div>

                    <div class="rounded overflow-hidden border bg-white flex-grow-1" style="min-height: 235px;">
                      <iframe
                        :src="activeBranchEmbedUrl"
                        title="Xem trước bản đồ Google Maps"
                        frameborder="0"
                        style="border: 0; width: 100%; height: 100%; min-height: 235px; display: block;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                      ></iframe>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Mạng Xã Hội -->
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3">
              <h5 class="mb-0 fw-bold text-dark">Liên Kết Mạng Xã Hội &amp; Kênh CSKH</h5>
            </div>

            <div class="card-body pt-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="social_zalo" class="form-label fw-medium text-dark">
                    Zalo CSKH <span class="text-danger">*</span>
                  </label>
                  <input
                    type="url"
                    id="social_zalo"
                    class="form-control"
                    placeholder="https://zalo.me/0357993134"
                    v-model="formData.social_zalo"
                  />
                </div>

                <div class="col-md-6">
                  <label for="social_facebook" class="form-label fw-medium text-dark">Facebook Fanpage</label>
                  <input
                    type="url"
                    id="social_facebook"
                    class="form-control"
                    placeholder="https://facebook.com/..."
                    v-model="formData.social_facebook"
                  />
                </div>

                <div class="col-md-6">
                  <label for="social_youtube" class="form-label fw-medium text-dark">Kênh YouTube</label>
                  <input
                    type="url"
                    id="social_youtube"
                    class="form-control"
                    placeholder="https://youtube.com/@..."
                    v-model="formData.social_youtube"
                  />
                </div>

                <div class="col-md-6">
                  <label for="social_instagram" class="form-label fw-medium text-dark">Instagram</label>
                  <input
                    type="url"
                    id="social_instagram"
                    class="form-control"
                    placeholder="https://instagram.com/..."
                    v-model="formData.social_instagram"
                  />
                </div>

                <div class="col-md-6">
                  <label for="social_tiktok" class="form-label fw-medium text-dark">TikTok</label>
                  <input
                    type="url"
                    id="social_tiktok"
                    class="form-control"
                    placeholder="https://tiktok.com/@..."
                    v-model="formData.social_tiktok"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Gửi Email Tự Động (Gmail SMTP — Miễn Phí 100%) -->
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <h5 class="mb-0 fw-bold text-dark">Gửi Email Tự Động (Báo Giá &amp; Hóa Đơn)</h5>
                <small class="text-muted">Kết nối trực tiếp Gmail miễn phí (tối đa ~500 mail/ngày) — tự động gửi Phiếu Báo Giá &amp; Hóa Đơn cho khách.</small>
              </div>
              <div class="d-flex align-items-center gap-3">
                <span
                  class="badge fw-semibold px-2 py-2"
                  :class="formData.smtp_enabled === '1' && smtpPasswordConfigured ? 'bg-label-primary' : (formData.smtp_enabled === '1' ? 'bg-label-warning' : 'bg-label-secondary')"
                >
                  {{ formData.smtp_enabled === '1' && smtpPasswordConfigured ? 'Đang hoạt động' : (formData.smtp_enabled === '1' ? 'Thiếu App Password' : 'Đang tắt') }}
                </span>
                <div class="form-check form-switch mb-0">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    id="smtp_enabled_switch"
                    :checked="formData.smtp_enabled === '1'"
                    @change="formData.smtp_enabled = $event.target.checked ? '1' : '0'"
                    style="cursor: pointer;"
                  />
                  <label class="form-check-label fw-semibold text-dark small" for="smtp_enabled_switch">Bật gửi mail</label>
                </div>
              </div>
            </div>

            <div class="card-body pt-4">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="smtp_username" class="form-label fw-medium text-dark">
                    Tài Khoản Gmail Gửi Mail
                  </label>
                  <input
                    type="email"
                    id="smtp_username"
                    class="form-control"
                    placeholder="VD: congty@gmail.com"
                    v-model="formData.smtp_username"
                  />
                  <div class="form-text">Đồng bộ theo <strong>Email Liên Hệ</strong> ở trên (hoặc nhập Gmail khác nếu muốn gửi riêng).</div>
                </div>

                <div class="col-md-6">
                  <div class="d-flex justify-content-between align-items-center">
                    <label for="smtp_password" class="form-label fw-medium text-dark mb-1">
                      Mật Khẩu Ứng Dụng Gmail (App Password)
                    </label>
                    <a
                      href="https://myaccount.google.com/apppasswords"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="small text-primary text-decoration-none"
                    >
                      Lấy App Password miễn phí <i class="bx bx-link-external"></i>
                    </a>
                  </div>
                  <div class="input-group input-group-merge">
                    <input
                      :type="showSmtpPassword ? 'text' : 'password'"
                      id="smtp_password"
                      class="form-control font-monospace"
                      :placeholder="smtpPasswordConfigured ? 'Đã lưu an toàn (để trống nếu giữ nguyên)' : 'Nhập 16 ký tự App Password của Google...'"
                      v-model="formData.smtp_password"
                      autocomplete="new-password"
                    />
                    <span class="input-group-text cursor-pointer" @click="showSmtpPassword = !showSmtpPassword">
                      <i class="bx" :class="showSmtpPassword ? 'bx-show' : 'bx-hide'"></i>
                    </span>
                  </div>
                  <div class="form-text">
                    Đây là mã 16 ký tự tạo trong Google Tài khoản (không dùng mật khẩu đăng nhập Gmail thường). Cần bật Xác minh 2 bước trước khi lấy mã.
                  </div>
                </div>
              </div>

              <!-- Tùy chọn nâng cao SMTP (Mặc định sẵn Gmail miễn phí) -->
              <div class="mt-3">
                <button
                  type="button"
                  class="btn btn-link btn-sm p-0 text-decoration-none text-muted"
                  @click="showAdvancedSmtp = !showAdvancedSmtp"
                >
                  <i class="bx me-1" :class="showAdvancedSmtp ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                  Cấu hình máy chủ nâng cao (Mặc định: Gmail <code>smtp.gmail.com:587</code>)
                </button>

                <div v-if="showAdvancedSmtp" class="row g-3 mt-1 pt-2 border-top">
                  <div class="col-md-5">
                    <label for="smtp_host" class="form-label small fw-medium text-dark">Máy chủ SMTP (Host)</label>
                    <input type="text" id="smtp_host" class="form-control form-control-sm" placeholder="smtp.gmail.com" v-model="formData.smtp_host" />
                  </div>
                  <div class="col-md-3">
                    <label for="smtp_port" class="form-label small fw-medium text-dark">Cổng (Port)</label>
                    <input type="number" id="smtp_port" class="form-control form-control-sm" placeholder="587" v-model="formData.smtp_port" />
                  </div>
                  <div class="col-md-4">
                    <label for="smtp_encryption" class="form-label small fw-medium text-dark">Mã hóa</label>
                    <select id="smtp_encryption" class="form-select form-select-sm" v-model="formData.smtp_encryption">
                      <option value="tls">TLS / STARTTLS (Cổng 587 — Khuyên dùng)</option>
                      <option value="ssl">SSL (Cổng 465)</option>
                      <option value="">Không mã hóa</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Gửi Email Kiểm Thử Ngay -->
              <div class="mt-4 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                  Bấm <strong>Lưu Thay Đổi</strong> phía trên sau khi nhập App Password, rồi gửi thử 1 Phiếu Báo Giá mẫu:
                </div>
                <div class="d-flex align-items-center gap-2 flex-grow-1 flex-sm-grow-0">
                  <input
                    type="email"
                    class="form-control form-control-sm"
                    style="min-width: 240px;"
                    v-model="testEmailRecipient"
                    :placeholder="formData.company_email || 'Nhập email nhận thư test...'"
                  />
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary text-nowrap px-3"
                    :disabled="isSendingTestEmail"
                    @click="handleSendTestEmail"
                  >
                    <span v-if="isSendingTestEmail" class="spinner-border spinner-border-sm me-1"></span>
                    <i v-else class="bx bx-mail-send me-1"></i>
                    {{ isSendingTestEmail ? 'Đang gửi...' : 'Gửi Mail Test' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 2: GIAO DIỆN, VIDEO NỀN & BANNER CLIENT -->
      <div v-show="activeTab === 'appearance'" class="row g-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3">
              <h5 class="mb-0 fw-bold text-dark">Banner Trang Chủ &amp; Video Nền</h5>
            </div>

            <div class="card-body pt-4">
              <div class="row g-4">
                <div class="col-lg-7">
                  <div class="mb-3">
                    <label for="homepage_youtube_url" class="form-label fw-medium text-dark">
                      Link Video YouTube Nền <span class="text-danger">*</span>
                    </label>
                    <input
                      type="text"
                      id="homepage_youtube_url"
                      class="form-control"
                      placeholder="https://www.youtube.com/watch?v=5CVzOqvqI38"
                      v-model="formData.homepage_youtube_url"
                      @input="updateYoutubePreview"
                    />
                  </div>

                  <div class="row g-3">
                    <div class="col-md-6">
                      <label for="homepage_hero_title" class="form-label fw-medium text-dark">
                        Tiêu Đề Thương Hiệu <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        id="homepage_hero_title"
                        class="form-control"
                        placeholder="JPM MARINE"
                        v-model="formData.homepage_hero_title"
                      />
                    </div>
                    <div class="col-md-6">
                      <label for="homepage_hero_subtitle" class="form-label fw-medium text-dark">
                        Slogan Phụ <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        id="homepage_hero_subtitle"
                        class="form-control"
                        placeholder="PHỤ TÙNG TÀU THUYỀN NHẬT BẢN"
                        v-model="formData.homepage_hero_subtitle"
                      />
                    </div>
                  </div>
                </div>

                <div class="col-lg-5">
                  <div class="border rounded p-3 bg-light h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fw-semibold text-dark small">Xem Trước Video</span>
                      <span v-if="previewVideoId" class="badge bg-label-primary">ID: {{ previewVideoId }}</span>
                      <span v-else class="badge bg-label-danger">Link không hợp lệ</span>
                    </div>

                    <div v-if="previewVideoId" class="ratio ratio-16x9 rounded overflow-hidden shadow-sm border bg-black my-auto">
                      <iframe
                        :src="'https://www.youtube.com/embed/' + previewVideoId + '?autoplay=0&controls=1&rel=0'"
                        title="YouTube video player"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                      ></iframe>
                    </div>
                    <div v-else class="p-4 bg-white rounded border text-muted text-center my-auto small">
                      <i class="bx bx-video-off fs-2 mb-1 d-block text-secondary"></i>
                      Nhập đường dẫn YouTube hợp lệ để xem trước.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="mb-0 fw-bold text-dark">Banner Các Trang Client</h5>
              <span class="text-muted small">Khuyến nghị tỷ lệ ngang 1920×600px (JPG, PNG, WebP)</span>
            </div>

            <div class="card-body pt-4">
              <div class="row g-3">
                <div class="col-lg-6" v-for="banner in bannerList" :key="banner.key">
                  <div class="border rounded p-3 bg-light h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <label class="form-label fw-semibold text-dark mb-0 small">
                        <i class="bx text-primary me-1" :class="banner.icon"></i>{{ banner.name }}
                      </label>
                      <span v-if="formData[banner.imageKey]" class="badge bg-label-primary" style="font-size: 0.68rem;">Ảnh tùy chỉnh</span>
                      <span v-else class="badge bg-label-secondary" style="font-size: 0.68rem;">Mặc định</span>
                    </div>

                    <div class="border rounded bg-white overflow-hidden mb-2" style="height: 108px;">
                      <img
                        v-if="formData[banner.imageKey] || banner.defaultImg"
                        :src="getPreviewUrl(formData[banner.imageKey] || banner.defaultImg)"
                        :alt="banner.name"
                        style="width: 100%; height: 100%; object-fit: cover;"
                        @error="$event.target.style.display = 'none'"
                      />
                    </div>

                    <div class="d-flex align-items-center gap-2">
                      <input
                        type="file"
                        :id="'banner_file_' + banner.key"
                        class="form-control form-control-sm flex-grow-1"
                        accept="image/*,.jpg,.jpeg,.png,.webp"
                        @change="handleBannerFileUpload($event, banner.imageKey)"
                        :disabled="isUploadingBanner && currentUploadKey === banner.imageKey"
                      />
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger flex-shrink-0"
                        @click="clearBannerImage(banner.imageKey, banner.key)"
                        :disabled="!formData[banner.imageKey] || (isUploadingBanner && currentUploadKey === banner.imageKey)"
                        title="Xóa ảnh tùy chỉnh (quay về mặc định)"
                      >
                        <span v-if="isUploadingBanner && currentUploadKey === banner.imageKey" class="spinner-border spinner-border-sm"></span>
                        <i v-else class="bx bx-trash"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: TÀI KHOẢN NGÂN HÀNG & VIETQR -->
      <div v-show="activeTab === 'vietqr'" class="row g-4">
        <div class="col-12" style="position: relative; z-index: 5;">
          <div class="card" style="overflow: visible;">
            <div class="card-header border-bottom py-3">
              <h5 class="mb-0 fw-bold text-dark">Tài Khoản Ngân Hàng &amp; Mã VietQR Nhận Cọc</h5>
            </div>

            <div class="card-body pt-4">
              <div class="row g-4">
                <div class="col-lg-7">
                  <div class="mb-3">
                    <label class="form-label fw-medium text-dark">
                      Ngân Hàng Thụ Hưởng <span class="text-danger">*</span>
                    </label>
                    <v-select
                      v-model="formData.vietqr_bank_id"
                      :options="bankOptions"
                      :searchable="true"
                      :can-clear="false"
                      placeholder="Tìm hoặc chọn ngân hàng..."
                    />
                  </div>

                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label for="vietqr_account_no" class="form-label fw-medium text-dark">
                        Số Tài Khoản Nhận Tiền <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        id="vietqr_account_no"
                        class="form-control font-monospace"
                        placeholder="VD: 0357993134"
                        v-model="formData.vietqr_account_no"
                      />
                    </div>

                    <div class="col-md-6">
                      <label for="vietqr_prefix" class="form-label fw-medium text-dark">
                        Tiền Tố Nội Dung CK <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        id="vietqr_prefix"
                        class="form-control text-uppercase"
                        placeholder="COC hoặc JPM"
                        v-model="formData.vietqr_prefix"
                      />
                    </div>
                  </div>

                  <div class="mb-3">
                    <label for="vietqr_account_name" class="form-label fw-medium text-dark">
                      Tên Chủ Tài Khoản (In hoa không dấu) <span class="text-danger">*</span>
                    </label>
                    <input
                      type="text"
                      id="vietqr_account_name"
                      class="form-control text-uppercase"
                      placeholder="VD: NGUYEN THANH VIET"
                      v-model="formData.vietqr_account_name"
                    />
                  </div>

                  <div class="mb-0">
                    <label class="form-label fw-medium text-dark">
                      Mẫu Hiển Thị Khung QR
                    </label>
                    <v-select
                      v-model="formData.vietqr_template"
                      :options="templateOptions"
                      :can-clear="false"
                      placeholder="Chọn kiểu dáng khung QR..."
                    />
                  </div>
                </div>

                <div class="col-lg-5">
                  <div class="border rounded p-3 bg-light text-center h-100 d-flex flex-column align-items-center">
                    <div class="d-flex justify-content-between align-items-center w-100 mb-3 pb-2 border-bottom">
                      <span class="fw-semibold text-dark small">Xem Trước Mã VietQR</span>
                      <span class="badge bg-label-primary">{{ formData.vietqr_bank_id || 'STB' }}</span>
                    </div>

                    <div class="bg-white p-2 rounded shadow-sm border mb-3 d-inline-block">
                      <img
                        :src="previewQrUrl"
                        alt="Preview VietQR Napas"
                        class="img-fluid rounded"
                        style="max-height: 240px; width: 100%; max-width: 220px; object-fit: contain;"
                      />
                    </div>

                    <div class="text-start small bg-white p-3 rounded border w-100 mb-2">
                      <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Ngân hàng:</span>
                        <span class="fw-bold text-dark">{{ formData.vietqr_bank_name || 'Sacombank' }} ({{ formData.vietqr_bank_id || 'STB' }})</span>
                      </div>
                      <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Số tài khoản:</span>
                        <span class="fw-bold text-primary font-monospace">{{ formData.vietqr_account_no || 'Chưa nhập' }}</span>
                      </div>
                      <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Chủ tài khoản:</span>
                        <span class="fw-bold text-dark">{{ (formData.vietqr_account_name || 'Chưa nhập').toUpperCase() }}</span>
                      </div>
                      <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Nội dung mẫu:</span>
                        <span class="fw-bold text-danger font-monospace">{{ (formData.vietqr_prefix || 'COC').trim().toUpperCase() }} YCBG-DEMO</span>
                      </div>
                    </div>

                    <small class="text-muted mt-auto pt-1 d-block text-center">
                      Quét thử bằng App ngân hàng để kiểm tra trước khi Lưu.
                    </small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: BỘ NHỚ ĐỆM & HIỆU NĂNG -->
      <div v-show="activeTab === 'cache'" class="row g-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header border-bottom py-3">
              <h5 class="mb-0 fw-bold text-dark">Bộ Nhớ Đệm &amp; Hiệu Năng (Cache)</h5>
            </div>

            <div class="card-body pt-4">
              <div class="mb-3">
                <p class="text-dark fw-medium mb-1">
                  Kiến trúc bộ nhớ đệm: <span class="text-primary fw-semibold">Failover Cache (Redis &rarr; File Driver &rarr; Memory Array)</span>
                </p>
                <p class="text-muted small mb-0" style="line-height: 1.6;">
                  Hệ thống tự động lưu sẵn danh mục Thương hiệu, Loại động cơ, Model và Nhóm phụ tùng vào bộ nhớ đệm tốc độ cao giúp tra cứu nhanh và giảm tải truy vấn cơ sở dữ liệu.
                </p>
              </div>

              <div v-if="cacheStats" class="mb-4 p-3 bg-light rounded border">
                <div class="d-flex align-items-center mb-2">
                  <i class="bx bx-check-circle text-primary fs-5 me-2"></i>
                  <span class="fw-semibold text-dark small">Dữ liệu đã nạp sẵn vào bộ nhớ đệm:</span>
                </div>
                <div class="row g-2 text-dark small">
                  <div class="col-6 col-sm-3">
                    <div class="p-2 border rounded bg-white text-center">
                      <div class="text-muted small">Thương hiệu</div>
                      <div class="fw-bold fs-6 text-primary">{{ cacheStats.thuong_hieu ?? cacheStats.cached_brands ?? 0 }}</div>
                    </div>
                  </div>
                  <div class="col-6 col-sm-3">
                    <div class="p-2 border rounded bg-white text-center">
                      <div class="text-muted small">Loại động cơ</div>
                      <div class="fw-bold fs-6 text-primary">{{ cacheStats.loai_dong_co ?? cacheStats.cached_engine_types ?? 0 }}</div>
                    </div>
                  </div>
                  <div class="col-6 col-sm-3">
                    <div class="p-2 border rounded bg-white text-center">
                      <div class="text-muted small">Model máy</div>
                      <div class="fw-bold fs-6 text-primary">{{ cacheStats.dong_co_model ?? cacheStats.cached_models ?? 0 }}</div>
                    </div>
                  </div>
                  <div class="col-6 col-sm-3">
                    <div class="p-2 border rounded bg-white text-center">
                      <div class="text-muted small">Nhóm phụ tùng</div>
                      <div class="fw-bold fs-6 text-primary">{{ cacheStats.nhom_phu_tung ?? cacheStats.cached_part_groups ?? 0 }}</div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top">
                <div class="text-muted small">
                  Khuyến nghị bấm <strong>Làm Ấm Cache</strong> sau khi thay đổi lớn danh mục để khách tra cứu mượt mà nhất.
                </div>
                <div class="d-flex gap-2">
                  <button
                    type="button"
                    class="btn btn-outline-danger px-4"
                    @click="handleClearCache(false)"
                    :disabled="isClearingCache"
                  >
                    <i class="bx bx-trash me-1"></i> Xóa Trắng Cache
                  </button>
                  <button
                    type="button"
                    class="btn btn-primary px-4 shadow-sm"
                    @click="handleClearCache(true)"
                    :disabled="isClearingCache"
                  >
                    <span v-if="isClearingCache" class="spinner-border spinner-border-sm me-1" role="status"></span>
                    <i v-else class="bx bx-bolt-circle me-1"></i>
                    {{ isClearingCache ? 'Đang làm ấm...' : 'Làm Ấm Cache' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query';
import axiosClient from '../../../api/axiosClient';
import { createToaster } from '../../../utils/notify';
import { compressImage } from '../../../utils/imageOptimizer';
import { notifySiteSettingsUpdated } from '../../../composables/useSiteSettings';
import { getImageUrl } from '../../../utils/imageUrl';
import {
  extractGoogleMapsUrl,
  toGoogleMapsEmbedUrl,
  toGoogleMapsDirectionsUrl,
  parseCompanyBranches,
} from '../../../utils/googleMaps';

export default {
  name: 'CauHinhHeThong',
  setup() {
    const queryClient = useQueryClient();
    const toaster = createToaster({ position: 'top-right', duration: 3000 });
    const isSubmitting = ref(false);
    const activeTab = ref('company');

    const tabs = [
      { key: 'company', label: 'Doanh Nghiệp & Bản Đồ', icon: 'bx-buildings' },
      { key: 'appearance', label: 'Giao Diện & Banner', icon: 'bx-image' },
      { key: 'vietqr', label: 'Thanh Toán VietQR', icon: 'bx-qr-scan' },
      { key: 'cache', label: 'Hiệu Năng & Cache', icon: 'bx-tachometer' },
    ];

    // Danh sách dự phòng đầy đủ các ngân hàng Napas247 tại Việt Nam (tự cập nhật từ API chính thức api.vietqr.io/v2/banks)
    const fallbackBankOptions = [
      { value: 'STB', shortName: 'Sacombank', label: 'Sacombank (STB) - Ngân hàng Sài Gòn Thương Tín' },
      { value: 'VCB', shortName: 'Vietcombank', label: 'Vietcombank (VCB) - Ngân hàng Ngoại thương Việt Nam' },
      { value: 'ICB', shortName: 'VietinBank', label: 'VietinBank (ICB) - Ngân hàng Công thương Việt Nam' },
      { value: 'BIDV', shortName: 'BIDV', label: 'BIDV - Ngân hàng Đầu tư và Phát triển Việt Nam' },
      { value: 'VBA', shortName: 'Agribank', label: 'Agribank (VBA) - Ngân hàng Nông nghiệp & PTNT' },
      { value: 'MB', shortName: 'MBBank', label: 'MBBank (MB) - Ngân hàng Quân Đội' },
      { value: 'TCB', shortName: 'Techcombank', label: 'Techcombank (TCB) - Ngân hàng Kỹ Thương Việt Nam' },
      { value: 'ACB', shortName: 'ACB', label: 'ACB - Ngân hàng Á Châu' },
      { value: 'VPB', shortName: 'VPBank', label: 'VPBank (VPB) - Ngân hàng Việt Nam Thịnh Vượng' },
      { value: 'TPB', shortName: 'TPBank', label: 'TPBank (TPB) - Ngân hàng Tiên Phong' },
      { value: 'VIB', shortName: 'VIB', label: 'VIB - Ngân hàng Quốc tế Việt Nam' },
      { value: 'SHB', shortName: 'SHB', label: 'SHB - Ngân hàng Sài Gòn - Hà Nội' },
      { value: 'HDB', shortName: 'HDBank', label: 'HDBank (HDB) - Ngân hàng Phát triển TP.HCM' },
      { value: 'MSB', shortName: 'MSB', label: 'MSB - Ngân hàng Hàng Hải Việt Nam' },
      { value: 'OCB', shortName: 'OCB', label: 'OCB - Ngân hàng Phương Đông' },
      { value: 'LPB', shortName: 'LPBank', label: 'LPBank (LPB) - Ngân hàng Lộc Phát Việt Nam' },
      { value: 'SEAB', shortName: 'SeABank', label: 'SeABank (SEAB) - Ngân hàng Đông Nam Á' },
      { value: 'EIB', shortName: 'Eximbank', label: 'Eximbank (EIB) - Ngân hàng Xuất Nhập Khẩu Việt Nam' },
      { value: 'NAB', shortName: 'NamABank', label: 'NamABank (NAB) - Ngân hàng Nam Á' },
      { value: 'BAB', shortName: 'BacABank', label: 'BacABank (BAB) - Ngân hàng Bắc Á' },
      { value: 'ABB', shortName: 'ABBANK', label: 'ABBANK (ABB) - Ngân hàng An Bình' },
      { value: 'VAB', shortName: 'VietABank', label: 'VietABank (VAB) - Ngân hàng Việt Á' },
      { value: 'VIETBANK', shortName: 'VietBank', label: 'VietBank - Ngân hàng Việt Nam Thương Tín' },
      { value: 'BVB', shortName: 'BaoVietBank', label: 'BaoVietBank (BVB) - Ngân hàng Bảo Việt' },
      { value: 'KLB', shortName: 'KienLongBank', label: 'KienLongBank (KLB) - Ngân hàng Kiên Long' },
      { value: 'NCB', shortName: 'NCB', label: 'NCB - Ngân hàng Quốc Dân' },
      { value: 'PVCB', shortName: 'PVcomBank', label: 'PVcomBank (PVCB) - Ngân hàng Đại Chúng Việt Nam' },
      { value: 'SGICB', shortName: 'SaigonBank', label: 'SaigonBank (SGICB) - Ngân hàng Sài Gòn Công Thương' },
      { value: 'PGB', shortName: 'PGBank', label: 'PGBank (PGB) - Ngân hàng Thịnh vượng và Phát triển' },
      { value: 'VCCB', shortName: 'BVBank', label: 'BVBank / Timo (VCCB) - Ngân hàng Bản Việt' },
      { value: 'DOB', shortName: 'Vikki', label: 'Vikki / DongABank (DOB) - Ngân hàng Số Vikki' },
      { value: 'GPB', shortName: 'GPBank', label: 'GPBank (GPB) - Ngân hàng Dầu Khí Toàn Cầu' },
      { value: 'OJB', shortName: 'Oceanbank', label: 'MBV / OceanBank (OJB) - Ngân hàng Đại Dương' },
      { value: 'CBB', shortName: 'CBBank', label: 'VCBNeo / CBBank (CBB) - Ngân hàng Xây Dựng' },
      { value: 'CAKE', shortName: 'CAKE', label: 'CAKE by VPBank - Ngân hàng số CAKE' },
      { value: 'Ubank', shortName: 'Ubank', label: 'Ubank by VPBank - Ngân hàng số Ubank' },
      { value: 'TIMO', shortName: 'Timo', label: 'Timo by Ban Viet Bank' },
      { value: 'SHBVN', shortName: 'ShinhanBank', label: 'ShinhanBank (SHBVN) - Ngân hàng Shinhan Việt Nam' },
      { value: 'WVN', shortName: 'Woori', label: 'Woori Bank (WVN) - Ngân hàng Woori Việt Nam' },
      { value: 'HSBC', shortName: 'HSBC', label: 'HSBC Việt Nam' },
      { value: 'SCVN', shortName: 'StandardChartered', label: 'Standard Chartered Việt Nam' },
      { value: 'CIMB', shortName: 'CIMB', label: 'CIMB Việt Nam' },
      { value: 'PBVN', shortName: 'PublicBank', label: 'Public Bank Việt Nam' },
      { value: 'UOB', shortName: 'UnitedOverseas', label: 'UOB Việt Nam' },
      { value: 'IVB', shortName: 'IndovinaBank', label: 'Indovina Bank (IVB)' },
      { value: 'VRB', shortName: 'VRB', label: 'Ngân hàng Liên doanh Việt - Nga (VRB)' },
      { value: 'COOPBANK', shortName: 'COOPBANK', label: 'Ngân hàng Hợp tác xã Việt Nam (Co-opBank)' },
    ];

    const bankOptions = ref([...fallbackBankOptions]);

    const fetchVietQrBanks = async () => {
      try {
        const res = await fetch('https://api.vietqr.io/v2/banks');
        if (!res.ok) return;
        const json = await res.json();
        if (Array.isArray(json?.data) && json.data.length > 0) {
          const liveBanks = json.data
            .filter((b) => b.code && (b.transferSupported === 1 || b.isTransfer === 1))
            .map((b) => ({
              value: b.code,
              shortName: b.shortName || b.code,
              label: `${b.shortName || b.code} (${b.code}) - ${b.name}`,
            }));
          if (liveBanks.length > 0) {
            bankOptions.value = liveBanks;
          }
        }
      } catch (_) {
        // Giữ nguyên danh sách dự phòng đầy đủ khi không truy cập được api.vietqr.io
      }
    };

    const templateOptions = [
      { value: 'compact', label: 'Gọn sạch: Mã QR + Logo Napas & Ngân hàng (Khuyên dùng)' },
      { value: 'compact2', label: 'Đầy đủ: Kèm Tên chủ TK, Số TK và Số tiền ở chân ảnh QR' },
      { value: 'qr_only', label: 'Đơn giản: Chỉ hiển thị mã QR vuông' },
    ];

    const defaultData = {
      homepage_youtube_url: 'https://www.youtube.com/watch?v=5CVzOqvqI38',
      homepage_hero_title: 'JPM MARINE',
      homepage_hero_subtitle: 'PHỤ TÙNG TÀU THUYỀN NHẬT BẢN',
      store_banner_image: '/client/image/shop_banner.png',
      store_banner_title: 'Cửa Hàng Phụ Tùng',
      store_banner_subtitle: 'Khám phá hệ sinh thái phụ tùng động cơ thủy, dầu nhớt và vật tư hàng hải chính hãng từ các thương hiệu dẫn đầu.',
      lookup_banner_image: '/client/image/tracuu_banner.png',
      lookup_banner_title: 'Tra Cứu Phụ Tùng',
      lookup_banner_subtitle: 'Tra cứu chính xác phụ tùng thay thế, sơ đồ rã máy chi tiết và mã kỹ thuật tiêu chuẩn cho từng model động cơ thủy của bạn.',
      news_banner_image: '/client/image/news_banner.png',
      news_banner_title: 'Tin Tức & Cẩm Nang',
      news_banner_subtitle: 'Tổng hợp những kiến thức chuyên sâu về vận hành tàu thuyền, cẩm nang bảo dưỡng động cơ thủy và xu hướng công nghệ hàng hải.',
      support_banner_image: '/client/image/hotro_banner.png',
      support_banner_title: 'Trung Tâm Hỗ Trợ & Kỹ Thuật',
      support_banner_subtitle: 'Đồng hành cùng mọi hải trình của bạn. Đội ngũ kỹ sư và chuyên viên JPM Marine luôn sẵn sàng tư vấn tra cứu mã phụ tùng OEM và hỗ trợ 24/7.',
      company_name: 'JPM Marine',
      company_address: '137/2 Đ.Phan Anh - Q.Bình Tân - TP.Hồ Chí Minh',
      company_map_embed: 'https://www.google.com/maps/place/Linh+Ki%E1%BB%87n+Cano-T%C3%A0u+Thu%E1%BB%B7+Nh%E1%BA%ADt+B%E1%BA%A3n/@10.7651704,106.6229355,17z/data=!4m14!1m7!3m6!1s0x31752d005a2f4c87:0xb03ab93b181af507!2zTGluaCBLaeG7h24gQ2Fuby1Uw6B1IFRodeG7tyBOaOG6rXQgQuG6o24!8m2!3d10.7651704!4d106.6229355!16s%2Fg%2F11wxsxlt_y!3m5!1s0x31752d005a2f4c87:0xb03ab93b181af507!8m2!3d10.7651704!4d106.6229355!16s%2Fg%2F11wxsxlt_y?entry=ttu',
      company_branches: '',
      company_hotline: '0357 993 134',
      company_email: 'tauthuyennhatbanjpvn@gmail.com',
      business_hours: 'Thứ 2 - Thứ 7: 08:00 - 17:30 (Chủ nhật nghỉ)',
      social_facebook: '',
      social_youtube: '',
      social_zalo: 'https://zalo.me/0357993134',
      social_instagram: '',
      social_tiktok: '',
      vietqr_bank_id: 'STB',
      vietqr_bank_name: 'Sacombank',
      vietqr_account_no: '0357993134',
      vietqr_account_name: 'NGUYEN THANH VIET',
      vietqr_template: 'compact',
      vietqr_prefix: 'COC',
      smtp_enabled: '0',
      smtp_host: 'smtp.gmail.com',
      smtp_port: '587',
      smtp_encryption: 'tls',
      smtp_username: '',
      smtp_password: '',
    };

    const formData = reactive({ ...defaultData });
    const smtpPasswordConfigured = ref(false);
    const showSmtpPassword = ref(false);
    const showAdvancedSmtp = ref(false);
    const testEmailRecipient = ref('');
    const isSendingTestEmail = ref(false);
    const branches = ref(parseCompanyBranches(defaultData));
    const activeBranchIndex = ref(0);
    const initialSnapshot = ref('');

    const serializeState = () => JSON.stringify({ formData, branches: branches.value });

    const syncPrimaryBranchToFormData = () => {
      const primary = branches.value.find((b) => b.is_primary) || branches.value[0];
      if (primary) {
        formData.company_address = String(primary.address || '').trim();
        formData.company_map_embed = String(primary.map_url || '').trim();
      }
      formData.company_branches = JSON.stringify(branches.value);
    };

    const hasUnsavedChanges = computed(() => {
      if (!initialSnapshot.value) return false;
      return serializeState() !== initialSnapshot.value;
    });

    const activeBranch = computed(() => branches.value[activeBranchIndex.value] || branches.value[0] || null);

    const activeBranchCleanMapUrl = computed(() => {
      const raw = String(activeBranch.value?.map_url || '').trim();
      if (!raw) return '';
      return extractGoogleMapsUrl(raw);
    });

    const isActiveBranchMapInvalid = computed(() => {
      const raw = String(activeBranch.value?.map_url || '').trim();
      return raw.length > 0 && activeBranchCleanMapUrl.value === null;
    });

    const activeBranchEmbedUrl = computed(() => {
      return toGoogleMapsEmbedUrl(activeBranch.value?.map_url, activeBranch.value?.address);
    });

    const activeBranchDirectionsUrl = computed(() => {
      return toGoogleMapsDirectionsUrl(activeBranch.value?.map_url, activeBranch.value?.address);
    });

    const normalizeBranchMapInput = (idx) => {
      const target = branches.value[idx];
      if (!target) return;
      const raw = String(target.map_url || '').trim();
      if (!raw) return;
      const extracted = extractGoogleMapsUrl(raw);
      if (extracted) {
        target.map_url = extracted;
      }
    };

    const addBranch = () => {
      const nextNum = branches.value.length + 1;
      branches.value.push({
        name: `Cơ sở ${nextNum}`,
        address: '',
        hotline: '',
        map_url: '',
        is_primary: false,
      });
      activeBranchIndex.value = branches.value.length - 1;
    };

    const setPrimaryBranch = (idx) => {
      branches.value.forEach((b, i) => {
        b.is_primary = i === idx;
      });
    };

    const removeBranch = (idx) => {
      if (branches.value.length <= 1) return;
      const wasPrimary = branches.value[idx]?.is_primary;
      branches.value.splice(idx, 1);
      if (wasPrimary && branches.value.length > 0) {
        branches.value[0].is_primary = true;
      }
      if (activeBranchIndex.value >= branches.value.length) {
        activeBranchIndex.value = Math.max(0, branches.value.length - 1);
      }
    };

    watch(() => formData.vietqr_bank_id, (newBankId) => {
      const selected = bankOptions.value.find((b) => b.value === newBankId);
      if (selected) {
        formData.vietqr_bank_name = selected.shortName;
      }
    });

    // Live Preview VietQR
    const previewQrUrl = computed(() => {
      const bankId = formData.vietqr_bank_id || 'STB';
      const accountNo = (formData.vietqr_account_no || '').trim() || '0357993134';
      const template = formData.vietqr_template || 'compact';
      const accountName = encodeURIComponent((formData.vietqr_account_name || 'NGUYEN THANH VIET').trim().toUpperCase());
      const prefix = (formData.vietqr_prefix || 'COC').trim().toUpperCase();
      const addInfo = encodeURIComponent(`${prefix} YCBG-DEMO`);
      return `https://img.vietqr.io/image/${bankId}-${accountNo}-${template}.png?amount=1000000&addInfo=${addInfo}&accountName=${accountName}`;
    });

    const { data: serverConfigs, isFetching } = useQuery({
      queryKey: ['admin-site-settings'],
      queryFn: async () => {
        const res = await axiosClient.get('/admin/cau-hinh');
        return Array.isArray(res?.data) ? res.data : (res?.data?.data || []);
      },
    });

    const extractYoutubeId = (url) => {
      if (!url) return '';
      const pattern = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i;
      const match = url.match(pattern);
      if (match && match[1]) return match[1];
      if (url.trim().length === 11 && !url.includes('/')) return url.trim();
      return '';
    };

    const previewVideoId = ref('5CVzOqvqI38');
    const updateYoutubePreview = () => {
      previewVideoId.value = extractYoutubeId(formData.homepage_youtube_url);
    };

    watch(() => formData.company_email, (newEmail, oldEmail) => {
      const currentSmtp = String(formData.smtp_username || '').trim();
      const prevEmail = String(oldEmail || '').trim();
      if (!currentSmtp || currentSmtp === prevEmail) {
        formData.smtp_username = String(newEmail || '').trim();
      }
    });

    watch(serverConfigs, (newConfigs) => {
      if (Array.isArray(newConfigs) && newConfigs.length > 0) {
        newConfigs.forEach((item) => {
          if (item.khoa_cau_hinh === 'smtp_password_configured') {
            smtpPasswordConfigured.value = item.gia_tri === '1';
            return;
          }
          if (Object.prototype.hasOwnProperty.call(formData, item.khoa_cau_hinh)) {
            formData[item.khoa_cau_hinh] = item.gia_tri ?? '';
          }
        });
        formData.smtp_password = '';
        if (!String(formData.smtp_username || '').trim() && String(formData.company_email || '').trim()) {
          formData.smtp_username = String(formData.company_email).trim();
        }
        if (!testEmailRecipient.value && formData.company_email) {
          testEmailRecipient.value = formData.company_email;
        }
        branches.value = parseCompanyBranches(formData);
        activeBranchIndex.value = Math.max(0, branches.value.findIndex((b) => b.is_primary));
        initialSnapshot.value = serializeState();
        updateYoutubePreview();
      }
    }, { immediate: true });

    const saveMutation = useMutation({
      mutationFn: async (payload) => {
        return await axiosClient.post('/admin/cau-hinh', { settings: payload });
      },
      onSuccess: () => {
        if (String(formData.smtp_password || '').trim() !== '') {
          smtpPasswordConfigured.value = true;
          formData.smtp_password = '';
        }
        queryClient.invalidateQueries({ queryKey: ['admin-site-settings'] });
        queryClient.invalidateQueries({ queryKey: ['public-site-settings-v2'] });
        notifySiteSettingsUpdated();
        initialSnapshot.value = serializeState();
        toaster.success('Đã lưu cấu hình hệ thống và đồng bộ ra giao diện Client.');
      },
      onError: (err) => {
        toaster.error(err.response?.data?.message || err.message || 'Không thể lưu cấu hình.');
      },
    });

    const handleSendTestEmail = async () => {
      const targetEmail = String(testEmailRecipient.value || formData.company_email || '').trim();
      if (!targetEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(targetEmail)) {
        toaster.warning('Vui lòng nhập địa chỉ email hợp lệ để nhận thư kiểm thử.');
        return;
      }
      if (hasUnsavedChanges.value) {
        toaster.warning('Bạn có thay đổi chưa lưu. Vui lòng bấm "Lưu Thay Đổi" trước khi gửi mail test.');
        return;
      }
      isSendingTestEmail.value = true;
      try {
        const res = await axiosClient.post('/admin/cau-hinh/test-email', { to_email: targetEmail });
        toaster.success(res?.message || `Đã gửi email kiểm thử thành công tới ${targetEmail}!`);
      } catch (err) {
        toaster.error(err.response?.data?.message || 'Gửi email kiểm thử thất bại.');
      } finally {
        isSendingTestEmail.value = false;
      }
    };

    const validateBeforeSave = () => {
      if (!String(formData.company_name || '').trim()) {
        activeTab.value = 'company';
        toaster.warning('Vui lòng nhập Tên Doanh Nghiệp.');
        return false;
      }
      if (!String(formData.company_hotline || '').trim()) {
        activeTab.value = 'company';
        toaster.warning('Vui lòng nhập Hotline CSKH.');
        return false;
      }
      const email = String(formData.company_email || '').trim();
      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        activeTab.value = 'company';
        toaster.warning('Vui lòng nhập Email Liên Hệ hợp lệ.');
        return false;
      }
      for (let i = 0; i < branches.value.length; i++) {
        const b = branches.value[i];
        if (!String(b.name || '').trim() || !String(b.address || '').trim()) {
          activeTab.value = 'company';
          activeBranchIndex.value = i;
          toaster.warning(`Vui lòng nhập đầy đủ Tên và Địa chỉ cho cơ sở #${i + 1}.`);
          return false;
        }
        const rawMap = String(b.map_url || '').trim();
        if (rawMap && extractGoogleMapsUrl(rawMap) === null) {
          activeTab.value = 'company';
          activeBranchIndex.value = i;
          toaster.warning(`Link Google Maps của "${b.name}" không hợp lệ.`);
          return false;
        }
      }
      if (String(formData.homepage_youtube_url || '').trim() && !extractYoutubeId(formData.homepage_youtube_url)) {
        activeTab.value = 'appearance';
        toaster.warning('Đường dẫn Video YouTube trang chủ không hợp lệ.');
        return false;
      }
      if (!String(formData.vietqr_account_no || '').trim() || !String(formData.vietqr_account_name || '').trim()) {
        activeTab.value = 'vietqr';
        toaster.warning('Vui lòng nhập đầy đủ Số Tài Khoản và Tên Chủ Tài Khoản VietQR.');
        return false;
      }
      return true;
    };

    const saveSettings = async () => {
      branches.value.forEach((_, idx) => normalizeBranchMapInput(idx));
      if (!validateBeforeSave()) return;

      syncPrimaryBranchToFormData();
      isSubmitting.value = true;
      try {
        await saveMutation.mutateAsync({ ...formData });
      } finally {
        isSubmitting.value = false;
      }
    };

    const resetToInitial = () => {
      try {
        const parsed = JSON.parse(initialSnapshot.value);
        if (parsed?.formData) Object.assign(formData, parsed.formData);
        if (Array.isArray(parsed?.branches)) {
          branches.value = parsed.branches;
          activeBranchIndex.value = Math.max(0, branches.value.findIndex((b) => b.is_primary));
        }
        updateYoutubePreview();
        toaster.info('Đã hoàn tác về cấu hình đã lưu gần nhất.');
      } catch (_) {}
    };

    const isClearingCache = ref(false);
    const cacheStats = ref(null);

    const handleClearCache = async (warmup = true) => {
      isClearingCache.value = true;
      try {
        const res = await axiosClient.post('/admin/he-thong/clear-cache', { warmup });
        const payload = res?.success !== undefined ? res : res?.data;
        if (payload && payload.success) {
          cacheStats.value = payload.stats || null;
          toaster.success(payload.message || 'Đã xử lý Cache thành công!');
        }
      } catch (err) {
        toaster.error('Không thể xóa bộ nhớ đệm: ' + (err.response?.data?.message || err.message));
      } finally {
        isClearingCache.value = false;
      }
    };

    const isUploadingBanner = ref(false);
    const currentUploadKey = ref('');

    const bannerList = [
      { key: 'store', name: 'Banner Cửa Hàng', icon: 'bx-store', imageKey: 'store_banner_image', defaultImg: '/client/image/shop_banner.png' },
      { key: 'lookup', name: 'Banner Tra Cứu', icon: 'bx-search-alt', imageKey: 'lookup_banner_image', defaultImg: '/client/image/tracuu_banner.png' },
      { key: 'news', name: 'Banner Tin Tức', icon: 'bx-news', imageKey: 'news_banner_image', defaultImg: '/client/image/news_banner.png' },
      { key: 'support', name: 'Banner Hỗ Trợ', icon: 'bx-support', imageKey: 'support_banner_image', defaultImg: '/client/image/hotro_banner.png' },
    ];

    const handleBannerFileUpload = async (event, key) => {
      const file = event.target.files?.[0];
      if (!file) return;

      isUploadingBanner.value = true;
      currentUploadKey.value = key;
      try {
        const compressed = await compressImage(file, { maxWidth: 1920, maxHeight: 600, quality: 0.88 });
        const uploadFile = compressed?.file || compressed;
        const uploadForm = new FormData();
        uploadForm.append('file', uploadFile);

        const res = await axiosClient.post('/admin/cau-hinh/upload-banner', uploadForm, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        const payload = res?.data || res;
        if (payload?.success && payload.url) {
          formData[key] = payload.url;
          toaster.success('Đã tải ảnh banner lên thành công! Nhấn "Lưu Thay Đổi" để áp dụng.');
        }
      } catch (err) {
        toaster.error(err.response?.data?.message || 'Lỗi khi tải ảnh banner lên');
      } finally {
        isUploadingBanner.value = false;
        currentUploadKey.value = '';
        event.target.value = '';
      }
    };

    const clearBannerImage = (imageKey, bannerKey) => {
      formData[imageKey] = '';
      const fileInput = document.getElementById('banner_file_' + bannerKey);
      if (fileInput) fileInput.value = '';
    };

    const getPreviewUrl = (url) => {
      if (!url) return '';
      if (url.startsWith('/assets/')) return url;
      return getImageUrl(url);
    };

    onMounted(() => {
      updateYoutubePreview();
      fetchVietQrBanks();
    });

    return {
      activeTab,
      tabs,
      formData,
      branches,
      activeBranchIndex,
      activeBranch,
      activeBranchCleanMapUrl,
      isActiveBranchMapInvalid,
      activeBranchEmbedUrl,
      activeBranchDirectionsUrl,
      normalizeBranchMapInput,
      addBranch,
      setPrimaryBranch,
      removeBranch,
      hasUnsavedChanges,
      isFetching,
      isSubmitting,
      previewVideoId,
      updateYoutubePreview,
      saveSettings,
      resetToInitial,
      isClearingCache,
      cacheStats,
      handleClearCache,
      bankOptions,
      templateOptions,
      previewQrUrl,
      isUploadingBanner,
      currentUploadKey,
      bannerList,
      handleBannerFileUpload,
      clearBannerImage,
      getPreviewUrl,
      smtpPasswordConfigured,
      showSmtpPassword,
      showAdvancedSmtp,
      testEmailRecipient,
      isSendingTestEmail,
      handleSendTestEmail,
    };
  },
};
</script>

<style scoped>
.cau-hinh-header {
  min-height: 56px;
}

.header-actions-slot.is-hidden-slot {
  visibility: hidden;
  pointer-events: none;
}
</style>
