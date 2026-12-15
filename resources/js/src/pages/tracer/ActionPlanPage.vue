<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { period_id: null, study_program_id: null, category: null, status: null, search: null },
      summary: {},
      columns: [
        { title: 'Masalah & Rencana', key: 'issue', width: 360 },
        { title: 'Kategori', key: 'category', width: 170 },
        { title: 'Prodi / Periode', key: 'scope', width: 190 },
        { title: 'PIC & Tenggat', key: 'pic', width: 170 },
        { title: 'Progres', key: 'progress', width: 170 },
        { title: 'Aksi', key: 'action', width: 100, align: 'center', fixed: 'right' },
      ],
    };
  },
  mounted() { this.reload(); },
  methods: {
    reload() { this.fetch(1); },
    afterFetch() { this.loadSummary(); },
    async loadSummary() {
      const { data } = await this.axios.get(this.readRoute, { params: { req: 'summary', ...this.query } });
      this.summary = data;
    },
    defaultForm() { return { id: null, tracer_period_id: this.query.period_id, study_program_id: this.query.study_program_id, category: 'kurikulum', issue: '', plan: '', target: '', indicator: '', pic: '', due_date: null, status: 'planned', progress: 0, evidence: '' }; },
    statusColor(s) { return { planned: 'blue', in_progress: 'orange', done: 'green', cancelled: 'default' }[s]; },
    overdue(r) { return r.due_date && !['done', 'cancelled'].includes(r.status) && this.dayjs(r.due_date).isBefore(this.dayjs(), 'day'); },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:route-bold-duotone" :title="title" sub="Tindak lanjut hasil tracer study (Pedoman BAB VI 6.3): perbaikan kurikulum, pengembangan dosen, kerja sama industri, dan layanan karier, lengkap dengan PIC, target, dan bukti.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah RTL</a-button>
    </page-hero>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
      <stat-card label="Total RTL" :value="summary.total ?? '-'" icon="solar:list-check-bold-duotone" variant="amber" />
      <stat-card label="Direncanakan" :value="summary.planned ?? '-'" icon="solar:calendar-bold-duotone" variant="sky" />
      <stat-card label="Berjalan" :value="summary.in_progress ?? '-'" icon="solar:running-round-bold-duotone" variant="orange" />
      <stat-card label="Selesai" :value="summary.done ?? '-'" icon="solar:check-circle-bold-duotone" variant="teal" :foot="`Rata-rata progres ${summary.avg_progress ?? 0}%`" />
      <stat-card label="Lewat Tenggat" :value="summary.overdue ?? '-'" icon="solar:alarm-bold-duotone" variant="rose" />
    </div>

    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-select v-model:value="query.period_id" allow-clear placeholder="Periode" class="w-56" :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" @change="reload" />
        <a-select v-model:value="query.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Prodi" class="w-52" :options="constant.prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" @change="reload" />
        <a-select v-model:value="query.category" allow-clear placeholder="Kategori" class="w-56" :options="Object.entries(constant.categories).map(([v, l]) => ({ value: v, label: l }))" @change="reload" />
        <a-select v-model:value="query.status" allow-clear placeholder="Status" class="w-36" :options="Object.entries(constant.statuses).map(([v, l]) => ({ value: v, label: l }))" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari masalah / rencana / PIC" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1150 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'issue'">
            <div class="font-semibold text-gray-800">{{ record.issue }}</div>
            <div class="text-xs text-gray-500 mt-0.5"><Icon icon="solar:arrow-right-linear" class="inline text-orange-500" /> {{ record.plan }}</div>
            <div v-if="record.target" class="text-[11px] text-teal-700 mt-0.5">Target: {{ record.target }}</div>
          </template>
          <template v-else-if="column.key === 'category'"><a-tag color="gold">{{ constant.categories[record.category] }}</a-tag></template>
          <template v-else-if="column.key === 'scope'"><div class="text-sm">{{ record.study_program ? record.study_program.level + ' ' + record.study_program.name : 'Tingkat universitas' }}</div><div class="text-xs text-gray-400">{{ record.period?.name }}</div></template>
          <template v-else-if="column.key === 'pic'">
            <div class="text-sm">{{ record.pic || '-' }}</div>
            <div class="text-xs" :class="overdue(record) ? 'text-rose-600 font-bold' : 'text-gray-500'">{{ record.due_date ? dayjs(record.due_date).format('DD MMM YYYY') : 'tanpa tenggat' }}{{ overdue(record) ? ' · terlambat' : '' }}</div>
          </template>
          <template v-else-if="column.key === 'progress'">
            <a-tag :color="statusColor(record.status)">{{ constant.statuses[record.status] }}</a-tag>
            <div class="flex items-center gap-2 mt-1"><div class="progress-track flex-1"><div class="progress-fill" :style="{ width: record.progress + '%' }"></div></div><span class="text-xs font-bold">{{ record.progress }}%</span></div>
          </template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus RTL ini?" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah RTL' : 'Rencana Tindak Lanjut Baru'" width="640" destroy-on-close>
      <a-form layout="vertical">
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Periode tracer"><a-select v-model:value="form.tracer_period_id" allow-clear :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" /></a-form-item>
          <a-form-item label="Program studi" extra="Kosongkan untuk tingkat universitas"><a-select v-model:value="form.study_program_id" allow-clear show-search option-filter-prop="label" :options="constant.prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" /></a-form-item>
        </div>
        <a-form-item label="Kategori" :validate-status="errorOf('category') ? 'error' : ''" :help="errorOf('category')"><a-select v-model:value="form.category" :options="Object.entries(constant.categories).map(([v, l]) => ({ value: v, label: l }))" /></a-form-item>
        <a-form-item label="Identifikasi masalah (temuan tracer)" :validate-status="errorOf('issue') ? 'error' : ''" :help="errorOf('issue')"><a-textarea v-model:value="form.issue" :rows="2" placeholder="mis. Gap kompetensi bahasa asing -1.5 (kebutuhan > penguasaan)" /></a-form-item>
        <a-form-item label="Rencana perbaikan" :validate-status="errorOf('plan') ? 'error' : ''" :help="errorOf('plan')"><a-textarea v-model:value="form.plan" :rows="3" /></a-form-item>
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Target capaian"><a-input v-model:value="form.target" /></a-form-item>
          <a-form-item label="Indikator keberhasilan"><a-input v-model:value="form.indicator" /></a-form-item>
          <a-form-item label="Penanggung jawab (PIC)"><a-input v-model:value="form.pic" /></a-form-item>
          <a-form-item label="Tenggat"><a-date-picker :value="form.due_date ? dayjs(form.due_date) : null" class="w-full" format="DD MMM YYYY" @update:value="(d) => form.due_date = d ? d.format('YYYY-MM-DD') : null" /></a-form-item>
          <a-form-item label="Status"><a-select v-model:value="form.status" :options="Object.entries(constant.statuses).map(([v, l]) => ({ value: v, label: l }))" /></a-form-item>
          <a-form-item label="Progres (%)"><a-slider v-model:value="form.progress" :min="0" :max="100" :step="5" /></a-form-item>
        </div>
        <a-form-item label="Bukti / tautan dokumen"><a-textarea v-model:value="form.evidence" :rows="2" placeholder="Tautan notulen, SK, dokumen kurikulum, dll." /></a-form-item>
      </a-form>
      <template #footer><div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div></template>
    </a-drawer>
  </div>
</template>
