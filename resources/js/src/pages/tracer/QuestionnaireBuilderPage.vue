<script>
const CHOICE = ['single_choice', 'multiple_choice', 'dropdown'];
const TYPE_ICON = {
  short_text: 'solar:text-field-linear', long_text: 'solar:document-text-linear', number: 'solar:calculator-linear', email: 'solar:letter-linear',
  phone: 'solar:phone-linear', date: 'solar:calendar-linear', single_choice: 'solar:record-circle-linear', multiple_choice: 'solar:checklist-minimalistic-linear',
  dropdown: 'solar:alt-arrow-down-linear', scale: 'solar:star-linear', matrix: 'solar:widget-4-linear', matrix_dual: 'solar:widget-5-linear',
};
const PREFILL_KEYS = ['name', 'gender', 'birth_date', 'phone', 'email', 'city', 'province', 'nationality', 'gpa', 'company_name', 'contact_name', 'contact_position', 'alumni_name', 'alumni_prodi'];

export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      loading: true,
      model: null,
      info: {},
      infoOpen: false,
      sectionForm: {},
      sectionOpen: false,
      q: null,
      qOpen: false,
      saving: false,
      TYPE_ICON,
      PREFILL_KEYS,
      operators: [
        { value: 'in', label: 'salah satu dari' }, { value: 'not_in', label: 'bukan salah satu dari' },
        { value: 'answered', label: 'sudah dijawab' }, { value: 'not_answered', label: 'belum dijawab' },
        { value: 'gt', label: 'lebih besar dari' }, { value: 'lt', label: 'lebih kecil dari' },
      ],
      bulkOptions: '',
      bulkRows: '',
      previewAnswer: {},
    };
  },
  computed: {
    sections() { return this.model?.sections || []; },
    allQuestions() { return this.sections.flatMap((s) => s.questions); },
    total() { return this.allQuestions.length; },
    isChoice() { return this.q && CHOICE.includes(this.q.type); },
    isMatrix() { return this.q && ['matrix', 'matrix_dual'].includes(this.q.type); },
    usesScale() { return this.q && ['scale', 'matrix', 'matrix_dual'].includes(this.q.type); },
    priorQuestions() {
      if (!this.q) return [];
      const list = [];
      for (const s of this.sections) {
        for (const x of s.questions) {
          if (x.id === this.q.id) return list;
          list.push(x);
        }
      }
      return list;
    },
    previewQuestion() {
      if (!this.q) return null;
      return { ...this.q, code: this.q.code || '?', label: this.q.label || 'Teks pertanyaan', options: this.q.options || [], settings: this.q.settings || {} };
    },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      try {
        const { data } = await this.axios.get('/questionnaires/read', { params: { req: 'structure', id: this.constant.id } });
        this.model = data.model;
      } catch (e) { this.$onAjaxError(e); } finally { this.loading = false; }
    },
    async send(payload, msg = 'Tersimpan.') {
      this.saving = true;
      try {
        const { data } = await this.axios.post('/questionnaires/write', payload);
        if (msg) this.openNotification(msg, 'success');
        await this.load();
        return data || true;
      } catch (e) {
        try { this.$onAjaxError(e); } catch (_) { /* */ }
        return false;
      } finally { this.saving = false; }
    },
    // ---------- info ----------
    editInfo() {
      const m = this.model;
      this.info = { id: m.id, code: m.code, title: m.title, target: m.target, version: m.version, description: m.description, intro_text: m.intro_text, closing_text: m.closing_text, is_active: m.is_active };
      this.infoOpen = true;
    },
    async saveInfo() { if (await this.send({ req: 'write', ...this.info })) this.infoOpen = false; },
    // ---------- bagian ----------
    newSection() {
      const next = String.fromCharCode(65 + this.sections.length);
      this.sectionForm = { id: null, questionnaire_id: this.model.id, code: next, title: '', description: '', icon: 'solar:document-text-bold-duotone' };
      this.sectionOpen = true;
    },
    editSection(s) { this.sectionForm = { ...s, questionnaire_id: this.model.id }; this.sectionOpen = true; },
    async saveSection() { if (await this.send({ req: 'section', ...this.sectionForm })) this.sectionOpen = false; },
    async deleteSection(s) { await this.send({ req: 'section_delete', id: s.id }, 'Bagian dihapus.'); },
    async moveSection(i, dir) {
      const arr = [...this.sections];
      const j = i + dir;
      if (j < 0 || j >= arr.length) return;
      [arr[i], arr[j]] = [arr[j], arr[i]];
      await this.send({ req: 'reorder', type: 'section', items: arr.map((s, k) => ({ id: s.id, order: k + 1 })) }, null);
    },
    // ---------- pertanyaan ----------
    newQuestion(section) {
      const n = section.questions.length + 1;
      this.q = {
        id: null, questionnaire_id: this.model.id, section_id: section.id, code: `${section.code}${n}`, label: '', help_text: '',
        type: 'single_choice', is_required: true, indicator: null, dikti_code: '',
        options: [{ value: '1', label: 'Opsi 1', score: null, other: false }], settings: {}, logic: { match: 'all', conditions: [] },
      };
      this.qOpen = true;
    },
    editQuestion(x) {
      const c = JSON.parse(JSON.stringify(x));
      c.options = c.options || [];
      c.settings = c.settings && !Array.isArray(c.settings) ? c.settings : {};
      c.logic = c.logic || { match: 'all', conditions: [] };
      c.logic.conditions = c.logic.conditions || [];
      this.q = c;
      this.previewAnswer = {};
      this.qOpen = true;
    },
    onTypeChange(t) {
      const s = { ...(this.q.settings || {}) };
      if (['scale', 'matrix', 'matrix_dual'].includes(t) && !s.scale) s.scale = { min: 1, max: 5, labels: ['Sangat Rendah', 'Rendah', 'Cukup', 'Tinggi', 'Sangat Tinggi'] };
      if (['matrix', 'matrix_dual'].includes(t) && !s.rows) s.rows = [{ key: `${this.q.code}1`, label: 'Aspek 1' }];
      if (t === 'matrix_dual' && !s.columns) s.columns = [{ key: 'a', label: 'Penguasaan Saat Lulus' }, { key: 'b', label: 'Kebutuhan di Pekerjaan' }];
      this.q.settings = s;
      if (CHOICE.includes(t) && !(this.q.options || []).length) this.q.options = [{ value: '1', label: 'Opsi 1', score: null, other: false }];
    },
    addOption() {
      const n = (this.q.options || []).length + 1;
      this.q.options = [...(this.q.options || []), { value: String(n), label: `Opsi ${n}`, score: null, other: false }];
    },
    applyBulkOptions() {
      const lines = this.bulkOptions.split('\n').map((l) => l.trim()).filter(Boolean);
      this.q.options = lines.map((l, i) => {
        const [v, ...rest] = l.includes('|') ? l.split('|') : [String(i + 1), l];
        return { value: v.trim(), label: (rest.join('|') || v).trim(), score: null, other: /lainnya/i.test(l) };
      });
      this.bulkOptions = '';
    },
    moveOption(i, dir) {
      const arr = [...this.q.options];
      const j = i + dir;
      if (j < 0 || j >= arr.length) return;
      [arr[i], arr[j]] = [arr[j], arr[i]];
      this.q.options = arr;
    },
    addRow() {
      const rows = this.q.settings.rows || [];
      this.q.settings.rows = [...rows, { key: `${this.q.code}${rows.length + 1}`, label: '' }];
    },
    applyBulkRows() {
      const lines = this.bulkRows.split('\n').map((l) => l.trim()).filter(Boolean);
      this.q.settings.rows = lines.map((l, i) => ({ key: `${this.q.code}${i + 1}`, label: l }));
      this.bulkRows = '';
    },
    scaleLabels() {
      const sc = this.q.settings.scale;
      const n = Math.max(0, Number(sc.max) - Number(sc.min) + 1);
      const labels = [...(sc.labels || [])];
      labels.length = n;
      sc.labels = Array.from(labels, (x) => x || '');
    },
    addCondition() { this.q.logic.conditions.push({ question: null, operator: 'in', values: [] }); },
    condOptions(code) {
      const src = this.allQuestions.find((x) => x.code === code);
      return (src?.options || []).map((o) => ({ value: String(o.value), label: `${o.value} - ${o.label}` }));
    },
    async saveQuestion() {
      const payload = { req: 'question', ...this.q };
      if (!this.isChoice && this.q.type !== 'scale') payload.options = [];
      const ok = await this.send(payload, 'Pertanyaan tersimpan.');
      if (ok) this.qOpen = false;
    },
    async deleteQuestion(x) { await this.send({ req: 'question_delete', id: x.id }, 'Pertanyaan dihapus.'); },
    async moveQuestion(section, i, dir) {
      const arr = [...section.questions];
      const j = i + dir;
      if (j < 0 || j >= arr.length) return;
      [arr[i], arr[j]] = [arr[j], arr[i]];
      await this.send({ req: 'reorder', type: 'question', items: arr.map((x, k) => ({ id: x.id, order: k + 1 })) }, null);
    },
    async moveToSection(x, sectionId) {
      const target = this.sections.find((s) => s.id === sectionId);
      await this.send({ req: 'reorder', type: 'question', items: [{ id: x.id, order: (target?.questions.length || 0) + 1, section_id: sectionId }] }, 'Pertanyaan dipindah.');
    },
    logicText(l) {
      if (!l?.conditions?.length) return '';
      const op = Object.fromEntries(this.operators.map((o) => [o.value, o.label]));
      return 'Tampil jika ' + l.conditions.map((c) => `${c.question} ${op[c.operator] || c.operator} ${(c.values || []).join('/')}`).join(l.match === 'any' ? ' ATAU ' : ' DAN ');
    },
  },
};
</script>

<template>
  <div>
    <breadcrumb :items="[{ label: 'Kuesioner', link: '/questionnaires', icon: 'solar:clipboard-text-bold-duotone' }, { label: model?.code || 'Penyusun' }]" />
    <div v-if="loading" class="grid gap-3 mt-4"><div class="skeleton h-28"></div><div class="skeleton h-64"></div></div>
    <template v-else-if="model">
      <page-hero icon="solar:widget-add-bold-duotone" :title="model.title" class="mt-3">
        <template #sub>
          <div class="hero-sub flex flex-wrap gap-2 items-center">
            <a-tag :color="model.target === 'alumni' ? 'orange' : 'purple'">{{ model.target === 'alumni' ? 'Alumni' : 'Pengguna Lulusan' }}</a-tag>
            <span>{{ model.code }} · {{ sections.length }} bagian · {{ total }} pertanyaan</span>
          </div>
        </template>
        <a-button @click="editInfo"><Icon icon="solar:settings-bold-duotone" class="inline mr-1" /> Info & Teks</a-button>
        <a :href="constant.preview_url" target="_blank"><a-button type="primary" class="btn-brand"><Icon icon="solar:eye-bold" class="inline mr-1" /> Pratinjau</a-button></a>
      </page-hero>

      <a-alert v-if="model.has_responses" type="warning" show-icon class="!mb-4 !rounded-lg"
        message="Kuesioner ini sudah memiliki respons terkirim."
        description="Hindari mengubah kode pertanyaan / nilai opsi karena memengaruhi analisis data lama. Untuk perubahan besar gunakan Duplikasi dan buat versi baru." />

      <div class="grid gap-4">
        <a-card v-for="(s, si) in sections" :key="s.id" :bordered="false" :body-style="{ padding: '12px 16px 16px' }">
          <template #title>
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg grid place-items-center text-white" style="background:#d97706"><Icon :icon="s.icon || 'solar:document-text-bold-duotone'" class="text-xl" /></div>
              <div class="min-w-0">
                <div class="leading-tight">Bagian {{ s.code }} · {{ s.title }}</div>
                <div class="text-xs font-normal text-gray-500 truncate">{{ s.description }}</div>
              </div>
            </div>
          </template>
          <template #extra>
            <a-space>
              <a-button size="small" :disabled="si === 0" @click="moveSection(si, -1)"><Icon icon="solar:alt-arrow-up-linear" /></a-button>
              <a-button size="small" :disabled="si === sections.length - 1" @click="moveSection(si, 1)"><Icon icon="solar:alt-arrow-down-linear" /></a-button>
              <a-button size="small" @click="editSection(s)"><Icon icon="solar:pen-bold" /></a-button>
              <a-popconfirm title="Hapus bagian ini?" @confirm="deleteSection(s)"><a-button size="small" danger><Icon icon="solar:trash-bin-trash-bold" /></a-button></a-popconfirm>
            </a-space>
          </template>

          <div class="grid gap-2">
            <div v-for="(x, qi) in s.questions" :key="x.id" class="group flex items-start gap-3 p-3 rounded-lg border border-amber-100 hover:border-amber-300 hover:bg-amber-50/40 transition">
              <span class="q-code shrink-0 inline-flex items-center justify-center min-w-[42px] h-6 px-2 rounded-lg text-[11.5px] font-semibold text-orange-800 bg-amber-100">{{ x.code }}</span>
              <div class="flex-1 min-w-0 cursor-pointer" @click="editQuestion(x)">
                <div class="font-semibold">{{ x.label }} <span v-if="x.is_required" class="text-rose-500">*</span></div>
                <div class="flex flex-wrap gap-1.5 mt-1 text-[11px]">
                  <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-600 inline-flex items-center gap-1"><Icon :icon="TYPE_ICON[x.type]" /> {{ constant.types[x.type] }}</span>
                  <span v-if="x.options?.length" class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-600">{{ x.options.length }} opsi</span>
                  <span v-if="x.settings?.rows" class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-600">{{ x.settings.rows.length }} baris</span>
                  <span v-if="x.indicator" class="px-2 py-0.5 rounded-md bg-teal-50 text-teal-700"><Icon icon="solar:chart-2-linear" class="inline" /> {{ constant.indicators[x.indicator] }}</span>
                  <span v-if="x.dikti_code" class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700">Dikti {{ x.dikti_code }}</span>
                  <span v-if="x.logic?.conditions?.length" class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-700"><Icon icon="solar:routing-2-linear" class="inline" /> {{ logicText(x.logic) }}</span>
                </div>
              </div>
              <div class="flex gap-1 opacity-60 group-hover:opacity-100">
                <a-button size="small" type="text" :disabled="qi === 0" @click="moveQuestion(s, qi, -1)"><Icon icon="solar:alt-arrow-up-linear" /></a-button>
                <a-button size="small" type="text" :disabled="qi === s.questions.length - 1" @click="moveQuestion(s, qi, 1)"><Icon icon="solar:alt-arrow-down-linear" /></a-button>
                <a-dropdown>
                  <a-button size="small" type="text"><Icon icon="solar:menu-dots-bold" /></a-button>
                  <template #overlay>
                    <a-menu>
                      <a-menu-item key="e" @click="editQuestion(x)">Ubah</a-menu-item>
                      <a-sub-menu key="m" title="Pindah ke bagian">
                        <a-menu-item v-for="t in sections.filter((t) => t.id !== s.id)" :key="'m' + t.id" @click="moveToSection(x, t.id)">{{ t.code }} · {{ t.title }}</a-menu-item>
                      </a-sub-menu>
                      <a-menu-item key="d" danger @click="deleteQuestion(x)">Hapus</a-menu-item>
                    </a-menu>
                  </template>
                </a-dropdown>
              </div>
            </div>
            <button class="w-full py-3 rounded-lg border-2 border-dashed border-amber-200 text-amber-700 font-bold hover:bg-amber-50 hover:border-amber-400 transition" @click="newQuestion(s)">
              <Icon icon="solar:add-circle-linear" class="inline" /> Tambah pertanyaan di Bagian {{ s.code }}
            </button>
          </div>
        </a-card>
        <button class="w-full py-5 rounded-lg border-2 border-dashed border-orange-300 text-orange-700 font-semibold hover:bg-orange-50 transition" @click="newSection">
          <Icon icon="solar:layers-minimalistic-bold-duotone" class="inline text-xl" /> Tambah Bagian Baru
        </button>
      </div>
    </template>

    <!-- INFO -->
    <a-modal v-model:open="infoOpen" title="Info & Teks Kuesioner" width="720px" :confirm-loading="saving" ok-text="Simpan" cancel-text="Batal" @ok="saveInfo">
      <a-form layout="vertical" class="mt-3">
        <div class="grid grid-cols-3 gap-x-3">
          <a-form-item label="Kode"><a-input v-model:value="info.code" /></a-form-item>
          <a-form-item label="Sasaran"><a-select v-model:value="info.target" :options="[{ value: 'alumni', label: 'Alumni' }, { value: 'employer', label: 'Pengguna Lulusan' }]" /></a-form-item>
          <a-form-item label="Versi"><a-input v-model:value="info.version" /></a-form-item>
        </div>
        <a-form-item label="Judul"><a-input v-model:value="info.title" /></a-form-item>
        <a-form-item label="Deskripsi"><a-textarea v-model:value="info.description" :rows="2" /></a-form-item>
        <a-form-item label="Teks pembuka (ditampilkan sebelum mulai)"><a-textarea v-model:value="info.intro_text" :rows="4" /></a-form-item>
        <a-form-item label="Teks penutup (setelah kirim)"><a-textarea v-model:value="info.closing_text" :rows="3" /></a-form-item>
        <a-form-item label="Status"><a-switch v-model:checked="info.is_active" checked-children="Aktif" un-checked-children="Nonaktif" /></a-form-item>
      </a-form>
    </a-modal>

    <!-- BAGIAN -->
    <a-modal v-model:open="sectionOpen" :title="sectionForm.id ? 'Ubah Bagian' : 'Bagian Baru'" :confirm-loading="saving" ok-text="Simpan" cancel-text="Batal" @ok="saveSection">
      <a-form layout="vertical" class="mt-3">
        <div class="grid grid-cols-4 gap-x-3">
          <a-form-item label="Kode"><a-input v-model:value="sectionForm.code" /></a-form-item>
          <a-form-item label="Judul" class="col-span-3"><a-input v-model:value="sectionForm.title" /></a-form-item>
        </div>
        <a-form-item label="Deskripsi"><a-textarea v-model:value="sectionForm.description" :rows="2" /></a-form-item>
        <a-form-item label="Ikon (Iconify)" extra="Contoh: solar:user-id-bold-duotone, solar:case-round-bold-duotone">
          <a-input v-model:value="sectionForm.icon"><template #prefix><Icon :icon="sectionForm.icon || 'solar:document-text-bold-duotone'" class="text-amber-500" /></template></a-input>
        </a-form-item>
      </a-form>
    </a-modal>

    <!-- PERTANYAAN -->
    <a-drawer v-model:open="qOpen" :title="q?.id ? 'Ubah Pertanyaan ' + q.code : 'Pertanyaan Baru'" width="min(1100px, 100vw)" destroy-on-close>
      <div v-if="q" class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5">
        <a-form layout="vertical">
          <div class="grid grid-cols-4 gap-x-3">
            <a-form-item label="Kode"><a-input v-model:value="q.code" /></a-form-item>
            <a-form-item label="Tipe" class="col-span-2">
              <a-select v-model:value="q.type" :options="Object.entries(constant.types).map(([v, l]) => ({ value: v, label: l }))" @change="onTypeChange" />
            </a-form-item>
            <a-form-item label="Wajib"><a-switch v-model:checked="q.is_required" /></a-form-item>
          </div>
          <a-form-item label="Teks pertanyaan"><a-textarea v-model:value="q.label" :rows="2" /></a-form-item>
          <a-form-item label="Teks bantuan (opsional)"><a-input v-model:value="q.help_text" /></a-form-item>
          <div class="grid grid-cols-2 gap-x-3">
            <a-form-item label="Indikator analisis" extra="Dipakai untuk dashboard & laporan">
              <a-select v-model:value="q.indicator" allow-clear :options="Object.entries(constant.indicators).map(([v, l]) => ({ value: v, label: l }))" />
            </a-form-item>
            <a-form-item label="Kode Dikti" extra="mis. f8, f502, f14 (untuk ekspor)"><a-input v-model:value="q.dikti_code" /></a-form-item>
          </div>

          <!-- opsi -->
          <template v-if="isChoice">
            <div class="section-title mb-2">Opsi jawaban</div>
            <div class="grid gap-2 mb-2">
              <div v-for="(o, i) in q.options" :key="i" class="grid grid-cols-[90px_1fr_70px_auto_auto] gap-2 items-center">
                <a-input v-model:value="o.value" placeholder="nilai" />
                <a-input v-model:value="o.label" placeholder="label" />
                <a-input-number v-model:value="o.score" placeholder="skor" class="w-full" />
                <a-checkbox v-model:checked="o.other">Isian</a-checkbox>
                <div class="flex">
                  <a-button size="small" type="text" @click="moveOption(i, -1)"><Icon icon="solar:alt-arrow-up-linear" /></a-button>
                  <a-button size="small" type="text" danger @click="q.options.splice(i, 1)"><Icon icon="solar:close-circle-linear" /></a-button>
                </div>
              </div>
            </div>
            <a-space class="mb-3"><a-button size="small" @click="addOption"><Icon icon="solar:add-circle-linear" class="inline" /> Opsi</a-button></a-space>
            <a-collapse ghost class="mb-3">
              <a-collapse-panel key="bulk" header="Tempel banyak opsi sekaligus">
                <a-textarea v-model:value="bulkOptions" :rows="4" placeholder="Satu opsi per baris. Format: nilai|label  atau  label saja" />
                <a-button size="small" class="mt-2" @click="applyBulkOptions">Terapkan (mengganti opsi)</a-button>
              </a-collapse-panel>
            </a-collapse>
          </template>

          <!-- pengaturan -->
          <div class="section-title mb-2">Pengaturan</div>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-x-3">
            <a-form-item v-if="['short_text', 'long_text', 'number', 'email', 'phone'].includes(q.type)" label="Placeholder"><a-input v-model:value="q.settings.placeholder" /></a-form-item>
            <template v-if="q.type === 'number'">
              <a-form-item label="Min"><a-input-number v-model:value="q.settings.min" class="w-full" /></a-form-item>
              <a-form-item label="Max"><a-input-number v-model:value="q.settings.max" class="w-full" /></a-form-item>
              <a-form-item label="Step"><a-input-number v-model:value="q.settings.step" class="w-full" /></a-form-item>
              <a-form-item label="Prefix"><a-input v-model:value="q.settings.prefix" placeholder="Rp" /></a-form-item>
              <a-form-item label="Suffix"><a-input v-model:value="q.settings.suffix" placeholder="bulan" /></a-form-item>
            </template>
            <a-form-item v-if="q.type === 'multiple_choice'" label="Maks. pilihan"><a-input-number v-model:value="q.settings.max_select" :min="1" class="w-full" /></a-form-item>
            <a-form-item v-if="['single_choice', 'multiple_choice'].includes(q.type)" label="Tampil sebaris"><a-switch v-model:checked="q.settings.inline" /></a-form-item>
            <a-form-item label="Isi otomatis dari data" extra="Prefill dari data alumni / instansi">
              <a-select v-model:value="q.settings.prefill" allow-clear :options="PREFILL_KEYS.map((k) => ({ value: k, label: k }))" />
            </a-form-item>
          </div>

          <template v-if="usesScale">
            <div class="grid grid-cols-2 gap-x-3">
              <a-form-item label="Skala min"><a-input-number v-model:value="q.settings.scale.min" :min="0" class="w-full" @change="scaleLabels" /></a-form-item>
              <a-form-item label="Skala max"><a-input-number v-model:value="q.settings.scale.max" :min="1" :max="10" class="w-full" @change="scaleLabels" /></a-form-item>
            </div>
            <a-form-item label="Label tiap titik skala">
              <div class="grid gap-1.5">
                <a-input v-for="(l, i) in q.settings.scale.labels" :key="i" v-model:value="q.settings.scale.labels[i]" :addon-before="String(Number(q.settings.scale.min) + i)" />
              </div>
              <a-button size="small" class="mt-2" @click="scaleLabels">Sesuaikan jumlah label</a-button>
            </a-form-item>
          </template>

          <template v-if="isMatrix">
            <div class="section-title mb-2">Baris (aspek)</div>
            <div class="grid gap-2 mb-2">
              <div v-for="(r, i) in q.settings.rows" :key="i" class="grid grid-cols-[100px_1fr_auto] gap-2">
                <a-input v-model:value="r.key" />
                <a-input v-model:value="r.label" placeholder="Label aspek" />
                <a-button type="text" danger @click="q.settings.rows.splice(i, 1)"><Icon icon="solar:close-circle-linear" /></a-button>
              </div>
            </div>
            <a-button size="small" class="mb-2" @click="addRow"><Icon icon="solar:add-circle-linear" class="inline" /> Baris</a-button>
            <a-collapse ghost class="mb-3">
              <a-collapse-panel key="bulk" header="Tempel banyak baris sekaligus">
                <a-textarea v-model:value="bulkRows" :rows="4" placeholder="Satu aspek per baris" />
                <a-button size="small" class="mt-2" @click="applyBulkRows">Terapkan (mengganti baris)</a-button>
              </a-collapse-panel>
            </a-collapse>
            <template v-if="q.type === 'matrix_dual'">
              <div class="section-title mb-2">Kolom</div>
              <div v-for="(c, i) in q.settings.columns" :key="i" class="grid grid-cols-[80px_1fr] gap-2 mb-2">
                <a-input v-model:value="c.key" /><a-input v-model:value="c.label" />
              </div>
            </template>
          </template>

          <!-- logika -->
          <div class="section-title mb-2 mt-2">Logika tampil (skip logic)</div>
          <div class="soft-panel">
            <div v-if="!q.logic.conditions.length" class="text-sm text-gray-500 mb-2">Pertanyaan selalu ditampilkan.</div>
            <div v-else class="flex items-center gap-2 mb-3 text-sm">Tampilkan jika
              <a-select v-model:value="q.logic.match" size="small" class="w-28" :options="[{ value: 'all', label: 'SEMUA' }, { value: 'any', label: 'SALAH SATU' }]" /> kondisi terpenuhi:
            </div>
            <div v-for="(c, i) in q.logic.conditions" :key="i" class="grid md:grid-cols-[150px_170px_1fr_auto] gap-2 mb-2">
              <a-select v-model:value="c.question" show-search placeholder="Pertanyaan" :options="priorQuestions.map((x) => ({ value: x.code, label: x.code + ' · ' + x.label.slice(0, 40) }))" />
              <a-select v-model:value="c.operator" :options="operators" />
              <a-select v-if="!['answered', 'not_answered'].includes(c.operator)" v-model:value="c.values" mode="tags" placeholder="nilai" :options="condOptions(c.question)" />
              <span v-else></span>
              <a-button type="text" danger @click="q.logic.conditions.splice(i, 1)"><Icon icon="solar:close-circle-linear" /></a-button>
            </div>
            <a-button size="small" @click="addCondition"><Icon icon="solar:routing-2-linear" class="inline" /> Tambah kondisi</a-button>
          </div>
        </a-form>

        <div>
          <div class="sticky top-0">
            <div class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-2">Pratinjau langsung</div>
            <question-input :question="previewQuestion" v-model="previewAnswer" />
            <div class="text-xs text-gray-400 mt-2">Coba klik / isi untuk melihat perilaku pertanyaan.</div>
          </div>
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-2"><a-button @click="qOpen = false">Batal</a-button><a-button type="primary" class="btn-brand" :loading="saving" @click="saveQuestion">Simpan Pertanyaan</a-button></div>
      </template>
    </a-drawer>
  </div>
</template>
