<template>
  <div class="account-portal-layout flex-grow-1" style="background-color: #f8fafc; min-height: 100vh; padding-bottom: 60px;">
    <section class="py-4" style="background: transparent;">
      <div class="container">
        <div class="mb-4">
          <h1 class="jpm-page-title mb-1">
            {{ titleParts.title }}
          </h1>
          <p class="jpm-page-subtitle">
            {{ titleParts.desc }}
          </p>
        </div>

        <div class="row g-4">
          <!-- SIDEBAR -->
          <AccountSidebar :show-camera="isProfilePage" :custom-name="profileData?.name" :preview-avatar="avatarPreview" @change-avatar="triggerFileInput" />

          <!-- MAIN CONTENT -->
          <div class="col-lg-9 d-flex flex-column">
            <!-- Tự động inject component con (TaiKhoan, Garage...) vào đây, không tải lại trang! -->
            <router-view class="h-100 flex-grow-1 d-flex flex-column" />
          </div>
        </div>
      </div>
    </section>

    <!-- Global Preloader cho toàn khu vực -->
    <div id="preloader" v-if="isPageLoading"></div>

    <!-- Hidden file input for Avatar upload -->
    <input 
      type="file" 
      ref="avatarFileInput" 
      class="d-none" 
      accept="image/jpeg,image/png,image/webp,image/gif,.jpg,.jpeg,.png,.webp,.gif" 
      @change="handleAvatarFileChange" 
    />
  </div>
</template>

<script setup>
import { ref, computed, provide, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import AccountSidebar from '../../../components/client/AccountSidebar.vue';
import { useQuery, useQueryClient } from '@tanstack/vue-query';
import axiosClient from '../../../api/axiosClient';
import { compressAvatar } from '../../../utils/imageOptimizer';
import { validateImageFile } from '../../../utils/validators';
import { useAuthStore } from '../../../stores/authStore';
import Swal from 'sweetalert2';
import { createToaster } from '../../../utils/notify';

const route = useRoute();
const authStore = useAuthStore();
const queryClient = useQueryClient();
const toaster = createToaster({ position: 'top-right', duration: 3000 });
const avatarFileInput = ref(null);
const isUploadingAvatar = ref(false);

const titleParts = computed(() => {
  if (route.path === '/tai-khoan') return { 
    title: 'Hồ sơ cá nhân', 
    desc: 'Quản lý thông tin tài khoản cá nhân, bảo mật và sổ địa chỉ giao nhận hàng hải.' 
  };
  if (route.path === '/garage' || route.path.startsWith('/garage/')) return { 
    title: 'Garage của tôi', 
    desc: 'Quản lý danh sách động cơ máy thủy, sơ đồ kỹ thuật và phụ tùng đã lưu trong garage.' 
  };
  if (route.path === '/vat-tu-thuong-mua') return { 
    title: 'Vật tư thường mua', 
    desc: 'Theo dõi danh mục vật tư tiêu hao, phụ tùng định kỳ và đặt hàng nhanh chóng.' 
  };
  if (route.path === '/lich-su-don-hang') return { 
    title: 'Đơn hàng & báo giá', 
    desc: 'Theo dõi tiến trình báo giá, thanh toán đặt cọc và lộ trình giao nhận phụ tùng.' 
  };
  return { 
    title: 'Quản lý tài khoản', 
    desc: 'Trung tâm quản lý tài khoản và giao dịch khách hàng JPM Marine.' 
  };
});

const isProfilePage = computed(() => route.path === '/tai-khoan');

// Cung cấp state loading để các component con (như TaiKhoan) có thể kích hoạt Preloader ở layout chung
const isPageLoading = ref(false);
provide('setPageLoading', (val) => isPageLoading.value = val);

// Fetch profile data cho avatar sidebar
const { data: profileData } = useQuery({
  queryKey: ['clientProfile'],
  queryFn: async () => await axiosClient.get('/client/profile'),
  staleTime: 5 * 60 * 1000,
});
const avatarPreview = ref(null);

const revokeAvatarPreview = () => {
  if (avatarPreview.value && String(avatarPreview.value).startsWith('blob:')) {
    URL.revokeObjectURL(avatarPreview.value);
  }
  avatarPreview.value = null;
};

onBeforeUnmount(() => {
  revokeAvatarPreview();
});

const triggerFileInput = () => {
  if (isUploadingAvatar.value) return;
  if (avatarFileInput.value) {
    avatarFileInput.value.click();
  }
};

const handleAvatarFileChange = async (event) => {
  if (isUploadingAvatar.value) return;
  const file = event.target.files?.[0];
  if (!file) return;

  const check = validateImageFile(file, { maxSizeMB: 5 });
  if (!check.valid) {
    Swal.fire({
      icon: 'warning',
      title: 'Tệp ảnh không hợp lệ',
      text: check.message,
      confirmButtonColor: '#F82249'
    });
    if (event.target) event.target.value = '';
    return;
  }

  try {
    isUploadingAvatar.value = true;
    
    // Tự động crop vuông 1:1, resize 300x300 và nén WebP ngay trên trình duyệt
    const { file: compressedFile, previewUrl } = await compressAvatar(file);
    
    // Preview tức thì (thu hồi blob URL cũ trước khi gán mới)
    revokeAvatarPreview();
    avatarPreview.value = previewUrl;

    const formData = new FormData();
    formData.append('avatar', compressedFile);

    const res = await axiosClient.post('/client/profile/avatar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    const uploadedAvatar = res?.avatar || res?.data?.avatar;
    if (uploadedAvatar) {
      if (authStore.user) {
        authStore.user.avatar = uploadedAvatar;
        localStorage.setItem('auth_user', JSON.stringify(authStore.user));
      }
      queryClient.invalidateQueries({ queryKey: ['clientProfile'] });
      
      toaster.success('Đổi ảnh đại diện thành công!');
    }
  } catch (error) {
    revokeAvatarPreview();
    console.error('Lỗi upload avatar:', error);
    Swal.fire({
      icon: 'error',
      title: 'Lỗi tải ảnh',
      text: error.response?.data?.message || error.message || 'Không thể tải ảnh đại diện lúc này.',
      confirmButtonColor: '#F82249'
    });
  } finally {
    isUploadingAvatar.value = false;
    if (event.target) event.target.value = '';
  }
};
</script>

<style scoped>
/* Toàn bộ typography của .jpm-page-title và .jpm-page-subtitle tự động kế thừa 100% từ main.css theo DEC-01 */
</style>
