<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      query: { search: null, faculty_id: null, study_program_id: null, graduation_year: null, employment_status: null, responded: null },
      columns: [
        { title: 'No', key: 'no', width: 56, align: 'center' },
        { title: 'NIM', dataIndex: 'nim', width: 120, sorter: true },
        { title: 'Nama', dataIndex: 'name', sorter: true, width: 220 },
        { title: 'Program Studi', key: 'prodi', width: 200 },
        { title: 'Lulus', dataIndex: 'graduation_year', width: 80, sorter: true, align: 'center' },
        { title: 'IPK', dataIndex: 'gpa', width: 70, sorter: true, align: 'center' },
        { title: 'Kontak', key: 'contact', width: 210 },
        { title: 'Status Kerja', key: 'employment', width: 170 },
        { title: 'Terakhir Mengisi', dataIndex: 'last_responded_at', width: 140, sorter: true },
        { title: 'Aksi', key: 'action', width: 120, align: 'center', fixed: 'right' },
      ],
      detail: null,
      detailOpen: false,
      pulling: false,
      syncing: false,
    };
  },
  computed: {
    prodis() { return this.constant.prodis.filter((p) => !this.query.faculty_id || p.faculty_id === this.query.faculty_id); },
    exportUrl() {
      const q = new URLSearchParams(Object.entries(this.query).filter(([, v]) => v !== null && v !== '' && v !== undefined));
      return this.constant.urls.excel + '?' + q.toString();
    },
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() {
      return { id: null, study_program_id: null, nim: '', name: '', gender: null, birth_place: '', birth_date: null, email: '', phone: '', address: '', city: '', province: '', nationality: 'WNI', entry_year: null, graduation_date: null, graduation_year: new Date().getFullYear(), gpa: null, nik: '', npwp: '', thesis_title: '', linkedin: '', is_contactable: true, notes: '' };
    },
    async openDetail(row) {
      this.detailOpen = true;
      this.detail = null;
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'detail', id: row.id } });
        this.detail = data;
      } catch (e) { this.$onAjaxError(e); }
    },
    copy(text) {
      navigator.clipboard?.writeText(text);
      this.openNotification('Tautan disalin ke clipboard.', 'success');
    },
    // Action ala SIAKAD: tarik semua alumni (type 4) dari SI-DARA, dan sinkronkan alumni yang sudah ada
    async runSync(req) {
      const key = req === 'sync-all' ? 'pulling' : 'syncing';
      this[key] = true;
      try {
        const { data } = await this.axios.post(this.writeRoute, { req });
        this.openNotification(data.message || 'Selesai.', data.success ? 'success' : 'warning');
        this.fetch(1);
      } catch (e) { this.$onAjaxError(e); } finally { this[key] = false; }
    },
    statusColor(s) { return { submitted: 'green', draft: 'orange' }[s] || 'default'; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:users-group-two-rounded-bold-duotone" :title="title" sub="Basis data alumni (populasi tracer study), ditarik dari SI-DARA (akun alumni type 4) dan dilengkapi kontak. Alumni masuk portal dengan akun SI-DARA (NIM).">
      <a :href="exportUrl"><a-button class="btn-teal"><Icon icon="solar:file-download-bold" class="inline mr-1" /> Ekspor</a-button></a>
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Tambah</a-button>
    </page-hero>

    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3">
        <a-select v-model:value="query.faculty_id" allow-clear placeholder="Fakultas" class="w-44" :options="constant.faculties.map((f) => ({ value: f.id, label: f.code }))" @change="query.study_program_id = null; search()" />
        <a-select v-model:value="query.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Program studi" class="w-56" :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" @change="search" />
        <a-select v-model:value="query.graduation_year" allow-clear placeholder="Tahun lulus" class="w-32" :options="[{ value: 'kosong', label: 'Belum ada' }, ...constant.years.map((y) => ({ value: y, label: y }))]" @change="search" />
        <a-select v-model:value="query.employment_status" allow-clear placeholder="Status kerja" class="w-40" :options="Object.entries(constant.employment).map(([v, l]) => ({ value: v, label: l }))" @change="search" />
        <a-select v-model:value="query.responded" allow-clear placeholder="Pengisian" class="w-36" :options="[{ value: 'ya', label: 'Sudah mengisi' }, { value: 'tidak', label: 'Belum mengisi' }]" @change="search" />
        <a-input-search v-model:value="query.search" placeholder="Cari NIM / nama / email / instansi" class="max-w-xs" allow-clear @search="search" />
        <a-popconfirm title="Tarik semua akun alumni (type 4) dari SI-DARA? Alumni baru akan dibuat, yang sudah ada diperbarui." ok-text="Tarik" cancel-text="Batal" @confirm="runSync('sync-all')">
          <a-button type="primary" danger :loading="pulling" class="flex items-center justify-center">Tarik Semua Alumni dari Pusat Data</a-button>
        </a-popconfirm>
        <a-button type="primary" class="btn-brown flex items-center justify-center" :loading="syncing" @click="runSync('sync')">Sinkronisasi ke Pusat Data</a-button>
      </div>
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1500 }" @change="onTableChange">
        <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'no'">{{ (pagination.current - 1) * pagination.pageSize + index + 1 }}</template>
          <template v-else-if="column.dataIndex === 'graduation_year'"><span v-if="record.graduation_year">{{ record.graduation_year }}</span><a-tag v-else color="orange">belum ada</a-tag></template>
          <template v-else-if="column.dataIndex === 'name'"><span class="inline-flex items-center gap-2"><img v-if="record.photo" :src="record.photo" class="w-7 h-7 rounded-full object-cover" alt="" @error="(e) => (e.target.style.display = 'none')" /><a class="font-semibold" @click="openDetail(record)">{{ record.name }}</a><a-tag v-if="record.sso_id" color="blue" class="!text-[10px]">SSO</a-tag></span><div class="text-xs text-gray-400">{{ record.gender === 'L' ? 'Laki-laki' : record.gender === 'P' ? 'Perempuan' : '' }}</div></template>
          <template v-else-if="column.key === 'prodi'"><a-tag color="orange" class="!mr-1">{{ record.study_program?.faculty?.code }}</a-tag>{{ record.study_program?.level }} {{ record.study_program?.name }}</template>
          <template v-else-if="column.key === 'contact'">
            <div class="text-xs leading-5"><div v-if="record.email"><Icon icon="solar:letter-linear" class="inline text-amber-500" /> {{ record.email }}</div><div v-if="record.phone"><Icon icon="solar:phone-linear" class="inline text-amber-500" /> {{ record.phone }}</div></div>
          </template>
          <template v-else-if="column.key === 'employment'">
            <a-tag v-if="record.employment_status" :color="employmentColor(record.employment_status)">{{ employmentLabel(record.employment_status) }}</a-tag>
            <div v-if="record.current_company" class="text-xs text-gray-500 truncate">{{ record.current_company }}</div>
          </template>
          <template v-else-if="column.dataIndex === 'last_responded_at'">
            <span v-if="record.last_responded_at" class="text-xs">{{ filterDateTime(record.last_responded_at) }}</span>
            <a-tag v-else>Belum</a-tag>
          </template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="openDetail(record)"><Icon icon="solar:eye-bold" /></a-button>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus data alumni ini?" ok-text="Hapus" cancel-text="Batal" @confirm="remove(record.id)">
                <a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button>
              </a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <!-- FORM -->
    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah Data Alumni' : 'Tambah Alumni'" width="720" destroy-on-close>
      <a-form layout="vertical">
        <div class="section-title mb-3">Data Akademik</div>
        <div class="grid md:grid-cols-2 gap-x-3">
          <a-form-item label="NIM" :validate-status="errorOf('nim') ? 'error' : ''" :help="errorOf('nim')"><a-input v-model:value="form.nim" /></a-form-item>
          <a-form-item label="Program Studi" :validate-status="errorOf('study_program_id') ? 'error' : ''" :help="errorOf('study_program_id')">
            <a-select v-model:value="form.study_program_id" show-search option-filter-prop="label" :options="constant.prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" />
          </a-form-item>
          <a-form-item label="Nama Lengkap" class="md:col-span-2" :validate-status="errorOf('name') ? 'error' : ''" :help="errorOf('name')"><a-input v-model:value="form.name" /></a-form-item>
          <a-form-item label="Tahun Masuk"><a-input-number v-model:value="form.entry_year" class="w-full" :min="1980" :max="2100" /></a-form-item>
          <a-form-item label="Tahun Lulus" :validate-status="errorOf('graduation_year') ? 'error' : ''" :help="errorOf('graduation_year')"><a-input-number v-model:value="form.graduation_year" class="w-full" :min="1980" :max="2100" /></a-form-item>
          <a-form-item label="Tanggal Lulus / Yudisium"><a-date-picker :value="form.graduation_date ? dayjs(form.graduation_date) : null" class="w-full" format="DD-MM-YYYY" @update:value="(d) => form.graduation_date = d ? d.format('YYYY-MM-DD') : null" /></a-form-item>
          <a-form-item label="IPK" :validate-status="errorOf('gpa') ? 'error' : ''" :help="errorOf('gpa')"><a-input-number v-model:value="form.gpa" class="w-full" :min="0" :max="4" :step="0.01" /></a-form-item>
          <a-form-item label="Judul Skripsi / Tugas Akhir" class="md:col-span-2"><a-input v-model:value="form.thesis_title" /></a-form-item>
        </div>
        <div class="section-title mb-3">Data Pribadi & Kontak</div>
        <div class="grid md:grid-cols-2 gap-x-3">
          <a-form-item label="Jenis Kelamin"><a-radio-group v-model:value="form.gender"><a-radio value="L">Laki-laki</a-radio><a-radio value="P">Perempuan</a-radio></a-radio-group></a-form-item>
          <a-form-item label="Tanggal Lahir"><a-date-picker :value="form.birth_date ? dayjs(form.birth_date) : null" class="w-full" format="DD-MM-YYYY" @update:value="(d) => form.birth_date = d ? d.format('YYYY-MM-DD') : null" /></a-form-item>
          <a-form-item label="Tempat Lahir"><a-input v-model:value="form.birth_place" /></a-form-item>
          <a-form-item label="NIK"><a-input v-model:value="form.nik" /></a-form-item>
          <a-form-item label="Email" :validate-status="errorOf('email') ? 'error' : ''" :help="errorOf('email')"><a-input v-model:value="form.email" /></a-form-item>
          <a-form-item label="No. HP / WhatsApp"><a-input v-model:value="form.phone" /></a-form-item>
          <a-form-item label="Kota / Kabupaten"><a-input v-model:value="form.city" /></a-form-item>
          <a-form-item label="Provinsi"><a-input v-model:value="form.province" /></a-form-item>
          <a-form-item label="Alamat" class="md:col-span-2"><a-textarea v-model:value="form.address" :rows="2" /></a-form-item>
          <a-form-item label="NPWP"><a-input v-model:value="form.npwp" /></a-form-item>
          <a-form-item label="LinkedIn"><a-input v-model:value="form.linkedin" /></a-form-item>
          <a-form-item label="Bersedia dihubungi"><a-switch v-model:checked="form.is_contactable" /></a-form-item>
          <a-form-item label="Catatan" class="md:col-span-2"><a-textarea v-model:value="form.notes" :rows="2" /></a-form-item>
        </div>
      </a-form>
      <template #footer>
        <div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div>
      </template>
    </a-drawer>

    <!-- DETAIL -->
    <a-drawer v-model:open="detailOpen" title="Profil Alumni" width="760">
      <div v-if="!detail" class="grid gap-3"><div class="skeleton h-24"></div><div class="skeleton h-40"></div></div>
      <template v-else>
        <div class="page-hero !p-5 mb-4">
          <div class="relative flex items-center gap-4">
            <div class="w-16 h-16 rounded-lg bg-white grid place-items-center text-3xl font-bold text-orange-600">{{ detail.model.name.charAt(0) }}</div>
            <div class="min-w-0">
              <div class="text-xl font-semibold">{{ detail.model.name }}</div>
              <div class="text-sm opacity-80">{{ detail.model.nim }} · {{ detail.model.study_program?.level }} {{ detail.model.study_program?.name }} · Lulus {{ detail.model.graduation_year }}</div>
              <a-tag v-if="detail.model.employment_status" :color="employmentColor(detail.model.employment_status)" class="mt-1">{{ employmentLabel(detail.model.employment_status) }} {{ detail.model.current_company ? '· ' + detail.model.current_company : '' }}</a-tag>
            </div>
          </div>
        </div>
        <a-descriptions :column="2" size="small" bordered class="mb-4">
          <a-descriptions-item label="Email">{{ detail.model.email || '-' }}</a-descriptions-item>
          <a-descriptions-item label="No. HP">{{ detail.model.phone || '-' }}</a-descriptions-item>
          <a-descriptions-item label="Tanggal Lahir">{{ detail.model.birth_date ? dayjs(detail.model.birth_date).format('DD MMM YYYY') : '-' }}</a-descriptions-item>
          <a-descriptions-item label="IPK">{{ detail.model.gpa || '-' }}</a-descriptions-item>
          <a-descriptions-item label="Domisili">{{ [detail.model.city, detail.model.province].filter(Boolean).join(', ') || '-' }}</a-descriptions-item>
          <a-descriptions-item label="Jabatan">{{ detail.model.current_position || '-' }}</a-descriptions-item>
        </a-descriptions>

        <div class="section-title mb-2">Riwayat Tracer Study</div>
        <a-empty v-if="!detail.responses.length" description="Belum pernah mengisi" />
        <div v-for="r in detail.responses" :key="r.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100">
          <Icon icon="solar:clipboard-list-bold-duotone" class="text-2xl text-amber-500" />
          <div class="flex-1"><div class="font-semibold">{{ r.period?.name }}</div><div class="text-xs text-gray-500">Progres {{ r.progress }}% · {{ r.submitted_at ? filterDateTime(r.submitted_at) : 'belum dikirim' }}</div></div>
          <a-tag :color="statusColor(r.status)">{{ r.status === 'submitted' ? 'Terkirim' : 'Draf' }}</a-tag>
          <a :href="'/responses?id=' + r.id"><a-button size="small">Jawaban</a-button></a>
        </div>

        <div class="section-title mt-5 mb-2">Undangan</div>
        <a-empty v-if="!detail.invitations.length" description="Belum ada undangan" />
        <div v-for="i in detail.invitations" :key="i.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100 text-sm">
          <Icon :icon="i.target === 'employer' ? 'solar:buildings-2-bold-duotone' : 'solar:letter-bold-duotone'" class="text-xl text-orange-500" />
          <div class="flex-1">{{ i.period?.name }} <span class="text-xs text-gray-400">({{ i.target === 'employer' ? 'atasan' : 'alumni' }})</span></div>
          <a-tag>{{ i.status }}</a-tag><span class="text-xs text-gray-500">{{ i.reminder_count }}x pengingat</span>
        </div>

        <div v-if="detail.employer_responses.length" class="section-title mt-5 mb-2">Penilaian Pengguna Lulusan</div>
        <div v-for="e in detail.employer_responses" :key="e.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100 text-sm">
          <Icon icon="solar:star-bold" class="text-xl text-amber-500" />
          <div class="flex-1">{{ e.employer?.company_name }} <span class="text-xs text-gray-400">{{ e.employer?.contact_name }}</span></div>
          <b class="text-orange-600">{{ e.employer_score ?? '-' }}</b>
        </div>
      </template>
    </a-drawer>

  </div>
</template>
