<template>
  <div class="container-xxl flex-grow-1 container-p-y d-flex align-items-center justify-content-center">
    <div class="card border-0 shadow-sm w-100" style="max-width: 580px;">
      <div class="card-body text-center py-5 px-4">
        <div class="portal-nf-art mx-auto mb-3" aria-hidden="true">
          <img
            src="/client/image/empty/not-found.jpg"
            alt="Không tìm thấy trang quản trị 404"
            class="portal-nf-img"
          />
        </div>

        <span class="badge bg-label-primary fw-bold px-3 py-2 mb-3" style="font-size: 0.85rem; letter-spacing: 0.08em;">
          LỖI 404 • CỔNG QUẢN TRỊ
        </span>

        <h4 class="fw-bold text-dark mb-2">Không tìm thấy trang quản trị</h4>
        <p class="text-muted small mx-auto mb-3" style="max-width: 430px; line-height: 1.6;">
          Đường dẫn bạn truy cập không tồn tại trong hệ thống Backoffice JPM Marine hoặc đã được di chuyển sang mục khác.
        </p>

        <div class="d-inline-block px-3 py-1 rounded bg-light border small mb-4 text-break">
          <span class="text-muted me-1">URL:</span>
          <code class="text-primary fw-semibold">{{ route.fullPath }}</code>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2">
          <router-link to="/portal/dashboard" class="btn btn-primary px-4 shadow-sm">
            <i class="bx bx-home-circle me-1"></i> Về Dashboard
          </router-link>
          <button type="button" class="btn btn-outline-secondary px-3" @click="goBack">
            <i class="bx bx-arrow-back me-1"></i> Quay lại trang trước
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();

const goBack = () => {
  if (window.history.length > 1) {
    router.back();
  } else {
    router.push('/portal/dashboard');
  }
};
</script>

<style scoped>
.portal-nf-art {
  width: 132px;
  height: 132px;
}
.portal-nf-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  mix-blend-mode: multiply;
}
</style>
