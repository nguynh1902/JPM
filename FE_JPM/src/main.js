import { createApp, defineAsyncComponent } from 'vue'
import App from './App.vue'
import 'vue-sonner/style.css'
import './style.css'
import router from './router'
import Client from './layout/LayoutClient.vue'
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

// Lazy-load các thư viện & layout chỉ dùng ở Admin / Auth để giảm mạnh dung lượng tải lần đầu cho khách hàng
app.component('v-select', defineAsyncComponent(() => import('./components/common/VSelectVi.vue')))
app.component('apexchart', defineAsyncComponent(() => import('vue3-apexcharts')))

app.component("admin-layout", defineAsyncComponent(() => import('./layout/LayoutAdmin.vue')));
app.component("client-layout", Client);
app.component("auth-layout", defineAsyncComponent(() => import('./layout/LayoutAuth.vue')));
app.component("blank-layout", defineAsyncComponent(() => import('./layout/LayoutBlank.vue')));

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
