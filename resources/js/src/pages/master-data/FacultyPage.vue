<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      columns: [
        { title: 'No', key: 'no', width: 60, align: 'center' },
        { title: 'Kode', dataIndex: 'code', width: 110 },
        { title: 'Nama Fakultas', dataIndex: 'name' },
        { title: 'Unit SI-DARA', key: 'unit', width: 150 },
        { title: 'Dekan', dataIndex: 'dean_name' },
        { title: 'Prodi', dataIndex: 'study_programs_count', width: 90, align: 'center' },
        { title: 'Status', key: 'status', width: 100, align: 'center' },
        { title: 'Aksi', key: 'action', width: 110, align: 'center' },
      ],
    };
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, unit_id: null, code: '', name: '', dean_name: '', color: '#f59e0b', is_active: true }; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:buildings-3-bold-duotone" :title="title" sub="Data fakultas sebagai unit agregasi laporan tracer study tingkat fakultas.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah Fakultas</a-button>
    </page-hero>
    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-input-search v-model:value="query.search" placeholder="Cari kode / nama" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" @change="onTableChange">
        <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'no'">{{ (pagination.current - 1) * pagination.pageSize + index + 1 }}</template>
          <template v-else-if="column.dataIndex === 'code'"><span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full" :style="{ background: record.color || '#f59e0b' }"></span><b>{{ record.code }}</b></span></template>
          <template v-else-if="column.key === 'unit'"><a-tag v-if="record.unit" color="blue">#{{ record.unit.id }} {{ record.unit.code }}</a-tag><a-tag v-else>manual</a-tag></template>
          <template v-else-if="column.key === 'status'"><a-tag :color="record.is_active ? 'green' : 'default'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus fakultas ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)">
                <a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button>
              </a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-modal v-model:open="showForm" :title="form.id ? 'Ubah Fakultas' : 'Tambah Fakultas'" :confirm-loading="saving" ok-text="Simpan" cancel-text="Batal" @ok="save()">
      <a-form layout="vertical" class="mt-3">
        <a-form-item label="Unit SI-DARA" extra="Fakultas hasil sinkron unit SI-DARA sudah tertaut otomatis." :validate-status="errorOf('unit_id') ? 'error' : ''" :help="errorOf('unit_id')">
          <a-select v-model:value="form.unit_id" allow-clear show-search option-filter-prop="label" placeholder="Tidak ditautkan" :options="(constant.units || []).map((u) => ({ value: u.id, label: `${u.name}${u.code ? ' (' + u.code + ')' : ''}` }))" />
        </a-form-item>
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Kode" :validate-status="errorOf('code') ? 'error' : ''" :help="errorOf('code')"><a-input v-model:value="form.code" /></a-form-item>
          <a-form-item label="Nama Fakultas" class="col-span-2" :validate-status="errorOf('name') ? 'error' : ''" :help="errorOf('name')"><a-input v-model:value="form.name" /></a-form-item>
        </div>
        <a-form-item label="Nama Dekan"><a-input v-model:value="form.dean_name" /></a-form-item>
        <div class="grid grid-cols-2 gap-x-3">
          <a-form-item label="Warna Grafik"><input type="color" v-model="form.color" class="w-16 h-9 rounded-lg border border-amber-200" /></a-form-item>
          <a-form-item label="Status"><a-switch v-model:checked="form.is_active" checked-children="Aktif" un-checked-children="Nonaktif" /></a-form-item>
        </div>
      </a-form>
    </a-modal>
  </div>
</template>
