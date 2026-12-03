<template>
  <div class="index-page auth-page">
    <main class="main">
      <router-view />
    </main>
  </div>
</template>

<script>
import AOS from 'aos'
import 'aos/dist/aos.css'

import GLightbox from 'glightbox'
window.GLightbox = GLightbox

import Swiper from 'swiper/bundle'
import 'swiper/css/bundle'
window.Swiper = Swiper

// Singleton Dynamic CSS Loader
import { loadClientCSS, unloadClientCSS } from '../utils/clientCssLoader';

import * as bootstrapModule from '../assets/client/vendor/bootstrap/js/bootstrap.bundle.min.js'
const authBootstrap = bootstrapModule?.Modal ? bootstrapModule : (bootstrapModule?.default || window.bootstrap)
if (authBootstrap && !window.bootstrap) {
  window.bootstrap = authBootstrap
}

export default {
  name: 'LayoutAuth',
  beforeCreate() {
    loadClientCSS();
  },
  mounted() {
    AOS.init({
      duration: 600,
      easing: 'ease-in-out',
      once: true,
      mirror: false
    });

    loadClientCSS().finally(() => {
      import('../assets/client/js/main.js')
        .catch(err => console.warn('Client auth script warning:', err));
    });
  },
  unmounted() {
    if (this.$route.meta?.layout === 'admin') {
      unloadClientCSS();
    }
  }
}
</script>

<style>
/* Font chuẩn hóa duy nhất toàn diện cho Client Auth: Inter */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
</style>