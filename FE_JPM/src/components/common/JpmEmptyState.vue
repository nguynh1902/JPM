<template>
  <div
    class="jpm-empty-state text-center d-flex flex-column align-items-center justify-content-center"
    :class="compact ? 'jpm-empty-compact py-4' : 'py-5'"
  >
    <div class="jpm-empty-art mb-3" :class="{ 'is-compact': compact }" aria-hidden="true">
      <!-- GARAGE / ĐỘNG CƠ -->
      <svg v-if="variant === 'garage'" viewBox="0 0 120 96" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="48" r="38" fill="#F1F5F9" />
        <circle cx="92" cy="24" r="6" fill="#FEE2E2" />
        <circle cx="24" cy="68" r="4" fill="#E2E8F0" />
        <rect x="28" y="32" width="64" height="36" rx="8" fill="#FFFFFF" stroke="#0A1128" stroke-width="2" />
        <path d="M40 32V25C40 23.3431 41.3431 22 43 22H59C60.6569 22 62 23.3431 62 25V32" stroke="#0A1128" stroke-width="2" stroke-linecap="round" />
        <circle cx="60" cy="50" r="10" fill="#FFF1F2" stroke="#F82249" stroke-width="2" />
        <circle cx="60" cy="50" r="3.5" fill="#F82249" />
        <path d="M60 36V40M60 60V64M46 50H50M70 50H74" stroke="#F82249" stroke-width="2" stroke-linecap="round" />
        <path d="M22 44H28M22 56H28M92 44H98M92 56H98" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" />
        <path d="M36 74H84" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round" stroke-dasharray="4 4" />
      </svg>

      <!-- PHỤ TÙNG / VẬT TƯ -->
      <svg v-else-if="variant === 'parts'" viewBox="0 0 120 96" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="48" r="38" fill="#F1F5F9" />
        <circle cx="26" cy="30" r="5" fill="#FEE2E2" />
        <circle cx="94" cy="64" r="4" fill="#E2E8F0" />
        <path d="M60 20L88 34V62L60 76L32 62V34L60 20Z" fill="#FFFFFF" stroke="#0A1128" stroke-width="2" stroke-linejoin="round" />
        <path d="M32 34L60 48L88 34" stroke="#0A1128" stroke-width="2" stroke-linejoin="round" />
        <path d="M60 48V76" stroke="#0A1128" stroke-width="2" stroke-linecap="round" />
        <path d="M46 27L74 41" stroke="#F82249" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="84" cy="24" r="7" fill="#FFF1F2" stroke="#F82249" stroke-width="1.8" />
        <path d="M81 24H87M84 21V27" stroke="#F82249" stroke-width="1.8" stroke-linecap="round" />
      </svg>

      <!-- ĐƠN HÀNG & BÁO GIÁ -->
      <svg v-else-if="variant === 'orders'" viewBox="0 0 120 96" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="48" r="38" fill="#F1F5F9" />
        <circle cx="93" cy="28" r="5" fill="#FEE2E2" />
        <circle cx="25" cy="64" r="4" fill="#E2E8F0" />
        <rect x="36" y="18" width="48" height="60" rx="8" fill="#FFFFFF" stroke="#0A1128" stroke-width="2" />
        <path d="M46 32H74" stroke="#0A1128" stroke-width="2" stroke-linecap="round" />
        <path d="M46 42H68" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" />
        <path d="M46 52H64" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" />
        <path d="M46 64H58" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round" />
        <circle cx="80" cy="64" r="11" fill="#FFF1F2" stroke="#F82249" stroke-width="2" />
        <path d="M76 64L78.8 66.8L84.5 61" stroke="#F82249" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
      </svg>

      <!-- ĐỊA CHỈ GIAO HÀNG -->
      <svg v-else-if="variant === 'address'" viewBox="0 0 120 96" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="48" r="36" fill="#F1F5F9" />
        <ellipse cx="60" cy="72" rx="22" ry="6" fill="#E2E8F0" />
        <path d="M60 18C47.8497 18 38 27.6259 38 39.5C38 54.2 55.6 67.4 58.9 69.8C59.56 70.27 60.44 70.27 61.1 69.8C64.4 67.4 82 54.2 82 39.5C82 27.6259 72.1503 18 60 18Z" fill="#FFFFFF" stroke="#0A1128" stroke-width="2" />
        <circle cx="60" cy="39" r="8.5" fill="#FFF1F2" stroke="#F82249" stroke-width="2" />
        <circle cx="60" cy="39" r="3" fill="#F82249" />
      </svg>

      <!-- GIỎ HÀNG -->
      <svg v-else viewBox="0 0 120 96" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="48" r="38" fill="#F1F5F9" />
        <circle cx="92" cy="24" r="5" fill="#FEE2E2" />
        <circle cx="24" cy="64" r="4" fill="#E2E8F0" />
        <path d="M26 28H35L42 58H80L87 36H38" fill="#FFFFFF" stroke="#0A1128" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M48 44H74" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round" />
        <path d="M51 51H71" stroke="#CBD5E1" stroke-width="2" stroke-linecap="round" />
        <circle cx="46" cy="68" r="5" fill="#FFF1F2" stroke="#F82249" stroke-width="2" />
        <circle cx="76" cy="68" r="5" fill="#FFF1F2" stroke="#F82249" stroke-width="2" />
      </svg>
    </div>

    <h5 class="jpm-empty-title mb-2" :class="{ 'is-compact': compact }">{{ title }}</h5>
    <p v-if="description || $slots.description" class="jpm-empty-desc mb-0" :class="{ 'mb-4': $slots.action }">
      <slot name="description">{{ description }}</slot>
    </p>
    <div v-if="$slots.action" class="mt-4">
      <slot name="action"></slot>
    </div>
  </div>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'parts', // 'garage' | 'parts' | 'orders' | 'address' | 'cart'
  },
  title: {
    type: String,
    required: true,
  },
  description: {
    type: String,
    default: '',
  },
  compact: {
    type: Boolean,
    default: false,
  },
});
</script>

<style scoped>
.jpm-empty-state {
  min-height: 290px;
}
.jpm-empty-compact {
  min-height: 200px;
}
.jpm-empty-art {
  width: 120px;
  height: 96px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.jpm-empty-art.is-compact {
  width: 96px;
  height: 76px;
}
.jpm-empty-art svg {
  width: 100%;
  height: 100%;
}
.jpm-empty-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--jpm-color-navy-dark, #0A1128);
  letter-spacing: -0.01em;
}
.jpm-empty-title.is-compact {
  font-size: 0.96rem;
}
.jpm-empty-desc {
  font-size: 0.86rem;
  color: #64748b;
  max-width: 440px;
  line-height: 1.6;
}
</style>
