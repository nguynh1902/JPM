<template>
  <div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header gọn gàng: Tiêu đề + Menu list chọn kỳ thống kê -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h4 class="fw-bold mb-1 text-dark">
          Tổng Quan Vận Hành
        </h4>
        <p class="text-muted small mb-0">
          Theo dõi doanh thu, dòng tiền cọc, phễu báo giá và đơn hàng phụ tùng thủy
        </p>
      </div>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div style="width: 185px;" class="flex-shrink-0">
          <v-select
            v-model="selectedPeriod"
            :options="periodOptions"
            placeholder="Chọn thời gian..."
            :searchable="false"
            :can-clear="false"
          />
        </div>

        <!-- Hai ô chọn ngày chuẩn form-control đồng bộ chiều cao với v-select và button -->
        <div v-if="selectedPeriod === 'custom'" class="d-flex align-items-center gap-2 flex-shrink-0">
          <input
            type="date"
            v-model="customStartDate"
            :max="customEndDate || undefined"
            class="form-control text-muted px-2"
            style="width: 140px;"
            title="Từ ngày"
          />
          <span class="text-muted fw-medium text-nowrap">-</span>
          <input
            type="date"
            v-model="customEndDate"
            :min="customStartDate || undefined"
            class="form-control text-muted px-2"
            style="width: 140px;"
            title="Đến ngày"
          />
        </div>

        <button
          type="button"
          class="btn btn-secondary px-3 text-nowrap flex-shrink-0 d-inline-flex align-items-center gap-1"
          :disabled="isFetching"
          @click="handleRefresh"
          title="Làm mới số liệu"
        >
          <i class="bx bx-refresh" :class="{ 'bx-spin': isFetching }"></i>
          <span class="d-none d-sm-inline">Làm mới</span>
        </button>
      </div>
    </div>

    <!-- Error state nhẹ -->
    <div v-if="isError" class="alert alert-danger d-flex align-items-center justify-content-between mb-4" role="alert">
      <div>
        <i class="bx bx-error-circle me-2"></i>
        {{ errorMessage }}
      </div>
      <button type="button" class="btn btn-sm btn-outline-danger" @click="handleRefresh">Thử lại</button>
    </div>

    <!-- TẦNG 1: 4 CHỈ SỐ CỐT LÕI -->
    <div class="row g-3 mb-4">
      <!-- 1. Doanh thu -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100 dashboard-kpi-card">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-muted small fw-semibold text-uppercase">Doanh thu ({{ activePeriodLabel }})</span>
              <span
                class="small fw-bold"
                :class="kpis.sales_growth >= 0 ? 'text-success' : 'text-danger'"
              >
                {{ kpis.sales_growth >= 0 ? '+' : '' }}{{ kpis.sales_growth ?? 0 }}%
              </span>
            </div>
            <h4 class="fw-bold text-dark mb-2">{{ formatCurrency(kpis.total_sales) }}</h4>
            <div class="small text-muted">
              Hôm nay: <strong class="text-dark">{{ formatCurrency(kpis.sales_today) }}</strong>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Thực thu & Công nợ COD -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div
          class="card h-100 dashboard-kpi-card"
          :class="{ 'is-clickable': canViewOrders }"
          @click="canViewOrders && goToOrders((kpis.deposit_reported_count ?? 0) > 0 ? 'quoted_quotes' : 'all')"
        >
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-muted small fw-semibold text-uppercase">Đã thu / Cọc</span>
              <span class="small fw-bold text-primary">{{ collectionRate }}%</span>
            </div>
            <h4 class="fw-bold text-dark mb-2">{{ formatCurrency(kpis.collected_amount) }}</h4>
            <div class="small text-muted">
              Còn phải thu (COD): <strong class="text-danger">{{ formatCurrency(kpis.receivable_amount) }}</strong>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Đơn hàng -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div
          class="card h-100 dashboard-kpi-card"
          :class="{ 'is-clickable': canViewOrders }"
          @click="canViewOrders && goToOrders('processing')"
        >
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-muted small fw-semibold text-uppercase">Đơn hàng ({{ activePeriodLabel }})</span>
              <span
                class="small fw-bold"
                :class="kpis.orders_growth >= 0 ? 'text-primary' : 'text-muted'"
              >
                {{ kpis.orders_growth >= 0 ? '+' : '' }}{{ kpis.orders_growth ?? 0 }}%
              </span>
            </div>
            <h4 class="fw-bold text-dark mb-2">{{ kpis.total_orders ?? 0 }} đơn</h4>
            <div class="small text-muted d-flex flex-wrap gap-2">
              <span>Đang xử lý: <strong class="text-warning">{{ kpis.processing_orders ?? 0 }}</strong></span>
              <span class="text-secondary">·</span>
              <span>Đang giao: <strong class="text-info">{{ kpis.shipping_orders ?? 0 }}</strong></span>
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Phễu Yêu cầu báo giá -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div
          class="card h-100 dashboard-kpi-card"
          :class="{ 'is-clickable': canViewOrders }"
          @click="canViewOrders && goToOrders('pending_quotes')"
        >
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-muted small fw-semibold text-uppercase">Yêu cầu báo giá</span>
              <span class="small fw-bold text-info">Chốt {{ kpis.quote_conversion_rate ?? 0 }}%</span>
            </div>
            <h4 class="fw-bold text-dark mb-2">{{ kpis.total_quotes ?? 0 }} phiếu</h4>
            <div class="small text-muted d-flex flex-wrap gap-2">
              <span>
                Chờ báo giá:
                <strong :class="(kpis.pending_quotes ?? 0) > 0 ? 'text-danger' : 'text-dark'">
                  {{ kpis.pending_quotes ?? 0 }}
                </strong>
              </span>
              <span class="text-secondary">·</span>
              <span>
                Báo cọc:
                <strong :class="(kpis.deposit_reported_count ?? 0) > 0 ? 'text-primary' : 'text-dark'">
                  {{ kpis.deposit_reported_count ?? 0 }}
                </strong>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TẦNG 2: 2 BIỂU ĐỒ (1 CỘT DOANH THU + 1 TRÒN CƠ CẤU GIAO DỊCH) -->
    <div class="row g-3 mb-4">
      <!-- Biểu đồ Cột: Doanh thu vs Tiền đã thu -->
      <div class="col-12 col-lg-8">
        <div class="card h-100">
          <div class="card-header border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="mb-0 fw-bold text-dark">Doanh Thu &amp; Dòng Tiền Đã Thu</h5>
              <small class="text-muted">Đơn vị tính: Triệu đồng (Tr.đ)</small>
            </div>
            <div class="d-flex align-items-center gap-3 small flex-wrap">
              <span>Bán ra: <strong class="text-primary">{{ formatCurrency(kpis.total_sales) }}</strong></span>
              <span class="text-secondary">·</span>
              <span>Đã thu: <strong class="text-secondary">{{ formatCurrency(kpis.collected_amount) }}</strong></span>
              <span class="text-secondary">·</span>
              <span>Còn phải thu: <strong class="text-danger">{{ formatCurrency(kpis.receivable_amount) }}</strong></span>
            </div>
          </div>
          <div class="card-body pt-3">
            <div v-if="isPending" class="d-flex justify-content-center align-items-center" style="height: 290px;">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Đang tải...</span>
              </div>
            </div>
            <apexchart
              v-else
              type="bar"
              height="290"
              :options="revenueChartOptions"
              :series="revenueSeries"
            />
          </div>
        </div>
      </div>

      <!-- Biểu đồ Tròn (Donut): Cơ cấu giao dịch trong kỳ -->
      <div class="col-12 col-lg-4">
        <div class="card h-100">
          <div class="card-header border-bottom py-3">
            <h5 class="mb-0 fw-bold text-dark">Cơ Cấu Giao Dịch ({{ activePeriodLabel }})</h5>
            <small class="text-muted">Tỷ lệ đơn hoàn tất, đang xử lý &amp; báo giá chờ chốt</small>
          </div>
          <div class="card-body d-flex flex-column justify-content-between pt-3">
            <div v-if="isPending" class="d-flex justify-content-center align-items-center my-auto" style="height: 220px;">
              <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Đang tải...</span>
              </div>
            </div>
            <div v-else-if="hasDonutData" class="my-auto text-center">
              <apexchart
                type="donut"
                height="225"
                :options="donutChartOptions"
                :series="distributionChart.series"
              />
            </div>
            <div v-else class="text-center py-4 my-auto text-muted">
              <i class="bx bx-pie-chart-alt-2 fs-1 text-secondary d-block mb-2"></i>
              <span class="small">Chưa có giao dịch phát sinh trong kỳ này.</span>
            </div>

            <div class="border-top pt-3 mt-2">
              <div class="d-flex justify-content-between align-items-center mb-2 small">
                <div class="d-flex align-items-center gap-2">
                  <span class="donut-legend-dot" style="background-color: #17a2b8;"></span>
                  <span class="text-dark fw-medium">Đơn Hoàn Tất</span>
                </div>
                <div class="fw-bold text-dark">
                  {{ distributionChart.counts?.completed || 0 }} đơn
                  <span class="text-muted fw-normal">({{ distributionChart.percentages?.completed || 0 }}%)</span>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-2 small">
                <div class="d-flex align-items-center gap-2">
                  <span class="donut-legend-dot" style="background-color: #6fd3e4;"></span>
                  <span class="text-dark fw-medium">Đơn Đang Xử Lý</span>
                </div>
                <div class="fw-bold text-dark">
                  {{ distributionChart.counts?.processing || 0 }} đơn
                  <span class="text-muted fw-normal">({{ distributionChart.percentages?.processing || 0 }}%)</span>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center small">
                <div class="d-flex align-items-center gap-2">
                  <span class="donut-legend-dot" style="background-color: #ffbe42;"></span>
                  <span class="text-dark fw-medium">Yêu Cầu Báo Giá</span>
                </div>
                <div class="fw-bold text-dark">
                  {{ distributionChart.counts?.quote || 0 }} phiếu
                  <span class="text-muted fw-normal">({{ distributionChart.percentages?.quote || 0 }}%)</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TẦNG 3: GIAO DỊCH GẦN ĐÂY & CẦN XỬ LÝ NGAY -->
    <div class="row g-3 mb-4">
      <!-- Bảng 1: Báo giá & Đơn hàng gần đây -->
      <div class="col-12 col-lg-8">
        <div class="card h-100">
          <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0 fw-bold text-dark">Báo Giá &amp; Đơn Hàng Gần Đây</h5>
              <small class="text-muted">6 giao dịch mới nhất toàn hệ thống</small>
            </div>
            <router-link v-if="canViewOrders" to="/portal/don-hang" class="small fw-semibold text-primary text-decoration-none">
              Xem tất cả <i class="bx bx-right-arrow-alt"></i>
            </router-link>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Mã</th>
                  <th>Loại</th>
                  <th>Khách hàng</th>
                  <th class="text-end">Giá trị</th>
                  <th class="text-end">Trạng thái</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!recentActivities.length">
                  <td colspan="5" class="text-center py-4 text-muted">Chưa có giao dịch gần đây.</td>
                </tr>
                <tr
                  v-for="item in recentActivities"
                  :key="`${item.type}-${item.id}`"
                  :class="{ 'cursor-pointer': canViewOrders }"
                  @click="canViewOrders && goToOrders(item.tab_target || 'all')"
                >
                  <td class="text-nowrap">
                    <span class="fw-bold text-dark font-monospace" style="font-size: 0.85rem;">{{ item.code }}</span>
                  </td>
                  <td class="text-nowrap">
                    <span class="small fw-semibold" :class="item.type === 'quote' ? 'text-info' : 'text-warning'">
                      {{ item.type_label }}
                    </span>
                  </td>
                  <td>
                    <div class="fw-medium text-dark text-truncate" style="max-width: 220px;">{{ item.customer_name }}</div>
                    <div class="small text-muted">{{ item.customer_phone }} · {{ item.time_ago }}</div>
                  </td>
                  <td class="text-end fw-semibold text-dark text-nowrap">
                    {{ item.amount > 0 ? formatCurrency(item.amount) : 'Chờ báo giá' }}
                  </td>
                  <td class="text-end text-nowrap">
                    <span class="badge" :class="item.status_class">{{ item.status_label }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Hàng đợi việc cần làm ngay -->
      <div class="col-12 col-lg-4">
        <div class="card h-100">
          <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">Cần Xử Lý Ngay</h5>
            <span class="small text-muted fw-medium">Hiện tại</span>
          </div>
          <div class="card-body p-0">
            <div class="list-group list-group-flush">
              <button
                v-for="task in actionQueue"
                :key="task.key"
                type="button"
                class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 px-4 border-bottom"
                @click="$router.push(task.route)"
              >
                <div class="d-flex align-items-center gap-3 min-w-0">
                  <span class="action-dot flex-shrink-0" :class="task.count > 0 ? task.dotClass : 'bg-secondary opacity-50'"></span>
                  <div class="text-start min-w-0">
                    <div class="fw-semibold text-dark text-truncate" style="font-size: 0.9rem;">{{ task.label }}</div>
                    <div class="text-muted small text-truncate">{{ task.hint }}</div>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                  <span
                    class="fw-bold"
                    style="font-size: 0.95rem;"
                    :class="task.count > 0 ? task.textClass : 'text-muted'"
                  >
                    {{ task.count }}
                  </span>
                  <i class="bx bx-chevron-right text-muted"></i>
                </div>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TẦNG 4: PHỤ TÙNG BÁN CHẠY TRONG KỲ -->
    <div class="row g-3">
      <div class="col-12">
        <div class="card">
          <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">Phụ Tùng Bán Chạy ({{ activePeriodLabel }})</h5>
            <router-link v-if="canViewParts" to="/portal/phu-tung" class="small fw-semibold text-primary text-decoration-none">
              Danh sách phụ tùng <i class="bx bx-right-arrow-alt"></i>
            </router-link>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Mã hàng</th>
                  <th>Tên mặt hàng</th>
                  <th>Model máy</th>
                  <th class="text-center">SL bán</th>
                  <th class="text-end">Doanh số</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!topSelling.length">
                  <td colspan="5" class="text-center py-4 text-muted">
                    Chưa có đơn hàng phát sinh trong kỳ này.
                  </td>
                </tr>
                <tr
                  v-for="(item, idx) in topSelling"
                  :key="`${item.code}-${idx}`"
                >
                  <td class="text-nowrap">
                    <span class="fw-bold text-primary font-monospace" style="font-size: 0.85rem;">{{ item.code }}</span>
                  </td>
                  <td>
                    <span class="fw-medium text-dark">{{ item.name }}</span>
                  </td>
                  <td class="text-muted small">
                    {{ item.model_may || '—' }}
                  </td>
                  <td class="text-center">
                    <span class="fw-bold text-primary">{{ item.qty_sold }}</span>
                  </td>
                  <td class="text-end fw-semibold text-dark text-nowrap">
                    {{ formatCurrency(item.revenue) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useQuery } from '@tanstack/vue-query';
import axiosClient from '../../../api/axiosClient';
import { useAuthStore } from '../../../stores/authStore';

export default {
  name: 'DashboardAdmin',
  setup() {
    const router = useRouter();
    const authStore = useAuthStore();
    const canViewOrders = computed(() => authStore.hasPermission('Xem Đơn hàng'));
    const canViewInventory = computed(() => authStore.hasPermission('Xem Tồn kho'));
    const canViewParts = computed(() => authStore.hasPermission('Xem Phụ tùng'));
    const canViewSupport = computed(() =>
      authStore.hasAnyPermission([
        'Xem Đơn hàng',
        'Duyệt Đơn hàng',
        'Sửa Đơn hàng',
        'Xem Khách hàng',
        'Xem Tin tức & CMS',
        'Soạn thảo Tin tức & CMS',
        'Cấu hình chung',
      ])
    );

    const todayIso = new Date().toISOString().slice(0, 10);
    const monthStartIso = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10);

    const selectedPeriod = ref('last_30_days');
    const customStartDate = ref(monthStartIso);
    const customEndDate = ref(todayIso);
    let forceFreshNextFetch = false;

    const periodOptions = [
      { value: 'today', label: 'Hôm nay' },
      { value: 'week', label: 'Tuần này' },
      { value: 'month', label: 'Tháng này' },
      { value: 'last_30_days', label: '30 ngày qua' },
      { value: 'last_month', label: 'Tháng trước' },
      { value: 'year', label: 'Cả năm' },
      { value: 'custom', label: 'Tùy chọn thời gian' },
    ];

    const activePeriodLabel = computed(() => {
      if (selectedPeriod.value === 'custom' && customStartDate.value && customEndDate.value) {
        return `${customStartDate.value.split('-').reverse().join('/')} - ${customEndDate.value.split('-').reverse().join('/')}`;
      }
      return periodOptions.find((p) => p.value === selectedPeriod.value)?.label || 'Tháng này';
    });

    const queryParams = computed(() => {
      const params = { period: selectedPeriod.value };
      if (selectedPeriod.value === 'custom') {
        params.start_date = customStartDate.value;
        params.end_date = customEndDate.value;
      }
      return params;
    });

    const { data, isPending, isFetching, isError, error, refetch } = useQuery({
      queryKey: computed(() => [
        'admin-dashboard-stats',
        selectedPeriod.value,
        selectedPeriod.value === 'custom' ? customStartDate.value : '',
        selectedPeriod.value === 'custom' ? customEndDate.value : '',
      ]),
      queryFn: async () => {
        const params = { ...queryParams.value };
        if (forceFreshNextFetch) {
          params.fresh = 1;
          forceFreshNextFetch = false;
        }
        const res = await axiosClient.get('/admin/dashboard/stats', { params });
        return res?.data || res || {};
      },
      enabled: computed(() => {
        if (selectedPeriod.value !== 'custom') return true;
        return Boolean(customStartDate.value && customEndDate.value);
      }),
      staleTime: 1000 * 60,
      refetchOnWindowFocus: true,
    });

    const handleRefresh = () => {
      forceFreshNextFetch = true;
      refetch();
    };

    const errorMessage = computed(() => {
      return error.value?.response?.data?.message || 'Không thể tải số liệu Dashboard. Vui lòng thử lại.';
    });

    const kpis = computed(() => data.value?.kpis || {});
    const recentActivities = computed(() => data.value?.recent_activities || []);
    const topSelling = computed(() => data.value?.top_selling || []);
    const distributionChart = computed(() => data.value?.distribution_chart || {
      series: [0, 0, 0],
      labels: ['Đơn Hoàn Tất', 'Đơn Đang Xử Lý', 'Yêu Cầu Báo Giá'],
      percentages: { completed: 0, processing: 0, quote: 0 },
      counts: { completed: 0, processing: 0, quote: 0 },
    });
    const hasDonutData = computed(() => {
      const s = distributionChart.value?.series;
      return Array.isArray(s) && s.some((v) => Number(v) > 0);
    });

    const collectionRate = computed(() => {
      const sales = Number(kpis.value.total_sales || 0);
      const collected = Number(kpis.value.collected_amount || 0);
      if (sales <= 0) return 0;
      return Math.min(100, Math.round((collected / sales) * 100));
    });

    const revenueSeries = computed(() => {
      const series = data.value?.revenue_chart?.series;
      return Array.isArray(series) && series.length
        ? series
        : [
            { name: 'Doanh Thu Bán Hàng (Tr.đ)', data: [] },
            { name: 'Đã Thu / Đặt Cọc (Tr.đ)', data: [] },
          ];
    });

    const revenueChartOptions = computed(() => ({
      chart: {
        type: 'bar',
        toolbar: { show: false },
        fontFamily: 'inherit',
      },
      colors: ['#17a2b8', '#94a3b8'],
      plotOptions: {
        bar: {
          horizontal: false,
          columnWidth: '56%',
          borderRadius: 3,
          borderRadiusApplication: 'end',
        },
      },
      dataLabels: { enabled: false },
      stroke: { show: true, width: 1, colors: ['transparent'] },
      xaxis: {
        categories: data.value?.revenue_chart?.categories || [],
        labels: { style: { colors: '#64748b', fontSize: '11px' } },
      },
      yaxis: {
        labels: {
          style: { colors: '#64748b', fontSize: '11px' },
          formatter: (val) => `${Number(val || 0).toFixed(1)} tr`,
        },
      },
      grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
      legend: { position: 'top', horizontalAlign: 'left' },
      tooltip: {
        y: { formatter: (val) => `${Number(val || 0).toLocaleString('vi-VN')} triệu đ` },
      },
    }));

    const donutChartOptions = computed(() => ({
      chart: {
        type: 'donut',
        fontFamily: 'inherit',
      },
      labels: distributionChart.value.labels || ['Đơn Hoàn Tất', 'Đơn Đang Xử Lý', 'Yêu Cầu Báo Giá'],
      colors: ['#17a2b8', '#6fd3e4', '#ffbe42'],
      legend: { show: false },
      dataLabels: { enabled: false },
      stroke: { width: 2, colors: ['#ffffff'] },
      plotOptions: {
        pie: {
          donut: {
            size: '70%',
            labels: {
              show: true,
              name: { show: true, fontSize: '12px', color: '#64748b' },
              value: {
                show: true,
                fontSize: '18px',
                fontWeight: 700,
                color: '#0f172a',
                formatter: (val) => String(val || 0),
              },
              total: {
                show: true,
                label: 'Tổng GD',
                fontSize: '12px',
                color: '#64748b',
                formatter: () => {
                  const s = distributionChart.value?.series || [];
                  return String(s.reduce((a, b) => a + Number(b || 0), 0));
                },
              },
            },
          },
        },
      },
    }));

    const actionQueue = computed(() => {
      const items = [
        {
          key: 'pending_quotes',
          label: 'Yêu cầu chờ báo giá',
          hint: 'Khách đang chờ tra mã & báo giá',
          count: Number(kpis.value.pending_quotes || 0),
          route: { path: '/portal/don-hang', query: { tab: 'pending_quotes' } },
          dotClass: 'bg-danger',
          textClass: 'text-danger',
          allowed: canViewOrders.value,
        },
        {
          key: 'deposit_reported',
          label: 'Khách báo chuyển khoản cọc',
          hint: 'Cần kiểm tra sao kê & duyệt đơn',
          count: Number(kpis.value.deposit_reported_count || 0),
          route: { path: '/portal/don-hang', query: { tab: 'quoted_quotes' } },
          dotClass: 'bg-primary',
          textClass: 'text-primary',
          allowed: canViewOrders.value,
        },
        {
          key: 'processing_orders',
          label: 'Đơn đang xử lý / đóng hàng',
          hint: 'Chuẩn bị phụ tùng xuất kho',
          count: Number(kpis.value.processing_orders || 0),
          route: { path: '/portal/don-hang', query: { tab: 'processing' } },
          dotClass: 'bg-warning',
          textClass: 'text-warning',
          allowed: canViewOrders.value,
        },
        {
          key: 'shipping_orders',
          label: 'Đơn đang giao vận / chành xe',
          hint: 'Theo dõi giao nhận & thu COD',
          count: Number(kpis.value.shipping_orders || 0),
          route: { path: '/portal/don-hang', query: { tab: 'shipping' } },
          dotClass: 'bg-info',
          textClass: 'text-info',
          allowed: canViewOrders.value,
        },
        {
          key: 'low_stock',
          label: 'Cảnh báo tồn kho thấp',
          hint: 'Mặt hàng sắp hết hoặc đang giữ chờ nhập',
          count: Number(kpis.value.low_stock_count || 0),
          route: { path: '/portal/ton-kho' },
          dotClass: 'bg-warning',
          textClass: 'text-warning',
          allowed: canViewInventory.value,
        },
        {
          key: 'support_tickets',
          label: 'Hỗ trợ kỹ thuật mới',
          hint: 'Tin nhắn khách cần phản hồi',
          count: Number(kpis.value.new_support_count || 0),
          route: { path: '/portal/ho-tro' },
          dotClass: 'bg-dark',
          textClass: 'text-dark',
          allowed: canViewSupport.value,
        },
      ];
      return items.filter((item) => item.allowed);
    });

    const formatCurrency = (amount) => {
      const val = Number(amount || 0);
      return `${val.toLocaleString('vi-VN')} đ`;
    };

    const goToOrders = (tab = 'all') => {
      if (!canViewOrders.value) return;
      router.push({ path: '/portal/don-hang', query: { tab } });
    };

    return {
      canViewOrders,
      canViewParts,
      selectedPeriod,
      customStartDate,
      customEndDate,
      periodOptions,
      activePeriodLabel,
      isPending,
      isFetching,
      isError,
      errorMessage,
      refetch,
      handleRefresh,
      kpis,
      collectionRate,
      recentActivities,
      topSelling,
      distributionChart,
      hasDonutData,
      donutChartOptions,
      revenueSeries,
      revenueChartOptions,
      actionQueue,
      formatCurrency,
      goToOrders,
    };
  },
};
</script>

<style scoped>
.dashboard-kpi-card {
  border: 1px solid #e2e8f0;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.dashboard-kpi-card.is-clickable {
  cursor: pointer;
}

.dashboard-kpi-card.is-clickable:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.07);
}

.action-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

.donut-legend-dot {
  display: inline-block;
  width: 11px;
  height: 11px;
  border-radius: 3px;
  flex-shrink: 0;
}

.cursor-pointer {
  cursor: pointer;
}
</style>
