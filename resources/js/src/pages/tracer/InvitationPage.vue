<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    const pid = Number(new URLSearchParams(window.location.search).get('period_id')) || this.constant.periods.find((p) => p.status === 'open' && p.stage !== 'user_survey')?.id || this.constant.periods[0]?.id || null;
    return {
      query: { period_id: pid, status: null, faculty_id: null, study_program_id: null, search: null },
      summary: { total: 0, by_status: [] },
      selected: [],
      busy: false,
      columns: [
        { title: 'Penerima', key: 'who', width: 260 },
        { title: 'Kontak', key: 'contact', width: 220 },
        { title: 'Status', key: 'status', width: 150 },
        { title: 'Riwayat', key: 'history', width: 200 },
        { title: 'Aksi', key: 'action', width: 200, align: 'center', fixed: 'right' },
      ],
      previewOpen: false,
      preview: null,
      employerOpen: false,
      emp: { employer_id: null, alumni_id: null, employer_contact_id: null },
      employerContacts: {},
      cpOpen: false, cpRow: null, cpOptions: [], cpValue: null,
      employerOptions: [],
      alumniOptions: [],
      createdLink: null,
    };
  },
  computed: {
    period() { return this.constant.periods.find((p) => p.id === this.query.period_id); },
    tableColumns() { return this.columns.map((c) => (c.key === 'action' ? { ...c, width: this.isEmployer ? 330 : 200 } : c)); },
    isEmployer() { return this.period?.stage === 'user_survey'; },
    prodis() { return this.constant.prodis.filter((p) => !this.query.faculty_id || p.faculty_id === this.query.faculty_id); },
    exportUrl() {
      const q = new URLSearchParams(Object.entries(this.query).filter(([, v]) => v !== null && v !== '' && v !== undefined));
      return this.constant.urls.excel + '?' + q.toString();
    },
    statusColors() { return { pending: 'default', sent: 'blue', opened: 'cyan', started: 'orange', completed: 'green', failed: 'red' }; },
    statusIcons() { return { pending: 'solar:hourglass-line-bold-duotone', sent: 'solar:plain-bold-duotone', opened: 'solar:eye-bold-duotone', started: 'solar:pen-new-round-bold-duotone', completed: 'solar:check-circle-bold-duotone', failed: 'solar:danger-triangle-bold-duotone' }; },
  },
  mounted() { this.reload(); },
  methods: {
    reload() { this.fetch(1); this.loadSummary(); this.selected = []; },
    async loadSummary() {
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'summary', ...this.query } });
        this.summary = data;
      } catch (e) { /* */ }
    },
    filterStatus(s) { this.query.status = this.query.status === s ? null : s; this.reload(); },
    async generate() {
      this.busy = true;
      try {
        const data = await this.post('generate', { period_id: this.query.period_id, study_program_id: this.query.study_program_id }, null);
        this.openNotification(`${data.created} undangan baru dibuat dari data alumni sesuai kohort periode.`, 'success');
        this.reload();
      } catch (e) { /* */ } finally { this.busy = false; }
    },
    async sendEmail(reminder = false, ids = null) {
      this.busy = true;
      try {
        const data = await this.post(reminder ? 'remind_email' : 'send_email', { period_id: this.query.period_id, ids: ids || this.selected }, null);
        this.openNotification(`${data.sent} email terkirim${data.failed ? `, ${data.failed} gagal (cek alamat email / konfigurasi mail)` : ''}.`, data.failed ? 'warning' : 'success');
        this.reload();
      } catch (e) { /* */ } finally { this.busy = false; }
    },
    async whatsapp(r, reminder = false) {
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'whatsapp', id: r.id, reminder: reminder ? 1 : 0 } });
        window.open(data.url, '_blank');
        await this.axios.post(this.writeRoute, { req: 'mark_whatsapp', id: r.id });
        this.fetch(); this.loadSummary();
      } catch (e) { this.openNotification(e.response?.data?.message || 'Gagal membuat tautan WhatsApp.', 'error'); }
    },
    async openPreview(r) {
      this.previewOpen = true; this.preview = null;
      const { data } = await this.axios.get(this.readRoute, { params: { req: 'preview', id: r.id, reminder: r.sent_at ? 1 : 0 } });
      this.preview = data;
    },
    async copyLink(r) {
      const url = r.survey_url;
      try { await navigator.clipboard.writeText(url); this.openNotification('Tautan disalin. Kirim ke instansi lewat WhatsApp/email Anda sendiri.', 'success'); }
      catch (e) { window.prompt('Salin tautan ini:', url); }
    },
    async markManual(r) {
      try { await this.axios.post(this.writeRoute, { req: 'mark_manual', id: r.id }); this.reload(); this.openNotification('Ditandai sudah dikirim.', 'success'); }
      catch (e) { this.$onAjaxError(e); }
    },
    copy(t) { navigator.clipboard?.writeText(t); this.openNotification('Disalin ke clipboard.', 'success'); },
    async searchEmployer(s) {
      const { data } = await this.axios.get('/employers/read', { params: { req: 'table', search: s, per_page: 20 } });
      data.models.data.forEach((e) => { this.employerContacts[e.id] = e.contacts || []; });
      this.employerOptions = data.models.data.map((e) => ({ value: e.id, label: `${e.company_name}${(e.contacts || []).length ? ' · ' + e.contacts.length + ' contact person' : ''}` }));
    },
    contactLabel(c) { return `${c.name}${c.field ? ' · ' + c.field : ''}${c.position ? ' (' + c.position + ')' : ''}`; },
    onEmployerChange(id) {
      const list = this.employerContacts[id] || [];
      this.emp.employer_contact_id = (list.find((c) => c.is_primary) || list[0])?.id || null;
    },
    async openContact(r) {
      this.cpRow = r; this.cpValue = r.employer_contact_id || r.contact?.id || null; this.cpOptions = []; this.cpOpen = true;
      try {
        const { data } = await this.axios.get('/employers/read', { params: { req: 'detail', id: r.employer_id || r.employer?.id } });
        this.cpOptions = (data.model.contacts || []).map((c) => ({ value: c.id, label: this.contactLabel(c) }));
      } catch (e) { this.$onAjaxError(e); }
    },
    async saveContact() {
      try {
        await this.axios.post(this.writeRoute, { req: 'set_contact', id: this.cpRow.id, employer_contact_id: this.cpValue });
        this.openNotification('Contact person penerima diubah. Salin tautannya lagi bila perlu.', 'success');
        this.cpOpen = false; this.reload();
      } catch (e) { this.$onAjaxError(e); }
    },
    async searchAlumni(s) {
      const { data } = await this.axios.get('/alumni/read', { params: { req: 'search', search: s } });
      this.alumniOptions = data.map((a) => ({ value: a.id, label: `${a.nim} · ${a.name}` }));
    },
    async createEmployer() {
      try {
        const data = await this.post('create_employer', { period_id: this.query.period_id, ...this.emp }, 'Undangan pengguna lulusan dibuat.');
        this.createdLink = data.url;
        this.reload();
      } catch (e) { /* */ }
    },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:letter-opened-bold-duotone" :title="title" :sub="isEmployer ? 'Buat undangan per instansi lewat tombol Undang Instansi, salin tautannya, lalu kirim sendiri ke instansi (WhatsApp, email, dll). Tandai sudah dikirim dan pantau hingga selesai mengisi.' : 'Buat undangan pribadi per alumni, kirim email massal, kirim pesan WhatsApp, dan pantau status hingga selesai mengisi. Pengingat dikirim berkala ke yang belum menyelesaikan.'">
      <a :href="exportUrl"><a-button><Icon icon="solar:file-download-bold" class="inline mr-1" /> Ekspor</a-button></a>
      <a-button v-if="isEmployer" type="primary" class="btn-brand" @click="employerOpen = true; createdLink = null; emp = { employer_id: null, alumni_id: null, employer_contact_id: null }; searchEmployer('')"><Icon icon="solar:buildings-2-bold" class="inline mr-1" /> Undang Instansi</a-button>
      <a-popconfirm v-else title="Buat undangan untuk seluruh alumni sesuai kohort periode ini? (yang sudah ada dilewati)" @confirm="generate">
        <a-button type="primary" class="btn-brand" :loading="busy" :disabled="!query.period_id"><Icon icon="solar:users-group-rounded-bold" class="inline mr-1" /> Buat Undangan Massal</a-button>
      </a-popconfirm>
    </page-hero>

    <div class="filter-bar mb-4">
      <a-select v-model:value="query.period_id" placeholder="Pilih periode" class="min-w-[260px]" :options="constant.periods.map((p) => ({ value: p.id, label: p.name }))" @change="reload" />
      <a-select v-model:value="query.faculty_id" allow-clear placeholder="Fakultas" class="w-40" :options="constant.faculties.map((f) => ({ value: f.id, label: f.code }))" @change="query.study_program_id = null; reload()" />
      <a-select v-model:value="query.study_program_id" allow-clear show-search option-filter-prop="label" placeholder="Program studi" class="w-56" :options="prodis.map((p) => ({ value: p.id, label: p.level + ' ' + p.name }))" @change="reload" />
      <a-input-search v-model:value="query.search" placeholder="Cari nama / NIM / instansi / email" class="max-w-xs" allow-clear @search="reload" />
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-4">
      <button v-for="s in summary.by_status" :key="s.key" class="stat-card text-left !p-3" :class="{ '!border-amber-400 ring-2 ring-amber-200': query.status === s.key }" @click="filterStatus(s.key)">
        <div class="flex items-center gap-2">
          <Icon :icon="statusIcons[s.key]" class="text-2xl" :class="{ 'text-gray-400': s.key === 'pending', 'text-sky-500': s.key === 'sent', 'text-cyan-500': s.key === 'opened', 'text-orange-500': s.key === 'started', 'text-teal-500': s.key === 'completed', 'text-rose-500': s.key === 'failed' }" />
          <div>
            <div class="text-[11.5px] font-bold text-gray-500">{{ s.label }}</div>
            <div class="text-xl font-semibold">{{ formatNumber(s.value) }}</div>
          </div>
        </div>
      </button>
    </div>

    <a-card :bordered="false">
      <div class="flex flex-wrap gap-2 mb-3 items-center">
        <span v-if="!isEmployer" class="text-sm text-gray-500">{{ selected.length ? `${selected.length} dipilih` : 'Tanpa pilihan = semua sesuai periode' }}</span>
        <span v-else class="text-sm text-gray-500">Undangan pengguna lulusan tidak dikirim otomatis. Gunakan tombol <b>Salin tautan</b> di tiap baris.</span>
        <div class="flex-1"></div>
        <a-popconfirm v-if="!isEmployer" :title="selected.length ? 'Kirim email undangan ke yang dipilih?' : 'Kirim email undangan ke semua yang belum dikirim pada periode ini (maks 200 per proses)?'" @confirm="sendEmail(false)">
          <a-button :loading="busy" :disabled="!query.period_id"><Icon icon="solar:letter-bold-duotone" class="inline mr-1 text-orange-500" /> Kirim Email Undangan</a-button>
        </a-popconfirm>
        <a-popconfirm v-if="!isEmployer" :title="selected.length ? 'Kirim pengingat ke yang dipilih?' : 'Kirim pengingat ke semua yang belum selesai mengisi?'" @confirm="sendEmail(true)">
          <a-button :loading="busy" :disabled="!query.period_id"><Icon icon="solar:bell-bing-bold-duotone" class="inline mr-1 text-violet-500" /> Kirim Pengingat</a-button>
        </a-popconfirm>
      </div>
      <a-table :columns="tableColumns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 1250 }"
        :row-selection="{ selectedRowKeys: selected, onChange: (k) => selected = k }" @change="onTableChange">
        <template #emptyText>
          <div v-if="isEmployer" class="py-6 text-gray-500">
            Belum ada undangan. Klik <b>Undang Instansi</b> di kanan atas, pilih instansi, lalu salin tautannya.
          </div>
        </template>
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'who'">
            <template v-if="record.target === 'employer'">
              <div class="font-semibold"><Icon icon="solar:buildings-2-bold-duotone" class="inline text-violet-500" /> {{ record.employer?.company_name }}</div>
              <div class="text-xs text-gray-500">CP: {{ record.contact?.name || record.employer?.contact_name || '-' }}<span v-if="record.contact?.field"> ({{ record.contact.field }})</span> · menilai {{ record.alumni?.name || '-' }}</div>
            </template>
            <template v-else>
              <div class="font-semibold">{{ record.alumni?.name }}</div>
              <div class="text-xs text-gray-500">{{ record.alumni?.nim }} · {{ record.alumni?.study_program?.level }} {{ record.alumni?.study_program?.name }} · {{ record.alumni?.graduation_year }}</div>
            </template>
          </template>
          <template v-else-if="column.key === 'contact'">
            <div class="text-xs leading-5"><div><Icon icon="solar:letter-linear" class="inline text-amber-500" /> {{ record.email || '-' }}</div><div><Icon icon="solar:phone-linear" class="inline text-amber-500" /> {{ record.phone || '-' }}</div></div>
          </template>
          <template v-else-if="column.key === 'status'">
            <a-tag :color="statusColors[record.status]">{{ constant.statuses[record.status] }}</a-tag>
            <div v-if="record.error_message" class="text-[11px] text-rose-500 truncate" :title="record.error_message">{{ record.error_message }}</div>
          </template>
          <template v-else-if="column.key === 'history'">
            <div class="text-xs text-gray-500 leading-5">
              <div v-if="record.sent_at">Dikirim {{ dayjs(record.sent_at).format('DD MMM HH:mm') }} <span v-if="record.last_channel">({{ record.last_channel }})</span></div>
              <div v-if="record.opened_at">Dibuka {{ dayjs(record.opened_at).format('DD MMM HH:mm') }}</div>
              <div v-if="record.completed_at" class="text-teal-600">Selesai {{ dayjs(record.completed_at).format('DD MMM HH:mm') }}</div>
              <div v-if="record.reminder_count">{{ record.reminder_count }}x pengingat</div>
            </div>
          </template>
          <template v-else-if="column.key === 'action'">
            <a-space :size="6">
              <template v-if="record.target === 'employer'">
                <a-tooltip title="Salin tautan undangan"><a-button size="small" type="primary" class="btn-brand inline-flex items-center gap-1.5 whitespace-nowrap" @click="copyLink(record)"><Icon icon="solar:link-round-bold" /><span>Salin tautan</span></a-button></a-tooltip>
                <a-tooltip title="Ganti contact person penerima"><a-button size="small" :disabled="record.status === 'completed'" @click="openContact(record)"><Icon icon="solar:user-id-bold" /></a-button></a-tooltip>
                <a-tooltip title="Tandai sudah dikirim"><a-button size="small" :disabled="record.status === 'completed'" @click="markManual(record)"><Icon icon="solar:check-circle-bold" class="text-teal-600" /></a-button></a-tooltip>
              </template>
              <template v-else>
                <a-tooltip title="Kirim via WhatsApp"><a-button size="small" :disabled="!record.phone || record.status === 'completed'" @click="whatsapp(record, !!record.sent_at)"><Icon icon="logos:whatsapp-icon" /></a-button></a-tooltip>
                <a-tooltip title="Kirim email"><a-button size="small" :disabled="!record.email || record.status === 'completed'" @click="sendEmail(!!record.sent_at, [record.id])"><Icon icon="solar:letter-bold" class="text-orange-500" /></a-button></a-tooltip>
              </template>
              <a-tooltip title="Pratinjau pesan & tautan"><a-button size="small" @click="openPreview(record)"><Icon icon="solar:eye-bold" /></a-button></a-tooltip>
              <a-popconfirm title="Hapus undangan ini?" @confirm="remove(record.id)"><a-button size="small" danger :disabled="record.status === 'completed'"><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <a-modal v-model:open="previewOpen" title="Pratinjau Pesan Undangan" :footer="null" width="720px">
      <div v-if="!preview" class="skeleton h-40"></div>
      <template v-else>
        <div class="soft-panel mb-3 flex items-center gap-2">
          <Icon icon="solar:link-round-bold-duotone" class="text-orange-500 text-xl" />
          <a :href="preview.url" target="_blank" class="flex-1 truncate text-sm">{{ preview.url }}</a>
          <a-button size="small" @click="copy(preview.url)">Salin</a-button>
        </div>
        <a-tabs>
          <a-tab-pane key="e" tab="Email">
            <div class="font-bold mb-2">{{ preview.email?.subject }}</div>
            <div class="whitespace-pre-line text-sm bg-amber-50/60 rounded-lg p-4">{{ preview.email?.body }}</div>
          </a-tab-pane>
          <a-tab-pane key="w" tab="WhatsApp">
            <div class="whitespace-pre-line text-sm bg-green-50 rounded-lg p-4">{{ preview.whatsapp?.body }}</div>
            <a-button size="small" class="mt-2" @click="copy(preview.whatsapp?.body)">Salin pesan</a-button>
          </a-tab-pane>
        </a-tabs>
      </template>
    </a-modal>

    <a-modal v-model:open="cpOpen" title="Ganti Contact Person Penerima" ok-text="Simpan" cancel-text="Batal" @ok="saveContact">
      <div class="text-sm text-gray-500 mb-2">{{ cpRow?.employer?.company_name }} · menilai {{ cpRow?.alumni?.name || '-' }}</div>
      <a-select v-model:value="cpValue" :options="cpOptions" :loading="!cpOptions.length" class="w-full" placeholder="Pilih contact person" />
    </a-modal>

    <a-modal v-model:open="employerOpen" title="Undang Pengguna Lulusan" ok-text="Buat Undangan" cancel-text="Tutup" @ok="createEmployer">
      <a-form layout="vertical" class="mt-3">
        <a-form-item label="Instansi" extra="Instansi dari Bagian G kuesioner alumni tercatat otomatis. Tambah instansi lain di menu Pengguna Lulusan.">
          <a-select v-model:value="emp.employer_id" show-search :filter-option="false" :options="employerOptions" placeholder="Cari instansi" @search="searchEmployer" @change="onEmployerChange" />
        </a-form-item>
        <a-form-item v-if="emp.employer_id" label="Contact person penerima" extra="Pilih contact person yang sesuai dengan bidang alumni yang dinilai. Tambah contact person lain di menu Pengguna Lulusan.">
          <a-select v-model:value="emp.employer_contact_id" :options="(employerContacts[emp.employer_id] || []).map((c) => ({ value: c.id, label: contactLabel(c) }))" placeholder="Pilih contact person" />
        </a-form-item>
        <a-form-item label="Alumni yang dinilai (opsional)">
          <a-select v-model:value="emp.alumni_id" show-search allow-clear :filter-option="false" :options="alumniOptions" placeholder="Cari NIM / nama" @search="searchAlumni" />
        </a-form-item>
      </a-form>
      <div v-if="createdLink" class="soft-panel flex items-center gap-2">
        <a :href="createdLink" target="_blank" class="flex-1 truncate text-sm">{{ createdLink }}</a>
        <a-button size="small" @click="copy(createdLink)">Salin</a-button>
      </div>
    </a-modal>
  </div>
</template>
