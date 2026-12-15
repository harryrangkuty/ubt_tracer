<script>
import { visibleCodes, scaleOf, isEmpty } from './surveyLogic';

// Menampilkan jawaban satu responden (read-only) per bagian
export default {
  props: {
    schema: { type: Object, required: true },
    answers: { type: Object, default: () => ({}) },
    showHidden: Boolean,
  },
  computed: {
    visible() { return visibleCodes(this.schema, this.answers); },
    sections() {
      return (this.schema.sections || []).map((s) => ({
        ...s,
        questions: (s.questions || []).filter((q) => this.showHidden || this.visible.has(q.code)),
      })).filter((s) => s.questions.length);
    },
  },
  methods: {
    isEmpty,
    labelOf(q, v) {
      const o = (q.options || []).find((x) => String(x.value) === String(v));
      return o ? o.label : v;
    },
    display(q) {
      const a = this.answers[q.code];
      if (!a || isEmpty(a.value)) return null;
      const v = a.value;
      if (Array.isArray(v)) return v.map((x) => this.labelOf(q, x)).join(', ');
      if (['single_choice', 'dropdown'].includes(q.type)) return this.labelOf(q, v);
      if (q.type === 'date') return this.dayjs(v).format('DD MMMM YYYY');
      if (q.type === 'scale') {
        const p = scaleOf(q).points.find((x) => String(x.value) === String(v));
        return p?.label ? `${v} - ${p.label}` : v;
      }
      return v;
    },
    scaleLabel(q, v) {
      const p = scaleOf(q).points.find((x) => String(x.value) === String(v));
      return p?.label || '';
    },
  },
};
</script>

<template>
  <div class="grid gap-4">
    <div v-for="s in sections" :key="s.code">
      <div class="section-title mb-2">Bagian {{ s.code }} · {{ s.title }}</div>
      <div class="rounded-lg border border-amber-100 divide-y divide-amber-50 overflow-hidden">
        <div v-for="q in s.questions" :key="q.code" class="p-3 grid md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-2 text-[13.5px]"
          :class="{ 'opacity-50': !visible.has(q.code) }">
          <div class="flex gap-2">
            <span class="q-code !h-5 !text-[10.5px] !min-w-[30px] shrink-0 rounded-md bg-amber-100 text-amber-800 font-semibold px-1.5 grid place-items-center">{{ q.code }}</span>
            <span class="text-gray-600">{{ q.label }}</span>
          </div>
          <div>
            <template v-if="['matrix', 'matrix_dual'].includes(q.type)">
              <div v-if="isEmpty(answers[q.code]?.value)" class="text-gray-400 italic">Tidak dijawab</div>
              <table v-else class="w-full text-xs">
                <tr v-if="q.type === 'matrix_dual'" class="text-gray-500">
                  <th></th><th v-for="c in q.settings.columns" :key="c.key" class="text-center font-bold px-1">{{ c.label }}</th>
                </tr>
                <tr v-for="r in q.settings.rows || []" :key="r.key" class="border-b border-dashed border-amber-100">
                  <td class="py-1 pr-2">{{ r.label }}</td>
                  <template v-if="q.type === 'matrix'">
                    <td class="py-1 text-right font-bold whitespace-nowrap text-amber-700">
                      {{ answers[q.code].value?.[r.key] ?? '-' }} <span class="font-normal text-gray-400">{{ scaleLabel(q, answers[q.code].value?.[r.key]) }}</span>
                    </td>
                  </template>
                  <td v-else v-for="c in q.settings.columns" :key="c.key" class="py-1 text-center font-bold text-amber-700">{{ answers[q.code].value?.[r.key]?.[c.key] ?? '-' }}</td>
                </tr>
              </table>
            </template>
            <template v-else>
              <span v-if="display(q) !== null" class="font-semibold text-gray-800 whitespace-pre-line">{{ display(q) }}</span>
              <span v-else class="text-gray-400 italic">{{ visible.has(q.code) ? 'Tidak dijawab' : 'Dilewati (logika)' }}</span>
              <div v-if="answers[q.code]?.other" class="text-xs text-gray-500 mt-0.5">Lainnya: {{ answers[q.code].other }}</div>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
