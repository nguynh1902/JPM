<template>
  <section class="jpm-not-found d-flex align-items-center justify-content-center py-5">
    <div class="container py-4">
      <div class="nf-card mx-auto text-center">
        <!-- Minh họa La bàn hàng hải JPM Marine -->
        <div class="nf-illustration mx-auto mb-3" aria-hidden="true">
          <svg viewBox="0 0 140 112" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="70" cy="56" r="46" fill="#F1F5F9" />
            <circle cx="70" cy="56" r="34" fill="#FFFFFF" stroke="#0A1128" stroke-width="2.2" />
            <circle cx="70" cy="56" r="27" stroke="#CBD5E1" stroke-width="1.5" stroke-dasharray="3 4" />
            <path d="M70 22V28M70 84V90M36 56H42M98 56H104" stroke="#0A1128" stroke-width="2" stroke-linecap="round" />
            <path d="M84 42L64 50L56 70L76 62L84 42Z" fill="#FFF1F2" stroke="#F82249" stroke-width="2" stroke-linejoin="round" />
            <path d="M84 42L64 50L76 62L84 42Z" fill="#F82249" />
            <circle cx="70" cy="56" r="3.2" fill="#FFFFFF" stroke="#0A1128" stroke-width="1.8" />
            <circle cx="114" cy="26" r="5" fill="#FEE2E2" />
            <circle cx="24" cy="80" r="4" fill="#E2E8F0" />
          </svg>
        </div>

        <div class="nf-code fw-bold mb-2">404</div>
        <h1 class="nf-title mb-2">Không tìm thấy trang bạn yêu cầu</h1>
        <p class="nf-desc mx-auto mb-3">
          Đường dẫn có thể đã thay đổi, bị xóa hoặc mã phụ tùng không còn tồn tại trong hệ thống JPM Marine.
        </p>

        <div v-if="route.fullPath" class="nf-path-pill mx-auto mb-4">
          <span class="text-muted me-1">Đường dẫn:</span>
          <code>{{ route.fullPath }}</code>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2">
          <router-link to="/" class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
            <i class="bi bi-house-door"></i>
            <span>Về trang chủ</span>
          </router-link>
          <router-link to="/tra-cuu" class="btn btn-outline-dark px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
            <i class="bi bi-search"></i>
            <span>Tra cứu phụ tùng</span>
          </router-link>
          <button
            type="button"
            class="btn btn-outline-secondary px-3 py-2 fw-medium d-inline-flex align-items-center gap-1"
            @click="goBack"
          >
            <i class="bi bi-arrow-left"></i>
            <span>Quay lại</span>
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();

const goBack = () => {
  if (window.history.length > 1) {
    router.back();
  } else {
    router.push('/');
  }
};
</script>

<style scoped>
.jpm-not-found {
  min-height: 68vh;
  background: #f8fafc;
  font-family: var(--default-font, var(--jpm-font-family));
}

.nf-card {
  max-width: 560px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 2.75rem 2rem;
  box-shadow: 0 4px 20px rgba(10, 17, 40, 0.05);
}

.nf-illustration {
  width: 140px;
  height: 112px;
}
.nf-illustration svg {
  width: 100%;
  height: 100%;
}

.nf-code {
  font-family: 'Roboto Mono', monospace;
  font-size: clamp(2.8rem, 7vw, 3.75rem);
  line-height: 1;
  letter-spacing: -0.04em;
  color: var(--jpm-color-red-marine, #F82249);
}

.nf-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.35rem;
  font-weight: 700;
  color: var(--jpm-color-navy-dark, #0A1128);
  letter-spacing: -0.015em;
}

.nf-desc {
  max-width: 440px;
  font-size: 0.9rem;
  color: #64748b;
  line-height: 1.6;
}

.nf-path-pill {
  display: inline-block;
  max-width: 100%;
  padding: 0.35rem 0.85rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 0.8rem;
  word-break: break-all;
}
.nf-path-pill code {
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 600;
}
</style>
