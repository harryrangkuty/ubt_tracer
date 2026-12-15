<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { search: null, status: null },
      dates: null,
      columns: [
        { title: 'Periode', key: 'name', width: 280 },
        { title: 'Sasaran Lulusan', key: 'cohort', width: 140 },
        { title: 'Jadwal', key: 'schedule', width: 200 },
        { title: 'Response Rate', key: 'rate', width: 230 },
        { title: 'Status', key: 'status', width: 120, align: 'center' },
        { title: 'Aksi', key: 'action', width: 200, align: 'center', fixed: 'right' },
      ],
      stageInfo: {
        exit_survey: 'Saat wisuda / yudisium (data dasar & kontak).',
        pre_tracer: 'Sebelum lulus (mahasiswa tingkat akhir).',
        tracer_1: '±1 tahun setelah lulus.',
        tracer_2: '±2 tahun setelah lulus (format Dikti).',
        user_survey: 'Survei kepuasan pengguna lulusan / atasan.',
      },
    };
  },
  computed: {
    qOptions() {
      const target = this.form.stage === 'user_survey' ? 'employer' : 'alumni';
      return (this.constant.questionnaires || []).filter((q) => q.target === target).map((q) => ({ value: q.id, label: q.title }));
    },
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() {
      const y = new Date().getFullYear();
      return { id: null, name: '', stage: 'tracer_1', year: y, questionnaire_id: null, graduation_year_from: y - 1, graduation_year_to: y - 1, start_date: null, end_date: null, target_response_rate: this.constant.target_rate || 30, reminder_interval_days: 7, description: '', status: 'draft', allow_public_access: true };
    },
    create() {
      this.resetValidation();
      this.form = this.defaultForm();
      this.dates = null;
      this.showForm = true;
    },
    edit(r) {
      this.resetValidation();
      this.form = { ...this.defaultForm(), ...this.lodash.pick(r, Object.keys(this.defaultForm())) };
      this.dates = r.start_date ? [this.dayjs(r.start_date), this.dayjs(r.end_date)] : null;
      this.showForm = true;
    },
    onDates(v) {
      this.form.start_date = v ? v[0].format('YYYY-MM-DD') : null;
      this.form.end_date = v ? v[1].format('YYYY-MM-DD') : null;
    },
    onStage(s) {
      const y = this.form.year;
      if (s === 'tracer_1') { this.form.graduation_year_from = y - 1; this.form.graduation_year_to = y - 1; }
      if (s === 'tracer_2') { this.form.graduation_year_from = y - 2; this.form.graduation_year_to = y - 2; }
      if (['exit_survey', 'pre_tracer'].includes(s)) { this.form.graduation_year_from = y; this.form.graduation_year_to = y; }
      if (s === 'user_survey') { this.form.graduation_year_from = null; this.form.graduation_year_to = null; }
      if (!this.form.name) this.form.name = `${this.constant.stages[s]} ${y}`;
      this.form.questionnaire_id = this.qOptions[0]?.value || null;
    },
    async setStatus(r, status) {
      await this.post('status', { id: r.id, status }, 'Status periode diperbarui.');
      this.fetch();
    },
    statusMeta(s) { return { draft: ['default', 'Draf'], open: ['green', 'Dibuka'], closed: ['red', 'Ditutup'] }[s] || ['default', s]; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:calendar-mark-bold-duotone" :title="title" sub="Atur tahapan tracer study (exit survey, tracer 1-2 tahun, survei pengguna), kohort lulusan, jadwal, dan target response rate.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Periode Baru</a-button>
    </page-hero>
    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-segmented v-model:value="query.status" :options="[{ value: null, label: 'Semua' }, { value: 'open', label: 'Dibuka' }, { value: 'draft', label: 'Draf' }, { value: 'closed', label: 'Ditutup' }]" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari periode" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1150 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'name'">
            <div class="font-bold">{{ record.name }}</div>
            <div class="flex flex-wrap gap-1 mt-1"><a-tag color="orange">{{ record.stage_label }}</a-tag><span class="text-xs text-gray-500">{{ record.questionnaire?.title }}</span></div>
          </template>
          <template v-else-if="column.key === 'cohort'">
            <span v-if="record.graduation_year_from">{{ record.graduation_year_from }}{{ record.graduation_year_to !== record.graduation_year_from ? ' – ' + record.graduation_year_to : '' }}</span>
            <span v-else class="text-gray-400">-</span>
            <div v-if="record.allow_public_access" class="text-[11px] text-teal-600">Akses terbuka</div>
          </template>
          <template v-else-if="column.key === 'schedule'">
            <div class="text-sm">{{ dayjs(record.start_date).format('DD MMM YYYY') }} – {{ dayjs(record.end_date).format('DD MMM YYYY') }}</div>
            <div class="text-xs text-gray-500">Pengingat tiap {{ record.reminder_interval_days }} hari</div>
          </template>
          <template v-else-if="column.key === 'rate'">
            <div class="flex justify-between text-xs mb-1"><span>{{ record.submitted_count }} / {{ record.population }} · {{ record.invitations_count }} undangan</span><b :class="record.response_rate >= record.target_response_rate ? 'text-teal-600' : 'text-orange-600'">{{ pct(record.response_rate) }}</b></div>
            <div class="progress-track relative"><div class="progress-fill" :style="{ width: Math.min(100, record.response_rate) + '%' }"></div>
              <div class="absolute top-0 bottom-0 w-0.5 bg-rose-500" :style="{ left: record.target_response_rate + '%' }"></div></div>
            <div class="text-[11px] text-gray-400 mt-0.5">Target {{ record.target_response_rate }}%</div>
          </template>
          <template v-else-if="column.key === 'status'">
            <a-dropdown>
              <a-tag :color="statusMeta(record.status)[0]" class="cursor-pointer">{{ statusMeta(record.status)[1] }} <Icon icon="solar:alt-arrow-down-linear" class="inline" /></a-tag>
              <template #overlay>
                <a-menu>
                  <a-menu-item v-for="s in ['draft', 'open', 'closed']" :key="s" @click="setStatus(record, s)">{{ statusMeta(s)[1] }}</a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
          </template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a :href="'/invitations?period_id=' + record.id"><a-button size="small"><Icon icon="solar:letter-bold" class="inline" /> Undangan</a-button></a>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus periode ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah Periode' : 'Periode Survei Baru'" width="640" destroy-on-close>
      <a-form layout="vertical">
        <a-form-item label="Tahap survei" :extra="stageInfo[form.stage]">
          <a-radio-group v-model:value="form.stage" button-style="solid" class="flex flex-wrap" @change="onStage(form.stage)">
            <a-radio-button v-for="(l, k) in constant.stages" :key="k" :value="k">{{ l }}</a-radio-button>
          </a-radio-group>
        </a-form-item>
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Nama periode" class="col-span-2" :validate-status="errorOf('name') ? 'error' : ''" :help="errorOf('name')"><a-input v-model:value="form.name" /></a-form-item>
          <a-form-item label="Tahun pelaksanaan"><a-input-number v-model:value="form.year" class="w-full" :min="2000" :max="2100" /></a-form-item>
        </div>
        <a-form-item label="Kuesioner" :validate-status="errorOf('questionnaire_id') ? 'error' : ''" :help="errorOf('questionnaire_id')"><a-select v-model:value="form.questionnaire_id" :options="qOptions" placeholder="Pilih kuesioner" /></a-form-item>
        <div v-if="form.stage !== 'user_survey'" class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Tahun lulus dari"><a-input-number v-model:value="form.graduation_year_from" class="w-full" /></a-form-item>
          <a-form-item label="Tahun lulus sampai" :validate-status="errorOf('graduation_year_to') ? 'error' : ''" :help="errorOf('graduation_year_to')"><a-input-number v-model:value="form.graduation_year_to" class="w-full" /></a-form-item>
        </div>
        <a-form-item label="Jadwal pengisian" :validate-status="errorOf('start_date') || errorOf('end_date') ? 'error' : ''" :help="errorOf('start_date') || errorOf('end_date')">
          <a-range-picker v-model:value="dates" class="w-full" format="DD MMM YYYY" @change="onDates" />
        </a-form-item>
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Target response rate (%)" extra="Pedoman: min. 30% (Dikti min. 20%)"><a-input-number v-model:value="form.target_response_rate" :min="1" :max="100" class="w-full" /></a-form-item>
          <a-form-item label="Interval pengingat (hari)"><a-input-number v-model:value="form.reminder_interval_days" :min="1" :max="60" class="w-full" /></a-form-item>
        </div>
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Status"><a-select v-model:value="form.status" :options="[{ value: 'draft', label: 'Draf' }, { value: 'open', label: 'Dibuka' }, { value: 'closed', label: 'Ditutup' }]" /></a-form-item>
          <a-form-item label="Akses terbuka" extra="Alumni sesuai kohort bisa mengisi tanpa undangan / formulir umum pengguna"><a-switch v-model:checked="form.allow_public_access" /></a-form-item>
        </div>
        <a-form-item label="Keterangan"><a-textarea v-model:value="form.description" :rows="3" /></a-form-item>
      </a-form>
      <template #footer><div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div></template>
    </a-drawer>
  </div>
</template>
