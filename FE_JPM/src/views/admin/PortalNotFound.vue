<template>
  <div class="container-xxl flex-grow-1 container-p-y d-flex align-items-center justify-content-center">
    <div class="card border-0 shadow-sm w-100" style="max-width: 580px;">
      <div class="card-body text-center py-5 px-4">
        <div class="portal-nf-art mx-auto mb-3" aria-hidden="true">
          <svg viewBox="0 0 140 108" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="70" cy="54" r="44" fill="#E8F7F9" />
            <rect x="34" y="24" width="72" height="54" rx="8" fill="#FFFFFF" stroke="#566A7F" stroke-width="2" />
            <path d="M34 38H106" stroke="#D9DEE3" stroke-width="2" />
            <circle cx="44" cy="31" r="2.2" fill="#17A2B8" />
            <circle cx="52" cy="31" r="2.2" fill="#A1ACB8" />
            <circle cx="60" cy="31" r="2.2" fill="#D9DEE3" />
            <path d="M56 54L64 62M64 54L56 62" stroke="#17A2B8" stroke-width="2.4" stroke-linecap="round" />
            <path d="M76 54L84 62M84 54L76 62" stroke="#17A2B8" stroke-width="2.4" stroke-linecap="round" />
            <path d="M58 70H82" stroke="#CBD5E1" stroke-width="2.2" stroke-linecap="round" />
          </svg>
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
  width: 140px;
  height: 108px;
}
.portal-nf-art svg {
  width: 100%;
  height: 100%;
}
</style>
