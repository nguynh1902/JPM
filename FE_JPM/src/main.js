import { createApp } from 'vue'
import App from './App.vue'
import 'vue-sonner/style.css'
import './style.css'
import router from './router'
import Admin from './layout/LayoutAdmin.vue'
import Client from './layout/LayoutClient.vue'
import Auth from './layout/LayoutAuth.vue'
import Blank from './layout/LayoutBlank.vue'
import notify from './utils/notify'

import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(VueQueryPlugin, {
  queryClientConfig: {
    defaultOptions: {
      queries: {
        refetchOnWindowFocus: true,    // Tự kiểm tra lại khi chuyển từ tab Admin sang Client
        refetchOnReconnect: true,      // Refetch khi có mạng trở lại
        retry: 1,                      // Thử lại 1 lần nếu lỗi
        staleTime: 60 * 1000,         // 1 phút — giữ phản hồi nhanh mà vẫn đồng bộ kịp thời
        gcTime: 60 * 60 * 1000,       // 60 phút — giữ cache trong RAM
      },
    },
  },
})
app.use(router)
app.config.globalProperties.$toast = notify;

import Multiselect from '@vueform/multiselect'
import '@vueform/multiselect/themes/default.css'
app.component('v-select', Multiselect)

import VueApexCharts from "vue3-apexcharts";
app.use(VueApexCharts);

app.component("admin-layout", Admin);
app.component("client-layout", Client);
app.component("auth-layout", Auth);
app.component("blank-layout", Blank);

import { getImageUrl } from './utils/imageUrl'

app.mixin({
  methods: {
    getImageUrl(path, fallback = "") {
      return getImageUrl(path, fallback);
    },
    getBlobUrl(file) {
      if (!file) return "";
      return URL.createObjectURL(file);
    }
  }
});

app.mount("#app")
