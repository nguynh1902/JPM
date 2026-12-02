<template>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold py-3 mb-0"><span class="text-muted fw-light">Tài khoản /</span> Bảo mật &amp; 2FA</h4>
      <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger" @click="confirmLogout">
        <i class="bx bx-log-out-circle me-1"></i>Đăng xuất
      </a>
    </div>

    <div class="row">
      <div class="col-md-12">
        <ul class="nav nav-pills flex-column flex-md-row mb-4">
          <li class="nav-item">
            <router-link class="nav-link" :to="`${basePath}/ho-so`"><i class="bx bx-user me-1"></i> Hồ sơ</router-link>
          </li>
          <li class="nav-item">
            <router-link class="nav-link active" :to="`${basePath}/doi-mat-khau`"><i class="bx bx-shield-quarter me-1"></i> Bảo mật &amp; 2FA</router-link>
          </li>
        </ul>

        <!-- CARD 1: XÁC THỰC 2 LỚP (2FA - GOOGLE / MICROSOFT AUTHENTICATOR) -->
        <div class="card mb-4">
          <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="mb-0 fw-bold">Xác thực 2 lớp (2FA)</h5>
              <small class="text-muted">Bảo vệ tài khoản Quản trị / Nhân sự ngay cả khi mật khẩu bị lộ.</small>
            </div>
            <span
              class="badge fw-semibold px-3 py-2"
              :class="security.two_factor_enabled ? 'bg-label-primary' : 'bg-label-warning'"
            >
              <i class="bx me-1" :class="security.two_factor_enabled ? 'bx-shield-alt-2' : 'bx-error-circle'"></i>
              {{ security.two_factor_enabled ? 'Đã kích hoạt 2FA' : 'Chưa bật 2FA' }}
            </span>
          </div>

          <div class="card-body pt-4">
            <!-- Hiển thị 8 mã dự phòng 1 lần ngay sau khi bật thành công -->
            <div v-if="freshRecoveryCodes.length > 0" class="alert alert-primary mb-4">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="alert-heading fw-bold mb-0">
                  <i class="bx bx-key me-1"></i> Lưu lại 8 mã dự phòng khẩn cấp (chỉ hiển thị 1 lần duy nhất)
                </h6>
                <button type="button" class="btn btn-sm btn-primary" @click="copyRecoveryCodes">
                  <i class="bx bx-copy me-1"></i> Sao chép tất cả
                </button>
              </div>
              <p class="small mb-3">
                Dùng một trong các mã dưới đây để đăng nhập nếu bạn làm mất điện thoại cài ứng dụng Authenticator. Mỗi mã chỉ dùng được 1 lần.
              </p>
              <div class="row g-2">
                <div class="col-6 col-sm-3" v-for="code in freshRecoveryCodes" :key="code">
                  <div class="bg-white border rounded px-2 py-1 text-center font-monospace fw-bold text-dark">
                    {{ code }}
                  </div>
                </div>
              </div>
            </div>

            <!-- Trạng thái CHƯA BẬT 2FA -->
            <template v-if="!security.two_factor_enabled">
              <div v-if="!twoFactorSetup.active" class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div style="max-width: 680px;">
                  <p class="mb-1 fw-semibold text-dark">Khuyến nghị bắt buộc cho Quản trị viên (Admin)</p>
                  <p class="text-muted small mb-0">
                    Sử dụng ứng dụng <strong>Google Authenticator</strong> hoặc <strong>Microsoft Authenticator</strong> trên điện thoại để sinh mã 6 số thay đổi mỗi 30 giây. Hoạt động 100% độc lập không cần SMS.
                  </p>
                </div>
                <button
                  type="button"
                  class="btn btn-primary px-4 shadow-sm"
                  :disabled="isSettingUp2FA"
                  @click="startTwoFactorSetup"
                >
                  <span v-if="isSettingUp2FA" class="spinner-border spinner-border-sm me-2"></span>
                  <i v-else class="bx bx-qr-scan me-1"></i>
                  Bật xác thực 2 lớp
                </button>
              </div>

              <!-- Quy trình Quét QR & Xác nhận mã 6 số -->
              <div v-else class="row g-4 align-items-center">
                <div class="col-md-4 text-center">
                  <div class="d-inline-block p-3 bg-white border rounded-3 shadow-sm">
                    <img
                      v-if="twoFactorSetup.qrDataUrl"
                      :src="twoFactorSetup.qrDataUrl"
                      alt="Mã QR Xác thực 2 lớp"
                      style="width: 196px; height: 196px;"
                    />
                  </div>
                  <div class="small text-muted mt-2">Quét bằng Google / Microsoft Authenticator</div>
                </div>

                <div class="col-md-8">
                  <div class="mb-3">
                    <div class="fw-semibold text-dark mb-1">Bước 1: Quét mã QR hoặc nhập khóa thủ công</div>
                    <div class="input-group" style="max-width: 440px;">
                      <input
                        type="text"
                        class="form-control font-monospace bg-light"
                        :value="twoFactorSetup.manualKey"
                        readonly
                      />
                      <button type="button" class="btn btn-outline-secondary" @click="copyManualKey">
                        <i class="bx bx-copy"></i>
                      </button>
                    </div>
                  </div>

                  <form @submit.prevent="confirmTwoFactorSetup">
                    <div class="mb-3" style="max-width: 320px;">
                      <label class="form-label fw-semibold text-dark">
                        Bước 2: Nhập mã 6 số từ ứng dụng <span class="text-danger">*</span>
                      </label>
                      <input
                        type="text"
                        class="form-control font-monospace fw-bold text-center"
                        style="letter-spacing: 0.28em; font-size: 1.1rem;"
                        v-model="twoFactorSetup.confirmCode"
                        placeholder="000000"
                        maxlength="6"
                        required
                      />
                    </div>
                    <div class="d-flex gap-2">
                      <button type="submit" class="btn btn-primary px-4" :disabled="isConfirming2FA">
                        <span v-if="isConfirming2FA" class="spinner-border spinner-border-sm me-2"></span>
                        Xác nhận kích hoạt 2FA
                      </button>
                      <button type="button" class="btn btn-outline-secondary" @click="cancelTwoFactorSetup">
                        Hủy
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </template>

            <!-- Trạng thái ĐÃ BẬT 2FA -->
            <div v-else class="d-flex flex-wrap justify-content-between align-items-center gap-3">
              <div>
                <div class="fw-semibold text-dark mb-1">
                  Tài khoản đang được bảo vệ bởi Xác thực 2 lớp (TOTP)
                </div>
                <div class="small text-muted">
                  Kích hoạt lúc: <strong>{{ formatDateTime(security.two_factor_confirmed_at) }}</strong>
                  <span class="mx-2">•</span>
                  Mã dự phòng còn lại: <strong>{{ security.recovery_codes_count }}/8</strong>
                </div>
              </div>
              <button
                type="button"
                class="btn btn-outline-danger"
                :disabled="isDisabling2FA"
                @click="openDisableTwoFactor"
              >
                <i class="bx bx-shield-x me-1"></i> Tắt xác thực 2 lớp
              </button>
            </div>
          </div>
        </div>

        <!-- CARD 2: ĐỔI MẬT KHẨU -->
        <div class="card mb-4">
          <h5 class="card-header border-bottom py-3 fw-bold">Đổi mật khẩu</h5>
          <div class="card-body pt-4">
            <form id="formAccountSettings" method="POST" @submit.prevent="changePassword">
              <div class="row">
                <div class="mb-3 col-md-6">
                  <label class="form-label" for="currentPassword">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                  <div class="input-group input-group-merge">
                    <input
                      class="form-control"
                      :type="showCurrent ? 'text' : 'password'"
                      name="currentPassword"
                      id="currentPassword"
                      v-model="passwords.current"
                      placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                      required
                    />
                    <span class="input-group-text cursor-pointer" @click="showCurrent = !showCurrent">
                      <i class="bx" :class="showCurrent ? 'bx-show' : 'bx-hide'"></i>
                    </span>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="mb-3 col-md-6">
                  <label class="form-label" for="newPassword">Mật khẩu mới <span class="text-danger">*</span></label>
                  <div class="input-group input-group-merge">
                    <input
                      class="form-control"
                      :type="showNew ? 'text' : 'password'"
                      id="newPassword"
                      name="newPassword"
                      v-model="passwords.new"
                      placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                      required
                      minlength="8" maxlength="25"
                    />
                    <span class="input-group-text cursor-pointer" @click="showNew = !showNew">
                      <i class="bx" :class="showNew ? 'bx-show' : 'bx-hide'"></i>
                    </span>
                  </div>
                </div>
                <div class="mb-3 col-md-6">
                  <label class="form-label" for="confirmPassword">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                  <div class="input-group input-group-merge">
                    <input
                      class="form-control"
                      :type="showConfirm ? 'text' : 'password'"
                      name="confirmPassword"
                      id="confirmPassword"
                      v-model="passwords.confirm"
                      placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                      required
                      minlength="8" maxlength="25"
                    />
                    <span class="input-group-text cursor-pointer" @click="showConfirm = !showConfirm">
                      <i class="bx" :class="showConfirm ? 'bx-show' : 'bx-hide'"></i>
                    </span>
                  </div>
                </div>
                <div class="col-12 mb-4">
                  <p class="fw-semibold mt-2 text-dark">Yêu cầu mật khẩu:</p>
                  <ul class="ps-3 mb-0 text-muted">
                    <li class="mb-1">Tối thiểu 8 ký tự</li>
                    <li class="mb-1">Ít nhất một chữ cái viết thường</li>
                    <li>Ít nhất một chữ số hoặc ký tự đặc biệt</li>
                  </ul>
                </div>
                <div class="col-12 mt-1">
                  <button type="submit" class="btn btn-primary me-2 px-4 shadow-sm" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    Lưu mật khẩu mới
                  </button>
                  <button type="button" class="btn btn-outline-secondary px-4" @click="resetForm" :disabled="isSubmitting">Hủy</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- CARD 3: PHIÊN ĐĂNG NHẬP ĐANG HOẠT ĐỘNG -->
        <div class="card mb-4">
          <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="mb-0 fw-bold">Phiên đăng nhập đang hoạt động</h5>
              <small class="text-muted">Kiểm tra thiết bị đang giữ phiên đăng nhập và thu hồi ngay nếu thấy bất thường.</small>
            </div>
            <button
              v-if="otherSessionsCount > 0"
              type="button"
              class="btn btn-sm btn-outline-danger"
              :disabled="isRevokingSessions"
              @click="revokeOtherSessions"
            >
              <i class="bx bx-log-out me-1"></i> Đăng xuất {{ otherSessionsCount }} thiết bị khác
            </button>
          </div>

          <div class="card-body p-0">
            <div v-if="isLoadingSecurity" class="p-4 text-center text-muted small">
              Đang tải thông tin phiên đăng nhập...
            </div>
            <div v-else-if="security.sessions.length === 0" class="p-4 text-center text-muted small">
              Không có dữ liệu phiên đăng nhập.
            </div>
            <div v-else class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">Thiết bị / Cổng đăng nhập</th>
                    <th>Hoạt động gần nhất</th>
                    <th>Khởi tạo lúc</th>
                    <th class="text-end pe-4">Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="session in security.sessions" :key="session.id">
                    <td class="ps-4">
                      <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-laptop text-primary fs-5"></i>
                        <div>
                          <div class="fw-semibold text-dark">
                            {{ session.name }}
                            <span v-if="session.is_current" class="badge bg-label-primary ms-2">Phiên hiện tại</span>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="small text-muted">{{ formatDateTime(session.last_used_at || session.created_at) }}</td>
                    <td class="small text-muted">{{ formatDateTime(session.created_at) }}</td>
                    <td class="text-end pe-4">
                      <button
                        v-if="!session.is_current"
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        :disabled="isRevokingSessions"
                        @click="revokeSingleSession(session)"
                      >
                        Thu hồi
                      </button>
                      <span v-else class="text-muted small">Đang sử dụng</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import Swal from 'sweetalert2';
import QRCode from 'qrcode';
import axiosClient from '../../../api/axiosClient';
import { useAuthStore } from '../../../stores/authStore';
import { createToaster } from '../../../utils/notify';
import { useMutation } from '@tanstack/vue-query';

const route = useRoute();
const basePath = computed(() => (route.path.startsWith('/portal') ? '/portal' : (route.path.startsWith('/staff') ? '/staff' : '/admin')));
const authStore = useAuthStore();
const toaster = createToaster({ position: 'top-right', duration: 3000 });

// --- Security Overview & 2FA State ---
const isLoadingSecurity = ref(false);
const isSettingUp2FA = ref(false);
const isConfirming2FA = ref(false);
const isDisabling2FA = ref(false);
const isRevokingSessions = ref(false);

const security = ref({
  two_factor_enabled: false,
  two_factor_confirmed_at: null,
  recovery_codes_count: 0,
  sessions: [],
});

const twoFactorSetup = ref({
  active: false,
  qrDataUrl: '',
  manualKey: '',
  confirmCode: '',
});

const freshRecoveryCodes = ref([]);

const otherSessionsCount = computed(() =>
  (security.value.sessions || []).filter((s) => !s.is_current).length
);

const formatDateTime = (iso) => {
  if (!iso) return '—';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '—';
  return d.toLocaleString('vi-VN', {
    hour: '2-digit',
    minute: '2-digit',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
};

const fetchSecurityOverview = async () => {
  isLoadingSecurity.value = true;
  try {
    const res = await axiosClient.get('/security/overview');
    if (res?.success && res.data) {
      security.value = {
        two_factor_enabled: !!res.data.two_factor_enabled,
        two_factor_confirmed_at: res.data.two_factor_confirmed_at || null,
        recovery_codes_count: Number(res.data.recovery_codes_count || 0),
        sessions: Array.isArray(res.data.sessions) ? res.data.sessions : [],
      };
    }
  } catch (err) {
    console.error('Không tải được trạng thái bảo mật:', err);
    toaster.error(err.response?.data?.message || 'Không thể tải trạng thái bảo mật lúc này.');
  } finally {
    isLoadingSecurity.value = false;
  }
};

const startTwoFactorSetup = async () => {
  isSettingUp2FA.value = true;
  freshRecoveryCodes.value = [];
  try {
    const res = await axiosClient.post('/2fa/setup');
    if (res?.success && res.data?.otpauth_uri) {
      const qrDataUrl = await QRCode.toDataURL(res.data.otpauth_uri, {
        width: 220,
        margin: 1,
        errorCorrectionLevel: 'M',
      });
      twoFactorSetup.value = {
        active: true,
        qrDataUrl,
        manualKey: res.data.manual_key || '',
        confirmCode: '',
      };
    }
  } catch (err) {
    toaster.error(err.response?.data?.message || 'Không thể khởi tạo thiết lập 2FA.');
  } finally {
    isSettingUp2FA.value = false;
  }
};

const cancelTwoFactorSetup = () => {
  twoFactorSetup.value = { active: false, qrDataUrl: '', manualKey: '', confirmCode: '' };
};

const copyManualKey = async () => {
  try {
    await navigator.clipboard.writeText(twoFactorSetup.value.manualKey.replace(/\s+/g, ''));
    toaster.success('Đã sao chép khóa thiết lập 2FA.');
  } catch (_) {
    toaster.info('Vui lòng chọn và sao chép thủ công.');
  }
};

const copyRecoveryCodes = async () => {
  try {
    await navigator.clipboard.writeText(freshRecoveryCodes.value.join('\n'));
    toaster.success('Đã sao chép 8 mã dự phòng khẩn cấp.');
  } catch (_) {
    toaster.info('Vui lòng sao chép thủ công các mã dự phòng.');
  }
};

const confirmTwoFactorSetup = async () => {
  const cleanCode = String(twoFactorSetup.value.confirmCode || '').replace(/\s+/g, '');
  if (!/^\d{6}$/.test(cleanCode)) {
    toaster.warning('Vui lòng nhập chính xác mã OTP gồm 6 chữ số.');
    return;
  }
  isConfirming2FA.value = true;
  try {
    const res = await axiosClient.post('/2fa/confirm', {
      code: cleanCode,
    });
    if (res?.success) {
      freshRecoveryCodes.value = Array.isArray(res.data?.recovery_codes) ? res.data.recovery_codes : [];
      if (res.data?.user) {
        authStore.user = res.data.user;
        localStorage.setItem('auth_user', JSON.stringify(res.data.user));
      }
      cancelTwoFactorSetup();
      toaster.success(res.message || 'Đã bật xác thực 2 lớp (2FA) thành công!');
      await fetchSecurityOverview();
    }
  } catch (err) {
    toaster.error(err.response?.data?.message || 'Mã xác thực 6 số chưa chính xác.');
  } finally {
    isConfirming2FA.value = false;
  }
};

const openDisableTwoFactor = async () => {
  const { value: formValues, isConfirmed } = await Swal.fire({
    title: 'Tắt xác thực 2 lớp (2FA)?',
    html: `
      <p class="text-muted small mb-3">Nhập mật khẩu hiện tại và mã OTP 6 số (hoặc mã dự phòng) để xác nhận.</p>
      <input id="swal-2fa-pass" type="password" class="swal2-input mt-0 mb-2" placeholder="Mật khẩu hiện tại">
      <input id="swal-2fa-code" type="text" class="swal2-input mt-2" placeholder="Mã 6 số hoặc mã dự phòng XXXX-XXXX">
    `,
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: 'Xác nhận tắt 2FA',
    cancelButtonText: 'Hủy',
    confirmButtonColor: '#ff3e1d',
    preConfirm: () => {
      const current_password = document.getElementById('swal-2fa-pass')?.value || '';
      const code = document.getElementById('swal-2fa-code')?.value || '';
      if (!current_password || !code) {
        Swal.showValidationMessage('Vui lòng nhập đầy đủ mật khẩu và mã xác thực 2FA.');
        return false;
      }
      return { current_password, code };
    },
  });

  if (!isConfirmed || !formValues) return;

  isDisabling2FA.value = true;
  try {
    const res = await axiosClient.post('/2fa/disable', formValues);
    if (res?.success) {
      freshRecoveryCodes.value = [];
      if (res.data?.user) {
        authStore.user = res.data.user;
        localStorage.setItem('auth_user', JSON.stringify(res.data.user));
      }
      toaster.success(res.message || 'Đã tắt xác thực 2 lớp.');
      await fetchSecurityOverview();
    }
  } catch (err) {
    toaster.error(err.response?.data?.message || 'Không thể tắt xác thực 2 lớp.');
  } finally {
    isDisabling2FA.value = false;
  }
};

const revokeSingleSession = async (session) => {
  isRevokingSessions.value = true;
  try {
    const res = await axiosClient.delete(`/sessions/${session.id}`);
    toaster.success(res?.message || 'Đã thu hồi phiên đăng nhập.');
    await fetchSecurityOverview();
  } catch (err) {
    toaster.error(err.response?.data?.message || 'Không thể thu hồi phiên đăng nhập.');
  } finally {
    isRevokingSessions.value = false;
  }
};

const revokeOtherSessions = async () => {
  isRevokingSessions.value = true;
  try {
    const res = await axiosClient.post('/sessions/revoke-others');
    toaster.success(res?.message || 'Đã đăng xuất tất cả thiết bị khác.');
    await fetchSecurityOverview();
  } catch (err) {
    toaster.error(err.response?.data?.message || 'Không thể thu hồi các phiên khác.');
  } finally {
    isRevokingSessions.value = false;
  }
};

// --- Logout & Password Change ---
const confirmLogout = async () => {
  const result = await Swal.fire({
    title: 'Xác nhận đăng xuất?',
    text: 'Bạn có chắc chắn muốn đăng xuất khỏi hệ thống?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Đăng xuất',
    cancelButtonText: 'Hủy bỏ',
    customClass: {
      confirmButton: 'btn btn-danger px-4',
      cancelButton: 'btn btn-outline-secondary px-4 me-3'
    },
    reverseButtons: true,
    buttonsStyling: false
  });

  if (result.isConfirmed) {
    await authStore.logout();
  }
};

const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const passwords = ref({
  current: '',
  new: '',
  confirm: ''
});

const resetForm = () => {
  passwords.value = { current: '', new: '', confirm: '' };
  showCurrent.value = false;
  showNew.value = false;
  showConfirm.value = false;
};

const changePasswordMutation = useMutation({
  mutationFn: (payload) => axiosClient.post('/change-password', payload),
  onSuccess: (response) => {
    if (response.success) {
      toaster.success('Đổi mật khẩu thành công!');
      resetForm();
      fetchSecurityOverview();
    }
  },
  onError: (error) => {
    const errorMsg = error.response?.data?.message || 'Đổi mật khẩu thất bại!';
    toaster.error(errorMsg);
  }
});

const { isPending: isSubmitting } = changePasswordMutation;

const changePassword = () => {
  if (passwords.value.new !== passwords.value.confirm) {
    toaster.error('Mật khẩu mới không khớp!');
    return;
  }

  if (passwords.value.new.length < 8) {
    toaster.error('Mật khẩu mới phải dài ít nhất 8 ký tự!');
    return;
  }

  const passwordRegex = /^(?=.*[a-z])(?=.*[\d\W]).+$/;
  if (!passwordRegex.test(passwords.value.new)) {
    toaster.error('Mật khẩu phải chứa ít nhất 1 chữ cái viết thường và 1 chữ số/ký tự đặc biệt!');
    return;
  }

  changePasswordMutation.mutate({
    current_password: passwords.value.current,
    new_password: passwords.value.new,
    new_password_confirmation: passwords.value.confirm
  });
};

onMounted(() => {
  fetchSecurityOverview();
});
</script>

<style scoped></style>
