<template>
  <div class="container-fluid min-vh-100 p-0 overflow-x-hidden position-relative d-flex flex-column">
    
    <!-- ================= LAYER 1: HÌNH ẢNH NỀN CỐ ĐỊNH (NGỌN SÓNG BIỂN NGỌC) ================= -->
    <div
      class="position-absolute w-100 h-100 z-0"
      style="
        background-image: url('https://images.unsplash.com/photo-1502680390469-be75c86b636f?q=80&w=1600&auto=format&fit=crop');
        background-size: cover;
        background-position: center;
      "
    ></div>
    
    <!-- ================= LAYER 2: GRADIENT BẢO VỆ CHỮ ================= -->
    <div class="position-absolute w-100 h-100 z-1" style="background: linear-gradient(90deg, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.3) 50%, rgba(0,0,0,0) 100%); pointer-events: none;"></div>

    <!-- ================= LAYER 3: BỐ CỤC CHIA CỘT ================= -->
    <div class="row g-0 flex-grow-1 min-vh-100 position-relative z-2 justify-content-end">
      
      <!-- CỘT TRÁI: TYPOGRAPHY (Original) -->
      <div class="col d-none d-lg-flex flex-column p-5" style="padding-left: 8% !important;">
        
        <!-- Logo -->
        <div class="d-flex justify-content-between align-items-start w-100 pe-5 mt-2">
          <router-link to="/" class="text-decoration-none d-inline-flex flex-column align-items-center justify-content-center">
            <svg width="46" height="30" viewBox="0 0 32 20" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 6px;">
              <path d="M14.5 1 L14.5 19 L2 19 Z" fill="white" />
              <path d="M17.5 1 L30 19 L17.5 19 Z" fill="white" />
            </svg>
            <span style="font-size: 16px; font-weight: 800; letter-spacing: 2px; color: white; line-height: 1;">JPM</span>
          </router-link>

          <router-link to="/" class="text-white text-decoration-none hover-lift d-flex align-items-center gap-2 mt-2" style="font-size: 0.85rem; opacity: 1; font-weight: 500;">
            <i class="bi bi-arrow-left"></i> Trang chủ
          </router-link>
        </div>

        <div class="mt-auto mb-auto pb-5">
          <!-- BADGE -->
          <div class="d-inline-flex align-items-center mb-4" style="border-left: 3px solid var(--jpm-color-red-marine, #F82249); padding-left: 14px;">
            <span style="color: rgba(255, 255, 255, 0.9); font-size: 14px; font-weight: 500; line-height: 1;">Đơn vị uy tín hàng đầu Việt Nam</span>
          </div>
          
          <!-- HEADLINE -->
          <h1 data-aos="fade-up" data-aos-delay="100" style="font-size: clamp(32px, 3.2vw, 44px); font-weight: 700; color: #fff; line-height: 1.2; margin-bottom: 24px; text-shadow: 0 4px 24px rgba(0, 0, 0, 0.5);">
            Hệ Thống Phụ Tùng<br />
            <span style="color: var(--jpm-color-red-marine, #F82249);">Tàu Thuyền</span>
          </h1>
          
          <!-- PARAGRAPH -->
          <p data-aos="fade-up" data-aos-delay="150" style="font-size: 15px; color: rgba(255, 255, 255, 0.85); line-height: 1.7; margin-bottom: 32px; max-width: 460px; font-weight: 400;">
            Cung cấp phụ tùng chính hãng cho JPM Marine, Yamaha, Suzuki, Honda Marine và nhiều thương hiệu uy tín khác.
          </p>
          
          <!-- BULLETS -->
          <ul data-aos="fade-up" data-aos-delay="200" class="list-unstyled d-flex flex-column gap-3" style="font-size: 15px; color: rgba(255, 255, 255, 0.85); font-weight: 500; margin: 0;">
            <li class="d-flex align-items-center gap-3">
              <i class="bi bi-check2-circle fs-5" style="color: var(--jpm-color-red-marine, #F82249);"></i> Phụ tùng chính hãng 100%
            </li>
            <li class="d-flex align-items-center gap-3">
              <i class="bi bi-check2-circle fs-5" style="color: var(--jpm-color-red-marine, #F82249);"></i> Giao hàng toàn quốc nhanh chóng
            </li>
            <li class="d-flex align-items-center gap-3">
              <i class="bi bi-check2-circle fs-5" style="color: var(--jpm-color-red-marine, #F82249);"></i> Hỗ trợ kỹ thuật 24/7
            </li>
          </ul>
        </div>
      </div>

      <!-- CỘT PHẢI: BỐ CỤC CHUẨN GLASSMORPHISM DEEP NAVY -->
      <div class="col-12 col-md-7 col-lg-4 d-flex flex-column align-items-center justify-content-center min-vh-100 auth-panel">
        <div class="w-100 p-4 p-xl-5">
          <!-- Mobile Logo & Back to Home -->
          <div class="d-flex d-lg-none justify-content-between align-items-center mb-4 pb-3 border-bottom border-white border-opacity-10">
            <router-link to="/" class="text-decoration-none d-inline-flex align-items-center gap-2">
              <svg width="32" height="20" viewBox="0 0 32 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14.5 1 L14.5 19 L2 19 Z" fill="white" />
                <path d="M17.5 1 L30 19 L17.5 19 Z" fill="white" />
              </svg>
              <span style="font-size: 15px; font-weight: 800; letter-spacing: 2px; color: white;">JPM</span>
            </router-link>
            <router-link to="/" class="text-white text-decoration-none small d-inline-flex align-items-center gap-1 opacity-75">
              <i class="bi bi-arrow-left"></i> Trang chủ
            </router-link>
          </div>
          
          <transition name="fade" mode="out-in">
            <!-- FORM ĐĂNG NHẬP -->
            <div v-if="activeForm === 'login'" key="login">
              <div
                v-if="isPortalMode"
                class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3"
                style="background: rgba(23, 162, 184, 0.2); border: 1px solid rgba(23, 162, 184, 0.5); color: #7dd3fc; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.6px;"
              >
                <i class="bi bi-shield-lock-fill"></i>
                <span>CỔNG QUẢN TRỊ NỘI BỘ</span>
              </div>

              <h2 class="text-white mb-3 auth-heading">
                {{ isPortalMode ? 'Đăng Nhập Quản Trị' : 'Đăng Nhập' }}
              </h2>

              <p v-if="!isPortalMode" class="mb-4 auth-subtext">
                Chưa có tài khoản?
                <a href="#" @click.prevent="switchToRegister" class="text-decoration-none ms-1" style="color: var(--jpm-color-red-marine, #F82249); font-weight: 600;">Đăng ký ngay</a>
              </p>
              <p v-else class="mb-4 auth-subtext">
                Dành riêng cho Quản trị viên &amp; Nhân sự JPM Marine.
              </p>

              <!-- Cảnh báo định tuyến cổng khi nhầm cổng đăng nhập -->
              <div
                v-if="portalRedirectNotice"
                class="p-3 rounded-3 mb-3"
                style="background: rgba(248, 34, 73, 0.14); border: 1px solid rgba(248, 34, 73, 0.4); color: #fecdd3; font-size: 0.84rem;"
              >
                <div class="mb-2">{{ portalRedirectNotice.message }}</div>
                <router-link
                  :to="portalRedirectNotice.targetPath"
                  class="btn btn-sm fw-semibold text-white px-3"
                  style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28);"
                >
                  {{ portalRedirectNotice.buttonLabel }} <i class="bi bi-arrow-right ms-1"></i>
                </router-link>
              </div>

              <form @submit.prevent="handleLogin">
                <div class="mb-3">
                  <label class="form-label text-white auth-label">Số điện thoại / Email</label>
                  <input type="text" class="form-control minimal-input" placeholder="Nhập số điện thoại hoặc email" v-model="loginForm.login_id" required />
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Mật khẩu</label>
                  <div class="position-relative">
                    <input :type="showPw ? 'text' : 'password'" class="form-control minimal-input pe-5" placeholder="Nhập mật khẩu" v-model="loginForm.password" required />
                    <i class="bi position-absolute top-50 end-0 translate-middle-y text-white auth-pw-icon" :class="showPw ? 'bi-eye' : 'bi-eye-slash'" @click="showPw = !showPw"></i>
                  </div>
                </div>

                <div class="d-flex justify-content-end align-items-center mb-4 mt-3">
                  <a href="#" @click.prevent="switchToForgot" class="text-white text-decoration-none hover-lift" style="font-size: 0.85rem; font-weight: 400; opacity: 0.85;">Quên mật khẩu?</a>
                </div>

                <button type="submit" class="btn w-100 text-white fw-semibold hover-lift-btn auth-submit-btn" :disabled="isLoading">
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  {{ isPortalMode ? 'Đăng nhập vào Portal' : 'Đăng nhập' }}
                </button>
              </form>
            </div>

            <!-- BƯỚC 2: XÁC THỰC 2 LỚP (EMAIL OTP / AUTHENTICATOR 2FA) -->
            <div v-else-if="activeForm === 'two_factor'" key="two_factor">
              <div
                class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3"
                style="background: rgba(23, 162, 184, 0.2); border: 1px solid rgba(23, 162, 184, 0.5); color: #7dd3fc; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.6px;"
              >
                <i :class="twoFactorState.method === 'email' ? 'bi bi-envelope-check' : 'bi bi-shield-check'"></i>
                <span>{{ twoFactorState.method === 'email' ? 'XÁC THỰC EMAIL (IP / THIẾT BỊ MỚI)' : 'XÁC THỰC 2 LỚP (2FA)' }}</span>
              </div>

              <h2 class="text-white mb-2 auth-heading">
                {{ twoFactorState.method === 'email' ? 'Nhập Mã Xác Thực Email' : 'Nhập Mã Bảo Mật' }}
              </h2>
              <p v-if="twoFactorState.method === 'email'" class="mb-4 auth-subtext">
                Hệ thống phát hiện đăng nhập từ địa chỉ IP / thiết bị mới
                <span v-if="twoFactorState.loginIp" class="text-white fw-semibold">({{ twoFactorState.loginIp }})</span>.
                Vui lòng nhập mã OTP 6 chữ số vừa gửi tới email
                <span class="text-white fw-semibold">{{ twoFactorState.maskedEmail }}</span>.
              </p>
              <p v-else class="mb-4 auth-subtext">
                Mở ứng dụng <strong>Google / Microsoft Authenticator</strong> cho tài khoản
                <span class="text-white fw-semibold">{{ twoFactorState.maskedEmail }}</span> và nhập mã 6 chữ số (hoặc mã dự phòng dạng <code>XXXX-XXXX</code>).
              </p>

              <form @submit.prevent="handleVerifyTwoFactor">
                <div class="mb-3">
                  <label class="form-label text-white auth-label">
                    {{ twoFactorState.method === 'email' ? 'Mã OTP 6 số từ email' : 'Mã xác thực 6 số / Mã dự phòng' }}
                  </label>
                  <input
                    type="text"
                    class="form-control minimal-input text-center fw-bold"
                    style="letter-spacing: 0.28em; font-size: 1.2rem;"
                    placeholder="000000"
                    v-model="twoFactorState.code"
                    autocomplete="one-time-code"
                    :inputmode="twoFactorState.method === 'email' ? 'numeric' : 'text'"
                    :maxlength="twoFactorState.method === 'email' ? 6 : 12"
                    required
                  />
                </div>

                <div v-if="twoFactorState.method === 'email'" class="form-check mb-4">
                  <input
                    id="trustPortalDevice"
                    v-model="twoFactorState.trustDevice"
                    class="form-check-input"
                    type="checkbox"
                  />
                  <label class="form-check-label text-white-50 small" for="trustPortalDevice">
                    Tin cậy thiết bị này trong 30 ngày (giảm nhắc OTP khi cùng IP)
                  </label>
                </div>
                <div v-else class="mb-4"></div>

                <button type="submit" class="btn w-100 text-white fw-semibold hover-lift-btn auth-submit-btn mb-3" :disabled="isLoading">
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  Xác thực &amp; Đăng nhập
                </button>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                  <a href="#" @click.prevent="cancelTwoFactor" class="text-white text-decoration-none small opacity-75">
                    <i class="bi bi-arrow-left me-1"></i> Quay lại đăng nhập
                  </a>
                  <button
                    v-if="twoFactorState.method === 'email'"
                    type="button"
                    class="btn btn-link p-0 text-info text-decoration-none small fw-semibold"
                    :disabled="twoFactorState.resendCooldown > 0 || resendingOtp"
                    @click="handleResendTwoFactor"
                  >
                    <span v-if="resendingOtp">Đang gửi lại...</span>
                    <span v-else-if="twoFactorState.resendCooldown > 0">
                      Gửi lại mã ({{ twoFactorState.resendCooldown }}s)
                    </span>
                    <span v-else>Gửi lại mã OTP</span>
                  </button>
                </div>
              </form>
            </div>

            <!-- FORM ĐĂNG KÝ -->
            <div v-else-if="activeForm === 'register'" key="register">
              <h2 class="text-white mb-3 auth-heading">Tạo Tài Khoản</h2>
              <p class="mb-4 auth-subtext">Đã có tài khoản? <a href="#" @click.prevent="switchToLogin" class="text-decoration-none ms-1" style="color: var(--jpm-color-red-marine, #F82249); font-weight: 600;">Đăng nhập ngay</a>
              </p>

              <div v-if="authStore.error" class="alert alert-danger py-2 small mb-3">{{ authStore.error }}</div>

              <form @submit.prevent="handleRegister">
                <div class="row g-3 mb-3">
                  <div class="col-6">
                    <label class="form-label text-white auth-label">Họ</label>
                    <input type="text" class="form-control minimal-input" placeholder="Nhập họ của bạn" v-model="registerForm.ho" required />
                  </div>
                  <div class="col-6">
                    <label class="form-label text-white auth-label">Tên</label>
                    <input type="text" class="form-control minimal-input" placeholder="Nhập tên của bạn" v-model="registerForm.ten" required />
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Email</label>
                  <input type="email" class="form-control minimal-input" placeholder="Nhập địa chỉ email" v-model="registerForm.email" required />
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Số điện thoại</label>
                  <input type="tel" class="form-control minimal-input" placeholder="Nhập số điện thoại" v-model="registerForm.phone" required />
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Mật khẩu</label>
                  <div class="position-relative">
                    <input :type="showRegPw ? 'text' : 'password'" class="form-control minimal-input pe-5" placeholder="Tối thiểu 8 ký tự" minlength="8" v-model="registerForm.password" required />
                    <i class="bi position-absolute top-50 end-0 translate-middle-y text-white auth-pw-icon" :class="showRegPw ? 'bi-eye' : 'bi-eye-slash'" @click="showRegPw = !showRegPw"></i>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Xác nhận mật khẩu</label>
                  <div class="position-relative">
                    <input :type="showRegConfirmPw ? 'text' : 'password'" class="form-control minimal-input pe-5" placeholder="Nhập lại mật khẩu" minlength="8" v-model="registerForm.password_confirmation" required />
                    <i class="bi position-absolute top-50 end-0 translate-middle-y text-white auth-pw-icon" :class="showRegConfirmPw ? 'bi-eye' : 'bi-eye-slash'" @click="showRegConfirmPw = !showRegConfirmPw"></i>
                  </div>
                </div>

                <div class="form-check mb-4 mt-3 ps-0 d-flex align-items-center gap-2">
                  <input class="form-check-input minimal-checkbox m-0" type="checkbox" id="terms" required>
                  <label class="form-check-label text-white m-0" for="terms" style="font-size: 0.85rem; font-weight: 400; opacity: 0.8;">
                    Tôi đồng ý với <router-link to="/dieu-khoan-chinh-sach" target="_blank" class="text-white text-decoration-underline" style="font-weight: 500;">Điều khoản & Chính sách</router-link>
                  </label>
                </div>

                <button type="submit" class="btn w-100 text-white fw-semibold hover-lift-btn auth-submit-btn" :disabled="isLoading">
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  Tạo tài khoản
                </button>
              </form>
            </div>
            <!-- FORM QUÊN MẬT KHẨU -->
            <div v-else-if="activeForm === 'forgot'" key="forgot">
              <h2 class="text-white mb-3 auth-heading">Quên Mật Khẩu?</h2>
              <p class="mb-4 auth-subtext">Vui lòng nhập địa chỉ email liên kết với tài khoản của bạn để nhận liên kết khôi phục.
              </p>

              <form @submit.prevent="handleForgot">
                <div class="mb-3">
                  <label class="form-label text-white auth-label">Địa chỉ Email</label>
                  <input type="email" class="form-control minimal-input" placeholder="Nhập địa chỉ email của bạn" v-model="forgotForm.email" required />
                </div>

                <button type="submit" class="btn w-100 text-white fw-semibold hover-lift-btn auth-submit-btn mb-4 mt-2" :disabled="isLoading">
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  Gửi liên kết khôi phục
                </button>
              </form>

              <div class="text-center mt-3 pt-2">
                <a href="#" @click.prevent="switchToLogin" class="text-white text-decoration-none hover-lift d-inline-flex align-items-center gap-2" style="font-weight: 400; font-size: 0.88rem; opacity: 0.85;">
                  <i class="bi bi-arrow-left"></i> Quay lại Đăng nhập
                </a>
              </div>
            </div>
            <!-- FORM ĐẶT LẠI MẬT KHẨU -->
            <div v-else-if="activeForm === 'reset'" key="reset">
              <h2 class="text-white mb-3 auth-heading">Mật Khẩu Mới</h2>
              <p class="mb-4 auth-subtext">Vui lòng nhập mật khẩu mới cho tài khoản của bạn.
              </p>

              <form @submit.prevent="handleReset">
                <div class="mb-3">
                  <label class="form-label text-white auth-label">Mật khẩu mới</label>
                  <div class="position-relative">
                    <input :type="showResetPw ? 'text' : 'password'" class="form-control minimal-input pe-5" placeholder="Tối thiểu 8 ký tự" v-model="resetForm.password" required />
                    <i class="bi position-absolute top-50 end-0 translate-middle-y text-white auth-pw-icon" :class="showResetPw ? 'bi-eye' : 'bi-eye-slash'" @click="showResetPw = !showResetPw"></i>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label text-white auth-label">Xác nhận mật khẩu</label>
                  <div class="position-relative">
                    <input :type="showResetConfirmPw ? 'text' : 'password'" class="form-control minimal-input pe-5" placeholder="Nhập lại mật khẩu mới" v-model="resetForm.password_confirmation" required />
                    <i class="bi position-absolute top-50 end-0 translate-middle-y text-white auth-pw-icon" :class="showResetConfirmPw ? 'bi-eye' : 'bi-eye-slash'" @click="showResetConfirmPw = !showResetConfirmPw"></i>
                  </div>
                </div>

                <button type="submit" class="btn w-100 text-white fw-semibold hover-lift-btn auth-submit-btn mb-4 mt-2" :disabled="isLoading">
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  Đổi mật khẩu
                </button>
              </form>

              <div class="text-center mt-2">
                <a href="#" @click.prevent="switchToLogin" class="text-white text-decoration-none hover-lift d-inline-flex align-items-center gap-2" style="font-weight: 400; font-size: 0.88rem; opacity: 0.85;">
                  <i class="bi bi-arrow-left"></i> Quay lại Đăng nhập
                </a>
              </div>
            </div>
          </transition>
        </div>
      </div>

    </div>
  </div>
</template>

<script>
import { useAuthStore } from "../../stores/authStore";
import { useCartStore } from "../../stores/cartStore";
import axiosClient from "../../api/axiosClient";
import Swal from "sweetalert2";
import { isValidPhone, isValidEmail } from "../../utils/validators";

export default {
  name: 'XacThuc',
  data() {
    return {
      activeForm: 'login', // 'login', 'two_factor', 'register', 'forgot', 'reset'
      localLoading: false,
      showPw: false,
      showRegPw: false,
      showRegConfirmPw: false,
      portalRedirectNotice: null,

      loginForm: { login_id: '', password: '' },
      twoFactorState: {
        method: 'totp',
        challengeToken: '',
        maskedEmail: '',
        loginIp: '',
        code: '',
        trustDevice: true,
        resendCooldown: 0,
      },
      resendingOtp: false,
      resendTimerId: null,
      
      registerForm: {
        ho: '', ten: '', email: '', phone: '', so_dien_thoai: '', password: '', password_confirmation: '', mat_khau: '', mat_khau_confirmation: '', role: 'user'
      },

      forgotEmail: '',
      forgotForm: { email: '' },
      resetForm: { password: '', password_confirmation: '' },
      showResetPw: false,
      showResetConfirmPw: false
    }
  },
  computed: {
    authStore() {
      return useAuthStore();
    },
    isLoading() {
      return this.authStore.loading || this.localLoading;
    },
    isPortalMode() {
      const path = this.$route.path || '';
      return path === '/portal/login' || path === '/admin/login' || !!this.$route.meta?.portalAuth;
    }
  },
  watch: {
    '$route.path'() {
      this.syncFormFromRoute();
    },
    '$route.query.mode'() {
      this.syncFormFromRoute();
    }
  },
  mounted() {
    this.syncFormFromRoute();
  },
  beforeUnmount() {
    this.clearResendTimer();
  },
  methods: {
    clearResendTimer() {
      if (this.resendTimerId) {
        clearInterval(this.resendTimerId);
        this.resendTimerId = null;
      }
    },
    startResendCooldown(seconds = 60) {
      this.clearResendTimer();
      const total = Math.max(0, Number(seconds) || 0);
      this.twoFactorState.resendCooldown = total;
      if (total <= 0) return;
      this.resendTimerId = setInterval(() => {
        if (this.twoFactorState.resendCooldown <= 1) {
          this.twoFactorState.resendCooldown = 0;
          this.clearResendTimer();
          return;
        }
        this.twoFactorState.resendCooldown -= 1;
      }, 1000);
    },
    syncFormFromRoute() {
      const path = this.$route.path || '';
      this.portalRedirectNotice = null;
      if (path.includes('dang-ky') && !this.isPortalMode) {
        this.activeForm = 'register';
      } else if (path.includes('quen-mat-khau')) {
        this.activeForm = 'forgot';
      } else if (path.includes('dat-lai-mat-khau') || this.$route.query.mode === 'reset') {
        this.activeForm = 'reset';
      } else {
        this.activeForm = 'login';
      }
      if (this.authStore) {
        this.authStore.error = null;
        this.authStore.errorCode = null;
      }
    },
    cancelTwoFactor() {
      this.clearResendTimer();
      this.twoFactorState = {
        method: 'totp',
        challengeToken: '',
        maskedEmail: '',
        loginIp: '',
        code: '',
        trustDevice: true,
        resendCooldown: 0,
      };
      this.activeForm = 'login';
      this.authStore.error = null;
    },
    switchToRegister() {
      this.authStore.error = null;
      this.activeForm = 'register';
    },
    switchToLogin() {
      this.authStore.error = null;
      this.activeForm = 'login';
    },
    switchToForgot() {
      this.authStore.error = null;
      this.activeForm = 'forgot';
    },
    notify(type, msg) {
      if (this.$toast && typeof this.$toast[type] === 'function') {
        this.$toast[type](msg);
      } else {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: type === 'error' ? 'error' : 'success',
          title: msg,
          showConfirmButton: false,
          timer: 3000,
        });
      }
    },
    resolvePostLoginTarget(isStaffOrAdmin) {
      const rawRedirect = String(this.$route.query.redirect || '').trim();
      const isSafeInternal = rawRedirect.startsWith('/') && !rawRedirect.startsWith('//');
      if (isStaffOrAdmin) {
        if (isSafeInternal && (rawRedirect.startsWith('/portal') || rawRedirect.startsWith('/admin'))) {
          return rawRedirect;
        }
        return '/portal/dashboard';
      }
      if (isSafeInternal && !rawRedirect.startsWith('/portal') && !rawRedirect.startsWith('/admin')) {
        return rawRedirect;
      }
      return '/';
    },
    async handleForgot() {
      const email = String(this.forgotEmail || this.forgotForm.email || '').trim();
      if (!isValidEmail(email)) {
        this.notify('error', 'Vui lòng nhập đúng định dạng địa chỉ email!');
        return;
      }
      this.localLoading = true;
      try {
        const res = await axiosClient.post('/forgot-password', { email });
        const msg = res?.message || "Nếu email tồn tại trong hệ thống, liên kết khôi phục đã được gửi.";
        this.notify('success', msg);
      } catch (err) {
        const msg = err.response?.data?.message || "Không thể gửi yêu cầu khôi phục mật khẩu, vui lòng kiểm tra lại email!";
        this.notify('error', msg);
      } finally {
        this.localLoading = false;
      }
    },
    async handleReset() {
      if (!this.resetForm.password || this.resetForm.password.length < 8) {
        this.notify('error', "Mật khẩu mới phải có ít nhất 8 ký tự!");
        return;
      }
      if (this.resetForm.password !== this.resetForm.password_confirmation) {
        this.notify('error', "Mật khẩu xác nhận không khớp!");
        return;
      }
      if (!this.$route.query.token || !this.$route.query.email) {
        this.notify('error', "Liên kết đặt lại mật khẩu không hợp lệ hoặc thiếu thông tin!");
        return;
      }
      this.localLoading = true;
      try {
        const res = await axiosClient.post('/reset-password', {
          ...this.resetForm,
          token: this.$route.query.token,
          email: this.$route.query.email
        });
        const msg = res?.message || "Đổi mật khẩu thành công!";
        this.notify('success', msg);
        this.activeForm = 'login';
        this.$router.push('/dang-nhap');
      } catch (err) {
        const msg = err.response?.data?.message || "Đặt lại mật khẩu thất bại, liên kết có thể đã hết hạn!";
        this.notify('error', msg);
      } finally {
        this.localLoading = false;
      }
    },
    async handleLogin() {
      const authStore = useAuthStore();
      this.portalRedirectNotice = null;

      const loginId = String(this.loginForm.login_id || '').trim();
      if (!loginId || !this.loginForm.password) {
        this.notify('error', 'Vui lòng nhập tài khoản và mật khẩu!');
        return;
      }

      const result = await authStore.login({
        login_id: loginId,
        password: this.loginForm.password,
        login_channel: this.isPortalMode ? 'portal' : 'client',
      });

      if (result?.ok && result.requires2fa) {
        this.twoFactorState = {
          method: result.method || 'totp',
          challengeToken: result.challengeToken,
          maskedEmail: result.maskedEmail,
          loginIp: result.loginIp || '',
          code: '',
          trustDevice: true,
          resendCooldown: 0,
        };
        this.activeForm = 'two_factor';
        if (this.twoFactorState.method === 'email') {
          this.startResendCooldown(result.resendCooldown ?? 60);
        } else {
          this.clearResendTimer();
        }
        return;
      }

      if (result?.ok) {
        const cartStore = useCartStore();
        await cartStore.fetchFromCloud();

        this.notify('success', "Đăng nhập thành công!");
        this.$router.push(this.resolvePostLoginTarget(authStore.isStaffOrAdmin));
        return;
      }

      if (result?.errorCode === 'CLIENT_ACCOUNT_ON_PORTAL') {
        this.portalRedirectNotice = {
          message: result.message || 'Tài khoản Khách hàng không có quyền truy cập Cổng Quản Trị Nội Bộ.',
          targetPath: '/dang-nhap',
          buttonLabel: 'Về Cổng Khách Hàng',
        };
        return;
      }

      const msg = result?.message || authStore.error || "Đăng nhập thất bại, vui lòng kiểm tra lại thông tin!";
      this.notify('error', msg);
    },
    async handleVerifyTwoFactor() {
      const authStore = useAuthStore();
      const result = await authStore.verifyTwoFactor(
        this.twoFactorState.challengeToken,
        String(this.twoFactorState.code || '').trim(),
        this.twoFactorState.trustDevice
      );

      if (result?.ok) {
        this.clearResendTimer();
        const cartStore = useCartStore();
        await cartStore.fetchFromCloud();
        this.notify('success', "Xác thực 2 lớp & Đăng nhập thành công!");
        this.$router.push(this.resolvePostLoginTarget(authStore.isStaffOrAdmin));
      } else {
        this.notify('error', result?.message || "Mã xác thực không chính xác.");
      }
    },
    async handleResendTwoFactor() {
      if (this.resendingOtp || this.twoFactorState.resendCooldown > 0) return;
      this.resendingOtp = true;
      try {
        const authStore = useAuthStore();
        const result = await authStore.resendTwoFactorCode(this.twoFactorState.challengeToken);
        if (result?.ok) {
          this.notify('success', result.message || "Đã gửi lại mã xác thực qua email.");
          this.startResendCooldown(result.resendCooldown ?? 60);
        } else {
          if (result?.retryAfter) {
            this.startResendCooldown(result.retryAfter);
          }
          this.notify('error', result?.message || "Không thể gửi lại mã OTP.");
        }
      } finally {
        this.resendingOtp = false;
      }
    },
    async handleRegister() {
      const ho = String(this.registerForm.ho || '').trim();
      const ten = String(this.registerForm.ten || '').trim();
      const email = String(this.registerForm.email || '').trim();
      const phone = String(this.registerForm.phone || this.registerForm.so_dien_thoai || '').trim();

      if (!ho || !ten) {
        this.notify('error', 'Vui lòng nhập đầy đủ Họ và Tên!');
        return;
      }
      if (!isValidEmail(email)) {
        this.notify('error', 'Địa chỉ email không đúng định dạng!');
        return;
      }
      if (!isValidPhone(phone)) {
        this.notify('error', 'Số điện thoại không hợp lệ (9–11 chữ số)!');
        return;
      }
      if (!this.registerForm.password || this.registerForm.password.length < 8) {
        this.notify('error', 'Mật khẩu phải có tối thiểu 8 ký tự!');
        return;
      }
      if (this.registerForm.password !== this.registerForm.password_confirmation) {
        this.notify('error', 'Mật khẩu xác nhận không khớp!');
        return;
      }

      this.registerForm.ho = ho;
      this.registerForm.ten = ten;
      this.registerForm.email = email;
      this.registerForm.phone = phone;
      this.registerForm.so_dien_thoai = phone;
      this.registerForm.mat_khau = this.registerForm.password;
      this.registerForm.mat_khau_confirmation = this.registerForm.password_confirmation;
      const authStore = useAuthStore();
      const success = await authStore.register(this.registerForm);
      if (success) {
        this.notify('success', "Đăng ký tài khoản thành công!");
        if (authStore.isLoggedIn) {
          const cartStore = useCartStore();
          await cartStore.fetchFromCloud();
          this.$router.push('/');
        } else {
          this.activeForm = 'login';
          this.$router.push('/dang-nhap');
        }
      } else {
        const msg = authStore.error || "Đăng ký thất bại, vui lòng kiểm tra lại thông tin!";
        this.notify('error', msg);
      }
    }
  }
}
</script>

<style scoped>
.auth-panel {
  background: rgba(10, 17, 40, 0.58);
  backdrop-filter: blur(20px);
  border-left: 1px solid rgba(255, 255, 255, 0.06);
  box-shadow: -15px 0 50px rgba(10, 17, 40, 0.6);
  width: 100%;
  max-width: 480px;
}
@media (min-width: 768px) {
  .auth-panel {
    min-width: 420px;
  }
}

.auth-label {
  font-family: var(--default-font, 'Inter', sans-serif);
  font-size: 0.875rem;
  letter-spacing: normal;
  text-transform: none;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.95);
  margin-bottom: 0.45rem;
  display: block;
}
.auth-submit-btn {
  background-color: var(--jpm-color-red-marine, #F82249) !important;
  border: 1px solid var(--jpm-color-red-marine, #F82249) !important;
  height: 38px !important;
  min-height: 38px !important;
  max-height: 38px !important;
  padding: 0 14px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  font-family: var(--default-font, 'Inter', sans-serif) !important;
  font-size: 0.95rem !important;
  font-weight: 600 !important;
  letter-spacing: normal !important;
  text-transform: none !important;
  border-radius: 8px !important;
  box-shadow: none !important;
  transition: all 0.2s ease !important;
  width: 100% !important;
  color: #ffffff !important;
  cursor: pointer !important;
}
.auth-submit-btn:hover:not(:disabled) {
  background-color: var(--jpm-btn-red-hover, #FF3B5F) !important;
  border-color: var(--jpm-btn-red-hover, #FF3B5F) !important;
  transform: translateY(-1px) !important;
  box-shadow: none !important;
}
.auth-submit-btn:active:not(:disabled) {
  background-color: var(--jpm-btn-red-active, #D9163A) !important;
  border-color: var(--jpm-btn-red-active, #D9163A) !important;
  transform: translateY(0) !important;
  box-shadow: none !important;
  outline: none !important;
}
.auth-submit-btn:focus {
  box-shadow: none !important;
  outline: none !important;
}
.auth-pw-icon {
  position: absolute !important;
  right: 14px !important;
  top: 50% !important;
  transform: translateY(-50%) !important;
  opacity: 0.65;
  cursor: pointer;
  font-size: 1.15rem;
  padding: 0 !important;
  line-height: 1 !important;
  z-index: 5 !important;
  transition: opacity 0.2s ease, color 0.2s ease;
}
.auth-pw-icon:hover {
  opacity: 1;
  color: var(--jpm-color-red-marine, #F82249) !important;
}
.auth-divider {
  border-color: rgba(255, 255, 255, 0.15);
}
.auth-heading {
  font-family: var(--default-font, 'Inter', sans-serif);
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.02em;
  text-transform: none;
}
.auth-subtext {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.88rem;
  letter-spacing: normal;
  font-weight: 400;
}

/* Transition form */
.fade-enter-active, .fade-leave-active { transition: opacity 0.35s ease, transform 0.35s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(4px); }

/* ORIGINAL GLASSMORPHISM INPUTS */
.minimal-input,
input.minimal-input,
.form-control.minimal-input {
  display: block !important;
  width: 100% !important;
  height: 38px !important;
  min-height: 38px !important;
  max-height: 38px !important;
  line-height: 36px !important;
  padding: 0 14px !important;
  box-sizing: border-box !important;
  background: rgba(255, 255, 255, 0.08) !important;
  border: 1px solid rgba(255, 255, 255, 0.2) !important;
  border-radius: 8px !important;
  color: #ffffff !important;
  font-family: var(--default-font, 'Inter', sans-serif) !important;
  font-size: 0.92rem !important;
  font-weight: 400 !important;
  box-shadow: none !important;
  transition: all 0.2s ease !important;
}

.minimal-input.pe-5,
input.minimal-input.pe-5,
.form-control.minimal-input.pe-5 {
  padding-right: 44px !important;
}

.minimal-input:focus,
input.minimal-input:focus,
.form-control.minimal-input:focus {
  border-color: var(--jpm-color-red-marine, #F82249) !important;
  background: rgba(248, 34, 73, 0.08) !important;
  box-shadow: 0 0 0 3px rgba(248, 34, 73, 0.2) !important;
  outline: none !important;
  color: #ffffff !important;
}

.minimal-input::placeholder,
input.minimal-input::placeholder,
.form-control.minimal-input::placeholder {
  color: rgba(255, 255, 255, 0.5) !important;
  font-weight: 400 !important;
  opacity: 1 !important;
  transform: none !important;
}

.minimal-input:focus::placeholder,
input.minimal-input:focus::placeholder,
.form-control.minimal-input:focus::placeholder {
  transform: none !important;
}

/* FIX AUTOFILL */
.minimal-input:-webkit-autofill,
.minimal-input:-webkit-autofill:hover, 
.minimal-input:-webkit-autofill:focus, 
.minimal-input:-webkit-autofill:active {
  -webkit-text-fill-color: white !important;
  transition: background-color 50000s ease-in-out 0s !important;
  caret-color: white;
}

/* Minimal Checkbox */
.minimal-checkbox {
  background-color: rgba(255, 255, 255, 0.08) !important;
  border: 1px solid rgba(255, 255, 255, 0.4) !important;
  border-radius: var(--jpm-radius-badge, 6px) !important;
  cursor: pointer;
  width: 17px !important;
  height: 17px !important;
  min-width: 17px !important;
  margin: 0 !important;
  transition: all 0.2s ease;
}
.minimal-checkbox:checked {
  background-color: var(--jpm-color-red-marine, #F82249) !important;
  border-color: var(--jpm-color-red-marine, #F82249) !important;
}
.minimal-checkbox:focus {
  box-shadow: 0 0 0 2px rgba(248, 34, 73, 0.25) !important;
  border-color: var(--jpm-color-red-marine, #F82249) !important;
}

.hover-lift {
  transition: transform 0.3s ease, opacity 0.3s ease;
}
.hover-lift:hover {
  transform: translateX(-4px);
  opacity: 1 !important;
}

/* Button Hover Effects */
.hover-lift-btn {
  transition: transform 0.2s ease, background-color 0.2s ease;
  border: none !important;
  outline: none !important;
  box-shadow: none !important;
}
.hover-lift-btn:focus, .hover-lift-btn:active {
  outline: none !important;
  box-shadow: none !important;
}
.hover-lift-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: none !important;
}
.hover-lift-btn:active:not(:disabled) {
  transform: translateY(0px);
  box-shadow: none !important;
}

.hover-bg-google {
  transition: all 0.25s ease;
  border-radius: 8px !important;
}
.hover-bg-google:hover {
  background: rgba(255, 255, 255, 0.12) !important;
  border-color: rgba(255, 255, 255, 0.35) !important;
  transform: translateY(-1px) !important;
  box-shadow: none !important;
}
.hover-bg-google:active {
  transform: translateY(0) !important;
  box-shadow: none !important;
}

@media (max-width: 767.98px) {
  .auth-panel {
    max-width: 100%;
    border-left: none;
    box-shadow: none;
    padding: 24px 18px !important;
  }
  .auth-heading {
    font-size: 22px;
  }
  .auth-submit-btn {
    height: 36px !important;
    min-height: 36px !important;
    max-height: 36px !important;
  }
}
</style>




































