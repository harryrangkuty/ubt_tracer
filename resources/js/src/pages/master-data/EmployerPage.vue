<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String },
  data() {
    return {
      query: { search: null, is_partner: null },
      columns: [
        { title: 'No', key: 'no', width: 56, align: 'center' },
        { title: 'Instansi', key: 'company', width: 260 },
        { title: 'Jenis / Sektor', key: 'type', width: 200 },
        { title: 'Kontak Penilai', key: 'contact', width: 220 },
        { title: 'Lokasi', key: 'loc', width: 160 },
        { title: 'Survei', dataIndex: 'surveys_count', width: 80, align: 'center' },
        { title: 'Skor', dataIndex: 'avg_score', width: 80, align: 'center' },
        { title: 'Aksi', key: 'action', width: 120, align: 'center', fixed: 'right' },
      ],
      types: ['Instansi Pemerintah', 'BUMN / BUMD', 'Perusahaan Swasta', 'Rumah Sakit / Klinik', 'Lembaga Pendidikan', 'Organisasi Non-Profit / LSM', 'Wiraswasta / Usaha Sendiri', 'Lainnya'],
      detail: null,
      detailOpen: false,
    };
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, company_name: '', company_type: null, sector: '', scale: null, address: '', city: '', province: '', website: '', contact_name: '', contact_position: '', email: '', phone: '', is_partner: false, notes: '' }; },
    async openDetail(r) {
      this.detailOpen = true; this.detail = null;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'detail', id: r.id } });
        this.detail = data;
      } catch (e) { this.$onAjaxError(e); }
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:buildings-2-bold-duotone" :title="title" sub="Instansi / perusahaan tempat alumni bekerja. Data atasan terisi otomatis dari Bagian G kuesioner alumni, dan dipakai untuk survei kepuasan pengguna lulusan.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah Instansi</a-button>
    </page-hero>
    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-select v-model:value="query.is_partner" allow-clear placeholder="Semua instansi" class="w-44" :options="[{ value: 1, label: 'Mitra kerja sama' }, { value: 0, label: 'Bukan mitra' }]" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari instansi / kontak / kota" class="max-w-xs" allow-clear @search="search" />
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1200 }" @change="onTableChange">
        <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'no'">{{ (pagination.current - 1) * pagination.pageSize + index + 1 }}</template>
          <template v-else-if="column.key === 'company'"><a class="font-semibold" @click="openDetail(record)">{{ record.company_name }}</a> <a-tag v-if="record.is_partner" color="gold">Mitra</a-tag></template>
          <template v-else-if="column.key === 'type'"><div class="text-xs">{{ record.company_type || '-' }}</div><div class="text-xs text-gray-400">{{ record.sector }}</div></template>
          <template v-else-if="column.key === 'contact'"><div class="text-sm">{{ record.contact_name || '-' }} <span class="text-xs text-gray-400">{{ record.contact_position }}</span></div><div class="text-xs text-gray-500">{{ record.email }} {{ record.phone }}</div></template>
          <template v-else-if="column.key === 'loc'">{{ [record.city, record.province].filter(Boolean).join(', ') || '-' }}</template>
          <template v-else-if="column.dataIndex === 'avg_score'"><b v-if="record.avg_score" class="text-orange-600">{{ Number(record.avg_score).toFixed(2) }}</b><span v-else>-</span></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="openDetail(record)"><Icon icon="solar:eye-bold" /></a-button>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus instansi ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah Instansi' : 'Tambah Instansi'" width="680" destroy-on-close>
      <a-form layout="vertical">
        <a-form-item label="Nama Instansi / Perusahaan" :validate-status="errorOf('company_name') ? 'error' : ''" :help="errorOf('company_name')"><a-input v-model:value="form.company_name" /></a-form-item>
        <div class="grid md:grid-cols-2 gap-x-3">
          <a-form-item label="Jenis Instansi"><a-select v-model:value="form.company_type" allow-clear :options="types.map((t) => ({ value: t, label: t }))" /></a-form-item>
          <a-form-item label="Sektor / Bidang Usaha"><a-input v-model:value="form.sector" /></a-form-item>
          <a-form-item label="Skala"><a-select v-model:value="form.scale" allow-clear :options="['Lokal', 'Nasional', 'Multinasional'].map((t) => ({ value: t, label: t }))" /></a-form-item>
          <a-form-item label="Website"><a-input v-model:value="form.website" /></a-form-item>
          <a-form-item label="Kota"><a-input v-model:value="form.city" /></a-form-item>
          <a-form-item label="Provinsi"><a-input v-model:value="form.province" /></a-form-item>
          <a-form-item label="Alamat" class="md:col-span-2"><a-textarea v-model:value="form.address" :rows="2" /></a-form-item>
        </div>
        <div class="section-title mb-3">Kontak Penilai (Atasan Alumni)</div>
        <div class="grid md:grid-cols-2 gap-x-3">
          <a-form-item label="Nama"><a-input v-model:value="form.contact_name" /></a-form-item>
          <a-form-item label="Jabatan"><a-input v-model:value="form.contact_position" /></a-form-item>
          <a-form-item label="Email" :validate-status="errorOf('email') ? 'error' : ''" :help="errorOf('email')"><a-input v-model:value="form.email" /></a-form-item>
          <a-form-item label="No. HP / WhatsApp"><a-input v-model:value="form.phone" /></a-form-item>
          <a-form-item label="Mitra Kerja Sama"><a-switch v-model:checked="form.is_partner" /></a-form-item>
          <a-form-item label="Catatan" class="md:col-span-2"><a-textarea v-model:value="form.notes" :rows="2" /></a-form-item>
        </div>
      </a-form>
      <template #footer><div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div></template>
    </a-drawer>

    <a-drawer v-model:open="detailOpen" :title="detail?.model?.company_name || 'Detail Instansi'" width="640">
      <div v-if="!detail" class="skeleton h-40"></div>
      <template v-else>
        <a-descriptions :column="1" size="small" bordered class="mb-4">
          <a-descriptions-item label="Jenis">{{ detail.model.company_type || '-' }} · {{ detail.model.sector || '-' }}</a-descriptions-item>
          <a-descriptions-item label="Penilai">{{ detail.model.contact_name || '-' }} ({{ detail.model.contact_position || '-' }})</a-descriptions-item>
          <a-descriptions-item label="Kontak">{{ detail.model.email || '-' }} · {{ detail.model.phone || '-' }}</a-descriptions-item>
          <a-descriptions-item label="Alamat">{{ detail.model.address || '-' }} {{ detail.model.city }}</a-descriptions-item>
        </a-descriptions>
        <div class="section-title mb-2">Riwayat Penilaian</div>
        <a-empty v-if="!detail.responses.length" description="Belum ada penilaian" />
        <div v-for="r in detail.responses" :key="r.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100 text-sm">
          <Icon icon="solar:user-check-bold-duotone" class="text-2xl text-teal-500" />
          <div class="flex-1"><div class="font-semibold">{{ r.alumni?.name || 'Alumni (tidak teridentifikasi)' }}</div><div class="text-xs text-gray-500">{{ r.period?.name }} · {{ r.status === 'submitted' ? 'Terkirim' : 'Draf' }}</div></div>
          <b class="text-orange-600">{{ r.employer_score ?? '-' }}</b>
        </div>
      </template>
    </a-drawer>
  </div>
</template>
