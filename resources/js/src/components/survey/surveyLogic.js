// Evaluasi logika kondisional pertanyaan (show if).
// HARUS sama dengan app/Services/SurveyLogic.php
// logic: { match: 'all'|'any', conditions: [{ question, operator, values }] }
// operator: in, not_in, answered, not_answered, gt, lt

export function isEmpty(value) {
  if (value === null || value === undefined || value === '') return true;
  if (Array.isArray(value)) return value.filter((v) => !isEmpty(v)).length === 0;
  if (typeof value === 'object') return Object.values(value).filter((v) => !isEmpty(v)).length === 0;
  return false;
}

function check(c, answers) {
  const value = answers?.[c.question]?.value;
  const values = (Array.isArray(c.values) ? c.values : [c.values]).filter((v) => v !== undefined && v !== null).map(String);
  let given;
  if (Array.isArray(value)) given = value.filter((v) => v === null || typeof v !== 'object').map(String);
  else if (value && typeof value === 'object') given = Object.values(value).filter((v) => v === null || typeof v !== 'object').map(String);
  else given = value === null || value === undefined || value === '' ? [] : [String(value)];

  switch (c.operator || 'in') {
    case 'answered': return given.length > 0;
    case 'not_answered': return given.length === 0;
    case 'not_in': return given.length > 0 && !given.some((g) => values.includes(g));
    case 'gt': return given.length > 0 && parseFloat(given[0]) > parseFloat(values[0] ?? 0);
    case 'lt': return given.length > 0 && parseFloat(given[0]) < parseFloat(values[0] ?? 0);
    default: return given.some((g) => values.includes(g));
  }
}

export function isVisible(logic, answers) {
  if (!logic || !Array.isArray(logic.conditions) || logic.conditions.length === 0) return true;
  const results = logic.conditions.map((c) => check(c, answers));
  return (logic.match || 'all') === 'any' ? results.includes(true) : !results.includes(false);
}

/**
 * Hitung pertanyaan yang tampil secara berurutan (pertanyaan tersembunyi
 * tidak ikut mempengaruhi pertanyaan setelahnya), sama seperti di server.
 */
export function visibleCodes(schema, answers) {
  const clean = {};
  const visible = new Set();
  (schema?.sections || []).forEach((s) => {
    (s.questions || []).forEach((q) => {
      if (!isVisible(q.logic, clean)) return;
      visible.add(q.code);
      const a = answers?.[q.code];
      if (a && !isEmpty(a.value)) clean[q.code] = a;
    });
  });
  return visible;
}

/** Validasi satu pertanyaan di sisi klien (pesan sama dengan server) */
export function validateQuestion(q, answer) {
  const value = answer?.value;
  const s = q.settings || {};
  if (isEmpty(value)) return q.is_required ? `Pertanyaan ${q.code} wajib diisi.` : null;

  if (q.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value))) return `Format email pada ${q.code} tidak valid.`;
  if (q.type === 'number') {
    if (isNaN(Number(value))) return `Jawaban ${q.code} harus berupa angka.`;
    if (s.min !== undefined && s.min !== null && s.min !== '' && Number(value) < Number(s.min)) return `Jawaban ${q.code} minimal ${s.min}.`;
    if (s.max !== undefined && s.max !== null && s.max !== '' && Number(value) > Number(s.max)) return `Jawaban ${q.code} maksimal ${s.max}.`;
  }
  if (q.type === 'multiple_choice' && s.max_select && Array.isArray(value) && value.length > Number(s.max_select)) {
    return `Pertanyaan ${q.code} maksimal ${s.max_select} pilihan.`;
  }
  if (['single_choice', 'multiple_choice', 'dropdown'].includes(q.type)) {
    const selected = Array.isArray(value) ? value.map(String) : [String(value)];
    const needOther = (q.options || []).some((o) => o.other && selected.includes(String(o.value)));
    if (needOther && isEmpty(answer?.other)) return `Mohon sebutkan jawaban "lainnya" pada ${q.code}.`;
  }
  if (['matrix', 'matrix_dual'].includes(q.type) && q.is_required) {
    const rows = (s.rows || []).map((r) => r.key);
    const cols = (s.columns || []).map((c) => c.key);
    for (const r of rows) {
      const rv = value?.[r];
      if (q.type === 'matrix' && isEmpty(rv)) return `Semua baris pada ${q.code} wajib diisi.`;
      if (q.type === 'matrix_dual' && cols.some((c) => isEmpty(rv?.[c]))) return `Semua baris & kolom pada ${q.code} wajib diisi.`;
    }
  }
  return null;
}

export function scaleOf(q) {
  const sc = q.settings?.scale || {};
  const min = Number(sc.min ?? q.settings?.min ?? 1);
  const max = Number(sc.max ?? q.settings?.max ?? 5);
  const labels = sc.labels || q.settings?.labels || [];
  const points = [];
  for (let i = min; i <= max; i++) points.push({ value: i, label: labels[i - min] || '' });
  return { min, max, labels, points };
}
