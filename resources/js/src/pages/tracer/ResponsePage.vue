<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { target: 'alumni', period_id: null, faculty_id: null, study_program_id: null, status: null, is_valid: null, employment_status: null, source: null, search: null },
      columns: [
        { title: 'Responden', key: 'who', width: 250 },
        { title: 'Periode', key: 'period', width: 200 },
        { title: 'Status Kerja', key: 'job', width: 220 },
        { title: 'Progres', key: 'progress', width: 150 },
        { title: 'Validitas', key: 'valid', width: 110, align: 'center' },
        { title: 'Sumber', key: 'source', width: 100, align: 'center' },
        { title: 'Aksi', key: 'action', width: 120, align: 'center', fixed: 'right' },
      ],
      detailOpen: false,
      detail: null,
      entryOpen: false,
      entry: { period_id: null, alumni_id: null, notes: '' },
      entryData: null,
      alumniOptions: [],
      entryKey: 1,
    };
  },
  computed: {
    prodis() { return this.constant.prodis.filter((p) => !this.query.faculty_id || p.faculty_id === this.query.faculty_id); },
    periods() { return this.constant.periods.filter((p) => (this.query.target === 'employer') === (p.stage === 'user_survey')); },
    alumniPeriods() { return this.constant.periods.filter((p) => p.stage !== 'user_survey'); },
    exportUrl() {
      const q = new URLSearchParams(Object.entries(this.query).filter(([, v]) => v !== null && v !== '' && v !== undefined));
      return this.constant.urls.excel + '?' + q.toString();
    },
  },
  mounted() {
    this.fetch();
    const id = new URLSearchParams(window.location.search).get('id');
    if (id) this.openDetail({ id });
  },
  methods: {
    downloadRaw() {
      if (!this.query.period_id) return this.openNotification('Pilih periode dulu untuk ekspor data mentah.', 'warning');
      window.location.href = this.exportUrl;
    },
    switchTarget() { this.query.period_id = null; this.query.employment_status = null; this.search(); },
    async openDetail(r) {
      this.detailOpen = true; this.detail = null;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'detail', id: r.id } });
        this.detail = data;
      } catch (e) { this.$onAjaxError(e); }
    },
    async setValid(v) {
      await this.post('validity', { id: this.detail.model.id, is_valid: v, notes: this.detail.model.notes }, 'Validitas diperbarui.');
      this.detail.model.is_valid = v;
      this.fetch();
    },
    async reopen() {
      await this.post('reopen', { id: this.detail.model.id }, 'Respons dibuka kembali (status draf) agar dapat diperbaiki responden.');
      this.detailOpen = false;
      this.fetch();
    },
    async searchAlumni(s) {
      const { data } = await this.axios.get('/alumni/read', { params: { req: 'search', search: s } });
      this.alumniOptions = data.map((a) => ({ value: a.id, label: `${a.nim} · ${a.name} (${a.graduation_year})` }));
    },
    openEntry() {
      this.entry = { period_id: this.query.target === 'alumni' ? this.query.period_id : null, alumni_id: null, notes: '' };
      this.entryData = null;
      this.entryOpen = true;
      this.searchAlumni('');
    },
    async loadEntry() {
      if (!this.entry.period_id || !this.entry.alumni_id) return;
      this.entryData = null;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'entry_schema', ...this.entry } });
        this.entryData = data;
        this.entryKey++;
      } catch (e) { this.$onAjaxError(e); }
    },
    onEntrySubmitted() {
      this.openNotification('Entri manual tersimpan sebagai respons terkirim.', 'success');
      this.fetch();
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:clipboard-check-bold-duotone" :title="title" sub="Seluruh isian kuesioner: pantau draf & kiriman, periksa jawaban, tandai validitas (progres > 50% otomatis valid), dan entri manual dari kuesioner cetak / wawancara telepon.">
      <a-button @click="downloadRaw"><Icon icon="solar:file-download-bold" class="inline mr-1" /> Data Mentah (Excel)</a-button>
      <a-button type="primary" class="btn-brand" @click="openEntry"><Icon icon="solar:keyboard-bold" class="inline mr-1" /> Entri Manual</a-button>
    </page-hero>

    <div class="filter-bar mb-4">
      <a-segmented v-model:value="query.target" :options="[{ value: 'alumni', label: 'Alumni' }, { value: 'employer', label: 'Pengguna Lulusan' }]" @change="switchTarget" />
      <a-select v-model:value="query.period_id" allow-clear placeholder="Semua periode" class="min-w-[220px]" :options="periods.map((p) => ({ value: p.id, label: p.name }))" @change="search" />
      <a-select v-model:value="query.faculty_id" allow-clear placeholder="Fakultas" class="w-36" :options="constant.faculties.map((f) => ({ value: f.id, label: f.code }))" @change="query.study_program_id = null; search()" />
      <a-select v-model:value="query.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Prodi" class="w-52" :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" @change="search" />
      <a-select v-model:value="query.status" allow-clear placeholder="Status isian" class="w-36" :options="[{ value: 'submitted', label: 'Terkirim' }, { value: 'draft', label: 'Draf' }]" @change="search" />
      <a-select v-model:value="query.is_valid" allow-clear placeholder="Validitas" class="w-32" :options="[{ value: 1, label: 'Valid' }, { value: 0, label: 'Tidak valid' }]" @change="search" />
      <a-select v-if="query.target === 'alumni'" v-model:value="query.employment_status" allow-clear placeholder="Status kerja" class="w-40" :options="Object.entries(constant.employment).map(([v, l]) => ({ value: v, label: l }))" @change="search" />
      <a-input-search v-model:value="query.search" placeholder="Cari nama / NIM / instansi" class="max-w-[240px]" allow-clear @search="search" />
    </div>

    <a-card :bordered="false">
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1150 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'who'">
            <a class="font-semibold" @click="openDetail(record)">{{ record.target === 'employer' ? (record.employer?.company_name || '-') : record.alumni?.name }}</a>
            <div class="text-xs text-gray-500">
              <template v-if="record.target === 'employer'">menilai {{ record.alumni?.name || '-' }}</template>
              <template v-else>{{ record.alumni?.nim }} · {{ record.study_program?.level }} {{ record.study_program?.name }} · {{ record.graduation_year }}</template>
            </div>
          </template>
          <template v-else-if="column.key === 'period'"><div class="text-sm">{{ record.period?.name }}</div><div class="text-xs text-gray-400">{{ record.submitted_at ? 'Dikirim ' + dayjs(record.submitted_at).format('DD MMM YYYY HH:mm') : 'Diperbarui ' + dayjs(record.updated_at).format('DD MMM HH:mm') }}</div></template>
          <template v-else-if="column.key === 'job'">
            <template v-if="record.target === 'employer'"><span class="text-sm">Skor rata-rata <b class="text-orange-600">{{ record.employer_score ?? '-' }}</b></span></template>
            <template v-else>
              <a-tag v-if="record.employment_status" :color="employmentColor(record.employment_status)">{{ employmentLabel(record.employment_status) }}</a-tag>
              <div class="text-xs text-gray-500 truncate">{{ record.company_name }}{{ record.waiting_months !== null && record.waiting_months !== undefined ? ' · tunggu ' + record.waiting_months + ' bln' : '' }}</div>
            </template>
          </template>
          <template v-else-if="column.key === 'progress'">
            <div class="flex items-center gap-2"><div class="progress-track flex-1"><div class="progress-fill" :style="{ width: record.progress + '%' }"></div></div><span class="text-xs font-bold">{{ record.progress }}%</span></div>
            <a-tag :color="record.status === 'submitted' ? 'green' : 'orange'" class="mt-1">{{ record.status === 'submitted' ? 'Terkirim' : 'Draf' }}</a-tag>
          </template>
          <template v-else-if="column.key === 'valid'"><a-tag :color="record.is_valid ? 'green' : 'red'">{{ record.is_valid ? 'Valid' : 'Tidak' }}</a-tag></template>
          <template v-else-if="column.key === 'source'"><a-tag :color="record.source === 'manual' ? 'purple' : 'blue'">{{ record.source === 'manual' ? 'Manual' : 'Online' }}</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="openDetail(record)"><Icon icon="solar:eye-bold" /></a-button>
              <a-popconfirm title="Hapus respons ini beserta jawabannya?" ok-text="Hapus" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <!-- DETAIL -->
    <a-drawer v-model:open="detailOpen" title="Detail Jawaban" width="min(920px, 100vw)">
      <div v-if="!detail" class="grid gap-3"><div class="skeleton h-24"></div><div class="skeleton h-72"></div></div>
      <template v-else>
        <div class="page-hero !p-4 mb-4">
          <div class="relative flex flex-wrap items-center gap-4">
            <div class="flex-1 min-w-0">
              <div class="text-lg font-semibold">{{ detail.model.target === 'employer' ? detail.model.employer?.company_name : detail.model.alumni?.name }}</div>
              <div class="text-sm opacity-80">{{ detail.model.period?.name }} · {{ detail.model.alumni?.nim }} {{ detail.model.alumni?.study_program?.full_name }}</div>
              <div class="text-xs opacity-70 mt-1">Progres {{ detail.model.progress }}% · {{ detail.model.source === 'manual' ? 'Entri manual oleh ' + (detail.model.entered_by?.name || '-') : 'Online' }} · {{ detail.model.submitted_at ? 'dikirim ' + filterDateTime(detail.model.submitted_at) : 'draf' }}</div>
            </div>
            <a-space wrap>
              <a-button v-if="!detail.model.is_valid" size="small" class="btn-teal" @click="setValid(true)">Tandai Valid</a-button>
              <a-button v-else size="small" danger @click="setValid(false)">Tandai Tidak Valid</a-button>
              <a-popconfirm v-if="detail.model.status === 'submitted'" title="Buka kembali agar responden dapat memperbaiki jawaban?" @confirm="reopen"><a-button size="small">Buka Kembali</a-button></a-popconfirm>
            </a-space>
          </div>
        </div>
        <div v-if="detail.model.target === 'alumni'" class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4 text-sm">
          <div class="soft-panel !p-3"><div class="text-xs text-gray-500">Status</div><b>{{ employmentLabel(detail.model.employment_status) }}</b></div>
          <div class="soft-panel !p-3"><div class="text-xs text-gray-500">Masa tunggu</div><b>{{ detail.model.waiting_range || '-' }}</b></div>
          <div class="soft-panel !p-3"><div class="text-xs text-gray-500">Kesesuaian bidang</div><b>{{ detail.model.field_match || '-' }}</b></div>
          <div class="soft-panel !p-3"><div class="text-xs text-gray-500">Pendapatan</div><b>{{ detail.model.income_range || '-' }}</b></div>
        </div>
        <a-form-item label="Catatan validasi" class="mb-4"><a-textarea v-model:value="detail.model.notes" :rows="2" placeholder="Catatan pemeriksa (opsional)" /></a-form-item>
        <answer-viewer :schema="detail.schema" :answers="detail.answers" />
      </template>
    </a-drawer>

    <!-- ENTRI MANUAL -->
    <a-drawer v-model:open="entryOpen" title="Entri Manual Kuesioner Alumni" width="min(1180px, 100vw)" destroy-on-close>
      <div class="soft-panel mb-4 text-sm">Untuk memasukkan jawaban dari kuesioner cetak, wawancara telepon, atau responden yang kesulitan mengisi online (Pedoman BAB V). Respons tercatat dengan sumber <b>Manual</b>.</div>
      <div class="grid md:grid-cols-[1fr_1fr_auto] gap-3 mb-4 items-end">
        <div><div class="text-xs font-bold mb-1">Periode</div><a-select v-model:value="entry.period_id" class="w-full" placeholder="Pilih periode" :options="alumniPeriods.map((p) => ({ value: p.id, label: p.name }))" /></div>
        <div><div class="text-xs font-bold mb-1">Alumni</div><a-select v-model:value="entry.alumni_id" show-search :filter-option="false" class="w-full" placeholder="Cari NIM / nama" :options="alumniOptions" @search="searchAlumni" /></div>
        <a-button type="primary" class="btn-brand" :disabled="!entry.period_id || !entry.alumni_id" @click="loadEntry">Muat Kuesioner</a-button>
      </div>
      <a-alert v-if="entryData?.status === 'submitted'" type="info" show-icon class="!mb-3" message="Alumni ini sudah memiliki respons terkirim. Menyimpan akan menimpa jawaban sebelumnya." />
      <survey-renderer v-if="entryData" :key="entryKey" :schema="entryData.schema" :initial-answers="entryData.answers" :prefill="entryData.prefill"
        :save-url="writeRoute" :extra-payload="{ manual: 1, period_id: entry.period_id, alumni_id: entry.alumni_id, notes: entry.notes }"
        :autosave="false" :show-intro="false" submit-label="Simpan sebagai Terkirim" @submitted="onEntrySubmitted">
        <template #done-actions><a-button @click="entryOpen = false">Tutup</a-button></template>
      </survey-renderer>
    </a-drawer>
  </div>
</template>
