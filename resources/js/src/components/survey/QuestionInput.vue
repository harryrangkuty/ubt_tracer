<script>
import { scaleOf } from './surveyLogic';

// Input satu pertanyaan kuesioner. v-model = { value, other }
export default {
  props: {
    question: { type: Object, required: true },
    modelValue: { type: Object, default: () => ({}) },
    readonly: Boolean,
    error: String,
    index: Number,
  },
  emits: ['update:modelValue'],
  computed: {
    q() { return this.question; },
    s() { return this.question.settings || {}; },
    value() { return this.modelValue?.value; },
    other() { return this.modelValue?.other; },
    options() { return this.q.options || []; },
    scale() { return scaleOf(this.q); },
    selectedList() {
      if (Array.isArray(this.value)) return this.value.map(String);
      return this.value === null || this.value === undefined || this.value === '' ? [] : [String(this.value)];
    },
    showOther() {
      return this.options.some((o) => o.other && this.selectedList.includes(String(o.value)));
    },
    rows() { return this.s.rows || []; },
    columns() { return this.s.columns || []; },
    inline() { return this.s.inline || (this.options.length <= 3 && this.options.every((o) => (o.label || '').length < 22)); },
    maxReached() {
      return this.s.max_select && this.selectedList.length >= Number(this.s.max_select);
    },
  },
  methods: {
    emit(patch) {
      if (this.readonly) return;
      this.$emit('update:modelValue', { ...(this.modelValue || {}), ...patch });
    },
    setValue(v) { this.emit({ value: v }); },
    pick(o) {
      const v = String(o.value);
      if (this.q.type === 'multiple_choice') {
        const list = [...this.selectedList];
        const i = list.indexOf(v);
        if (i >= 0) list.splice(i, 1);
        else {
          if (this.maxReached) return;
          list.push(v);
        }
        this.emit({ value: list });
      } else {
        this.emit({ value: this.value === v && !this.q.is_required ? null : v });
      }
    },
    isPicked(o) { return this.selectedList.includes(String(o.value)); },
    matrixValue(row, col = null) {
      const rv = this.value?.[row];
      return col ? rv?.[col] : rv;
    },
    setMatrix(row, val, col = null) {
      if (this.readonly) return;
      const v = { ...(this.value && typeof this.value === 'object' && !Array.isArray(this.value) ? this.value : {}) };
      if (col) v[row] = { ...(v[row] || {}), [col]: val };
      else v[row] = val;
      this.emit({ value: v });
    },
    rowMissing(row) {
      if (!this.error) return false;
      if (this.q.type === 'matrix') return this.matrixValue(row) === undefined || this.matrixValue(row) === null;
      return this.columns.some((c) => this.matrixValue(row, c.key) === undefined || this.matrixValue(row, c.key) === null);
    },
  },
};
</script>

<template>
  <div class="q-block" :class="{ 'has-error': error }" :id="'q-' + q.code">
    <div class="flex items-start gap-3 mb-3">
      <span class="q-code shrink-0">{{ q.code }}</span>
      <div class="flex-1 min-w-0">
        <div class="q-label">{{ q.label }}<span v-if="q.is_required" class="q-req">*</span></div>
        <div v-if="q.help_text" class="q-help">{{ q.help_text }}</div>
        <div v-if="q.type === 'multiple_choice' && s.max_select" class="q-help">Pilih maksimal {{ s.max_select }} jawaban ({{ selectedList.length }}/{{ s.max_select }}).</div>
      </div>
    </div>

    <!-- teks -->
    <a-input v-if="['short_text', 'email', 'phone'].includes(q.type)" :value="value" size="large" :disabled="readonly"
      :placeholder="s.placeholder || (q.type === 'email' ? 'nama@email.com' : q.type === 'phone' ? '08xxxxxxxxxx' : 'Ketik jawaban Anda')"
      :type="q.type === 'email' ? 'email' : q.type === 'phone' ? 'tel' : 'text'" :maxlength="250"
      @update:value="setValue">
      <template #prefix>
        <Icon v-if="q.type === 'email'" icon="solar:letter-linear" class="text-amber-500" />
        <Icon v-else-if="q.type === 'phone'" icon="solar:phone-linear" class="text-amber-500" />
      </template>
    </a-input>

    <a-textarea v-else-if="q.type === 'long_text'" :value="value" :rows="4" :disabled="readonly" show-count :maxlength="2000"
      :placeholder="s.placeholder || 'Tuliskan jawaban Anda'" @update:value="setValue" />

    <a-input-number v-else-if="q.type === 'number'" :value="value === '' || value === undefined ? null : Number(value)" size="large"
      class="!w-full md:!w-72" :disabled="readonly" :min="s.min ?? undefined" :max="s.max ?? undefined" :step="s.step || 1"
      :placeholder="s.placeholder || 'Angka'" :addon-after="s.suffix || undefined" :addon-before="s.prefix || undefined"
      @update:value="(v) => setValue(v === null ? null : v)" />

    <a-date-picker v-else-if="q.type === 'date'" :value="value ? dayjs(value) : null" size="large" class="!w-full md:!w-72"
      format="DD MMMM YYYY" :disabled="readonly" placeholder="Pilih tanggal"
      @update:value="(d) => setValue(d ? d.format('YYYY-MM-DD') : null)" />

    <!-- pilihan -->
    <div v-else-if="['single_choice', 'multiple_choice'].includes(q.type)"
      :class="inline ? 'flex flex-wrap gap-2' : 'grid gap-2 md:grid-cols-2'">
      <button v-for="o in options" :key="o.value" type="button" class="choice"
        :class="{ 'is-active': isPicked(o), 'is-multi': q.type === 'multiple_choice', 'md:!w-auto !w-full': inline }"
        :style="inline ? 'width:auto' : ''"
        :disabled="readonly || (q.type === 'multiple_choice' && maxReached && !isPicked(o))"
        @click="pick(o)">
        <span class="dot"><Icon v-if="isPicked(o)" icon="mingcute:check-fill" class="text-xs" /></span>
        <span>{{ o.label }}</span>
      </button>
    </div>

    <a-select v-else-if="q.type === 'dropdown'" :value="value || undefined" size="large" class="w-full md:!w-96" show-search
      :disabled="readonly" placeholder="Pilih salah satu" option-filter-prop="label" allow-clear
      :options="options.map((o) => ({ value: String(o.value), label: o.label }))"
      @update:value="(v) => setValue(v ?? null)" />

    <!-- skala likert -->
    <div v-else-if="q.type === 'scale'">
      <div class="flex flex-wrap gap-2 items-center">
        <button v-for="p in scale.points" :key="p.value" type="button" class="scale-btn" :disabled="readonly"
          :class="{ 'is-active': String(value) === String(p.value) }" :title="p.label" @click="setValue(String(p.value))">{{ p.value }}</button>
      </div>
      <div class="flex justify-between text-xs text-gray-500 mt-2 md:w-[420px]" v-if="scale.labels.length">
        <span>{{ scale.labels[0] }}</span><span>{{ scale.labels[scale.labels.length - 1] }}</span>
      </div>
    </div>

    <!-- matriks -->
    <div v-else-if="q.type === 'matrix'" class="overflow-x-auto -mx-1 px-1">
      <table class="matrix-table min-w-[560px]">
        <thead>
          <tr>
            <th class="w-[42%]">Aspek</th>
            <th v-for="p in scale.points" :key="p.value"><div>{{ p.value }}</div><div class="font-semibold normal-case text-[10px] leading-tight">{{ p.label }}</div></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(r, ri) in rows" :key="r.key" :class="{ 'row-missing': rowMissing(r.key) }">
            <td><span class="text-amber-700 font-bold mr-1">{{ ri + 1 }}.</span>{{ r.label }}</td>
            <td v-for="p in scale.points" :key="p.value">
              <button type="button" class="matrix-radio" :disabled="readonly"
                :class="{ 'is-active': String(matrixValue(r.key)) === String(p.value) }"
                @click="setMatrix(r.key, String(p.value))">{{ p.value }}</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- matriks ganda -->
    <div v-else-if="q.type === 'matrix_dual'" class="overflow-x-auto -mx-1 px-1">
      <div class="soft-panel text-xs mb-3 flex flex-wrap gap-x-4 gap-y-1">
        <span v-for="p in scale.points" :key="p.value"><b>{{ p.value }}</b> = {{ p.label }}</span>
      </div>
      <table class="matrix-table min-w-[720px]">
        <thead>
          <tr>
            <th rowspan="2" class="w-[34%]">Kompetensi</th>
            <th v-for="c in columns" :key="c.key" :colspan="scale.points.length" class="!rounded-none">{{ c.label }}</th>
          </tr>
          <tr>
            <template v-for="c in columns" :key="'h' + c.key">
              <th v-for="p in scale.points" :key="c.key + p.value" class="!rounded-none">{{ p.value }}</th>
            </template>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(r, ri) in rows" :key="r.key" :class="{ 'row-missing': rowMissing(r.key) }">
            <td><span class="text-amber-700 font-bold mr-1">{{ ri + 1 }}.</span>{{ r.label }}</td>
            <template v-for="(c, ci) in columns" :key="r.key + c.key">
              <td v-for="p in scale.points" :key="r.key + c.key + p.value" :class="ci > 0 && p.value === scale.min ? 'border-l-2 border-amber-200' : ''">
                <button type="button" class="matrix-radio !w-[26px] !h-[26px]" :disabled="readonly"
                  :class="{ 'is-active': String(matrixValue(r.key, c.key)) === String(p.value) }"
                  @click="setMatrix(r.key, String(p.value), c.key)">{{ p.value }}</button>
              </td>
            </template>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- isian "lainnya" -->
    <div v-if="showOther" class="mt-3">
      <a-input :value="other" :disabled="readonly" placeholder="Sebutkan..." :maxlength="250" @update:value="(v) => emit({ other: v })">
        <template #prefix><Icon icon="solar:pen-new-square-linear" class="text-amber-500" /></template>
      </a-input>
    </div>

    <div v-if="error" class="mt-2 text-[13px] font-semibold text-rose-600 flex items-center gap-1">
      <Icon icon="solar:danger-circle-bold" /> {{ error }}
    </div>
  </div>
</template>
