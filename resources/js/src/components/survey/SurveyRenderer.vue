<script>
import { isEmpty, visibleCodes, validateQuestion } from './surveyLogic';

/**
 * Renderer kuesioner bertahap (per bagian) dengan logika kondisional,
 * prefill data, simpan draf otomatis dan validasi sama dengan server.
 */
export default {
  props: {
    schema: { type: Object, required: true },
    initialAnswers: { type: Object, default: () => ({}) },
    prefill: { type: Object, default: () => ({}) },
    status: { type: String, default: 'new' },
    currentSection: { type: [String, Number], default: null },
    saveUrl: String,
    extraPayload: { type: Object, default: () => ({}) },
    readonly: Boolean,
    preview: Boolean,
    autosave: { type: Boolean, default: true },
    allowDraft: { type: Boolean, default: true },
    closed: Boolean,
    showIntro: { type: Boolean, default: true },
    compact: Boolean,
    submitLabel: { type: String, default: 'Kirim Jawaban' },
  },
  emits: ['submitted', 'saved'],
  data() {
    return {
      answers: {},
      current: 0,
      errors: {},
      saving: false,
      submitting: false,
      lastSaved: null,
      dirty: false,
      done: this.status === 'submitted' && !this.readonly,
      intro: this.showIntro && this.status === 'new' && !this.readonly && !!(this.schema.intro_text || this.schema.description),
      timer: null,
    };
  },
  computed: {
    visible() { return visibleCodes(this.schema, this.answers); },
    sections() {
      return (this.schema.sections || []).map((s) => ({
        ...s,
        questions: (s.questions || []).filter((q) => this.visible.has(q.code)),
      })).filter((s) => s.questions.length > 0);
    },
    section() { return this.sections[this.current] || null; },
    isLast() { return this.current >= this.sections.length - 1; },
    progress() {
      const codes = [...this.visible];
      if (!codes.length) return 0;
      const answered = codes.filter((c) => !isEmpty(this.answers[c]?.value)).length;
      return Math.round((answered / codes.length) * 100);
    },
    canSave() { return !this.preview && !this.readonly && !this.closed && !!this.saveUrl; },
  },
  watch: {
    answers: {
      deep: true,
      handler() {
        if (!this.canSave || !this.autosave || this.done) return;
        this.dirty = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.saveDraft(true), 5000);
      },
    },
  },
  created() {
    const a = JSON.parse(JSON.stringify(this.initialAnswers || {}));
    // prefill dari data alumni / instansi bila belum terisi
    (this.schema.sections || []).forEach((s) => (s.questions || []).forEach((q) => {
      const key = q.settings?.prefill;
      if (key && isEmpty(a[q.code]?.value) && !isEmpty(this.prefill?.[key])) {
        a[q.code] = { value: String(this.prefill[key]) };
      }
    }));
    this.answers = a;
    if (this.currentSection !== null && this.currentSection !== undefined) {
      const idx = (this.schema.sections || []).findIndex((s) => String(s.code) === String(this.currentSection));
      this.$nextTick(() => {
        const vi = this.sections.findIndex((s) => String(s.code) === String(this.currentSection));
        if (idx >= 0 && vi >= 0) this.current = vi;
      });
    }
    this.$nextTick(() => { this.dirty = false; clearTimeout(this.timer); });
    window.addEventListener('beforeunload', this.beforeUnload);
  },
  beforeUnmount() {
    clearTimeout(this.timer);
    window.removeEventListener('beforeunload', this.beforeUnload);
  },
  methods: {
    beforeUnload(e) {
      if (this.dirty && this.canSave && !this.done) {
        e.preventDefault();
        e.returnValue = '';
      }
    },
    setAnswer(code, val) {
      this.answers = { ...this.answers, [code]: val };
      if (this.errors[code]) {
        const e = { ...this.errors };
        delete e[code];
        this.errors = e;
      }
    },
    payloadAnswers() {
      const out = {};
      this.visible.forEach((c) => {
        if (this.answers[c] && !isEmpty(this.answers[c].value)) out[c] = this.answers[c];
      });
      return out;
    },
    validate(questions) {
      const errs = {};
      questions.forEach((q) => {
        const m = validateQuestion(q, this.answers[q.code]);
        if (m) errs[q.code] = m;
      });
      this.errors = { ...errs };
      return Object.keys(errs).length === 0;
    },
    scrollToFirstError() {
      this.$nextTick(() => {
        const code = Object.keys(this.errors)[0];
        const el = code && document.getElementById('q-' + code);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    },
    scrollTop() {
      this.$nextTick(() => {
        const el = this.$refs.top;
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    },
    goTo(i) {
      if (i > this.current && !this.readonly && !this.preview) {
        if (!this.validate(this.section.questions)) {
          this.openNotification('Masih ada jawaban yang perlu dilengkapi pada bagian ini.', 'warning');
          this.scrollToFirstError();
          return;
        }
      }
      this.errors = {};
      this.current = Math.max(0, Math.min(i, this.sections.length - 1));
      this.scrollTop();
      if (this.canSave && this.dirty) this.saveDraft(true);
    },
    async saveDraft(silent = false) {
      if (!this.canSave || this.saving || this.submitting) return;
      clearTimeout(this.timer);
      this.saving = true;
      try {
        await this.axios.post(this.saveUrl, {
          req: 'draft', answers: this.payloadAnswers(), current_section: this.section?.code, ...this.extraPayload,
        });
        this.lastSaved = this.dayjs().format('HH:mm');
        this.dirty = false;
        this.$emit('saved');
        if (!silent) this.openNotification('Draf jawaban tersimpan. Anda dapat melanjutkan kapan saja.', 'success');
      } catch (e) {
        if (!silent) this.openNotification(e.response?.data?.message || 'Gagal menyimpan draf.', 'error');
      } finally {
        this.saving = false;
      }
    },
    async submit() {
      const all = this.sections.flatMap((s) => s.questions);
      if (!this.validate(all)) {
        const first = Object.keys(this.errors)[0];
        const idx = this.sections.findIndex((s) => s.questions.some((q) => q.code === first));
        if (idx >= 0) this.current = idx;
        this.openNotification('Masih ada pertanyaan wajib yang belum dijawab.', 'warning');
        this.scrollToFirstError();
        return;
      }
      if (this.preview) {
        this.done = true;
        this.scrollTop();
        return;
      }
      this.submitting = true;
      clearTimeout(this.timer);
      try {
        await this.axios.post(this.saveUrl, {
          req: 'submit', answers: this.payloadAnswers(), current_section: this.section?.code, ...this.extraPayload,
        });
        this.dirty = false;
        this.done = true;
        this.$emit('submitted');
        this.scrollTop();
      } catch (e) {
        if (e.response?.status === 422 && e.response.data.errors) {
          const errs = {};
          Object.entries(e.response.data.errors).forEach(([k, v]) => { errs[k.replace(/^answers\./, '')] = v[0]; });
          this.errors = errs;
          const first = Object.keys(errs)[0];
          const idx = this.sections.findIndex((s) => s.questions.some((q) => q.code === first));
          if (idx >= 0) this.current = idx;
          this.scrollToFirstError();
        }
        this.openNotification(e.response?.data?.message || 'Gagal mengirim jawaban.', 'error');
      } finally {
        this.submitting = false;
      }
    },
    sectionDone(s) {
      return s.questions.every((q) => !q.is_required || !isEmpty(this.answers[q.code]?.value));
    },
  },
};
</script>

<template>
  <div ref="top" class="scroll-mt-24">
    <!-- selesai -->
    <div v-if="done" class="survey-card p-8 md:p-12 text-center ">
      <div class="mx-auto w-24 h-24 rounded-[28px] grid place-items-center mb-5 text-white"
        style="background:#d97706">
        <Icon icon="solar:confetti-minimalistic-bold-duotone" class="text-5xl" />
      </div>
      <h2 class="text-2xl font-semibold mb-2">{{ preview ? 'Pratinjau selesai' : 'Terima kasih!' }}</h2>
      <p class="text-gray-600 max-w-xl mx-auto whitespace-pre-line">
        {{ preview ? 'Semua validasi lolos. Pada mode pratinjau jawaban tidak disimpan.' : (schema.closing_text || 'Jawaban Anda telah kami terima. Partisipasi Anda sangat berarti bagi peningkatan mutu pendidikan.') }}
      </p>
      <div class="mt-6 flex flex-wrap justify-center gap-2">
        <slot name="done-actions"></slot>
        <a-button v-if="preview" @click="done = false; current = 0">Ulangi Pratinjau</a-button>
      </div>
    </div>

    <!-- pembuka -->
    <div v-else-if="intro" class="survey-card p-6 md:p-10 ">
      <div class="flex items-center gap-3 mb-4">
        <div class="w-12 h-12 rounded-lg grid place-items-center bg-amber-100 text-amber-600"><Icon icon="solar:document-text-bold-duotone" class="text-3xl" /></div>
        <div>
          <div class="text-xs font-bold uppercase tracking-wider text-amber-700">{{ schema.code }}</div>
          <h2 class="text-xl md:text-2xl font-semibold m-0">{{ schema.title }}</h2>
        </div>
      </div>
      <p v-if="schema.description" class="text-gray-600 mb-3 whitespace-pre-line">{{ schema.description }}</p>
      <div v-if="schema.intro_text" class="soft-panel text-[14px] leading-relaxed whitespace-pre-line mb-5">{{ schema.intro_text }}</div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="rounded-lg border border-amber-100 p-3 text-center">
          <div class="text-2xl font-semibold text-amber-600">{{ sections.length }}</div><div class="text-xs text-gray-500">Bagian</div>
        </div>
        <div class="rounded-lg border border-amber-100 p-3 text-center">
          <div class="text-2xl font-semibold text-orange-500">{{ visible.size }}</div><div class="text-xs text-gray-500">Pertanyaan</div>
        </div>
        <div class="rounded-lg border border-amber-100 p-3 text-center">
          <div class="text-2xl font-semibold text-teal-600">±{{ Math.max(5, Math.round(visible.size * 0.25)) }}'</div><div class="text-xs text-gray-500">Menit</div>
        </div>
        <div class="rounded-lg border border-amber-100 p-3 text-center">
          <div class="text-2xl font-semibold text-violet-600"><Icon icon="solar:shield-check-bold" class="inline" /></div><div class="text-xs text-gray-500">Data dirahasiakan</div>
        </div>
      </div>
      <a-button type="primary" size="large" class="btn-brand" @click="intro = false; scrollTop()">
        Mulai Mengisi <Icon icon="solar:arrow-right-linear" class="inline ml-1" />
      </a-button>
    </div>

    <!-- isi kuesioner -->
    <div v-else class="grid gap-5" :class="compact ? '' : 'lg:grid-cols-[260px_1fr]'">
      <!-- stepper -->
      <aside v-if="!compact" class="hidden lg:block">
        <div class="survey-card p-3 sticky top-24">
          <div class="px-2 pt-1 pb-3">
            <div class="flex justify-between text-xs font-bold mb-1"><span>Progres</span><span class="text-amber-700">{{ progress }}%</span></div>
            <div class="progress-track"><div class="progress-fill" :style="{ width: progress + '%' }"></div></div>
          </div>
          <div v-for="(s, i) in sections" :key="s.id || s.code" class="step-dot"
            :class="{ 'is-active': i === current, 'is-done': i !== current && sectionDone(s) }" @click="goTo(i)">
            <span class="num"><Icon v-if="i !== current && sectionDone(s)" icon="mingcute:check-fill" /><template v-else>{{ s.code || i + 1 }}</template></span>
            <span class="leading-tight">{{ s.title }}</span>
          </div>
          <div v-if="canSave && allowDraft" class="px-2 pt-3 text-[11.5px] text-gray-500 flex items-center gap-1">
            <Icon :icon="saving ? 'svg-spinners:180-ring' : 'solar:cloud-check-linear'" />
            <span v-if="saving">Menyimpan...</span>
            <span v-else-if="lastSaved">Draf tersimpan {{ lastSaved }}</span>
            <span v-else>Draf tersimpan otomatis</span>
          </div>
        </div>
      </aside>

      <section class="min-w-0">
        <!-- header bagian (mobile progres) -->
        <div class="survey-card p-4 md:p-5 mb-4">
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-lg grid place-items-center text-white shrink-0" style="background:#d97706">
              <Icon :icon="section?.icon || 'solar:document-text-bold-duotone'" class="text-2xl" />
            </div>
            <div class="flex-1 min-w-0">
              <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Bagian {{ section?.code }} · {{ current + 1 }} dari {{ sections.length }}</div>
              <div class="text-lg font-semibold leading-tight">{{ section?.title }}</div>
            </div>
            <a-tag v-if="readonly" color="blue">Mode lihat</a-tag>
            <a-tag v-else-if="preview" color="purple">Pratinjau</a-tag>
          </div>
          <div v-if="section?.description" class="text-sm text-gray-500 mt-2">{{ section.description }}</div>
          <div class="mt-3" :class="compact ? '' : 'lg:hidden'">
            <div class="flex justify-between text-xs font-bold mb-1"><span>Progres pengisian</span><span class="text-amber-700">{{ progress }}%</span></div>
            <div class="progress-track"><div class="progress-fill" :style="{ width: progress + '%' }"></div></div>
          </div>
        </div>

        <a-alert v-if="closed && !readonly && !preview" type="warning" show-icon class="!mb-4 !rounded-lg"
          message="Periode survei sudah ditutup atau belum dibuka. Jawaban tidak dapat disimpan." />

        <transition-group name="fade" tag="div" class="grid gap-3">
          <question-input v-for="q in section?.questions || []" :key="q.code" :question="q" :model-value="answers[q.code]"
            :readonly="readonly" :error="errors[q.code]" @update:model-value="(v) => setAnswer(q.code, v)" />
        </transition-group>

        <!-- navigasi -->
        <div class="survey-card p-3 md:p-4 mt-4 flex flex-wrap items-center gap-2 sticky bottom-3 z-10">
          <a-button size="large" :disabled="current === 0" @click="goTo(current - 1)">
            <Icon icon="solar:arrow-left-linear" class="inline mr-1" /> Sebelumnya
          </a-button>
          <a-button v-if="canSave && allowDraft" size="large" :loading="saving" @click="saveDraft(false)">
            <Icon icon="solar:diskette-linear" class="inline mr-1" /> Simpan Draf
          </a-button>
          <div class="flex-1"></div>
          <span class="text-xs text-gray-500 hidden md:inline">{{ current + 1 }} / {{ sections.length }}</span>
          <a-button v-if="!isLast" type="primary" size="large" class="btn-brand" @click="goTo(current + 1)">
            Selanjutnya <Icon icon="solar:arrow-right-linear" class="inline ml-1" />
          </a-button>
          <a-popconfirm v-else-if="!readonly" title="Kirim jawaban sekarang? Setelah dikirim jawaban tidak dapat diubah."
            ok-text="Ya, kirim" cancel-text="Periksa lagi" :disabled="preview || (closed && !preview)" @confirm="submit">
            <a-button type="primary" size="large" class="btn-brand" :loading="submitting" :disabled="closed && !preview"
              @click="preview ? submit() : null">
              <Icon icon="solar:plain-3-bold" class="inline mr-1" /> {{ preview ? 'Uji Kirim' : submitLabel }}
            </a-button>
          </a-popconfirm>
        </div>
      </section>
    </div>
  </div>
</template>
