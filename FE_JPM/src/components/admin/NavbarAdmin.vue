<template>
  <!-- Menu Admin / Backoffice Hợp Nhất (Phân quyền động theo RBAC) -->
  <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo py-2 position-relative" style="height: 4.6rem; padding-left: 0.9rem; padding-right: 0.9rem;">
      <router-link to="/portal/ho-so" class="d-flex align-items-center w-100 text-decoration-none p-2 rounded user-profile-box" title="Xem Hồ sơ cá nhân">
        <div class="avatar avatar-online me-2" style="width: 2.65rem; height: 2.65rem; min-width: 2.65rem;">
          <img :src="userAvatar" alt="user-avatar" class="w-100 h-100 rounded-circle shadow-sm" style="object-fit: cover; border: 2px solid #e7e7ff;" />
        </div>
        <div class="d-flex flex-column align-items-start overflow-hidden">
          <span class="fw-bold text-dark text-truncate w-100" style="font-size: 0.95rem; line-height: 1.25;">{{ userName }}</span>
          <small class="text-primary fw-semibold" style="font-size: 0.78rem;">{{ displayRoleName }}</small>
        </div>
      </router-link>
      
      <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large d-block d-xl-none position-absolute" style="right: -10px; top: 15px; z-index: 99;">
        <i class="bx bx-chevron-left bx-sm align-middle"></i>
      </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
      <template v-for="(item, index) in filteredMenus" :key="index">
        <!-- 1. Header (Label nhóm) -->
        <li class="menu-header small text-uppercase" v-if="item.type === 'header'">
          <span class="menu-header-text">{{ item.title }}</span>
        </li>

        <!-- 2. Single Menu Item (Kích vào là qua page luôn) -->
        <li 
          class="menu-item" 
          v-else-if="item.type === 'item'" 
          :class="{ 'active': $route.path === item.path || ($route.path.startsWith(item.path + '/') && item.path !== '/portal') }"
        >
          <router-link :to="item.path" class="menu-link">
            <i class="menu-icon tf-icons bx" :class="item.icon"></i>
            <div>{{ item.title }}</div>
          </router-link>
        </li>
      </template>
    </ul>
  </aside>
  <!-- / Menu -->
</template>

<script>
import { useAuthStore } from '../../stores/authStore';

export default {
  name: "NavbarAdmin",
  data() {
    return {
      menuPs: null,
      // Menu Backoffice Hợp nhất: Chuẩn thứ tự ERP doanh nghiệp (Tác vụ hằng ngày trên cùng -> Quản trị & Hệ thống cuối cùng)
      menus: [
        {
          title: "Dashboard",
          icon: "bx-home-circle",
          path: "/portal/dashboard",
          type: "item"
          // Không yêu cầu permission -> Mọi nhân sự nội bộ đều truy cập được
        },

        // 1. KINH DOANH & KHÁCH HÀNG (Nhóm thao tác nhiều nhất mỗi ngày)
        {
          title: "Kinh Doanh & Khách Hàng",
          type: "header"
        },
        {
          title: "Yêu Cầu & Đơn Khách",
          icon: "bx-receipt",
          path: "/portal/don-hang",
          permission: "Xem Đơn hàng",
          type: "item"
        },
        {
          title: "Khách Hàng",
          icon: "bx-group",
          path: "/portal/khach-hang",
          permissions: ["Xem Khách hàng", "Thêm Khách hàng", "Sửa Khách hàng", "Khóa Khách hàng"],
          type: "item"
        },
        {
          title: "Hỗ Trợ Khách Hàng",
          icon: "bx-support",
          path: "/portal/ho-tro",
          permissions: ["Xem Đơn hàng", "Duyệt Đơn hàng", "Sửa Đơn hàng", "Xem Khách hàng", "Xem Tin tức & CMS", "Soạn thảo Tin tức & CMS", "Cấu hình chung"],
          type: "item"
        },

        // 2. QUẢN LÝ KHO
        {
          title: "Quản Lý Kho",
          type: "header"
        },
        {
          title: "Danh Sách Kho",
          icon: "bx-store-alt",
          path: "/portal/danh-sach-kho",
          permission: "Quản lý Danh sách kho",
          type: "item"
        },
        {
          title: "Tồn Kho",
          icon: "bx-building-house",
          path: "/portal/ton-kho",
          permission: "Xem Tồn kho",
          type: "item"
        },
        {
          title: "Xuất / Nhập / Tồn",
          icon: "bx-transfer-alt",
          path: "/portal/the-kho",
          permission: "Xem Thẻ kho",
          type: "item"
        },

        // 3. ĐỘNG CƠ & PHỤ TÙNG (Giữ nguyên 100% thứ tự 7 trang từ tổng quát đến chi tiết)
        {
          title: "Động Cơ & Phụ Tùng",
          type: "header"
        },
        {
          title: "Thương Hiệu",
          icon: "bx-purchase-tag-alt",
          path: "/portal/thuong-hieu",
          permission: "Xem Động cơ & Thương hiệu",
          type: "item"
        },
        {
          title: "Loại Động Cơ",
          icon: "bx-cube",
          path: "/portal/loai-dong-co",
          permission: "Xem Động cơ & Thương hiệu",
          type: "item"
        },
        {
          title: "Model Động Cơ",
          icon: "bx-layer",
          path: "/portal/dong-co-model",
          permission: "Xem Động cơ & Thương hiệu",
          type: "item"
        },
        {
          title: "Nhóm Phụ Tùng",
          icon: "bx-category",
          path: "/portal/nhom-phu-tung",
          permission: "Xem Phụ tùng",
          type: "item"
        },
        {
          title: "Danh Sách Phụ Tùng",
          icon: "bx-wrench",
          path: "/portal/phu-tung",
          permission: "Xem Phụ tùng",
          type: "item"
        },
        {
          title: "Sơ Đồ Phụ Tùng",
          icon: "bx-sitemap",
          path: "/portal/so-do-phu-tung",
          permission: "Xem Phụ tùng",
          type: "item"
        },
        {
          title: "Mã Thay Thế",
          icon: "bx-git-compare",
          path: "/portal/ma-thay-the",
          permission: "Xem Phụ tùng",
          type: "item"
        },

        // 4. CỬA HÀNG SẢN PHẨM
        {
          title: "Cửa Hàng Sản Phẩm",
          type: "header"
        },
        {
          title: "Danh Mục Sản Phẩm",
          icon: "bx-collection",
          path: "/portal/danh-muc-san-pham",
          permission: "Xem Sản phẩm",
          type: "item"
        },
        {
          title: "Danh Sách Sản Phẩm",
          icon: "bx-cart",
          path: "/portal/san-pham",
          permission: "Xem Sản phẩm",
          type: "item"
        },

        // 5. NỘI DUNG & CMS
        {
          title: "Nội Dung & CMS",
          type: "header"
        },
        {
          title: "Chuyên Mục",
          icon: "bx-folder",
          path: "/portal/chuyen-muc",
          permissions: ["Xem Tin tức & CMS", "Soạn thảo Tin tức & CMS", "Xóa Tin tức & CMS", "Cấu hình chung"],
          type: "item"
        },
        {
          title: "Tin Tức",
          icon: "bx-news",
          path: "/portal/tin-tuc",
          permissions: ["Xem Tin tức & CMS", "Soạn thảo Tin tức & CMS", "Xóa Tin tức & CMS", "Cấu hình chung"],
          type: "item"
        },
        {
          title: "FAQ",
          icon: "bx-help-circle",
          path: "/portal/faq",
          permissions: ["Xem Tin tức & CMS", "Soạn thảo Tin tức & CMS", "Xóa Tin tức & CMS", "Cấu hình chung"],
          type: "item"
        },

        // 6. QUẢN TRỊ & HỆ THỐNG (Ít dùng hằng ngày — chỉ Admin cấp cao)
        {
          title: "Quản Trị & Hệ Thống",
          type: "header"
        },
        {
          title: "Nhân Viên",
          icon: "bx-user-pin",
          path: "/portal/nhan-vien",
          permission: "Quản lý Nhân sự",
          type: "item"
        },
        {
          title: "Phân Quyền",
          icon: "bx-shield-quarter",
          path: "/portal/phan-quyen",
          permission: "Quản lý Vai trò",
          type: "item"
        },
        {
          title: "Cấu Hình Hệ Thống",
          icon: "bx-cog",
          path: "/portal/cau-hinh-he-thong",
          permission: "Cấu hình chung",
          type: "item"
        },
        {
          title: "Lịch Sử Hoạt Động",
          icon: "bx-history",
          path: "/portal/lich-su-hoat-dong",
          permissions: ["Cấu hình chung", "Quản lý Nhân sự", "Quản lý Vai trò"],
          type: "item"
        }
      ]
    };
  },
  computed: {
    userName() {
      const store = useAuthStore();
      return store.user ? store.user.name : 'Đang tải...';
    },
    userAvatar() {
      const store = useAuthStore();
      if (store.user && store.user.avatar) {
        return this.getImageUrl(store.user.avatar);
      }
      return `https://ui-avatars.com/api/?name=${encodeURIComponent(this.userName || 'U')}&background=e7e7ff&color=696cff`;
    },
    displayRoleName() {
      const store = useAuthStore();
      if (!store.user || !store.user.roles || store.user.roles.length === 0) return 'Nhân Sự';
      const rawRole = store.user.roles[0];
      const roleName = typeof rawRole === 'object' && rawRole?.name ? rawRole.name : String(rawRole || '');
      const rLower = roleName.toLowerCase().trim();
      if (rLower === 'admin' || rLower === 'super admin' || rLower === 'quản trị viên') return 'Quản Trị Viên';
      if (rLower === 'staff' || rLower === 'nhân viên' || rLower === 'nhân viên pim') return 'Nhân Viên';
      return roleName || 'Nhân Sự';
    },
    // Thuật toán lọc menu động theo Roles & Permissions
    filteredMenus() {
      const authStore = useAuthStore();
      const isAdmin = authStore.isAdmin;

      // Bước 1: Duyệt qua tất cả các mục, kiểm tra quyền từng item
      const visibleItems = this.menus.map(item => {
        if (item.type === 'header') return item;

        // Super Admin luôn thấy 100% tất cả các mục
        if (isAdmin) return item;

        // Nếu item không yêu cầu permission cụ thể (ví dụ Dashboard)
        if (!item.permission && !item.permissions) {
          return item;
        }

        // Kiểm tra permission đơn
        if (item.permission && authStore.hasPermission(item.permission)) {
          return item;
        }

        // Kiểm tra permission mảng
        if (item.permissions && authStore.hasAnyPermission(item.permissions)) {
          return item;
        }

        return null;
      });

      // Bước 2: Tự động loại bỏ các Header mồ côi (Header không có item nào bên dưới)
      const result = [];
      let currentHeader = null;
      let currentHeaderHasItems = false;

      for (let i = 0; i < visibleItems.length; i++) {
        const item = visibleItems[i];
        if (!item) continue;

        if (item.type === 'header') {
          currentHeader = item;
          currentHeaderHasItems = false;
        } else {
          // Là menu item
          if (currentHeader && !currentHeaderHasItems) {
            result.push(currentHeader);
            currentHeaderHasItems = true;
          }
          result.push(item);
        }
      }

      return result;
    }
  },
  mounted() {
    this.initOrUpdateScrollbar();
    window.addEventListener('resize', this.onResize);
    window.addEventListener('admin-layout-ready', this.initOrUpdateScrollbar);
  },
  beforeUnmount() {
    window.removeEventListener('resize', this.onResize);
    window.removeEventListener('admin-layout-ready', this.initOrUpdateScrollbar);
    if (this.menuPs && this.menuPs.destroy) {
      this.menuPs.destroy();
      this.menuPs = null;
    }
  },
  watch: {
    filteredMenus: {
      deep: true,
      handler() {
        this.initOrUpdateScrollbar();
      }
    },
    '$route'() {
      this.$nextTick(() => {
        this.initOrUpdateScrollbar();
        if (window.Helpers && window.Helpers.scrollToActive) {
          window.Helpers.scrollToActive(false);
        }
      });
    }
  },
  methods: {
    initOrUpdateScrollbar() {
      this.$nextTick(() => {
        const menuInner = this.$el ? this.$el.querySelector('.menu-inner') : document.querySelector('#layout-menu .menu-inner');
        if (!menuInner) return;

        const PS = window.PerfectScrollbar;
        if (PS) {
          // Nếu Menu (từ main.js của Sneat) đã khởi tạo instance trên Helpers.menuPsScroll
          if (window.Helpers && window.Helpers.menuPsScroll && window.Helpers.menuPsScroll.isAlive) {
            this.menuPs = window.Helpers.menuPsScroll;
            this.menuPs.update();
            return;
          }

          if (this.menuPs && this.menuPs.isAlive) {
            this.menuPs.update();
          } else {
            this.menuPs = new PS(menuInner, {
              suppressScrollX: true,
              wheelPropagation: false
            });
            if (window.Helpers) {
              window.Helpers.menuPsScroll = this.menuPs;
            }

            const menuInnerShadow = this.$el ? this.$el.querySelector('.menu-inner-shadow') : document.querySelector('.menu-inner-shadow');
            menuInner.addEventListener('ps-scroll-y', () => {
              const thumb = menuInner.querySelector('.ps__thumb-y');
              if (menuInnerShadow) {
                menuInnerShadow.style.display = thumb && thumb.offsetTop ? 'block' : 'none';
              }
            });
          }
        } else {
          // Thử lại sau 300ms nếu assets Sneat đang tải
          setTimeout(() => {
            if (window.PerfectScrollbar && !this.menuPs) {
              this.initOrUpdateScrollbar();
            }
          }, 300);
        }
      });
    },
    onResize() {
      if (this.menuPs && this.menuPs.update) {
        this.menuPs.update();
      }
    }
  }
};
</script>
