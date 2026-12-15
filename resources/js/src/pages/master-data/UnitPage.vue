<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { search: null, unit_type: null, flag: null },
      syncing: false,
      count: { ...(this.constant.COUNT || {}) },
      columns: [
        { title: 'ID', dataIndex: 'id', width: 70, align: 'center' },
        { title: 'Kode', dataIndex: 'code', width: 110 },
        { title: 'Nama Unit', key: 'name' },
        { title: 'Tipe', dataIndex: 'type', width: 130 },
        { title: 'Induk', key: 'parent' },
        { title: 'Jenjang', dataIndex: 'level', width: 90, align: 'center' },
        { title: 'Penanda', key: 'flags', width: 190 },
        { title: 'Di Tracer', key: 'linked', width: 200 },
      ],
    };
  },
  computed: {
    typeOptions() { return (this.constant.TYPES || []).map((t) => ({ value: t, label: t })); },
  },
  mounted() { this.fetch(); },
  methods: {
    async sync() {
      this.syncing = true;
      try {
        const data = await this.post('sync', {}, 'Sinkron selesai.');
        if (data?.stat) {
          this.count = { ...this.count, total: data.stat.units, fakultas: data.stat.faculties, prodi: data.stat.study_programs };
          this.fetch(1);
        }
      } catch (_) {
        /* pesan sudah ditampilkan */
      } finally {
        this.syncing = false;
      }
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:structure-bold-duotone" :title="title" sub="Unit organisasi dari SI-DARA, sama seperti SIAKAD. Unit fakultas & prodi otomatis menjadi data Fakultas dan Program Studi di Tracer.">
      <a-popconfirm title="Ambil ulang unit dari SI-DARA dan perbarui fakultas & prodi?" ok-text="Sinkron" cancel-text="Batal" @confirm="sync">
        <a-button type="primary" class="btn-brand" :loading="syncing"><Icon icon="solar:refresh-circle-bold" class="inline mr-1" /> Sinkron dari SI-DARA</a-button>
      </a-popconfirm>
    </page-hero>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
      <stat-card label="Total Unit" :value="count.total" icon="solar:structure-bold-duotone" variant="amber" />
      <stat-card label="Fakultas" :value="count.fakultas" icon="solar:buildings-3-bold-duotone" variant="orange" />
      <stat-card label="Program Studi" :value="count.prodi" icon="solar:square-academic-cap-2-bold-duotone" variant="sky" />
      <stat-card label="Satuan Kerja" :value="count.satker" icon="solar:case-round-bold-duotone" variant="violet" />
    </div>

    <a-alert v-if="!count.total" type="warning" show-icon class="mb-4"
      message="Belum ada unit tersinkron."
      :description="`Klik Sinkron dari SI-DARA (mengambil ${constant.SIDARA_URL}/api/units) atau jalankan php artisan sidara:sync-units. Sampai itu, fakultas & prodi memakai data contoh.`" />

    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-segmented v-model:value="query.flag" :options="[{ label: 'Semua', value: null }, { label: 'Fakultas', value: 'fakultas' }, { label: 'Prodi', value: 'prodi' }, { label: 'Satker', value: 'satker' }]" @change="search" />
        <a-select v-model:value="query.unit_type" allow-clear placeholder="Semua tipe" class="min-w-[170px]" :options="typeOptions" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari kode / nama unit" class="max-w-xs" allow-clear @search="search" />
        <span v-if="constant.LAST_SYNC" class="ml-auto text-xs text-gray-500 self-center">Terakhir diperbarui: {{ constant.LAST_SYNC }}</span>
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1100 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'name'">
            <b>{{ record.name }}</b>
            <a-tag v-if="!record.is_active" class="ml-2">Nonaktif</a-tag>
            <div v-if="record.nim_label" class="text-xs text-gray-500">Label NIM: {{ record.nim_label }}</div>
          </template>
          <template v-else-if="column.key === 'parent'">
            <span v-if="record.parent_unit" class="text-gray-600">{{ record.parent_unit.name }}</span>
            <span v-else class="text-gray-400">-</span>
          </template>
          <template v-else-if="column.key === 'flags'">
            <a-tag v-if="record.is_fakultas" color="orange">Fakultas</a-tag>
            <a-tag v-if="record.is_prodi" color="blue">Prodi</a-tag>
            <a-tag v-if="record.is_satker" color="purple">Satker</a-tag>
          </template>
          <template v-else-if="column.key === 'linked'">
            <a-tag v-if="record.faculty" color="gold"><Icon icon="solar:buildings-3-bold" class="inline" /> {{ record.faculty.code }}</a-tag>
            <a-tag v-if="record.study_program" color="green"><Icon icon="solar:square-academic-cap-2-bold" class="inline" /> {{ record.study_program.level }} {{ record.study_program.name }}</a-tag>
            <span v-if="!record.faculty && !record.study_program && (record.is_fakultas || record.is_prodi)" class="text-xs text-red-500">belum tertaut, klik Sinkron</span>
          </template>
        </template>
      </a-table>
    </a-card>
  </div>
</template>
