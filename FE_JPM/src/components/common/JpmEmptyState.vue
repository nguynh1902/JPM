<template>
  <div
    class="jpm-empty-state text-center d-flex flex-column align-items-center justify-content-center"
    :class="compact ? 'jpm-empty-compact py-4' : 'py-5'"
  >
    <div class="jpm-empty-art mb-3" :class="{ 'is-compact': compact }" aria-hidden="true">
      <!-- GARAGE / ĐỘNG CƠ (Monochrome Slate Editorial Line-Art đồng bộ Giỏ hàng) -->
      <svg v-if="variant === 'garage'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Nét chấm trang trí nhẹ kiểu giỏ hàng -->
        <path d="M52 20C54 13 64 13 66 19C68 24 78 24 81 17" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="24" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="30" cy="65" r="1.5" fill="#CBD5E1" />
        <path d="M27 33L23 29M33 28L31 23" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Thân khối động cơ tối giản -->
        <rect x="33" y="34" width="60" height="44" rx="7" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M45 34V28C45 26.3 46.3 25 48 25H66C67.7 25 69 26.3 69 28V34" fill="#F8FAFC" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <!-- 3 rãnh tản nhiệt giống 3 vạch bên giỏ hàng -->
        <path d="M45 47V65" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M57 47V65" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M69 47V65" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <!-- Thanh gắn bên trái & chân đế -->
        <path d="M26 48H33M26 62H33" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <!-- Huy hiệu nhỏ góc phải (1 điểm nhấn màu duy nhất) -->
        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- GIỎ HÀNG TRỐNG -->
      <svg v-else-if="variant === 'cart'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M52 24C56 17 65 17 68 23C71 28 80 27 84 20" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="24" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="30" cy="65" r="1.5" fill="#CBD5E1" />
        <path d="M35 28L31 24M41 24L39 19" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Tay đẩy & khung xe đẩy giỏ hàng tối giản -->
        <path d="M23 30H35L42 74H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
        <rect x="21" y="27.5" width="14" height="4.5" rx="2.25" fill="#5B6476" />
        <path d="M37 39H92L86 67H41" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <!-- 3 vạch bên trong giỏ -->
        <path d="M52 46V60" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M64 46V60" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M76 46V60" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <!-- Bánh xe & đường nền -->
        <circle cx="46" cy="80.5" r="4" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <circle cx="46" cy="80.5" r="1.4" fill="#5B6476" />
        <circle cx="77" cy="80.5" r="4" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <circle cx="77" cy="80.5" r="1.4" fill="#5B6476" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <!-- Huy hiệu nhỏ góc phải (1 điểm nhấn màu duy nhất) -->
        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- VẬT TƯ / PHỤ TÙNG TRỐNG -->
      <svg v-else-if="variant === 'parts'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M54 20C57 12 69 12 72 19C75 25 84 24 87 18" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="25" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="31" cy="64" r="1.5" fill="#CBD5E1" />
        <path d="M29 36L24 32M35 30L33 25" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Hộp phụ tùng mở tối giản -->
        <path d="M36 42H90V78C90 81.3 87.3 84 84 84H42C38.7 84 36 81.3 36 78V42Z" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <path d="M36 42L44 30H82L90 42" fill="#F8FAFC" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <path d="M63 30V42" stroke="#CBD5E1" stroke-width="1.8" stroke-linecap="round" />
        <path d="M48 54V72" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M60 54V72" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M72 54V72" stroke="#CBD5E1" stroke-width="3.4" stroke-linecap="round" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- ĐƠN HÀNG & BÁO GIÁ TRỐNG -->
      <svg v-else-if="variant === 'orders'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M56 17C59 11 71 11 74 18C76 23 85 22 88 16" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="28" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="33" cy="64" r="1.5" fill="#CBD5E1" />
        <path d="M33 32L28 28M39 27L37 22" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Phiếu chứng từ tối giản -->
        <path d="M40 26C40 23.2 42.2 21 45 21H81C83.8 21 86 23.2 86 26V84L79 79.5L72 84L65 79.5L58 84L51 79.5L44 84L40 81.5V26Z" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <path d="M51 36H75" stroke="#94A3B8" stroke-width="2.4" stroke-linecap="round" />
        <path d="M51 47H75" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M51 57H69" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M51 67H63" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M28 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <circle cx="92" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M87.5 67.5L96.5 76.5M96.5 67.5L87.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- TÌM KIẾM / TRA CỨU KHÔNG CÓ KẾT QUẢ -->
      <svg v-else-if="variant === 'search'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M52 17C55 11 66 11 69 17C72 22 81 21 84 15" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="25" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="94" cy="36" r="1.7" fill="#CBD5E1" />
        <path d="M31 28L26 24M37 23L35 18" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Tay cầm kính lúp -->
        <path d="M47 58L36 69" stroke="#5B6476" stroke-width="4.4" stroke-linecap="round" />
        <!-- Mặt kính lúp tối giản -->
        <circle cx="62" cy="44" r="20" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <circle cx="62" cy="44" r="14" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.5" stroke-dasharray="3 3" />
        <path d="M55 39V49" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M62 36V52" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M69 39V49" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <!-- Huy hiệu nhỏ góc phải (1 điểm nhấn màu duy nhất) -->
        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- SƠ ĐỒ PHÂN RÃ TRỐNG -->
      <svg v-else-if="variant === 'diagram'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M54 17C57 11 69 11 72 18C74 23 83 22 86 16" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="25" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="31" cy="64" r="1.5" fill="#CBD5E1" />
        <path d="M31 32L26 28M37 27L35 22" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Bản vẽ kỹ thuật phân rã tối giản -->
        <rect x="37" y="24" width="52" height="58" rx="6" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <circle cx="63" cy="39" r="6" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1.8" />
        <path d="M63 45V53M63 53H49V59M63 53H77V59" stroke="#CBD5E1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        <rect x="44" y="60" width="10" height="10" rx="2.5" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.8" />
        <rect x="72" y="60" width="10" height="10" rx="2.5" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.8" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- TIN TỨC / CẨM NANG TRỐNG -->
      <svg v-else-if="variant === 'news'" viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M54 17C57 11 69 11 72 18C74 23 83 22 86 16" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="25" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="31" cy="64" r="1.5" fill="#CBD5E1" />
        <path d="M31 32L26 28M37 27L35 22" stroke="#5B6476" stroke-width="1.6" stroke-linecap="round" />

        <!-- Trang báo / cẩm nang tối giản -->
        <rect x="37" y="24" width="52" height="58" rx="6" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <rect x="46" y="34" width="34" height="14" rx="3" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.6" />
        <path d="M46 57H80" stroke="#94A3B8" stroke-width="2.4" stroke-linecap="round" />
        <path d="M46 65H74" stroke="#CBD5E1" stroke-width="2.6" stroke-linecap="round" />
        <path d="M46 73H66" stroke="#CBD5E1" stroke-width="2.6" stroke-linecap="round" />
        <path d="M26 85H86" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />

        <circle cx="94" cy="72" r="13.5" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <path d="M89.5 67.5L98.5 76.5M98.5 67.5L89.5 76.5" stroke="#E58E26" stroke-width="2.6" stroke-linecap="round" />
      </svg>

      <!-- SỔ ĐỊA CHỈ TRỐNG -->
      <svg v-else viewBox="0 0 132 106" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M54 18C57 12 69 12 72 18" stroke="#CBD5E1" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="2 4" />
        <circle cx="28" cy="76" r="2.2" stroke="#94A3B8" stroke-width="1.5" />
        <circle cx="33" cy="65" r="1.5" fill="#CBD5E1" />

        <!-- Bản đồ gập & ghim đơn sắc thanh lịch -->
        <path d="M36 44L53 38L73 44L90 38V77L73 83L53 77L36 83V44Z" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" stroke-linejoin="round" />
        <path d="M53 38V77M73 44V83" stroke="#CBD5E1" stroke-width="1.8" />
        <path d="M63 23C56.4 23 51 28.2 51 34.7C51 42.6 60.6 50 62.4 51.3C62.8 51.6 63.2 51.6 63.6 51.3C65.4 50 75 42.6 75 34.7C75 28.2 69.6 23 63 23Z" fill="#FFFFFF" stroke="#5B6476" stroke-width="1.9" />
        <circle cx="63" cy="34.5" r="4" fill="#E58E26" />
        <path d="M28 85H94" stroke="#5B6476" stroke-width="1.9" stroke-linecap="round" />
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
    default: 'parts', // 'garage' | 'parts' | 'orders' | 'address' | 'search' | 'diagram' | 'news' | 'cart'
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
  min-height: 260px;
}
.jpm-empty-compact {
  min-height: 190px;
}
.jpm-empty-art {
  width: 108px;
  height: 88px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.jpm-empty-art.is-compact {
  width: 86px;
  height: 70px;
}
.jpm-empty-art svg {
  width: 100%;
  height: 100%;
}
.jpm-empty-title {
  font-family: var(--heading-font, var(--jpm-font-family));
  font-size: 1.18rem;
  font-weight: 700;
  color: var(--jpm-color-navy-dark, #0A1128);
  letter-spacing: -0.015em;
}
.jpm-empty-title.is-compact {
  font-size: 1.05rem;
}
.jpm-empty-desc {
  font-size: 0.96rem;
  color: #64748b;
  max-width: 460px;
  line-height: 1.6;
}
</style>
