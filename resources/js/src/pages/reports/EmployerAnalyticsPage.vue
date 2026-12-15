<script>
import { donut, bar, radar, gauge } from '@/src/components/chart/chartTheme';

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      loading: true,
      f: { period_id: null, faculty_id: null, study_program_id: null },
      d: { kpi: {}, aspects: { rows: [] }, improvement: { rows: [] }, company_type: [], by_prodi: [], suggestions: [], recent: [] },
    };
  },
  computed: {
    prodis() { return this.constant.prodis.filter((p) => !this.f.faculty_id || p.faculty_id === this.f.faculty_id); },
    k() { return this.d.kpi || {}; },
    max() { return this.d.aspects?.question?.scale?.max || 4; },
    radarOpt() {
      const rows = this.d.aspects?.rows || [];
      return radar(rows.map((r) => ({ name: r.label.split('(')[0].trim(), max: this.max })), [{ name: 'Rata-rata', value: rows.map((r) => r.mean || 0) }]);
    },
    stackOpt() {
      const rows = this.d.aspects?.rows || [];
      const sc = this.d.aspects?.question?.scale || { min: 1, max: 4, labels: [] };
      const lv = [];
      for (let i = sc.min; i <= sc.max; i++) lv.push(i);
      const colors = ['#f43f5e', '#fcd34d', '#a3e635', '#14b8a6', '#0ea5e9'].slice(0, lv.length);
      return bar(rows.map((r) => r.label.split('(')[0].trim()), lv.map((v, i) => ({ name: sc.labels?.[i] || String(v), data: rows.map((r) => (r.n ? Math.round(((r.distribution?.[v] || 0) / r.n) * 1000) / 10 : 0)) })), { horizontal: true, stack: true, percent: true, max: 100, colors });
    },
    gaugeOpt() { return gauge(this.k.avg_score || 0, { max: this.max, suffix: '' }); },
    typeOpt() { return donut(this.d.company_type || []); },
    improveOpt() {
      const r = this.d.improvement?.rows || [];
      return bar(r.map((x) => x.name), [{ name: 'Instansi', data: r.map((x) => x.value), label: true }], { horizontal: true });
    },
    prodiOpt() {
      const r = this.d.by_prodi || [];
      return bar(r.map((x) => x.name), [{ name: 'Skor rata-rata', data: r.map((x) => x.score), label: true }], { horizontal: true, max: this.max });
    },
  },
  watch: { f: { deep: true, handler() { this.load(); } } },
  mounted() { this.load(); },
  methods: {
    async load() {
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'summary', ...this.f } });
        this.d = data;
      } catch (e) { this.$onAjaxError(e); } finally { this.loading = false; }
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:star-shine-bold-duotone" :title="title" sub="Penilaian instansi pengguna terhadap 7 aspek kinerja lulusan (etika, keahlian, bahasa asing, TI, komunikasi, kerja sama, pengembangan diri) sesuai Pedoman Bagian 5.3.">
      <a href="/pengguna-lulusan/umum" target="_blank"><a-button><Icon icon="solar:link-round-bold" class="inline mr-1" /> Formulir Umum</a-button></a>
    </page-hero>

    <div class="filter-bar mb-4">
      <a-select v-model:value="f.period_id" allow-clear placeholder="Semua periode" class="min-w-[240px]" :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" />
      <a-select v-model:value="f.faculty_id" allow-clear placeholder="Semua fakultas" class="w-44" :options="constant.faculties.map((x) => ({ value: x.id, label: x.name }))" @change="f.study_program_id = null" />
      <a-select v-model:value="f.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Prodi lulusan" class="w-56" :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" />
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
      <stat-card :loading="loading" label="Instansi diundang" :value="formatNumber(k.invited)" icon="solar:letter-bold-duotone" variant="amber" />
      <stat-card :loading="loading" label="Instansi menilai" :value="formatNumber(k.submitted)" icon="solar:buildings-2-bold-duotone" variant="violet" />
      <stat-card :loading="loading" label="Response rate" :value="pct(k.response_rate)" icon="solar:pie-chart-2-bold-duotone" variant="orange" />
      <stat-card :loading="loading" label="Skor rata-rata" :value="k.avg_score ? k.avg_score + ' / ' + max : '-'" icon="solar:star-bold-duotone" variant="teal" />
      <stat-card :loading="loading" label="Bersedia merekrut lagi" :value="pct(k.rehire_rate)" icon="solar:user-plus-bold-duotone" variant="sky" />
    </div>

    <div class="grid lg:grid-cols-[1fr_1.4fr] gap-4 mb-4">
      <chart-card title="Profil Kompetensi Lulusan" icon="solar:radar-2-bold-duotone" :option="radarOpt" :height="360" :loading="loading" :empty="!d.aspects?.rows?.some((r) => r.n)" />
      <chart-card title="Sebaran Penilaian per Aspek (%)" icon="solar:chart-square-bold-duotone" :option="stackOpt" :height="360" :loading="loading" :empty="!d.aspects?.rows?.some((r) => r.n)" />
    </div>

    <a-card :bordered="false" title="Ringkasan per Aspek" class="mb-4">
      <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-3">
        <div v-for="r in d.aspects?.rows || []" :key="r.key" class="soft-panel">
          <div class="text-xs font-bold text-gray-500">{{ r.key }}</div>
          <div class="font-semibold text-sm leading-snug min-h-[40px]">{{ r.label }}</div>
          <div class="flex items-end justify-between mt-2">
            <div class="text-2xl font-bold" :class="r.mean >= max - 1 ? 'text-teal-600' : 'text-orange-600'">{{ r.mean ?? '-' }}</div>
            <div class="text-xs text-gray-500">Baik + sangat baik <b>{{ pct(r.top_box) }}</b></div>
          </div>
          <div class="progress-track mt-1"><div class="progress-fill" :style="{ width: ((r.mean || 0) / max * 100) + '%' }"></div></div>
        </div>
      </div>
    </a-card>

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
      <chart-card title="Jenis Instansi Penilai" icon="solar:buildings-bold-duotone" :option="typeOpt" :loading="loading" :empty="!d.company_type?.length" />
      <chart-card title="Aspek yang Perlu Ditingkatkan" icon="solar:settings-minimalistic-bold-duotone" :option="improveOpt" :loading="loading" :empty="!d.improvement?.rows?.some((x) => x.value)" />
      <chart-card title="Skor per Prodi Lulusan" icon="solar:ranking-bold-duotone" :option="prodiOpt" :loading="loading" :empty="!d.by_prodi?.length" />
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
      <a-card :bordered="false" title="Saran dari Pengguna Lulusan">
        <a-empty v-if="!d.suggestions?.length" description="Belum ada saran" />
        <div class="grid gap-2 max-h-[420px] overflow-auto">
          <div v-for="(s, i) in d.suggestions" :key="i" class="rounded-lg border border-amber-100 p-3 bg-amber-50/30 text-sm">“{{ s.text }}” <div class="text-[11px] text-gray-400 mt-1">{{ s.prodi || 'Prodi tidak diketahui' }}</div></div>
        </div>
      </a-card>
      <a-card :bordered="false" title="Penilaian Terbaru">
        <a-empty v-if="!d.recent?.length" description="Belum ada" />
        <div v-for="r in d.recent" :key="r.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100 last:border-0">
          <div class="w-9 h-9 rounded-lg grid place-items-center bg-violet-100 text-violet-600"><Icon icon="solar:buildings-2-bold-duotone" class="text-xl" /></div>
          <div class="flex-1 min-w-0"><div class="font-semibold truncate">{{ r.employer?.company_name }}</div><div class="text-xs text-gray-500 truncate">{{ r.employer?.contact_name }} · menilai {{ r.alumni?.name || '-' }}</div></div>
          <b class="text-orange-600">{{ r.employer_score ?? '-' }}</b>
        </div>
      </a-card>
    </div>
  </div>
</template>
