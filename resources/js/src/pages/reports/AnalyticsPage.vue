<script>
import { donut, bar, line, radar } from '@/src/components/chart/chartTheme';

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      tab: 'kerja',
      f: { period_id: null, faculty_id: null, study_program_id: null, graduation_year: null },
      loading: {},
      o: null,
      sat: null,
      comp: null,
      fb: null,
      tabs: [
        { key: 'kerja', label: 'Pekerjaan & Masa Tunggu', icon: 'solar:case-round-bold-duotone' },
        { key: 'relevansi', label: 'Relevansi & Pendapatan', icon: 'solar:target-bold-duotone' },
        { key: 'kepuasan', label: 'Kepuasan Pendidikan', icon: 'solar:star-fall-bold-duotone' },
        { key: 'kompetensi', label: 'Gap Kompetensi', icon: 'solar:medal-ribbons-star-bold-duotone' },
        { key: 'prodi', label: 'Perbandingan Prodi', icon: 'solar:ranking-bold-duotone' },
        { key: 'masukan', label: 'Masukan Alumni', icon: 'solar:chat-round-dots-bold-duotone' },
      ],
    };
  },
  computed: {
    prodis() { return this.constant.prodis.filter((p) => !this.f.faculty_id || p.faculty_id === this.f.faculty_id); },
    k() { return this.o?.kpi || {}; },
    c() {
      const o = this.o || {};
      const dist = (rows, opt = {}) => bar((rows || []).map((x) => x.name), [{ name: 'Responden', data: (rows || []).map((x) => x.value), label: true }], opt);
      return {
        employment: donut(o.employment),
        waiting: dist(o.waiting),
        companyType: donut(o.company_type),
        sector: dist((o.sector || []).slice(0, 10), { horizontal: true }),
        province: dist(o.province, { horizontal: true }),
        further: donut(o.further_study),
        field: donut(o.field_match),
        level: donut(o.level_match),
        income: dist(o.income),
        recommend: donut(o.recommend),
        byYear: bar((o.by_year || []).map((x) => x.year), [
          { name: 'Bekerja (%)', data: (o.by_year || []).map((x) => x.employed_rate) },
          { name: 'Kesesuaian bidang (%)', data: (o.by_year || []).map((x) => x.field_match_rate) },
        ], { percent: true }),
        waitTrend: line((o.by_year || []).map((x) => x.year), [{ name: 'Rata-rata masa tunggu (bln)', data: (o.by_year || []).map((x) => x.avg_waiting) }]),
      };
    },
    satChart() {
      const rows = this.sat?.rows || [];
      return bar(rows.map((r) => r.label), [{ name: 'Rata-rata', data: rows.map((r) => r.mean), label: true }], { horizontal: true, max: this.sat?.question?.scale?.max || 5 });
    },
    satStack() {
      const rows = this.sat?.rows || [];
      const sc = this.sat?.question?.scale || { min: 1, max: 5 };
      const levels = [];
      for (let i = sc.min; i <= sc.max; i++) levels.push(i);
      const colors = ['#f43f5e', '#fb923c', '#fcd34d', '#a3e635', '#14b8a6'].slice(-levels.length);
      const labels = this.sat?.question?.scale?.labels || [];
      return bar(rows.map((r) => r.label), levels.map((lv, i) => ({
        name: labels[i] || String(lv), data: rows.map((r) => (r.n ? Math.round(((r.distribution?.[lv] || 0) / r.n) * 1000) / 10 : 0)),
      })), { horizontal: true, stack: true, percent: true, max: 100, colors });
    },
    compRadar() {
      const rows = this.comp?.rows || [];
      return radar(rows.map((r) => ({ name: r.label.length > 26 ? r.label.slice(0, 24) + '…' : r.label, max: 5 })), [
        { name: this.comp?.question?.columns?.[0]?.label || 'Penguasaan', value: rows.map((r) => r.mastery || 0) },
        { name: this.comp?.question?.columns?.[1]?.label || 'Kebutuhan', value: rows.map((r) => r.required || 0) },
      ]);
    },
    compGap() {
      const rows = [...(this.comp?.rows || [])].sort((a, b) => (a.gap ?? 0) - (b.gap ?? 0));
      return bar(rows.map((r) => r.label), [{ name: 'Gap (penguasaan - kebutuhan)', data: rows.map((r) => ({ value: r.gap, itemStyle: { color: (r.gap ?? 0) < -0.5 ? '#f43f5e' : (r.gap ?? 0) < 0 ? '#f59e0b' : '#14b8a6' } })), label: true }], { horizontal: true });
    },
    prodiChart() {
      const r = this.o?.prodis || [];
      return bar(r.map((x) => x.name), [
        { name: 'Bekerja (%)', data: r.map((x) => x.employed_rate) },
        { name: 'Kesesuaian bidang (%)', data: r.map((x) => x.field_match_rate) },
        { name: 'Response rate (%)', data: r.map((x) => x.response_rate) },
      ], { percent: true, rotate: 30 });
    },
    choice() {
      const mk = (x) => bar((x?.rows || []).map((r) => r.name), [{ name: 'Responden', data: (x?.rows || []).map((r) => r.value), label: true }], { horizontal: true });
      return { improvement: mk(this.fb?.improvement), job_search: mk(this.fb?.job_search), job_reason: mk(this.fb?.job_reason) };
    },
  },
  watch: {
    f: { deep: true, handler() { this.o = null; this.sat = null; this.comp = null; this.fb = null; this.loadTab(); } },
    tab() { this.loadTab(); },
  },
  mounted() { this.loadTab(); },
  methods: {
    async get(req) {
      this.loading = { ...this.loading, [req]: true };
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req, ...this.f } });
        return data;
      } catch (e) { this.$onAjaxError(e); return null; } finally { this.loading = { ...this.loading, [req]: false }; }
    },
    async loadTab() {
      if (!this.o) this.o = await this.get('overview');
      if (this.tab === 'kepuasan' && !this.sat) this.sat = await this.get('satisfaction');
      if (this.tab === 'kompetensi' && !this.comp) this.comp = await this.get('competency');
      if (this.tab === 'masukan' && !this.fb) this.fb = await this.get('feedback');
    },
    empty(rows) { return !(rows || []).some((r) => r.value); },
    gapColor(g) { return g === null ? '' : g < -0.5 ? 'text-rose-600' : g < 0 ? 'text-amber-600' : 'text-teal-600'; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:chart-2-bold-duotone" :title="title" sub="Analisis indikator utama (Pedoman BAB V 5.2): status kerja, masa tunggu, kesesuaian bidang & level, pendapatan, kepuasan, gap kompetensi, dan masukan alumni." />

    <div class="filter-bar mb-4">
      <Icon icon="solar:filter-bold-duotone" class="text-amber-500 text-xl" />
      <a-select v-model:value="f.period_id" allow-clear placeholder="Semua periode" class="min-w-[220px]" :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" />
      <a-select v-model:value="f.faculty_id" allow-clear placeholder="Semua fakultas" class="w-44" :options="constant.faculties.map((x) => ({ value: x.id, label: x.name }))" @change="f.study_program_id = null" />
      <a-select v-model:value="f.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Semua prodi" class="w-56" :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" />
      <a-select v-model:value="f.graduation_year" allow-clear placeholder="Tahun lulus" class="w-32" :options="constant.years.map((y) => ({ value: y, label: y }))" />
      <span class="text-xs text-gray-500 ml-auto">n valid = <b>{{ formatNumber(k.valid) }}</b> dari {{ formatNumber(k.submitted) }} respons</span>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 2xl:grid-cols-8 gap-3 mb-4">
      <stat-card :loading="!o" label="Response rate" :value="pct(k.response_rate)" icon="solar:pie-chart-2-bold-duotone" variant="amber" />
      <stat-card :loading="!o" label="Bekerja" :value="pct(k.employed_rate)" icon="solar:case-round-bold-duotone" variant="teal" />
      <stat-card :loading="!o" label="Wirausaha" :value="pct(k.entrepreneur_rate)" icon="solar:shop-2-bold-duotone" variant="orange" />
      <stat-card :loading="!o" label="Studi lanjut" :value="pct(k.study_rate)" icon="solar:square-academic-cap-bold-duotone" variant="violet" />
      <stat-card :loading="!o" label="Mencari kerja" :value="pct(k.seeking_rate)" icon="solar:magnifer-bold-duotone" variant="rose" />
      <stat-card :loading="!o" label="Masa tunggu" :value="k.avg_waiting != null ? k.avg_waiting + ' bln' : '-'" icon="solar:clock-circle-bold-duotone" variant="sky" />
      <stat-card :loading="!o" label="Sesuai bidang" :value="pct(k.field_match_rate)" icon="solar:target-bold-duotone" variant="lime" />
      <stat-card :loading="!o" label="Gaji rata-rata" :value="k.avg_income ? rupiahShort(k.avg_income) : '-'" icon="solar:wallet-money-bold-duotone" variant="amber" />
    </div>

    <div class="pill-tabs mb-4">
      <span v-for="t in tabs" :key="t.key" class="pill" :class="{ 'is-active': tab === t.key }" @click="tab = t.key"><Icon :icon="t.icon" /> {{ t.label }}</span>
    </div>

    <!-- PEKERJAAN -->
    <div v-if="tab === 'kerja'" class="grid lg:grid-cols-2 xl:grid-cols-3 gap-4">
      <chart-card title="Status Alumni Saat Ini" icon="solar:case-round-bold-duotone" :option="c.employment" :loading="!o" :empty="empty(o?.employment)" />
      <chart-card title="Masa Tunggu Pekerjaan Pertama" icon="solar:clock-circle-bold-duotone" :option="c.waiting" :loading="!o" :empty="empty(o?.waiting)">
        <div class="soft-panel !py-2 text-xs mt-2">≤ 6 bulan: <b>{{ pct(k.waiting_le6) }}</b> · rata-rata <b>{{ k.avg_waiting ?? '-' }} bulan</b></div>
      </chart-card>
      <chart-card title="Jenis Instansi Tempat Bekerja" icon="solar:buildings-2-bold-duotone" :option="c.companyType" :loading="!o" :empty="empty(o?.company_type)" />
      <chart-card title="Sektor Usaha (10 teratas)" icon="solar:factory-bold-duotone" :option="c.sector" :height="320" :loading="!o" :empty="empty(o?.sector)" />
      <chart-card title="Provinsi Tempat Bekerja" icon="solar:map-point-wave-bold-duotone" :option="c.province" :height="320" :loading="!o" :empty="empty(o?.province)" />
      <chart-card title="Melanjutkan Studi" icon="solar:square-academic-cap-bold-duotone" :option="c.further" :height="320" :loading="!o" :empty="empty(o?.further_study)" />
      <chart-card title="Tren per Tahun Lulus" icon="solar:graph-up-bold-duotone" :option="c.byYear" :loading="!o" :empty="!o?.by_year?.length" class="xl:col-span-2" />
      <chart-card title="Masa Tunggu per Tahun Lulus" icon="solar:clock-square-bold-duotone" :option="c.waitTrend" :loading="!o" :empty="!o?.by_year?.length" />
    </div>

    <!-- RELEVANSI -->
    <div v-else-if="tab === 'relevansi'" class="grid lg:grid-cols-2 gap-4">
      <chart-card title="Kesesuaian Bidang Studi dengan Pekerjaan" icon="solar:target-bold-duotone" :option="c.field" :loading="!o" :empty="empty(o?.field_match)" />
      <chart-card title="Kesesuaian Tingkat Pendidikan" icon="solar:diploma-bold-duotone" :option="c.level" :loading="!o" :empty="empty(o?.level_match)" />
      <chart-card title="Distribusi Pendapatan per Bulan" icon="solar:wallet-money-bold-duotone" :option="c.income" :loading="!o" :empty="empty(o?.income)">
        <div class="soft-panel !py-2 text-xs mt-2">Rata-rata pendapatan: <b>{{ rupiah(k.avg_income) }}</b> (dari titik tengah rentang)</div>
      </chart-card>
      <chart-card title="Merekomendasikan UBT" icon="solar:like-bold-duotone" :option="c.recommend" :loading="!o" :empty="empty(o?.recommend)" />
    </div>

    <!-- KEPUASAN -->
    <div v-else-if="tab === 'kepuasan'" class="grid gap-4">
      <div v-if="sat?.overall" class="soft-panel flex items-center gap-3">
        <Icon icon="solar:star-shine-bold-duotone" class="text-3xl text-amber-500" />
        <div><div class="text-xs text-gray-500">Indeks kepuasan keseluruhan</div><div class="text-2xl font-bold text-orange-600">{{ sat.overall }} <span class="text-sm text-gray-500 font-semibold">/ {{ sat.question?.scale?.max || 5 }}</span></div></div>
      </div>
      <div class="grid xl:grid-cols-2 gap-4">
        <chart-card title="Rata-rata Kepuasan per Aspek" icon="solar:star-fall-bold-duotone" :option="satChart" :height="460" :loading="loading.satisfaction" :empty="!sat?.rows?.some((r) => r.n)" />
        <chart-card title="Sebaran Jawaban (%)" icon="solar:chart-square-bold-duotone" :option="satStack" :height="460" :loading="loading.satisfaction" :empty="!sat?.rows?.some((r) => r.n)" />
      </div>
      <a-card :bordered="false" title="Tabel Kepuasan">
        <a-table :data-source="sat?.rows || []" row-key="key" size="small" :pagination="false"
          :columns="[{ title: 'Kode', dataIndex: 'key', width: 80 }, { title: 'Aspek', dataIndex: 'label' }, { title: 'n', dataIndex: 'n', width: 70, align: 'right' }, { title: 'Rata-rata', dataIndex: 'mean', width: 100, align: 'right' }, { title: 'Puas + Sangat Puas', dataIndex: 'top_box', width: 160, align: 'right' }]">
          <template #bodyCell="{ column, record }">
            <template v-if="column.dataIndex === 'mean'"><b :class="record.mean >= 4 ? 'text-teal-600' : record.mean >= 3 ? 'text-amber-600' : 'text-rose-600'">{{ record.mean ?? '-' }}</b></template>
            <template v-else-if="column.dataIndex === 'top_box'">{{ pct(record.top_box) }}</template>
          </template>
        </a-table>
      </a-card>
    </div>

    <!-- KOMPETENSI -->
    <div v-else-if="tab === 'kompetensi'" class="grid gap-4">
      <div class="grid xl:grid-cols-2 gap-4">
        <chart-card title="Penguasaan vs Kebutuhan" icon="solar:medal-ribbons-star-bold-duotone" :option="compRadar" :height="460" :loading="loading.competency" :empty="!comp?.rows?.some((r) => r.n)" />
        <chart-card title="Gap Kompetensi (negatif = perlu ditingkatkan)" icon="solar:sort-vertical-bold-duotone" :option="compGap" :height="460" :loading="loading.competency" :empty="!comp?.rows?.some((r) => r.n)" />
      </div>
      <a-card :bordered="false" title="Tabel Gap Kompetensi">
        <a-table :data-source="comp?.rows || []" row-key="key" size="small" :pagination="false"
          :columns="[{ title: 'Kode', dataIndex: 'key', width: 80 }, { title: 'Kompetensi', dataIndex: 'label' }, { title: 'n', dataIndex: 'n', width: 70, align: 'right' }, { title: 'Penguasaan', dataIndex: 'mastery', width: 110, align: 'right' }, { title: 'Kebutuhan', dataIndex: 'required', width: 110, align: 'right' }, { title: 'Gap', dataIndex: 'gap', width: 90, align: 'right', sorter: (a, b) => (a.gap ?? 0) - (b.gap ?? 0) }]">
          <template #bodyCell="{ column, record }">
            <template v-if="column.dataIndex === 'gap'"><b :class="gapColor(record.gap)">{{ record.gap ?? '-' }}</b></template>
          </template>
        </a-table>
        <div class="soft-panel text-xs mt-3">Gap = rata-rata penguasaan saat lulus − rata-rata kebutuhan di pekerjaan. Kompetensi dengan gap ≤ −0,5 sebaiknya menjadi prioritas Rencana Tindak Lanjut kurikulum.</div>
      </a-card>
    </div>

    <!-- PRODI -->
    <div v-else-if="tab === 'prodi'" class="grid gap-4">
      <chart-card title="Perbandingan Indikator antar Prodi" icon="solar:ranking-bold-duotone" :option="prodiChart" :height="380" :loading="!o" :empty="!o?.prodis?.length" />
      <a-card :bordered="false" title="Rekap per Program Studi">
        <a-table :data-source="o?.prodis || []" row-key="id" size="small" :pagination="false" :scroll="{ x: 1000 }"
          :columns="[{ title: 'Fak.', dataIndex: 'faculty', width: 70 }, { title: 'Program Studi', dataIndex: 'name' }, { title: 'Populasi', dataIndex: 'population', align: 'right', width: 90 }, { title: 'Valid', dataIndex: 'valid', align: 'right', width: 80 }, { title: 'RR', dataIndex: 'response_rate', align: 'right', width: 80, sorter: (a, b) => a.response_rate - b.response_rate }, { title: 'Bekerja', dataIndex: 'employed_rate', align: 'right', width: 90, sorter: (a, b) => a.employed_rate - b.employed_rate }, { title: 'Tunggu (bln)', dataIndex: 'avg_waiting', align: 'right', width: 110 }, { title: 'Sesuai bidang', dataIndex: 'field_match_rate', align: 'right', width: 120 }, { title: 'Pendapatan', dataIndex: 'avg_income', align: 'right', width: 130 }]">
          <template #bodyCell="{ column, record }">
            <template v-if="['response_rate', 'employed_rate', 'field_match_rate'].includes(column.dataIndex)">{{ pct(record[column.dataIndex]) }}</template>
            <template v-else-if="column.dataIndex === 'avg_income'">{{ record.avg_income ? rupiahShort(record.avg_income) : '-' }}</template>
            <template v-else-if="column.dataIndex === 'faculty'"><a-tag color="orange">{{ record.faculty }}</a-tag></template>
          </template>
        </a-table>
      </a-card>
    </div>

    <!-- MASUKAN -->
    <div v-else class="grid gap-4">
      <div class="grid xl:grid-cols-3 gap-4">
        <chart-card :title="fb?.improvement?.question?.label ? 'Aspek yang Perlu Ditingkatkan' : 'Aspek Perlu Ditingkatkan'" icon="solar:settings-minimalistic-bold-duotone" :option="choice.improvement" :height="360" :loading="loading.feedback" :empty="empty(fb?.improvement?.rows)" />
        <chart-card title="Cara Mendapatkan Pekerjaan" icon="solar:magnifer-zoom-in-bold-duotone" :option="choice.job_search" :height="360" :loading="loading.feedback" :empty="empty(fb?.job_search?.rows)" />
        <chart-card title="Alasan Memilih Pekerjaan" icon="solar:question-circle-bold-duotone" :option="choice.job_reason" :height="360" :loading="loading.feedback" :empty="empty(fb?.job_reason?.rows)" />
      </div>
      <div class="grid lg:grid-cols-2 gap-4">
        <a-card :bordered="false" title="Saran untuk Universitas">
          <a-empty v-if="!fb?.suggestions?.length" description="Belum ada saran" />
          <div class="grid gap-2 max-h-[480px] overflow-auto pr-1">
            <div v-for="(s, i) in fb?.suggestions || []" :key="i" class="rounded-lg border border-amber-100 p-3 bg-amber-50/30">
              <div class="text-sm whitespace-pre-line">“{{ s.text }}”</div>
              <div class="text-[11px] text-gray-400 mt-1">{{ s.prodi }} · lulus {{ s.year }}</div>
            </div>
          </div>
        </a-card>
        <a-card :bordered="false" title="Usulan Program Studi / Pelatihan Baru">
          <a-empty v-if="!fb?.new_prodi?.length" description="Belum ada usulan" />
          <div class="flex flex-wrap gap-2">
            <span v-for="(s, i) in fb?.new_prodi || []" :key="i" class="px-3 py-1.5 rounded-lg bg-orange-50 border border-orange-100 text-sm">{{ s.text }}</span>
          </div>
        </a-card>
      </div>
    </div>
  </div>
</template>
