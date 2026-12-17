<script>
import { donut, bar, line, gauge, radar } from '@/src/components/chart/chartTheme';

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      loading: true,
      f: { period_id: null, faculty_id: null, study_program_id: null },
      d: { overview: { kpi: {} }, faculties: [], programs: [], recent: [], running: [], employer: { rows: [] } },
    };
  },
  computed: {
    k() { return this.d.overview?.kpi || {}; },
    o() { return this.d.overview || {}; },
    greeting() {
      const h = new Date().getHours();
      return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
    },
    kpiCards() {
      const k = this.k;
      return [
        { label: 'Populasi alumni', value: this.formatNumber(k.population), foot: `${this.formatNumber(k.invited)} diundang`, dot: '#b45309' },
        { label: 'Responden', value: this.formatNumber(k.submitted), foot: `${this.formatNumber(k.valid)} valid`, dot: '#f59e0b' },
        { label: 'Bekerja / wirausaha', value: this.pct(k.employed_rate), foot: `wirausaha ${this.pct(k.entrepreneur_rate)}`, dot: '#78350f' },
        { label: 'Masa tunggu', value: k.avg_waiting !== null && k.avg_waiting !== undefined ? k.avg_waiting + ' bln' : '-', foot: `≤ 6 bulan: ${this.pct(k.waiting_le6)}`, dot: '#d97706' },
        { label: 'Kesesuaian bidang', value: this.pct(k.field_match_rate), foot: 'sangat + cukup sesuai', dot: '#92400e' },
        { label: 'Rata-rata gaji', value: k.avg_income ? this.rupiahShort(k.avg_income) : '-', foot: k.avg_satisfaction ? `kepuasan ${k.avg_satisfaction}/5` : 'per bulan', dot: '#fbbf24' },
      ];
    },
    statusBars() {
      const rows = this.o.employment || [];
      const total = rows.reduce((a, x) => a + (Number(x.value) || 0), 0);
      const colors = ['#78350f', '#b45309', '#f59e0b', '#a8a29e', '#d6d3d1', '#e7e5e4'];
      return rows.map((x, i) => ({ name: x.name, pct: total ? Math.round((x.value / total) * 100) : 0, color: colors[i % colors.length] }));
    },
    programRows() {
      return [...(this.d.programs || [])].sort((a, b) => b.population - a.population).slice(0, 10);
    },
    prodis() { return (this.constant.prodis || []).filter((p) => !this.f.faculty_id || p.faculty_id === this.f.faculty_id); },
    employmentChart() { return donut(this.o.employment || []); },
    waitingChart() { return bar((this.o.waiting || []).map((x) => x.name), [{ name: 'Responden', data: (this.o.waiting || []).map((x) => x.value), label: true }]); },
    monthlyChart() { return line((this.o.monthly || []).map((x) => this.dayjs(x.month + '-01').format('MMM YY')), [{ name: 'Respons masuk', data: (this.o.monthly || []).map((x) => x.value) }]); },
    rateGauge() { return gauge(this.k.response_rate || 0, { target: this.k.target_rate }); },
    facultyChart() {
      const r = this.d.faculties || [];
      return bar(r.map((x) => x.code || x.name), [{ name: 'Response rate', data: r.map((x) => x.response_rate), label: true }], { percent: true, markLine: { value: this.k.target_rate, label: 'Target' } });
    },
    employerChart() {
      const rows = this.d.employer?.rows || [];
      const max = this.d.employer?.question?.scale?.max || 4;
      return radar(rows.map((r) => ({ name: r.label.split('(')[0].trim(), max })), [{ name: 'Rata-rata penilaian', value: rows.map((r) => r.mean || 0) }]);
    },
  },
  watch: {
    f: { deep: true, handler() { this.load(); } },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'dashboard', ...this.f } });
        this.d = data;
      } catch (e) {
        this.$onAjaxError(e);
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<template>
  <div class="dash">
    <!-- hero khusus HP -->
    <div class="dash-hero-m">
      <div class="dash-hero-m__date">{{ dayjs().format('dddd, D MMM YYYY') }}</div>
      <h1 class="dash-hero-m__greet">{{ greeting }}, {{ user?.name?.split(' ')[0] || 'Admin' }}</h1>
      <div class="dash-hero-m__rate">
        <div>
          <div class="dash-hero-m__rate-label">Response rate keseluruhan</div>
          <div class="dash-hero-m__rate-val">{{ pct(k.response_rate, 0) }}</div>
        </div>
        <div class="dash-hero-m__rate-side">target {{ k.target_rate }}%<br>{{ formatNumber(k.submitted) }} / {{ formatNumber(k.population) }}</div>
      </div>
    </div>

    <!-- judul halaman -->
    <div class="dash-head">
      <div class="min-w-0">
        <h1 class="dash-title">{{ greeting }}, {{ user?.name?.split(' ')[0] || 'Admin' }}</h1>
        <div class="dash-sub">Ringkasan capaian response rate, keterserapan kerja, dan kepuasan pengguna lulusan.</div>
      </div>
      <div class="dash-actions">
        <a href="/monitoring"><a-button>Monitoring</a-button></a>
        <a href="/reports"><a-button type="primary" class="btn-brown">Laporan</a-button></a>
      </div>
    </div>

    <div class="filter-bar mb-4">
      <a-select v-model:value="f.period_id" allow-clear placeholder="Semua periode" class="min-w-[220px]"
        :options="(constant.periods || []).map((p) => ({ value: p.id, label: p.name }))" />
      <a-select v-model:value="f.faculty_id" allow-clear placeholder="Semua fakultas" class="min-w-[200px]"
        :options="(constant.faculties || []).map((p) => ({ value: p.id, label: p.name }))" @change="f.study_program_id = null" />
      <a-select v-model:value="f.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Semua prodi" class="min-w-[220px]"
        :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" />
    </div>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-4">
      <div v-for="c in kpiCards" :key="c.label" class="kpi-card">
        <div class="kpi-label"><span class="kpi-dot" :style="{ background: c.dot }"></span>{{ c.label }}</div>
        <div class="kpi-value">{{ loading ? '…' : c.value }}</div>
        <div class="kpi-foot">{{ c.foot }}</div>
      </div>
    </div>

    <!-- response rate, periode aktif, status alumni -->
    <div class="grid lg:grid-cols-[1fr_1.25fr_0.95fr] gap-4 mb-4">
      <chart-card class="hide-m" title="Response rate keseluruhan" icon="solar:pie-chart-2-linear" :option="rateGauge" :height="230" :loading="loading">
        <div class="text-center text-xs text-gray-500 -mt-3">{{ formatNumber(k.submitted) }} dari {{ formatNumber(k.population) }} alumni mengisi</div>
      </chart-card>

      <a-card :bordered="false" title="Periode survei aktif">
        <a-empty v-if="!loading && !d.running?.length" description="Tidak ada periode yang dibuka" />
        <div v-for="p in d.running" :key="p.id" class="period-row">
          <span class="period-row__icon"><Icon icon="solar:calendar-linear" /></span>
          <div class="flex-1 min-w-0">
            <div class="period-row__name">{{ p.name }}</div>
            <div class="progress-track mt-1.5"><div class="progress-fill" :style="{ width: Math.min(100, p.rate) + '%' }"></div></div>
            <div class="period-row__meta">{{ p.stage_label }} · {{ p.days_left >= 0 ? `${p.days_left} hari lagi` : 'lewat batas' }}</div>
          </div>
          <div class="text-right shrink-0">
            <div class="period-row__rate" :class="p.rate >= p.target ? 'is-ok' : ''">{{ pct(p.rate, 0) }}</div>
            <div class="period-row__meta">{{ p.submitted }} / {{ p.population }}</div>
          </div>
        </div>
      </a-card>

      <a-card :bordered="false" title="Status alumni">
        <a-empty v-if="!loading && !statusBars.length" description="Belum ada data" />
        <div v-for="b in statusBars" :key="b.name" class="status-bar">
          <div class="status-bar__top"><span>{{ b.name }}</span><b>{{ b.pct }}%</b></div>
          <div class="progress-track"><div class="progress-fill" :style="{ width: b.pct + '%', background: b.color }"></div></div>
        </div>
      </a-card>
    </div>

    <!-- tabel per prodi -->
    <a-card :bordered="false" class="mb-4" title="Response rate per program studi">
      <template #extra><a href="/monitoring" class="text-sm font-semibold">Lihat semua</a></template>
      <div class="prodi-table-wrap">
        <table class="prodi-table">
          <thead>
            <tr><th>Program studi</th><th class="text-right">Diundang</th><th class="text-right">Mengisi</th><th>Response rate</th><th>Target</th></tr>
          </thead>
          <tbody>
            <tr v-if="!loading && !programRows.length"><td colspan="5" class="text-center text-gray-400 !py-6">Belum ada data program studi</td></tr>
            <tr v-for="r in programRows" :key="r.id">
              <td data-label="">
                <div class="font-semibold">{{ r.name }}</div>
                <div class="text-xs text-gray-500">{{ r.faculty_name }}</div>
              </td>
              <td class="text-right" data-label="Diundang">{{ formatNumber(r.population) }}</td>
              <td class="text-right" data-label="Mengisi">{{ formatNumber(r.submitted) }}</td>
              <td class="min-w-[160px]" data-label="Response rate">
                <div class="flex items-center gap-2">
                  <div class="progress-track flex-1"><div class="progress-fill" :style="{ width: Math.min(100, r.response_rate) + '%' }"></div></div>
                  <b class="w-10 text-right">{{ pct(r.response_rate, 0) }}</b>
                </div>
              </td>
              <td data-label="Target"><span class="pill" :class="r.on_target ? 'pill--ok' : 'pill--warn'">{{ r.on_target ? 'Tercapai' : 'Di bawah' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </a-card>

    <div class="grid lg:grid-cols-2 gap-4 mb-4">
      <chart-card title="Masa tunggu kerja pertama" icon="solar:clock-circle-linear" :option="waitingChart" :height="250" :loading="loading" :empty="!o.waiting?.some((x) => x.value)" />
      <chart-card title="Tren respons 12 bulan" icon="solar:graph-new-up-linear" :option="monthlyChart" :height="250" :loading="loading" />
    </div>

    <div class="grid lg:grid-cols-[1fr_1.2fr] gap-4">
      <chart-card title="Kepuasan Pengguna Lulusan" icon="solar:star-shine-bold-duotone" :option="employerChart" :height="300" :loading="loading" :empty="!d.employer?.rows?.some((r) => r.mean)">
        <template #extra><a-tag v-if="d.employer?.overall" color="orange">Rata-rata {{ d.employer.overall }}</a-tag></template>
      </chart-card>
      <a-card :bordered="false" title="Respons Terbaru">
        <template #extra><a href="/responses" class="text-sm font-semibold">Lihat semua</a></template>
        <a-empty v-if="!loading && !d.recent?.length" description="Belum ada respons" />
        <div v-for="r in d.recent" :key="r.id" class="flex items-center gap-3 py-2.5 border-b border-dashed border-amber-100 last:border-0">
          <div class="w-9 h-9 rounded-lg grid place-items-center font-bold text-white text-sm shrink-0" style="background:#d97706">{{ (r.alumni?.name || '?').charAt(0) }}</div>
          <div class="flex-1 min-w-0">
            <div class="font-semibold truncate">{{ r.alumni?.name }} <span class="text-xs text-gray-400">{{ r.alumni?.nim }}</span></div>
            <div class="text-xs text-gray-500 truncate">{{ r.study_program?.level }} {{ r.study_program?.name }} · {{ r.company_name || '-' }}</div>
          </div>
          <a-tag :color="employmentColor(r.employment_status)">{{ employmentLabel(r.employment_status) }}</a-tag>
          <span class="text-xs text-gray-400 hidden md:inline w-24 text-right">{{ dayjs(r.submitted_at).format('DD MMM HH:mm') }}</span>
        </div>
      </a-card>
    </div>
  </div>
</template>
