<script>
import { donut, bar, line, gauge, radar } from '@/src/components/chart/chartTheme';

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      loading: true,
      f: { period_id: null, faculty_id: null, study_program_id: null },
      d: { overview: { kpi: {} }, faculties: [], recent: [], running: [], employer: { rows: [] } },
    };
  },
  computed: {
    k() { return this.d.overview?.kpi || {}; },
    o() { return this.d.overview || {}; },
    greeting() {
      const h = new Date().getHours();
      return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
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
  <div>
    <page-hero icon="solar:chart-square-bold-duotone" :title="`${greeting}, ${user?.name?.split(' ')[0] || 'Admin'}!`"
      sub="Ringkasan capaian tracer study: response rate, keterserapan kerja, masa tunggu, kesesuaian bidang, dan kepuasan pengguna lulusan.">
      <a href="/monitoring"><a-button><Icon icon="solar:pulse-2-bold-duotone" class="inline mr-1" /> Monitoring</a-button></a>
      <a href="/reports"><a-button type="primary" class="btn-brand"><Icon icon="solar:document-text-bold-duotone" class="inline mr-1" /> Laporan</a-button></a>
    </page-hero>

    <div class="filter-bar mb-4">
      <Icon icon="solar:filter-bold-duotone" class="text-amber-500 text-xl" />
      <a-select v-model:value="f.period_id" allow-clear placeholder="Semua periode" class="min-w-[220px]"
        :options="(constant.periods || []).map((p) => ({ value: p.id, label: p.name }))" />
      <a-select v-model:value="f.faculty_id" allow-clear placeholder="Semua fakultas" class="min-w-[200px]"
        :options="(constant.faculties || []).map((p) => ({ value: p.id, label: p.name }))" @change="f.study_program_id = null" />
      <a-select v-model:value="f.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Semua prodi" class="min-w-[220px]"
        :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" />
    </div>

    <!-- periode berjalan -->
    <div v-if="d.running?.length" class="period-strip grid md:grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
      <div v-for="p in d.running" :key="p.id" class="soft-panel flex items-center gap-3">
        <span class="pulse-dot shrink-0"></span>
        <div class="flex-1 min-w-0">
          <div class="font-bold truncate">{{ p.name }}</div>
          <div class="text-xs text-gray-500">{{ p.stage_label }} · {{ p.days_left >= 0 ? `${p.days_left} hari lagi` : 'lewat batas' }} · {{ p.submitted }}/{{ p.population }}</div>
          <div class="progress-track mt-1.5"><div class="progress-fill" :style="{ width: Math.min(100, p.rate) + '%' }"></div></div>
        </div>
        <div class="text-right">
          <div class="text-lg font-semibold" :class="p.rate >= p.target ? 'text-teal-600' : 'text-orange-600'">{{ pct(p.rate, 0) }}</div>
          <div class="text-[10.5px] text-gray-400">target {{ p.target }}%</div>
        </div>
      </div>
    </div>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 mb-4">
      <stat-card :loading="loading" label="Populasi Alumni" :value="formatNumber(k.population)" icon="solar:users-group-rounded-bold-duotone" variant="amber" :foot="`${formatNumber(k.invited)} diundang`" />
      <stat-card :loading="loading" label="Responden" :value="formatNumber(k.submitted)" icon="solar:clipboard-check-bold-duotone" variant="orange" :foot="`${formatNumber(k.valid)} valid`" />
      <stat-card :loading="loading" label="Bekerja / Wirausaha" :value="pct(k.employed_rate)" icon="solar:case-round-bold-duotone" variant="teal" :foot="`Wirausaha ${pct(k.entrepreneur_rate)}`" />
      <stat-card :loading="loading" label="Masa Tunggu" :value="k.avg_waiting !== null && k.avg_waiting !== undefined ? k.avg_waiting + ' bln' : '-'" icon="solar:clock-circle-bold-duotone" variant="violet" :foot="`≤ 6 bulan: ${pct(k.waiting_le6)}`" />
      <stat-card :loading="loading" label="Kesesuaian Bidang" :value="pct(k.field_match_rate)" icon="solar:target-bold-duotone" variant="sky" foot="Sangat + cukup sesuai" />
      <stat-card :loading="loading" label="Rata-rata Gaji" :value="k.avg_income ? rupiahShort(k.avg_income) : '-'" icon="solar:wallet-money-bold-duotone" variant="rose" :foot="k.avg_satisfaction ? `Kepuasan ${k.avg_satisfaction}/5` : 'Pendapatan per bulan'" />
    </div>

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
      <chart-card title="Response Rate" icon="solar:pie-chart-2-bold-duotone" :option="rateGauge" :height="250" :loading="loading">
        <div class="text-center text-xs text-gray-500 -mt-4">{{ formatNumber(k.submitted) }} dari {{ formatNumber(k.population) }} alumni mengisi</div>
      </chart-card>
      <chart-card title="Status Alumni" icon="solar:case-round-bold-duotone" :option="employmentChart" :height="270" :loading="loading" :empty="!o.employment?.length" />
      <chart-card title="Masa Tunggu Kerja Pertama" icon="solar:clock-circle-bold-duotone" :option="waitingChart" :height="270" :loading="loading" :empty="!o.waiting?.some((x) => x.value)" />
    </div>

    <div class="grid lg:grid-cols-2 gap-4 mb-4">
      <chart-card title="Response Rate per Fakultas" icon="solar:buildings-bold-duotone" :option="facultyChart" :height="280" :loading="loading" :empty="!d.faculties?.length" />
      <chart-card title="Tren Respons 12 Bulan" icon="solar:graph-new-up-bold-duotone" :option="monthlyChart" :height="280" :loading="loading" />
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
