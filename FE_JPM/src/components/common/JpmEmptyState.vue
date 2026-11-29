<template>
  <div
    class="jpm-empty-state text-center d-flex flex-column align-items-center justify-content-center"
    :class="compact ? 'jpm-empty-compact py-4' : 'py-5'"
  >
    <div class="jpm-empty-art mb-3" :class="{ 'is-compact': compact }" aria-hidden="true">
      <img
        v-if="!imgFailed"
        :src="illustrationSrc"
        :alt="title"
        class="jpm-empty-img"
        loading="lazy"
        @error="imgFailed = true"
      />
      <i v-else class="bi jpm-empty-fallback-icon" :class="fallbackIconClass"></i>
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
import { ref, computed } from 'vue';

const props = defineProps({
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

const imgFailed = ref(false);

const IMAGE_MAP = {
  garage: '/client/image/empty/garage.jpg',
  parts: '/client/image/empty/parts.jpg',
  orders: '/client/image/empty/orders.jpg',
  address: '/client/image/empty/address.jpg',
  cart: 'https://cdn-icons-png.flaticon.com/512/11329/11329060.png',
};

const ICON_MAP = {
  garage: 'bi-tools',
  parts: 'bi-box-seam',
  orders: 'bi-receipt',
  address: 'bi-geo-alt',
  cart: 'bi-cart-x',
};

const illustrationSrc = computed(() => IMAGE_MAP[props.variant] || IMAGE_MAP.parts);
const fallbackIconClass = computed(() => ICON_MAP[props.variant] || 'bi-inbox');
</script>

<style scoped>
.jpm-empty-state {
  min-height: 290px;
}
.jpm-empty-compact {
  min-height: 200px;
}
.jpm-empty-art {
  width: 126px;
  height: 126px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.jpm-empty-art.is-compact {
  width: 96px;
  height: 96px;
}
.jpm-empty-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  mix-blend-mode: multiply;
  user-select: none;
}
.jpm-empty-fallback-icon {
  font-size: 3.5rem;
  color: #94a3b8;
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
