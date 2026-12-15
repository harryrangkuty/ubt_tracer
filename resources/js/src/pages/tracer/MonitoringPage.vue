<script>
import { bar, line, gauge } from '@/src/components/chart/chartTheme';

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      loading: true,
      period_id: this.constant.periods.find((p) => p.status === 'open')?.id || this.constant.periods[0]?.id || null,
      d: { kpi: {}, monthly: [], faculties: [], prodis: [] },
      view: 'prodi',
      columns: [
        { title: 'Program Studi', dataIndex: 'name', width: 240, sorter: (a, b) => a.name.localeCompare(b.name) },
        { title: 'Fak.', dataIndex: 'faculty', width: 80 },
        { title: 'Populasi', dataIndex: 'population', width: 100, align: 'right', sorter: (a, b) => a.population - b.population },
        { title: 'Diundang', dataIndex: 'invited', width: 100, align: 'right' },
        { title: 'Mengisi', dataIndex: 'submitted', width: 100, align: 'right', sorter: (a, b) => a.submitted - b.submitted },
        { title: 'Response Rate', dataIndex: 'response_rate', width: 240, sorter: (a, b) => a.response_rate - b.response_rate, defaultSortOrder: 'ascend' },
        { title: 'Kekurangan', key: 'gap', width: 120, align: 'right' },
      ],
    };
  },
  computed: {
    k() { return this.d.kpi || {}; },
    target() { return this.k.target_rate || 30; },
    behind() { return (this.d.prodis || []).filter((p) => !p.on_target && p.population > 0).length; },
    prodiChart() {
      const r = [...(this.d.prodis || [])].sort((a, b) => b.response_rate - a.response_rate);
      return bar(r.map((x) => x.name), [{ name: 'Response rate', data: r.map((x) => ({ value: x.response_rate, itemStyle: { color: x.response_rate >= this.target ? '#14b8a6' : x.response_rate >= this.constant.dikti_min ? '#f59e0b' : '#f43f5e' } })), label: true }], { horizontal: true, percent: true, max: 100, markLine: { value: this.target, label: 'Target ' + this.target + '%' } });
    },
    facultyChart() {
      const r = this.d.faculties || [];
      return bar(r.map((x) => x.code || x.name), [
        { name: 'Populasi', data: r.map((x) => x.population) },
        { name: 'Diundang', data: r.map((x) => x.invited) },
        { name: 'Mengisi', data: r.map((x) => x.submitted) },
      ]);
    },
    trend() { return line((this.d.monthly || []).map((x) => this.dayjs(x.month + '-01').format('MMM YY')), [{ name: 'Respons', data: (this.d.monthly || []).map((x) => x.value) }]); },
    g() { return gauge(this.k.response_rate || 0, { target: this.target }); },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'summary', period_id: this.period_id } });
        this.d = data;
      } catch (e) { this.$onAjaxError(e); } finally { this.loading = false; }
    },
    gap(r) { return Math.max(0, Math.ceil((this.target / 100) * r.population) - r.submitted); },
    rateClass(r) { return r >= this.target ? 'text-teal-600' : r >= this.constant.dikti_min ? 'text-amber-600' : 'text-rose-600'; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:pulse-2-bold-duotone" :title="title" :sub="`Pantau capaian pengisian per fakultas & program studi terhadap target ${target}% (minimal Dikti ${constant.dikti_min}%). Prioritaskan pengingat untuk prodi berwarna merah.`">
      <a-select v-model:value="period_id" class="min-w-[260px]" :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" @change="load" />
      <a :href="'/invitations?period_id=' + period_id"><a-button type="primary" class="btn-brand"><Icon icon="solar:bell-bing-bold" class="inline mr-1" /> Kirim Pengingat</a-button></a>
    </page-hero>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
      <stat-card :loading="loading" label="Populasi" :value="formatNumber(k.population)" icon="solar:users-group-rounded-bold-duotone" variant="amber" />
      <stat-card :loading="loading" label="Diundang" :value="formatNumber(k.invited)" icon="solar:letter-bold-duotone" variant="sky" />
      <stat-card :loading="loading" label="Mengisi" :value="formatNumber(k.submitted)" icon="solar:clipboard-check-bold-duotone" variant="teal" :foot="`${formatNumber(k.valid)} valid`" />
      <stat-card :loading="loading" label="Response Rate" :value="pct(k.response_rate)" icon="solar:pie-chart-2-bold-duotone" variant="orange" :foot="`Target ${target}%`" />
      <stat-card :loading="loading" label="Prodi di bawah target" :value="behind" icon="solar:danger-triangle-bold-duotone" variant="rose" :foot="`dari ${d.prodis?.length || 0} prodi`" />
    </div>

    <div class="grid lg:grid-cols-[320px_1fr] gap-4 mb-4">
      <chart-card title="Capaian Total" icon="solar:target-bold-duotone" :option="g" :height="240" :loading="loading" />
      <chart-card title="Respons Masuk per Bulan" icon="solar:graph-new-up-bold-duotone" :option="trend" :height="240" :loading="loading" />
    </div>

    <a-card :bordered="false">
      <template #title>
        <div class="pill-tabs">
          <span class="pill" :class="{ 'is-active': view === 'prodi' }" @click="view = 'prodi'"><Icon icon="solar:list-bold-duotone" /> Tabel Prodi</span>
          <span class="pill" :class="{ 'is-active': view === 'chart' }" @click="view = 'chart'"><Icon icon="solar:chart-bold-duotone" /> Grafik Prodi</span>
          <span class="pill" :class="{ 'is-active': view === 'faculty' }" @click="view = 'faculty'"><Icon icon="solar:buildings-bold-duotone" /> Fakultas</span>
        </div>
      </template>
      <a-table v-if="view === 'prodi'" :columns="columns" :data-source="d.prodis" :loading="loading" row-key="id" size="middle" :pagination="false" :scroll="{ x: 1000 }">
        <template #bodyCell="{ column, record }">
          <template v-if="column.dataIndex === 'faculty'"><a-tag color="orange">{{ record.faculty }}</a-tag></template>
          <template v-else-if="column.dataIndex === 'response_rate'">
            <div class="flex items-center gap-2">
              <div class="progress-track flex-1 relative"><div class="progress-fill" :style="{ width: Math.min(100, record.response_rate) + '%', background: record.on_target ? '#14b8a6' : undefined }"></div>
                <div class="absolute top-0 bottom-0 w-0.5 bg-rose-500" :style="{ left: target + '%' }"></div></div>
              <b class="w-14 text-right" :class="rateClass(record.response_rate)">{{ pct(record.response_rate) }}</b>
            </div>
          </template>
          <template v-else-if="column.key === 'gap'"><span v-if="gap(record)" class="text-rose-600 font-semibold">{{ gap(record) }} org</span><Icon v-else icon="solar:check-circle-bold" class="text-teal-500 text-lg inline" /></template>
        </template>
      </a-table>
      <v-chart v-else-if="view === 'chart'" :option="prodiChart" autoresize :style="{ height: Math.max(300, (d.prodis?.length || 0) * 34) + 'px' }" />
      <div v-else class="grid lg:grid-cols-2 gap-4">
        <v-chart :option="facultyChart" autoresize style="height: 320px" />
        <div class="grid gap-2 content-start">
          <div v-for="f in d.faculties" :key="f.id" class="soft-panel flex items-center gap-3">
            <div class="flex-1"><div class="font-bold">{{ f.name }}</div><div class="text-xs text-gray-500">{{ f.submitted }} / {{ f.population }} alumni · {{ f.invited }} diundang</div></div>
            <b class="text-xl" :class="rateClass(f.response_rate)">{{ pct(f.response_rate) }}</b>
          </div>
        </div>
      </div>
    </a-card>
  </div>
</template>
