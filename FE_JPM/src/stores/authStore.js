import { defineStore } from "pinia";
import axiosClient from "../api/axiosClient";

// Chỉ hỗ trợ alias 1 chiều an toàn (quyền Xem không bao giờ được nâng lên quyền Quản lý/Ghi)
const PERMISSION_ALIASES = {
  "xem phụ tùng": ["nhân viên pim", "thêm phụ tùng", "sửa phụ tùng", "xóa phụ tùng"],
  "xem động cơ & thương hiệu": [
    "quản lý model & động cơ",
    "nhân viên pim",
    "thêm động cơ & thương hiệu",
    "sửa động cơ & thương hiệu",
    "xóa động cơ & thương hiệu",
  ],
  "xem sản phẩm": ["quản lý sản phẩm", "nhân viên pim", "thêm sản phẩm", "sửa sản phẩm", "xóa sản phẩm"],
  "xem đơn hàng": ["duyệt đơn hàng", "sửa đơn hàng", "xóa đơn hàng"],
  "xem khách hàng": ["thêm khách hàng", "sửa khách hàng", "khóa khách hàng"],
  "xem tồn kho": ["cập nhật tồn kho", "quản lý danh sách kho", "quản lý đơn nhập po"],
  "xem thẻ kho": ["quản lý thẻ kho", "cập nhật tồn kho", "quản lý danh sách kho", "quản lý đơn nhập po"],
  "xem tin tức & cms": ["quản lý tin tức & cms", "soạn thảo tin tức & cms", "xóa tin tức & cms", "cấu hình chung"],
};

function safeReadStoredUser() {
  try {
    const raw = localStorage.getItem("auth_user");
    return raw ? JSON.parse(raw) : null;
  } catch (_) {
    localStorage.removeItem("auth_user");
    return null;
  }
}

export const useAuthStore = defineStore("auth", {
  state: () => ({
    user: safeReadStoredUser(), // Lưu thông tin cá nhân của User (an toàn trước JSON hỏng)
    token: localStorage.getItem("auth_token") || null, // Token của Sanctum
    loading: false, // Trạng thái đang gọi API
    error: null, // Thông báo lỗi nếu có
    errorCode: null, // Mã lỗi nghiệp vụ (INVALID_CREDENTIALS, ACCOUNT_LOCKED...)
  }),

  getters: {
    // Trả về true nếu đã đăng nhập (có token)
    isLoggedIn: (state) => !!state.token,
    
    // Kiểm tra xem User có phải là Super Admin không (Bypass mọi quyền)
    isAdmin: (state) => {
      if (!state.user || !state.user.roles) return false;
      return state.user.roles.some((r) => {
        const current = String(typeof r === 'string' ? r : (r?.name || '')).toLowerCase().trim();
        return current === 'admin' || current === 'super admin' || current === 'quản trị viên';
      });
    },

    // Kiểm tra xem User có phải là nhân sự nội bộ (Admin hoặc Staff hoặc các vai trò nhân sự)
    isStaffOrAdmin: (state) => {
      if (!state.user || !state.user.roles) return false;
      return state.user.roles.some((r) => {
        const current = String(typeof r === 'string' ? r : (r?.name || '')).toLowerCase().trim();
        return current !== 'customer' && current !== 'khách hàng';
      });
    },

    // Lấy danh sách toàn bộ Permissions của User
    userPermissions: (state) => {
      if (!state.user || !state.user.permissions) return [];
      return state.user.permissions.map(p => String(typeof p === 'string' ? p : (p?.name || '')).trim());
    },

    // Kiểm tra xem User có quyền cụ thể nào không (Admin luôn có quyền)
    hasPermission: (state) => (permissionName) => {
      if (!state.user) return false;
      // Admin tối cao luôn có mọi quyền
      if (state.user.roles && state.user.roles.some(r => {
        const cur = String(typeof r === 'string' ? r : (r?.name || '')).toLowerCase().trim();
        return cur === 'admin' || cur === 'super admin' || cur === 'quản trị viên';
      })) {
        return true;
      }
      if (!state.user.permissions || !Array.isArray(state.user.permissions)) return false;
      const target = String(permissionName).toLowerCase().trim();
      const validTargets = [target, ...(PERMISSION_ALIASES[target] || [])];
      return state.user.permissions.some(p => {
        const cur = String(typeof p === 'string' ? p : (p?.name || '')).toLowerCase().trim();
        return validTargets.includes(cur);
      });
    },

    // Kiểm tra xem User có ít nhất 1 trong danh sách quyền không
    hasAnyPermission: (state) => (permissionList) => {
      if (!state.user) return false;
      // Admin tối cao luôn có mọi quyền
      if (state.user.roles && state.user.roles.some(r => {
        const cur = String(typeof r === 'string' ? r : (r?.name || '')).toLowerCase().trim();
        return cur === 'admin' || cur === 'super admin' || cur === 'quản trị viên';
      })) {
        return true;
      }
      if (!state.user.permissions || !Array.isArray(state.user.permissions)) return false;
      if (!Array.isArray(permissionList) || permissionList.length === 0) return true;
      
      const userPerms = state.user.permissions.map(p => 
        String(typeof p === 'string' ? p : (p?.name || '')).toLowerCase().trim()
      );

      return permissionList.some(item => {
        const target = String(item).toLowerCase().trim();
        const validTargets = [target, ...(PERMISSION_ALIASES[target] || [])];
        return validTargets.some(t => userPerms.includes(t));
      });
    },
    
    // Kiểm tra xem User có quyền/role gì (dùng để chặn Route)
    hasRole: (state) => (roleName) => {
      if (!state.user || !state.user.roles) return false;
      const target = String(roleName).toLowerCase().trim();
      return state.user.roles.some((r) => {
        const current = String(typeof r === 'string' ? r : (r?.name || '')).toLowerCase().trim();
        if (target === 'staff') {
          return current === 'staff' || current.includes('nhân viên') || current === 'nhân viên pim';
        }
        if (target === 'admin') {
          return current === 'admin' || current === 'super admin' || current === 'quản trị viên';
        }
        return current === target;
      });
    },
  },

  actions: {
    /**
     * Hàm xử lý Gọi API Đăng Nhập (hỗ trợ tách cổng client/portal và bước 2FA)
     */
    async login(payload) {
      this.loading = true;
      this.error = null;
      this.errorCode = null;

      try {
        const body = {
          login_id: payload.login_id,
          password: payload.password,
        };
        if (payload.login_channel) {
          body.login_channel = payload.login_channel;
          if (payload.login_channel === "portal") {
            const deviceToken = localStorage.getItem("jpm_portal_device_token");
            if (deviceToken) {
              body.device_token = deviceToken;
            }
          }
        }
        const response = await axiosClient.post("/login", body);

        if (response.success && response.requires_2fa) {
          return {
            ok: true,
            requires2fa: true,
            method: response.data?.method || "totp",
            challengeToken: response.data?.challenge_token || "",
            maskedEmail: response.data?.masked_email || "",
            loginIp: response.data?.login_ip || "",
            expiresIn: response.data?.expires_in || 300,
            resendCooldown: response.data?.resend_cooldown ?? 60,
          };
        }

        if (response.success) {
          const { token, user } = response.data;
          this.token = token;
          this.user = user;
          localStorage.setItem("auth_token", token);
          localStorage.setItem("auth_user", JSON.stringify(user));

          return { ok: true, requires2fa: false };
        }

        return { ok: false, errorCode: response.error_code || null, message: response.message };
      } catch (err) {
        const errData = err.response?.data || {};
        this.error = errData.message || "Đăng nhập thất bại, vui lòng thử lại!";
        this.errorCode = errData.error_code || null;
        return { ok: false, errorCode: this.errorCode, message: this.error };
      } finally {
        this.loading = false;
      }
    },

    /**
     * Bước 2 đăng nhập khi tài khoản đã bật Xác thực 2 lớp (2FA)
     */
    async verifyTwoFactor(challengeToken, code, trustDevice = true) {
      this.loading = true;
      this.error = null;
      this.errorCode = null;

      try {
        const response = await axiosClient.post("/login/2fa", {
          challenge_token: challengeToken,
          code,
          trust_device: Boolean(trustDevice),
        });

        if (response.success && response.data?.token && response.data?.user) {
          const { token, user, trusted_device_token: trustedDeviceToken } = response.data;
          this.token = token;
          this.user = user;
          localStorage.setItem("auth_token", token);
          localStorage.setItem("auth_user", JSON.stringify(user));
          if (trustedDeviceToken) {
            localStorage.setItem("jpm_portal_device_token", trustedDeviceToken);
          }
          return { ok: true };
        }

        this.error = response.message || "Xác thực 2 lớp thất bại.";
        return { ok: false, message: this.error };
      } catch (err) {
        this.error = err.response?.data?.message || "Mã xác thực 2FA không chính xác.";
        return { ok: false, message: this.error };
      } finally {
        this.loading = false;
      }
    },

    /**
     * Gửi lại mã OTP đăng nhập qua Email cho Portal Admin / Nhân viên
     */
    async resendTwoFactorCode(challengeToken) {
      this.error = null;
      try {
        const response = await axiosClient.post("/login/2fa/resend", {
          challenge_token: challengeToken,
        });
        if (response.success) {
          return {
            ok: true,
            message: response.message || "Đã gửi lại mã xác thực qua email.",
            resendCooldown: response.data?.resend_cooldown ?? 60,
          };
        }
        const msg = response.message || "Không thể gửi lại mã xác thực.";
        return { ok: false, message: msg };
      } catch (err) {
        const msg = err.response?.data?.message || "Không thể gửi lại mã xác thực.";
        const retryAfter = err.response?.data?.data?.retry_after;
        return { ok: false, message: msg, retryAfter };
      }
    },
    /**
     * Hàm gọi API lấy thông tin User hiện tại bằng Token (Cập nhật ngầm)
     */
    /**
     * Hàm gọi API Đăng ký (Mock)
     */
    async register(payload) {
      this.loading = true;
      this.error = null;
      try {
        const response = await axiosClient.post("/register", payload);
        if (response.success) {
          if (response.data?.token && response.data?.user) {
            this.token = response.data.token;
            this.user = response.data.user;
            localStorage.setItem("auth_token", response.data.token);
            localStorage.setItem("auth_user", JSON.stringify(response.data.user));
          }
          return true;
        }
        return false;
      } catch (err) {
        this.error = err.response?.data?.message || "Đăng ký thất bại.";
        return false;
      } finally {
        this.loading = false;
      }
    },

    async fetchProfile() {
      this.loading = true;
      if (!this.token) {
        this.loading = false;
        return;
      }
      try {
        const response = await axiosClient.get('/me');
        if (response.success) {
          this.user = response.data.user;
          localStorage.setItem('auth_user', JSON.stringify(this.user));
        }
      } catch (err) {
        this.logout();
      } finally {
        this.loading = false;
      }
    },

    /**
     * Hàm xử lý Đăng Xuất
     */
    async logout() {
      const wasPortalUser = this.isStaffOrAdmin || (typeof window !== 'undefined' && (window.location.pathname.startsWith('/portal') || window.location.pathname.startsWith('/admin') || window.location.pathname.startsWith('/staff')));
      try {
        if (this.token) {
          await axiosClient.post("/logout");
        }
      } catch (err) {
        console.error("Lỗi khi logout:", err);
      } finally {
        // Xóa sạch State và LocalStorage bất kể gọi API thành công hay không
        this.user = null;
        this.token = null;
        localStorage.removeItem("auth_token");
        localStorage.removeItem("auth_user");
        localStorage.removeItem("jpm_cart");
        window.location.href = wasPortalUser ? "/portal/login" : "/dang-nhap";
      }
    }
  }
});







