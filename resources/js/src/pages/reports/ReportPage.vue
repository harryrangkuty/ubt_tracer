<script>
export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      f: { period_id: null, faculty_id: null, study_program_id: null, graduation_year: null },
      conclusion: '',
      loading: false,
      p: null,
    };
  },
  computed: {
    prodis() { return this.constant.prodis.filter((x) => !this.f.faculty_id || x.faculty_id === this.f.faculty_id); },
    alumniPeriods() { return this.constant.periods.filter((x) => x.stage !== 'user_survey'); },
    qs() {
      return new URLSearchParams(Object.entries(this.f).filter(([, v]) => v !== null && v !== '' && v !== undefined)).toString();
    },
    k() { return this.p?.overview?.kpi || {}; },
  },
  watch: { f: { deep: true, handler() { this.p = null; } } },
  methods: {
    url(base, extra = {}) {
      const q = new URLSearchParams(this.qs);
      Object.entries(extra).forEach(([a, b]) => b && q.set(a, b));
      return base + '?' + q.toString();
    },
    async preview() {
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'preview', ...this.f } });
        this.p = data;
      } catch (e) { this.$onAjaxError(e); } finally { this.loading = false; }
    },
    open(u) { window.open(u, '_blank'); },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:document-text-bold-duotone" :title="title" sub="Susun laporan tracer study (Pedoman BAB VI) tingkat prodi, fakultas, atau universitas dalam PDF, rekap indikator Excel, ekspor data mentah, dan format pelaporan Kemdiktisaintek." />

    <a-card :bordered="false" class="mb-4">
      <div class="section-title mb-3">1. Tentukan cakupan laporan</div>
      <div class="grid md:grid-cols-4 gap-3">
        <div><div class="text-xs font-bold mb-1">Periode survei</div><a-select v-model:value="f.period_id" allow-clear class="w-full" placeholder="Semua periode alumni" :options="alumniPeriods.map((x) => ({ value: x.id, label: x.name }))" /></div>
        <div><div class="text-xs font-bold mb-1">Fakultas</div><a-select v-model:value="f.faculty_id" allow-clear class="w-full" placeholder="Seluruh fakultas" :options="constant.faculties.map((x) => ({ value: x.id, label: x.name }))" @change="f.study_program_id = null" /></div>
        <div><div class="text-xs font-bold mb-1">Program studi</div><a-select v-model:value="f.study_program_id" allow-clear show-search option-filter-prop="label" class="w-full" placeholder="Seluruh prodi" :options="prodis.map((x) => ({ value: x.id, label: x.level + ' ' + x.name }))" /></div>
        <div class="flex items-end"><a-button type="primary" class="btn-brand w-full" :loading="loading" @click="preview"><Icon icon="solar:eye-bold" class="inline mr-1" /> Pratinjau Ringkasan</a-button></div>
      </div>
    </a-card>

    <div v-if="p" class="survey-card p-5 mb-4 ">
      <div class="flex items-center justify-between mb-3"><div class="section-title">Ringkasan · {{ p.scope_name }}</div><span class="text-xs text-gray-500">{{ p.period?.name || 'Semua periode' }}</span></div>
      <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-2 text-center">
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Populasi</div><b class="text-lg">{{ formatNumber(k.population) }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Responden</div><b class="text-lg">{{ formatNumber(k.submitted) }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Response rate</div><b class="text-lg" :class="k.response_rate >= k.target_rate ? 'text-teal-600' : 'text-rose-600'">{{ pct(k.response_rate) }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Bekerja</div><b class="text-lg">{{ pct(k.employed_rate) }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Masa tunggu</div><b class="text-lg">{{ k.avg_waiting ?? '-' }} bln</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Sesuai bidang</div><b class="text-lg">{{ pct(k.field_match_rate) }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Kepuasan</div><b class="text-lg">{{ p.satisfaction?.overall ?? '-' }}</b></div>
        <div class="soft-panel !p-3"><div class="text-[11px] text-gray-500">Skor pengguna</div><b class="text-lg">{{ p.employer?.overall ?? '-' }}</b></div>
      </div>
      <div v-if="p.competency?.rows?.length" class="text-sm mt-3 text-gray-600">
        Gap kompetensi terbesar:
        <a-tag v-for="r in [...p.competency.rows].filter((x) => x.gap !== null).sort((a, b) => a.gap - b.gap).slice(0, 3)" :key="r.key" color="red">{{ r.label }} ({{ r.gap }})</a-tag>
      </div>
    </div>

    <div class="section-title mb-3">2. Unduh laporan</div>
    <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-4">
      <div class="feature-card !p-5 flex flex-col">
        <div class="w-12 h-12 rounded-lg bg-rose-100 text-rose-600 grid place-items-center mb-3"><Icon icon="solar:file-text-bold-duotone" class="text-3xl" /></div>
        <div class="font-semibold mb-1">Laporan PDF</div>
        <div class="text-sm text-gray-500 mb-3 flex-1">Sistematika Pedoman BAB VI: pendahuluan, metodologi, profil responden, hasil, analisis, kepuasan pengguna, rekomendasi.</div>
        <a-textarea v-model:value="conclusion" :rows="3" placeholder="Kesimpulan & rekomendasi (opsional, dicetak di laporan)" class="mb-3" />
        <a-button type="primary" class="btn-brand" @click="open(url(constant.urls.pdf, { conclusion }))"><Icon icon="solar:printer-bold" class="inline mr-1" /> Buat PDF</a-button>
      </div>
      <div class="feature-card !p-5 flex flex-col">
        <div class="w-12 h-12 rounded-lg bg-teal-100 text-teal-600 grid place-items-center mb-3"><Icon icon="solar:document-add-bold-duotone" class="text-3xl" /></div>
        <div class="font-semibold mb-1">Rekap Indikator (Excel)</div>
        <div class="text-sm text-gray-500 mb-3 flex-1">Multi-sheet: ringkasan KPI, per prodi, status kerja, masa tunggu, kesesuaian, pendapatan, sektor, kepuasan, gap kompetensi.</div>
        <a-button class="btn-teal" @click="open(url(constant.urls.excel))"><Icon icon="solar:download-minimalistic-bold" class="inline mr-1" /> Unduh Excel</a-button>
      </div>
      <div class="feature-card !p-5 flex flex-col">
        <div class="w-12 h-12 rounded-lg bg-sky-100 text-sky-600 grid place-items-center mb-3"><Icon icon="solar:database-bold-duotone" class="text-3xl" /></div>
        <div class="font-semibold mb-1">Data Mentah</div>
        <div class="text-sm text-gray-500 mb-3 flex-1">Seluruh jawaban per kode pertanyaan (matriks dipecah per baris/kolom) untuk analisis lanjutan di SPSS / Excel. Wajib pilih periode.</div>
        <a-button class="btn-sky" :disabled="!f.period_id" @click="open(url(constant.urls.raw, { target: 'alumni' }))"><Icon icon="solar:download-minimalistic-bold" class="inline mr-1" /> Unduh Data Mentah</a-button>
      </div>
      <div class="feature-card !p-5 flex flex-col">
        <div class="w-12 h-12 rounded-lg bg-amber-100 text-amber-600 grid place-items-center mb-3"><Icon icon="solar:diploma-verified-bold-duotone" class="text-3xl" /></div>
        <div class="font-semibold mb-1">Format Dikti</div>
        <div class="text-sm text-gray-500 mb-3 flex-1">Kolom kuesioner wajib (kdptimsmh, kdpstmsmh, nimhsmsmh, f8, f502, f14, f1761–f1774, dst.) siap diunggah ke laman tracer Kemdiktisaintek. Pastikan kode PDDikti prodi sudah diisi.</div>
        <a-space v-if="constant.can_dikti">
          <a-button @click="open(url(constant.urls.dikti))">XLSX</a-button>
          <a-button @click="open(url(constant.urls.dikti, { format: 'csv' }))">CSV</a-button>
        </a-space>
        <a-tag v-else>Butuh izin report.dikti</a-tag>
      </div>
    </div>
  </div>
</template>
