<script>
import crud from '@/src/crud';

export default {
  mixins: [crud],
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      columns: [
        { title: 'Template', key: 'name', width: 300 },
        { title: 'Kanal', key: 'channel', width: 120 },
        { title: 'Isi', key: 'body' },
        { title: 'Status', key: 'status', width: 100, align: 'center' },
        { title: 'Aksi', key: 'action', width: 110, align: 'center' },
      ],
    };
  },
  computed: {
    sample() {
      const vars = { '{nama}': 'Rina Sari', '{nim}': '2101010001', '{prodi}': 'S1 Keperawatan', '{tahun_lulus}': '2024', '{alumni}': 'Rina Sari', '{perusahaan}': 'RS Contoh Medan', '{periode}': 'Tracer Study 2025', '{batas}': '31 Desember 2025', '{link}': 'https://tracer.ubtsu.ac.id/survei/abc123', '{kampus}': 'Universitas Bunda Thamrin', '{unit}': 'Unit Layanan Karir dan Alumni' };
      let t = this.form.body || '';
      let s = this.form.subject || '';
      Object.entries(vars).forEach(([k, v]) => { t = t.split(k).join(v); s = s.split(k).join(v); });
      return { body: t, subject: s };
    },
  },
  mounted() { this.fetch(); },
  methods: {
    defaultForm() { return { id: null, key: '', name: '', channel: 'email', subject: '', body: '', is_active: true }; },
    insert(p) { this.form.body = (this.form.body || '') + p; },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:chat-square-like-bold-duotone" :title="title" sub="Atur kata-kata undangan dan pengingat untuk email & WhatsApp. Gunakan placeholder seperti {nama} dan {link} yang otomatis terisi per penerima.">
      <a-button type="primary" class="btn-brand" @click="create()"><Icon icon="solar:add-circle-bold" class="inline mr-1" /> Template Baru</a-button>
    </page-hero>
    <a-card :bordered="false">
      <a-table :columns="columns" :data-source="rows" :loading="loading" :pagination="pagination" row-key="id" size="middle" :scroll="{ x: 900 }" @change="onTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'name'"><b>{{ record.name }}</b><div class="text-xs text-gray-400 font-mono">{{ record.key }}</div></template>
          <template v-else-if="column.key === 'channel'"><a-tag :color="record.channel === 'email' ? 'orange' : 'green'"><Icon :icon="record.channel === 'email' ? 'solar:letter-bold' : 'logos:whatsapp-icon'" class="inline" /> {{ record.channel === 'email' ? 'Email' : 'WhatsApp' }}</a-tag></template>
          <template v-else-if="column.key === 'body'"><div class="text-xs text-gray-500 line-clamp-2">{{ record.subject ? record.subject + ' — ' : '' }}{{ record.body }}</div></template>
          <template v-else-if="column.key === 'status'"><a-tag :color="record.is_active ? 'green' : 'default'">{{ record.is_active ? 'Aktif' : 'Nonaktif' }}</a-tag></template>
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button size="small" @click="edit(record)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus template?" @confirm="remove(record.id)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>
    <a-drawer v-model:open="showForm" :title="form.id ? 'Ubah Template' : 'Template Baru'" width="min(980px, 100vw)" destroy-on-close>
      <div class="grid lg:grid-cols-2 gap-5">
        <a-form layout="vertical">
          <div class="grid grid-cols-2 gap-x-3">
            <a-form-item label="Kunci" extra="alumni_invitation_email, alumni_reminder_whatsapp, employer_invitation_email, ..." :validate-status="errorOf('key') ? 'error' : ''" :help="errorOf('key')"><a-input v-model:value="form.key" /></a-form-item>
            <a-form-item label="Kanal"><a-segmented v-model:value="form.channel" :options="[{ value: 'email', label: 'Email' }, { value: 'whatsapp', label: 'WhatsApp' }]" /></a-form-item>
          </div>
          <a-form-item label="Nama template" :validate-status="errorOf('name') ? 'error' : ''" :help="errorOf('name')"><a-input v-model:value="form.name" /></a-form-item>
          <a-form-item v-if="form.channel === 'email'" label="Subjek" :validate-status="errorOf('subject') ? 'error' : ''" :help="errorOf('subject')"><a-input v-model:value="form.subject" /></a-form-item>
          <a-form-item label="Isi pesan" :validate-status="errorOf('body') ? 'error' : ''" :help="errorOf('body')"><a-textarea v-model:value="form.body" :rows="12" /></a-form-item>
          <div class="flex flex-wrap gap-1.5 mb-3">
            <a-tooltip v-for="(l, p) in constant.placeholders" :key="p" :title="l"><a-tag class="cursor-pointer" color="gold" @click="insert(p)">{{ p }}</a-tag></a-tooltip>
          </div>
          <a-form-item label="Aktif"><a-switch v-model:checked="form.is_active" /></a-form-item>
        </a-form>
        <div>
          <div class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-2">Pratinjau</div>
          <div v-if="form.channel === 'email'" class="rounded-lg border border-amber-100 overflow-hidden">
            <div class="px-4 py-3 text-white font-bold" style="background:#d97706">{{ sample.subject || '(tanpa subjek)' }}</div>
            <div class="p-4 text-sm whitespace-pre-line bg-white">{{ sample.body }}</div>
          </div>
          <div v-else class="rounded-lg p-4" style="background:#e7f8e0">
            <div class="bg-white rounded-lg rounded-tl-none p-3 text-sm whitespace-pre-line shadow-sm max-w-[90%]">{{ sample.body }}</div>
          </div>
        </div>
      </div>
      <template #footer><div class="flex justify-end gap-2"><a-button @click="showForm = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="save()">Simpan</a-button></div></template>
    </a-drawer>
  </div>
</template>
