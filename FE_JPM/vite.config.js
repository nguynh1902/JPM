import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  build: {
    chunkSizeWarningLimit: 600,
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (!id.includes('node_modules')) return;

          if (id.includes('apexcharts') || id.includes('vue3-apexcharts')) {
            return 'vendor-charts';
          }
          if (id.includes('mammoth')) {
            return 'vendor-docx';
          }
          if (id.includes('@vueform/multiselect')) {
            return 'vendor-multiselect';
          }
          if (
            id.includes('node_modules/vue/') ||
            id.includes('node_modules/@vue/') ||
            id.includes('vue-router') ||
            id.includes('pinia')
          ) {
            return 'vendor-vue';
          }
          if (id.includes('@tanstack/vue-query') || id.includes('axios') || id.includes('idb')) {
            return 'vendor-data';
          }
          if (
            id.includes('sweetalert2') ||
            id.includes('vue-sonner') ||
            id.includes('swiper') ||
            id.includes('glightbox') ||
            id.includes('aos') ||
            id.includes('qrcode')
          ) {
            return 'vendor-ui';
          }
        },
      },
    },
  },
  server: {
    proxy: {
      '/uploads': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
      '/storage': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      }
    }
  }
})
