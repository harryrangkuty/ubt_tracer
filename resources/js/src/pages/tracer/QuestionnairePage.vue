<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String },
  data() {
    return {
      query: { search: null, target: null },
      columns: [
        { title: 'No', key: 'no', width: 56, align: 'center' },
        { title: 'Kuesioner', key: 'title' },
        { title: 'Sasaran', key: 'target', width: 140 },
        { title: 'Struktur', key: 'structure', width: 170 },
        { title: 'Dipakai', key: 'usage', width: 160 },
        { title: 'Status', key: 'status', width: 100, align: 'center' },
        { title: 'Aksi', key: 'action', width: 200, align: 'center' },
      ],
    };
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, code: '', title: '', target: 'alumni', version: '1.0', description: '', intro_text: '', closing_text: '', is_active: true }; },
    async saveAndOpen() {
      this.saving = true;
      try {
        const { data } = await this.axios.post(this.writeRoute, { req: 'write', ...this.form });
        this.openNotification('Kuesioner tersimpan.', 'success');
        this.showForm = false;
        if (!this.form.id) window.location.href = '/questionnaires?req=builder&id=' + data.id;
        else this.fetch();
      } catch (e) {
        try { this.$onAjaxError(e); } catch (_) { /* */ }
      } finally { this.saving = false; }
    },
    async duplicate(r) {
      const data = await this.post('duplicate', { id: r.id }, 'Kuesioner berhasil diduplikasi.');
      window.location.href = '/questionnaires?req=builder&id=' + data.id;
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:clipboard-text-bold-duotone" :title="title" sub="Bangun kuesioner alumni & pengguna lulusan: bagian, beragam tipe pertanyaan, logika lompat (skip logic), indikator analisis, dan pemetaan kode Dikti.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Kuesioner Baru</a-button>
    </page-hero>
    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-segmented v-model:value="query.target" :options="[{ value: null, label: 'Semua' }, { value: 'alumni', label: 'Alumni' }, { value: 'employer', label: 'Pengguna Lulusan' }]" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari kode / judul" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1000 }" @change="onTableChange">
        <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'no'">{{ (pagination.current - 1) * pagination.pageSize + index + 1 }}</template>
          <template v-else-if="column.key === 'title'">
            <a :href="'/questionnaires?req=builder&id=' + record.id" class="font-bold">{{ record.title }}</a>
            <div class="text-xs text-gray-400">{{ record.code }} · versi {{ record.version || '-' }}</div>
          </template>
          <template v-else-if="column.key === 'target'"><a-tag :color="record.target === 'alumni' ? 'orange' : 'purple'">{{ record.target === 'alumni' ? 'Alumni' : 'Pengguna Lulusan' }}</a-tag></template>
          <template v-else-if="column.key === 'structure'">{{ record.sections_count }} bagian · {{ record.questions_count }} pertanyaan</template>
          <template v-else-if="column.key === 'usage'">{{ record.periods_count }} periode · {{ record.submitted_count }} respons</template>
          <template v-else-if="column.key === 'status'"><a-tag :color="record.is_active ? 'green' : 'default'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a :href="'/questionnaires?req=builder&id=' + record.id"><a-button size="small" type="primary" class="btn-brand"><Icon icon="solar:widget-add-bold" class="inline" /> Susun</a-button></a>
              <a :href="'/questionnaires/preview/' + record.id" target="_blank"><a-button size="small"><Icon icon="solar:eye-bold" /></a-button></a>
              <a-tooltip title="Duplikasi (untuk versi baru)"><a-button size="small" @click="duplicate(record)"><Icon icon="solar:copy-bold" /></a-button></a-tooltip>
              <a-popconfirm title="Hapus kuesioner ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-modal v-model:open="showForm" :title="form.id ? 'Ubah Kuesioner' : 'Kuesioner Baru'" :confirm-loading="saving" ok-text="Simpan & Susun" cancel-text="Batal" width="680px" @ok="saveAndOpen">
      <a-form layout="vertical" class="mt-3">
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Kode" :validate-status="errorOf('code') ? 'error' : ''" :help="errorOf('code')"><a-input v-model:value="form.code" placeholder="TS-ALUMNI-2026" /></a-form-item>
          <a-form-item label="Sasaran"><a-select v-model:value="form.target" :options="[{ value: 'alumni', label: 'Alumni' }, { value: 'employer', label: 'Pengguna Lulusan' }]" /></a-form-item>
          <a-form-item label="Versi"><a-input v-model:value="form.version" /></a-form-item>
        </div>
        <a-form-item label="Judul" :validate-status="errorOf('title') ? 'error' : ''" :help="errorOf('title')"><a-input v-model:value="form.title" /></a-form-item>
        <a-form-item label="Deskripsi singkat"><a-textarea v-model:value="form.description" :rows="2" /></a-form-item>
        <a-form-item label="Status"><a-switch v-model:checked="form.is_active" checked-children="Aktif" un-checked-children="Nonaktif" /></a-form-item>
      </a-form>
    </a-modal>
  </div>
</template>
