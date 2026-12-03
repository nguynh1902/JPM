<template>
  <div class="h-100 d-flex flex-column flex-grow-1">
    <div class="card border-0 jpm-card h-100 d-flex flex-column flex-grow-1">
      <!-- Card Header: Đồng bộ chuẩn 100% với các trang tài khoản khác -->
      <div class="card-header jpm-card-header">
        <h5 class="jpm-card-title mb-0">Vật tư thường mua</h5>
      </div>
      
      <div class="card-body px-4 py-3 d-flex flex-column flex-grow-1">
        <!-- Loading Skeleton (đồng bộ Garage & Đơn hàng, không dùng spinner tròn) -->
        <div v-if="isLoading">
          <div v-for="i in 2" :key="i" class="p-3 border rounded-3 d-flex align-items-center gap-3 mb-2 bg-white">
            <div class="placeholder-glow rounded-2 flex-shrink-0" style="width: 72px; height: 72px;">
              <div class="placeholder w-100 h-100 rounded-2"></div>
            </div>
            <div class="placeholder-glow flex-grow-1">
              <div class="placeholder col-4 mb-2" style="height: 14px;"></div>
              <br>
              <div class="placeholder col-6" style="height: 16px;"></div>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <JpmEmptyState
          v-else-if="items.length === 0"
          variant="parts"
          title="Danh sách vật tư trống"
          description="Bạn chưa lưu sản phẩm nào. Hãy bấm biểu tượng lưu trên trang sản phẩm để theo dõi phụ tùng thường mua."
          class="flex-grow-1 my-auto"
        >
          <template #action>
            <router-link to="/san-pham" class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2">
              <i class="bi bi-grid"></i>
              <span>Khám phá sản phẩm</span>
            </router-link>
          </template>
        </JpmEmptyState>

        <!-- Grouped by Category: Mỗi danh mục là 1 nhóm, bên trong là các card sản phẩm tiêu chuẩn -->
        <div class="d-flex flex-column" v-else>
          <div v-for="cat in groupedCategories" :key="cat.id" class="mb-4">
            <!-- Category Group Header: Thanh tiêu đề danh mục (Bỏ số lượng sản phẩm) -->
            <div class="d-flex align-items-center gap-2 mb-3">
              <div style="width: 4px; height: 18px; background: var(--jpm-color-red-marine, #F82249); border-radius: var(--jpm-radius-badge, 6px);"></div>
              <h6 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--jpm-color-navy-dark, #0A1128);">
                {{ cat.name }}
              </h6>
            </div>

            <!-- Danh sách các card sản phẩm tiêu chuẩn -->
            <div class="d-flex flex-column gap-3">
              <div
                v-for="item in cat.items"
                :key="item.id"
                class="border jpm-account-item-card vt-product-card d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3"
                @click="router.push(`/chi-tiet-san-pham/${item.san_pham?.slug}`)"
              >
                <!-- Bên trái: Hình ảnh + Thông tin sản phẩm -->
                <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                  <!-- Hình ảnh sản phẩm (72x72px rõ ràng, sắc nét) -->
                  <div class="vt-img-wrap rounded-2 border flex-shrink-0 d-flex align-items-center justify-content-center bg-white">
                    <img
                      v-if="item.san_pham?.hinh_anh_chinh"
                      :src="getImageUrl(item.san_pham.hinh_anh_chinh)"
                      :alt="item.san_pham.ten_san_pham"
                      class="vt-product-img"
                    />
                    <i v-else class="bi bi-image text-muted fs-2 opacity-50"></i>
                  </div>

                  <!-- Thông tin chi tiết: Mã lên trên cùng Tên, Tiền ở dưới qua trái -->
                  <div class="flex-grow-1 min-w-0">
                    <!-- Dòng trên: Mã xong đến Tên sản phẩm (kế thừa màu Primary từ main.css) -->
                    <div class="d-flex align-items-center mb-1 min-w-0 flex-wrap" style="column-gap: 8px;">
                      <span class="vt-sku-code">{{ item.san_pham?.ma_san_pham }}</span>
                      <h6 class="fw-bold mb-0 text-truncate vt-product-title" :title="item.san_pham?.ten_san_pham">
                        {{ item.san_pham?.ten_san_pham }}
                      </h6>
                    </div>

                    <!-- Dòng dưới: Tiền căn sang trái & Ghi chú nếu có -->
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                      <!-- Giá sản phẩm: Căn thẳng bên trái -->
                      <div class="vt-price-box">
                        <span v-if="item.san_pham?.is_gia_lien_he" class="fw-bold text-danger fs-6">Liên hệ</span>
                        <span v-else-if="item.san_pham?.gia_ban > 0" class="fw-bold text-danger fs-6">
                          {{ formatCurrency(item.san_pham?.gia_ban) }}
                        </span>
                        <span v-else class="text-muted small">Đang cập nhật giá</span>
                      </div>

                      <!-- Ghi chú nếu có -->
                      <div v-if="item.ghi_chu" class="text-muted small text-truncate" style="max-width: 250px;">
                        <span style="color: #cbd5e1;" class="me-2">•</span>
                        <i class="bi bi-stickies me-1"></i>{{ item.ghi_chu }}
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Bên phải: Các nút thao tác dạng chữ gọn nhẹ đồng bộ với Địa chỉ giao hàng -->
                <div class="d-flex align-items-center gap-2 flex-shrink-0 pe-1 align-self-end align-self-md-center">
                  <!-- Nút Thêm giỏ: Bình thường xám, hover sáng màu Primary -->
                  <button
                    type="button"
                    class="btn btn-card-action btn-card-action-primary"
                    title="Thêm vào giỏ hàng"
                    @click.stop="addToQuote(item.san_pham)"
                  >
                    Thêm giỏ
                  </button>

                  <!-- Nút Xóa: Bình thường xám, hover sáng Đỏ Marine -->
                  <button
                    type="button"
                    class="btn btn-card-action btn-card-action-danger"
                    title="Bỏ lưu vật tư này"
                    @click.stop="removeItem(item.san_pham_id)"
                  >
                    Xóa
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";
import JpmEmptyState from "../../../components/common/JpmEmptyState.vue";
import { useQuery, useMutation, useQueryClient } from "@tanstack/vue-query";
import axiosClient from "../../../api/axiosClient";
import Swal from "sweetalert2";
import { createToaster } from '../../../utils/notify';
import { useRouter } from "vue-router";
import { useCartStore } from "../../../stores/cartStore";
import { getImageUrl } from "../../../utils/imageUrl";

const queryClient = useQueryClient();
const toaster = createToaster({ position: "top-right" });
const router = useRouter();
const cartStore = useCartStore();

const formatCurrency = (val) => {
  if (!val || isNaN(val)) return 'Liên hệ';
  return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(val);
};

// 1. Fetch data
const { data, isLoading } = useQuery({
  queryKey: ["vatTuLuuTru"],
  queryFn: async () => await axiosClient.get("/client/vat-tu-luu-tru"),
  staleTime: 5 * 60 * 1000,
});

const items = computed(() => data.value || []);

// 2. Nhóm vật tư theo danh mục (Category)
const groupedCategories = computed(() => {
  if (!items.value || items.value.length === 0) return [];

  const map = new Map();
  items.value.forEach((item) => {
    const catId = item.san_pham?.danh_muc?.id || "other";
    const catName = item.san_pham?.danh_muc?.ten_danh_muc || "Vật tư khác";

    if (!map.has(catId)) {
      map.set(catId, {
        id: catId,
        name: catName,
        items: [],
      });
    }
    map.get(catId).items.push(item);
  });

  return Array.from(map.values());
});

// 3. Remove Item Mutation (Optimistic UI 0ms)
const deleteMutation = useMutation({
  mutationFn: (sanPhamId) => axiosClient.delete(`/client/vat-tu-luu-tru/${sanPhamId}`),
  onMutate: async (sanPhamId) => {
    await queryClient.cancelQueries({ queryKey: ["vatTuLuuTru"] });
    const previousItems = queryClient.getQueryData(["vatTuLuuTru"]);
    
    queryClient.setQueryData(["vatTuLuuTru"], (old) => {
      const list = Array.isArray(old) ? old : [];
      return list.filter(item => item.san_pham_id !== sanPhamId);
    });
    
    return { previousItems };
  },
  onError: (err, sanPhamId, context) => {
    queryClient.setQueryData(["vatTuLuuTru"], context.previousItems);
    toaster.error("Có lỗi xảy ra, không thể xóa!");
  },
  onSettled: () => {
    queryClient.invalidateQueries({ queryKey: ["vatTuLuuTru"] });
  },
  onSuccess: () => {
    toaster.success("Đã xóa khỏi danh sách lưu trữ!");
  }
});

const removeItem = async (sanPhamId) => {
  const result = await Swal.fire({
    title: "Xóa khỏi danh sách?",
    text: "Bạn có muốn bỏ lưu vật tư này không?",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#f82249",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Bỏ lưu",
    cancelButtonText: "Đóng",
  });
  if (result.isConfirmed) {
    deleteMutation.mutate(sanPhamId);
  }
};

// 4. Add to Quote / Cart helper
const addToQuote = (sanPham) => {
  cartStore.addItem(sanPham, 1);
  toaster.success(`Đã thêm ${sanPham.ma_san_pham} vào giỏ hàng!`);
};
</script>

<style scoped>
.vt-heading {
  font-family: var(--heading-font, var(--jpm-font-family));
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 700;
  letter-spacing: -0.01em;
}

/* Card sản phẩm: kế thừa kích thước chuẩn từ .jpm-account-item-card */
.vt-product-card {
  overflow: hidden;
  cursor: pointer;
}

.vt-img-wrap {
  width: 58px;
  height: 58px;
  min-width: 58px;
  min-height: 58px;
  padding: 4px;
  border-color: var(--jpm-neutral-200, #E2E8F0) !important;
  overflow: hidden;
}

.vt-product-img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.vt-product-title {
  color: var(--jpm-color-navy-dark, #0A1128);
  font-size: 0.95rem;
  line-height: 1.35;
}

/* Mã sản phẩm: kế thừa font & màu Primary từ main.css */
.vt-sku-code {
  font-family: var(--default-font, 'Inter', sans-serif);
  font-variant-numeric: tabular-nums;
  color: var(--jpm-color-blue-electric) !important;
  font-size: 0.92rem;
  font-weight: 700;
  letter-spacing: 0.1px;
  flex-shrink: 0;
}

.vt-price-box {
  /* Giá tiền nằm ngay bên trái dưới dòng mã + tên */
}

@media (max-width: 575.98px) {
  .vt-img-wrap {
    width: 46px;
    height: 46px;
    min-width: 46px;
    min-height: 46px;
  }
}
</style>
