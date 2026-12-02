<template>
  <div class="h-100 d-flex flex-column flex-grow-1">
    <div class="card border-0 jpm-card h-100 d-flex flex-column flex-grow-1">
      <div class="card-header jpm-card-header">
        <h5 class="jpm-card-title">Danh sách động cơ</h5>
      </div>
      <div class="card-body px-4 py-3 d-flex flex-column flex-grow-1">

        <!-- Loading Skeleton -->
        <div v-if="isLoadingGarage">
          <div v-for="i in 2" :key="i" class="p-3 border rounded-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-2 bg-white">
            <div class="d-flex align-items-center gap-3">
              <div class="placeholder-glow rounded-3" style="width: 48px; height: 48px;">
                <div class="placeholder w-100 h-100 rounded-3"></div>
              </div>
              <div class="placeholder-glow w-100">
                <div class="placeholder col-4 mb-2" style="height: 14px;"></div>
                <br>
                <div class="placeholder col-8" style="height: 18px;"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <JpmEmptyState
          v-else-if="garage.length === 0"
          variant="garage"
          title="Garage của bạn đang trống"
          class="flex-grow-1 my-auto"
        >
          <template #description>
            Hãy tra cứu động cơ và sơ đồ phụ tùng trên trang Tra Cứu, sau đó bấm <strong>"Lưu vào Garage"</strong>. Hệ thống sẽ tự động khởi tạo hồ sơ máy tương ứng cho garage của bạn.
          </template>
          <template #action>
            <button class="btn btn-danger px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2" @click="router.push('/tra-cuu')">
              <i class="bi bi-search"></i>
              <span>Đến trang Tra cứu sơ đồ</span>
            </button>
          </template>
        </JpmEmptyState>

        <!-- Garage List: Nhóm theo Thương hiệu (Mercury, Yamaha, v.v. - Tương tự như Danh mục của Vật tư thường mua) -->
        <div class="d-flex flex-column" v-else>
          <div v-for="brand in groupedBrands" :key="brand.id" class="mb-4">
            <!-- Brand Group Header: Thanh tiêu đề thương hiệu bên ngoài -->
            <div class="d-flex align-items-center gap-2 mb-3">
              <div style="width: 4px; height: 18px; background: var(--jpm-color-red-marine, #F82249); border-radius: var(--jpm-radius-badge, 6px);"></div>
              <h6 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--jpm-color-navy-dark, #0A1128);">
                {{ brand.name }}
              </h6>
            </div>

            <!-- Danh sách các card động cơ tiêu chuẩn -->
            <div class="d-flex flex-column gap-3">
              <div
                v-for="may in brand.items"
                :key="may.id"
                class="border jpm-account-item-card garage-item-card d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3"
                @click="router.push(`/garage/${may.id}`)"
              >
                <!-- Bên trái: Thông tin chi tiết động cơ -->
                <div class="flex-grow-1 min-w-0">
                  <!-- Dòng trên: Tên Model máy -->
                  <h6 class="fw-bold mb-1 text-truncate garage-model-title" :title="may.dong_co_model?.ten_model">
                    {{ may.dong_co_model?.ten_model || 'Chưa rõ Model' }}
                  </h6>

                  <!-- Dòng dưới: Thông số tối giản, phân cách thanh lịch bằng vách ngăn | -->
                  <div class="garage-specs-row d-flex align-items-center flex-wrap">
                    <!-- HP -->
                    <span v-if="may.dong_co_model?.ma_luc" class="spec-item">
                      {{ may.dong_co_model.ma_luc }} HP
                    </span>

                    <!-- Năm sản xuất -->
                    <template v-if="may.dong_co_model?.nam_bat_dau || may.dong_co_model?.nam_san_xuat">
                      <span v-if="may.dong_co_model?.ma_luc" class="spec-divider">|</span>
                      <span class="spec-item">
                        Năm {{
                          (may.dong_co_model?.nam_bat_dau || may.dong_co_model?.nam_san_xuat)
                          + (may.dong_co_model?.nam_ket_thuc && Number(may.dong_co_model.nam_ket_thuc) > Number(may.dong_co_model?.nam_bat_dau || may.dong_co_model?.nam_san_xuat)
                              ? ` - ${may.dong_co_model.nam_ket_thuc}`
                              : '')
                        }}
                      </span>
                    </template>

                    <!-- Loại máy -->
                    <template v-if="may.dong_co_model?.loai_dong_co?.name">
                      <span v-if="may.dong_co_model?.ma_luc || may.dong_co_model?.nam_san_xuat || may.dong_co_model?.nam_bat_dau" class="spec-divider">|</span>
                      <span class="spec-item">
                        {{ may.dong_co_model.loai_dong_co.name }}
                      </span>
                    </template>

                    <!-- Serial -->
                    <template v-if="may.so_serial">
                      <span v-if="may.dong_co_model?.ma_luc || may.dong_co_model?.nam_san_xuat || may.dong_co_model?.nam_bat_dau || may.dong_co_model?.loai_dong_co?.name" class="spec-divider">|</span>
                      <span class="spec-item text-truncate" style="max-width: 220px;" :title="'Số serial: ' + may.so_serial">
                        Số máy: {{ may.so_serial }}
                      </span>
                    </template>

                    <!-- Ghi chú nếu có -->
                    <template v-if="may.ghi_chu">
                      <span class="spec-divider">|</span>
                      <span class="spec-item text-truncate text-muted fst-italic" style="max-width: 240px;" :title="may.ghi_chu">
                        {{ may.ghi_chu }}
                      </span>
                    </template>
                  </div>
                </div>

                <!-- Bên phải: Các nút thao tác dạng chữ gọn nhẹ đồng bộ với Địa chỉ giao hàng -->
                <div class="d-flex align-items-center gap-2 pe-1 flex-shrink-0 align-self-end align-self-md-center">
                  <!-- Tra sơ đồ: Bình thường xám, hover sáng màu Primary -->
                  <button
                    type="button"
                    class="btn btn-card-action btn-card-action-primary"
                    title="Tra cứu sơ đồ phụ tùng cho động cơ này"
                    @click.stop="goToDiagramLookup(may)"
                  >
                    Tra sơ đồ
                  </button>

                  <!-- Xóa: Bình thường xám, hover sáng Đỏ Marine -->
                  <button
                    type="button"
                    class="btn btn-card-action btn-card-action-danger"
                    title="Xóa máy khỏi Garage"
                    @click.stop="deleteMay(may.id)"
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
import { useRouter } from "vue-router";
import axiosClient from "../../../api/axiosClient";
import Swal from "sweetalert2";
import { createToaster } from '../../../utils/notify';
import { useQuery, useMutation, useQueryClient } from "@tanstack/vue-query";

const toaster = createToaster({ position: "top-right" });
const queryClient = useQueryClient();
const router = useRouter();

const goToDiagramLookup = (may) => {
  const query = {};
  if (may?.dong_co_model?.thuong_hieu_id) query.brand = may.dong_co_model.thuong_hieu_id;
  if (may?.dong_co_model?.loai_dong_co_id) query.engineType = may.dong_co_model.loai_dong_co_id;
  if (may?.dong_co_model_id) query.model = may.dong_co_model_id;
  if (may?.dong_co_model?.nam_bat_dau || may?.dong_co_model?.nam_san_xuat) {
    query.year = may.dong_co_model.nam_bat_dau || may.dong_co_model.nam_san_xuat;
  }
  router.push({ path: "/tra-cuu", query });
};

// ===================== GARAGE DATA =====================
const { data: garageData, isLoading: isLoadingGarage } = useQuery({
  queryKey: ["clientGarage"],
  queryFn: async () => await axiosClient.get("/client/garage"),
  staleTime: 5 * 60 * 1000,
});
const garage = computed(() => garageData.value || []);

// Nhóm động cơ theo Thương hiệu (Mercury, Yamaha, Suzuki...) tương tự như Danh mục của Vật tư thường mua
const groupedBrands = computed(() => {
  if (!garage.value || garage.value.length === 0) return [];

  const map = new Map();
  garage.value.forEach((may) => {
    const brandId = may.dong_co_model?.thuong_hieu?.id || "other";
    const brandName = may.dong_co_model?.thuong_hieu?.name || "Động cơ khác";

    if (!map.has(brandId)) {
      map.set(brandId, {
        id: brandId,
        name: brandName,
        items: [],
      });
    }
    map.get(brandId).items.push(may);
  });

  return Array.from(map.values());
});

// ===================== DELETE MUTATION =====================
const deleteMutation = useMutation({
  mutationFn: (id) => axiosClient.delete("/client/garage/" + id),
  onMutate: async (id) => {
    await queryClient.cancelQueries({ queryKey: ["clientGarage"] });
    const previousGarage = queryClient.getQueryData(["clientGarage"]);
    
    queryClient.setQueryData(["clientGarage"], (old) => {
      const list = Array.isArray(old) ? old : [];
      return list.filter(item => item.id !== id);
    });
    
    return { previousGarage };
  },
  onError: (err, id, context) => {
    queryClient.setQueryData(["clientGarage"], context.previousGarage);
    toaster.error("Không thể xóa máy lúc này!");
  },
  onSettled: () => {
    queryClient.invalidateQueries({ queryKey: ["clientGarage"] });
  },
  onSuccess: () => {
    toaster.success("Đã xóa máy khỏi Garage!");
  },
});

const deleteMay = async (id) => {
  const result = await Swal.fire({
    title: "Xóa máy này?",
    text: "Máy sẽ bị xóa vĩnh viễn khỏi Garage của bạn.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#f82249",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Đồng ý, xóa!",
    cancelButtonText: "Hủy",
  });
  if (result.isConfirmed) {
    deleteMutation.mutate(id);
  }
};
</script>

<style scoped>
.garage-main-card {
  box-shadow: 0 1px 3px rgba(10, 17, 40, 0.04) !important;
  border: 1px solid #e2e8f0 !important;
  border-radius: var(--jpm-radius-card, 10px) !important;
  background-color: #ffffff;
}
.garage-heading {
  font-family: var(--heading-font, var(--jpm-font-family));
  color: var(--jpm-color-navy-dark, #0A1128);
  font-weight: 700;
  letter-spacing: -0.01em;
}

/* Card động cơ: kế thừa kích thước chuẩn từ .jpm-account-item-card */
.garage-item-card {
  cursor: pointer;
}

.garage-model-title {
  color: var(--jpm-color-navy-dark, #0A1128);
  font-size: 0.95rem;
  line-height: 1.35;
}

/* Dòng thông số kỹ thuật tối giản thanh lịch */
.garage-specs-row {
  font-size: 0.85rem;
  color: #64748b;
  line-height: 1.4;
}

.spec-item {
  color: #475569;
  font-weight: 500;
}

.spec-divider {
  color: #cbd5e1;
  font-size: 0.75rem;
  margin: 0 8px;
  user-select: none;
}
</style>


















