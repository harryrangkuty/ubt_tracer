<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { search: null, faculty_id: null },
      columns: [
        { title: 'No', key: 'no', width: 60, align: 'center' },
        { title: 'Kode', dataIndex: 'code', width: 90 },
        { title: 'Kode PDDikti', dataIndex: 'dikti_code', width: 120 },
        { title: 'Program Studi', key: 'name' },
        { title: 'Fakultas', key: 'faculty', width: 110 },
        { title: 'Unit SI-DARA', key: 'unit', width: 130 },
        { title: 'Akreditasi', dataIndex: 'accreditation', width: 110 },
        { title: 'Kaprodi', dataIndex: 'head_name' },
        { title: 'Alumni', dataIndex: 'alumni_count', width: 90, align: 'center' },
        { title: 'Aksi', key: 'action', width: 110, align: 'center' },
      ],
    };
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, unit_id: null, faculty_id: null, code: '', dikti_code: '', name: '', level: 'S1', normal_semesters: 8, accreditation: '', head_name: '', is_active: true }; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:square-academic-cap-bold-duotone" :title="title" sub="Program studi beserta kode PDDikti (wajib diisi untuk ekspor format Dikti / kdpstmsmh).">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah Prodi</a-button>
    </page-hero>
    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-select v-model:value="query.faculty_id" allow-clear placeholder="Semua fakultas" class="min-w-[200px]" :options="constant.faculties.map((f) => ({ value: f.id, label: f.name }))" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari kode / nama" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1000 }" @change="onTableChange">
        <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'no'">{{ (pagination.current - 1) * pagination.pageSize + index + 1 }}</template>
          <template v-else-if="column.key === 'name'"><b>{{ record.level }} {{ record.name }}</b><a-tag v-if="!record.is_active" class="ml-2">Nonaktif</a-tag></template>
          <template v-else-if="column.key === 'faculty'"><a-tag color="orange">{{ record.faculty?.code }}</a-tag></template>
          <template v-else-if="column.key === 'unit'"><a-tooltip v-if="record.unit" :title="record.unit.name"><a-tag color="blue">#{{ record.unit.id }}</a-tag></a-tooltip><a-tag v-else>manual</a-tag></template>
          <template v-else-if="column.dataIndex === 'dikti_code'"><span v-if="record.dikti_code">{{ record.dikti_code }}</span><a-tag v-else color="red">belum diisi</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus program studi ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)">
                <a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button>
              </a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-modal v-model:open="showForm" :title="form.id ? 'Ubah Program Studi' : 'Tambah Program Studi'" :confirm-loading="saving" ok-text="Simpan" cancel-text="Batal" width="640px" @ok="save()">
      <a-form layout="vertical" class="mt-3">
        <a-form-item label="Unit SI-DARA" extra="Alumni yang login SSO dipetakan ke prodi lewat unit ini (unit_id di SI-DARA)." :validate-status="errorOf('unit_id') ? 'error' : ''" :help="errorOf('unit_id')">
          <a-select v-model:value="form.unit_id" allow-clear show-search option-filter-prop="label" placeholder="Tidak ditautkan" :options="(constant.units || []).map((u) => ({ value: u.id, label: `${u.name}${u.code ? ' (' + u.code + ')' : ''}` }))" />
        </a-form-item>
        <a-form-item label="Fakultas" :validate-status="errorOf('faculty_id') ? 'error' : ''" :help="errorOf('faculty_id')">
          <a-select v-model:value="form.faculty_id" :options="constant.faculties.map((f) => ({ value: f.id, label: f.name }))" placeholder="Pilih fakultas" />
        </a-form-item>
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Kode Internal" :validate-status="errorOf('code') ? 'error' : ''" :help="errorOf('code')"><a-input v-model:value="form.code" /></a-form-item>
          <a-form-item label="Kode PDDikti"><a-input v-model:value="form.dikti_code" placeholder="mis. 14201" /></a-form-item>
          <a-form-item label="Jenjang"><a-select v-model:value="form.level" :options="constant.levels.map((l) => ({ value: l, label: l }))" /></a-form-item>
        </div>
        <a-form-item label="Nama Program Studi" :validate-status="errorOf('name') ? 'error' : ''" :help="errorOf('name')"><a-input v-model:value="form.name" /></a-form-item>
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Masa Studi Normal (smt)"><a-input-number v-model:value="form.normal_semesters" :min="1" :max="20" class="w-full" /></a-form-item>
          <a-form-item label="Akreditasi"><a-input v-model:value="form.accreditation" placeholder="Unggul / Baik Sekali" /></a-form-item>
          <a-form-item label="Status"><a-switch v-model:checked="form.is_active" checked-children="Aktif" un-checked-children="Nonaktif" /></a-form-item>
        </div>
        <a-form-item label="Nama Kaprodi"><a-input v-model:value="form.head_name" /></a-form-item>
      </a-form>
    </a-modal>
  </div>
</template>
