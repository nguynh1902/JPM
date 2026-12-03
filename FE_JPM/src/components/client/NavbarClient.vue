<template>
  <header
    id="header"
    class="header d-flex align-items-center fixed-top"
    :class="{ 'header-inner-page': $route.path !== '/' }"
  >
    <div class="container header-container position-relative d-flex align-items-center w-100 h-100">
      <!-- Vùng 1 (Trái): Logo JPM -->
      <router-link to="/" class="logo d-flex flex-column align-items-center justify-content-center me-auto me-xl-0 h-100 text-decoration-none">
        <svg class="logo-svg" width="34" height="21" viewBox="0 0 32 20" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-bottom: 2px;">
          <path d="M14.5 1 L14.5 19 L2 19 Z" fill="white" />
          <path d="M17.5 1 L30 19 L17.5 19 Z" fill="white" />
        </svg>
        <span class="logo-text" style="font-size: 12px; font-weight: 700; letter-spacing: 3.5px; color: white; line-height: 1; margin-left: 4px;">JPM</span>
      </router-link>

      <!-- Vùng 2 (Giữa): Menu điều hướng chính -->
      <nav id="navmenu" class="navmenu" ref="navmenuRef">
        <ul>
          <li>
            <router-link to="/" exact-active-class="active">Trang chủ</router-link>
          </li>

          <!-- CỬA HÀNG (HUB HỢP NHẤT: SẢN PHẨM PHỔ THÔNG + PHỤ TÙNG ĐỘNG CƠ) -->
          <li class="dropdown" :class="{ 'mobile-dd-open': openMobileDropdown === 'store' }">
            <router-link to="/san-pham" :class="{ active: $route.path.startsWith('/san-pham') || $route.path.startsWith('/tra-cuu') }">
              <span>Cửa hàng</span>
              <i class="bi bi-chevron-down nav-chevron toggle-dropdown" @click.prevent.stop="toggleMobileDropdown('store')"></i>
            </router-link>
            <ul class="store-dropdown" :class="{ 'dropdown-active': openMobileDropdown === 'store' }">
              <li class="store-dropdown-mode-item">
                <router-link
                  to="/san-pham"
                  class="store-dropdown-mode-link"
                  :class="{ active: $route.path.startsWith('/san-pham') && !$route.query.danh_muc }"
                >
                  <span class="store-dropdown-mode-left">
                    <i class="bi bi-bag-check store-dropdown-mode-icon"></i>
                    <span>Sản phẩm phổ thông</span>
                  </span>
                </router-link>
              </li>
              <li class="store-dropdown-mode-item is-mode-divider">
                <router-link
                  to="/tra-cuu"
                  class="store-dropdown-mode-link"
                  :class="{ active: $route.path.startsWith('/tra-cuu') }"
                >
                  <span class="store-dropdown-mode-left">
                    <i class="bi bi-gear-wide-connected store-dropdown-mode-icon"></i>
                    <span>Phụ tùng động cơ</span>
                  </span>
                </router-link>
              </li>
              <li v-for="cat in navCategories" :key="cat.id">
                <router-link :to="'/san-pham?danh_muc=' + cat.slug" :class="{ active: $route.query.danh_muc === cat.slug }">
                  {{ cat.ten_danh_muc }}
                </router-link>
              </li>
              <li v-if="hasMoreCategories">
                <router-link to="/san-pham" class="store-dropdown-more-link">
                  <span>Xem tất cả danh mục</span>
                  <i class="bi bi-arrow-right"></i>
                </router-link>
              </li>
            </ul>
          </li>

          <!-- THƯƠNG HIỆU -->
          <li class="dropdown" :class="{ 'mobile-dd-open': openMobileDropdown === 'brand' }">
            <a href="#" @click.prevent="toggleMobileDropdown('brand')" :class="{ active: $route.path.includes('/thuong-hieu') }">
              <span>Thương hiệu</span>
              <i class="bi bi-chevron-down nav-chevron toggle-dropdown"></i>
            </a>
            <ul class="store-dropdown" :class="{ 'dropdown-active': openMobileDropdown === 'brand' }">
              <li v-for="brand in navBrands" :key="brand.id">
                <router-link :to="'/thuong-hieu/' + brand.code.toLowerCase()" :class="{ active: $route.path === '/thuong-hieu/' + brand.code.toLowerCase() }">
                  {{ brand.name }}
                </router-link>
              </li>
              <li v-if="hasMoreBrands">
                <router-link to="/thuong-hieu" class="store-dropdown-more-link">
                  <span>Xem tất cả thương hiệu</span>
                  <i class="bi bi-arrow-right"></i>
                </router-link>
              </li>
            </ul>
          </li>

          <!-- TIN TỨC -->
          <li>
            <router-link to="/tin-tuc" :class="{ active: $route.path.startsWith('/tin-tuc') }">Tin tức</router-link>
          </li>

          <!-- HỖ TRỢ -->
          <li>
            <router-link to="/ho-tro" :class="{ active: $route.path.startsWith('/ho-tro') }">Hỗ trợ</router-link>
          </li>
        </ul>
        <i
          class="mobile-nav-toggle d-xl-none bi"
          :class="mobileNavOpen ? 'bi-x' : 'bi-list'"
          @click="toggleMobileNav"
          role="button"
          aria-label="Mở menu điều hướng"
        ></i>
      </nav>

      <!-- Vùng 3 (Phải): Cụm tiện ích Giỏ hàng / Tài khoản -->
      <div class="header-actions">
        <!-- Giỏ hàng -->
        <router-link to="/gio-hang" class="header-icon-btn" title="Giỏ hàng">
          <span class="position-relative d-inline-block">
            <i class="bi bi-cart2 fs-5" style="line-height: 1"></i>
            <span
              v-if="cartStore.totalItems > 0"
              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
              style="font-size: 0.6rem; padding: 2px 4px; margin-top: 2px; margin-left: -2px;"
            >{{ cartStore.totalItems }}</span>
          </span>
        </router-link>

        <!-- Tài khoản -->
        <template v-if="!isLoggedIn">
          <router-link to="/dang-nhap" class="header-icon-btn" title="Đăng nhập">
            <i class="bi bi-person fs-5" style="line-height: 1"></i>
          </router-link>
        </template>
        <div v-else class="header-dropdown ms-1" :class="{ 'is-open': userMenuOpen }" ref="userDropdownRef">
          <a href="#" @click.prevent.stop="userMenuOpen = !userMenuOpen" class="header-avatar-btn" title="Tài khoản">
            <div class="user-avatar" :class="{ 'user-avatar-fallback': !userAvatar }">
              <img v-if="userAvatar" :src="userAvatar" alt="Avatar" class="w-100 h-100 rounded-circle object-fit-cover">
              <i v-else class="bi bi-person-fill fs-6"></i>
            </div>
          </a>

          <div class="header-popover user-popover">
            <router-link v-if="authStore.isStaffOrAdmin" to="/portal/dashboard" class="um-item" @click="userMenuOpen = false">
              <i class="bi bi-speedometer2"></i>
              <span>Cổng Quản Trị</span>
            </router-link>
            <router-link to="/tai-khoan" class="um-item" @click="userMenuOpen = false">
              <i class="bi bi-person-circle"></i>
              <span>Quản lý tài khoản</span>
            </router-link>
            <router-link to="/garage" class="um-item" @click="userMenuOpen = false">
              <i class="bi bi-tools"></i>
              <span>Garage</span>
            </router-link>
            <router-link to="/lich-su-don-hang" class="um-item" @click="userMenuOpen = false">
              <i class="bi bi-receipt"></i>
              <span>Đơn hàng & Báo giá</span>
            </router-link>
            <div class="um-divider"></div>
            <a href="#" class="um-item um-item-logout" @click.prevent="logout">
              <i class="bi bi-box-arrow-right"></i>
              <span>Đăng xuất</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </header>
</template>

<script>
import { useAuthStore } from '../../stores/authStore'
import axiosClient from '../../api/axiosClient'
import { useCartStore } from '../../stores/cartStore'
import { getImageUrl } from '../../utils/imageUrl'

export default {
  name: "NavbarClient",
  setup() {
    const cartStore = useCartStore()
    return { cartStore }
  },
  computed: {
    authStore() {
      return useAuthStore();
    },
    isLoggedIn() {
      return this.authStore.isLoggedIn;
    },
    userName() {
      return this.authStore.user?.name || this.authStore.user?.ten || "Tài khoản";
    },
    userAvatar() {
      if (this.authStore.user?.avatar) {
        return getImageUrl(this.authStore.user.avatar);
      }
      if (this.authStore.user?.name) {
        return `https://ui-avatars.com/api/?name=${encodeURIComponent(this.authStore.user.name)}&background=f82249&color=fff&size=120`;
      }
      return null;
    }
  },
  data() {
    return {
      navCategories: [],
      hasMoreCategories: false,
      navBrands: [],
      hasMoreBrands: false,
      mobileNavOpen: false,
      openMobileDropdown: null,
      userMenuOpen: false,
    };
  },
  watch: {
    '$route.fullPath'() {
      this.closeMobileNav();
      this.userMenuOpen = false;
    }
  },
  async mounted() {
    document.addEventListener('click', this.handleOutsideClick);
    try {
      // Tải song song Danh mục & Thương hiệu với Promise.all (loại bỏ waterfall và ?_t= để tối đa hóa HTTP & Redis cache)
      const [resCats, resBrands] = await Promise.all([
        axiosClient.get('/public/danh-muc-san-pham'),
        axiosClient.get('/public/thuong-hieu')
      ]);

      const allCats = resCats.data?.data || resCats.data || [];
      this.navCategories = allCats.slice(0, 15);
      this.hasMoreCategories = allCats.length > 15;
        
      const allBrands = resBrands.data?.data || resBrands.data || [];
      this.navBrands = allBrands.slice(0, 17);
      this.hasMoreBrands = allBrands.length > 17;
    } catch (e) {
      console.warn('Không tải được danh mục navbar:', e);
    }
  },
  beforeUnmount() {
    document.removeEventListener('click', this.handleOutsideClick);
    document.body.classList.remove('mobile-nav-active');
  },
  methods: {
    toggleMobileNav() {
      this.mobileNavOpen = !this.mobileNavOpen;
      document.body.classList.toggle('mobile-nav-active', this.mobileNavOpen);
      if (!this.mobileNavOpen) {
        this.openMobileDropdown = null;
      }
    },
    closeMobileNav() {
      this.mobileNavOpen = false;
      this.openMobileDropdown = null;
      document.body.classList.remove('mobile-nav-active');
    },
    toggleMobileDropdown(key) {
      this.openMobileDropdown = this.openMobileDropdown === key ? null : key;
    },
    handleOutsideClick(e) {
      const el = this.$refs.userDropdownRef;
      if (this.userMenuOpen && el && !el.contains(e.target)) {
        this.userMenuOpen = false;
      }
      const navEl = this.$refs.navmenuRef;
      if (this.mobileNavOpen && navEl && !navEl.contains(e.target)) {
        this.closeMobileNav();
      }
    },
    async logout() {
      this.userMenuOpen = false;
      await this.authStore.logout();
      this.$router.push('/dang-nhap');
    },
  },
};
</script>

<style scoped>
/* Fix header background for inner pages (100% opaque Deep Navy, no bleed-through on scroll) */
.header.header-inner-page,
.scrolled .header.header-inner-page {
  --background-color: rgba(1, 8, 33, 1) !important;
  background-color: rgba(1, 8, 33, 1) !important;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.18);
}

/* Ensure navbar links are immediately responsive to clicks */
.navmenu a {
  cursor: pointer;
  position: relative;
  z-index: 5;
}

/* Inactive dropdowns must not intercept pointer events */
.navmenu .dropdown ul {
  pointer-events: none;
}
.navmenu .dropdown:hover > ul {
  pointer-events: auto !important;
}

.store-dropdown-mode-item {
  margin-bottom: 3px;
}

.store-dropdown-mode-item.is-mode-divider {
  padding-bottom: 7px;
  margin-bottom: 5px;
  border-bottom: 1px solid #e2e8f0;
}

.navmenu .dropdown ul a.store-dropdown-mode-link {
  display: flex !important;
  align-items: center !important;
  justify-content: flex-start !important;
  padding: 8px 12px !important;
  border-radius: 8px !important;
  border: none !important;
  font-weight: 600 !important;
  background-color: #e2e8f0 !important;
  color: var(--jpm-color-navy-dark, #0A1128) !important;
  transition: background-color 0.15s ease, color 0.15s ease !important;
}

.navmenu .dropdown ul a.store-dropdown-mode-link.active {
  background-color: #e2e8f0 !important;
  color: var(--jpm-color-navy-dark, #0A1128) !important;
}

.navmenu .dropdown ul a.store-dropdown-mode-link:hover,
.navmenu .dropdown ul li:hover > a.store-dropdown-mode-link,
.navmenu .dropdown ul a.store-dropdown-mode-link.active:hover,
.navmenu .dropdown ul li:hover > a.store-dropdown-mode-link.active {
  background-color: #cbd5e1 !important;
  color: var(--jpm-color-navy-dark, #0A1128) !important;
}

.store-dropdown-mode-left {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.store-dropdown-mode-icon {
  font-size: 0.92rem !important;
  line-height: 1;
  color: var(--jpm-color-navy-dark, #0A1128);
  flex-shrink: 0;
}

/* ===== RIGHT UTILITY ZONE (.header-actions) ===== */
.header-actions {
  display: flex;
  align-items: center;
  gap: 18px;
}

.header-icon-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 2px;
  color: var(--nav-color, rgba(255, 255, 255, 0.85));
  text-decoration: none;
  cursor: pointer;
  transition: color 0.3s ease;
}

.header-icon-btn:hover,
.header-icon-btn:hover i,
.header-dropdown:hover > .header-icon-btn,
.header-dropdown:hover > .header-icon-btn i {
  color: #ffffff !important;
}

/* Avatar Trigger (Compact 34x34 borderless circle) */
.header-avatar-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
}

.user-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.user-avatar.user-avatar-fallback {
  background: linear-gradient(135deg, #f82249, #c0143a);
}

.user-avatar i {
  color: #fff !important;
  font-size: 14px !important;
  margin: 0 !important;
}

/* ===== SHARED POPOVER CONTAINER (12px Luxury Surface) ===== */
.header-dropdown {
  position: relative;
  display: flex;
  align-items: center;
}

.header-popover {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  box-shadow: 0 20px 45px -10px rgba(10, 17, 40, 0.18), 0 4px 12px rgba(10, 17, 40, 0.06);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(6px);
  transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
  z-index: 1000;
}

/* Invisible hover bridge */
.header-popover::before {
  content: "";
  position: absolute;
  top: -14px;
  left: 0;
  right: 0;
  height: 14px;
  background: transparent;
}

.header-dropdown:hover > .header-popover,
.header-dropdown.is-open > .header-popover {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0);
}

/* ===== USER ACCOUNT POPOVER ===== */
.user-popover {
  min-width: 215px;
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.um-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 12px;
  border-radius: 8px;
  font-family: var(--default-font);
  font-size: 0.88rem;
  font-weight: 500;
  color: #475569;
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.um-item i {
  font-size: 1rem;
  line-height: 1;
  color: #64748b;
  flex-shrink: 0;
  transition: color 0.15s ease;
}

.um-item:hover {
  background-color: #f1f5f9;
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 600;
}

.um-item:hover i {
  color: var(--jpm-color-navy-dark, #0A1128);
}

.um-item-logout:hover {
  background-color: rgba(248, 34, 73, 0.08);
  color: var(--accent-color, #f82249);
}

.um-item-logout:hover i {
  color: var(--accent-color, #f82249);
}

.um-divider {
  height: 1px;
  background-color: #f1f5f9;
  margin: 4px 6px;
}

@media (max-width: 991.98px) {
  .header-actions {
    gap: 14px;
  }
  .user-avatar {
    width: 30px;
    height: 30px;
  }
  .logo-svg {
    width: 30px;
    height: 18px;
  }
  .logo-text {
    font-size: 11px !important;
    letter-spacing: 3px !important;
  }
}

@media (max-width: 767.98px) {
  .header-actions {
    gap: 12px;
  }
  .header-icon-btn i {
    font-size: 1.15rem !important;
  }
  .user-avatar {
    width: 28px;
    height: 28px;
  }
  .logo-svg {
    width: 26px;
    height: 16px;
  }
  .logo-text {
    font-size: 10px !important;
    letter-spacing: 2.5px !important;
    margin-left: 2px !important;
  }
  .user-popover {
    min-width: 190px;
    max-width: calc(100vw - 24px);
  }
  .um-item {
    padding: 7px 10px;
    font-size: 0.92rem;
  }
}
</style>




















