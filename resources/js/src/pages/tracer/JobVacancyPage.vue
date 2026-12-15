<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String },
  data() {
    return {
      columns: [
        { title: 'Lowongan', key: 'title', width: 280 },
        { title: 'Tipe', dataIndex: 'employment_type', width: 120 },
        { title: 'Lokasi', dataIndex: 'location', width: 150 },
        { title: 'Batas', dataIndex: 'deadline', width: 130 },
        { title: 'Status', key: 'status', width: 100, align: 'center' },
        { title: 'Aksi', key: 'action', width: 110, align: 'center' },
      ],
      types: ['Penuh Waktu', 'Paruh Waktu', 'Kontrak', 'Magang', 'Freelance'],
    };
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, title: '', company_name: '', location: '', employment_type: 'Penuh Waktu', salary_range: '', description: '', apply_url: '', deadline: null, is_active: true }; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:case-minimalistic-bold-duotone" :title="title" sub="Informasi lowongan kerja untuk alumni, tampil di halaman depan dan portal alumni sebagai nilai tambah agar alumni rutin berkunjung." >
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah Lowongan</a-button>
    </page-hero>
    <a-card :bordered="false">
      <a-input-search v-model:value="query.search" placeholder="Cari lowongan / perusahaan" class="max-w-xs mb-3" allow-clear @search="search" />
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 900 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'title'"><b>{{ record.title }}</b><div class="text-xs text-gray-500">{{ record.company_name }} {{ record.salary_range ? '· ' + record.salary_range : '' }}</div></template>
          <template v-else-if="column.dataIndex === 'deadline'">{{ record.deadline ? dayjs(record.deadline).format('DD MMM YYYY') : '-' }}</template>
          <template v-else-if="column.key === 'status'"><a-tag :color="record.is_active ? 'green' : 'default'">{{ record.is_active ? 'Tayang' : 'Arsip' }}</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus lowongan?" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>
    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah Lowongan' : 'Lowongan Baru'" width="620" destroy-on-close>
      <a-form layout="vertical">
        <a-form-item label="Posisi" :validate-status="errorOf('title') ? 'error' : ''" :help="errorOf('title')"><a-input v-model:value="form.title" /></a-form-item>
        <a-form-item label="Perusahaan" :validate-status="errorOf('company_name') ? 'error' : ''" :help="errorOf('company_name')"><a-input v-model:value="form.company_name" /></a-form-item>
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Lokasi"><a-input v-model:value="form.location" /></a-form-item>
          <a-form-item label="Tipe"><a-select v-model:value="form.employment_type" :options="types.map((t) => ({ value: t, label: t }))" /></a-form-item>
          <a-form-item label="Kisaran gaji"><a-input v-model:value="form.salary_range" placeholder="Rp 5-7 jt" /></a-form-item>
          <a-form-item label="Batas lamaran"><a-date-picker :value="form.deadline ? dayjs(form.deadline) : null" class="w-full" format="DD MMM YYYY" @update:value="(d) => form.deadline = d ? d.format('YYYY-MM-DD') : null" /></a-form-item>
        </div>
        <a-form-item label="Tautan lamaran" :validate-status="errorOf('apply_url') ? 'error' : ''" :help="errorOf('apply_url')"><a-input v-model:value="form.apply_url" placeholder="https://" /></a-form-item>
        <a-form-item label="Deskripsi & persyaratan"><a-textarea v-model:value="form.description" :rows="6" /></a-form-item>
        <a-form-item label="Tayangkan"><a-switch v-model:checked="form.is_active" /></a-form-item>
      </a-form>
      <template #footer><div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div></template>
    </a-drawer>
  </div>
</template>
