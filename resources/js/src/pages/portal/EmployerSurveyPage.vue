<script>
export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() { return { loading: true, data: null, error: null }; },
  computed: {
    base() { return '/pengguna-lulusan/' + this.constant.token; },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      try {
        const { data } = await this.axios.get(this.base + '/read');
        this.data = data;
      } catch (e) {
        this.error = e.response?.data?.message || 'Survei tidak ditemukan atau belum dibuka.';
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<template>
  <div>
    <section class="portal-hero portal-hero--soft">
      <div class="relative z-10 max-w-6xl mx-auto px-4 pt-10 pb-16">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white text-[12.5px] font-bold text-orange-700 mb-3">
          <Icon icon="solar:buildings-2-bold-duotone" /> Survei Kepuasan Pengguna Lulusan
        </div>
        <h1 class="text-2xl md:text-4xl font-bold text-stone-900 mb-2">
          {{ data?.respondent ? 'Yth. ' + (data.respondent.name || 'Bapak/Ibu') : 'Bapak/Ibu Pimpinan Instansi' }}
        </h1>
        <p class="text-stone-800/80 max-w-2xl">
          Kami mohon kesediaan Bapak/Ibu memberikan penilaian terhadap kinerja lulusan kami
          <b v-if="data?.respondent?.alumni">({{ data.respondent.alumni }})</b>. Penilaian ini menjadi masukan penting untuk peningkatan mutu pendidikan.
        </p>
      </div>
          <svg class="hero-waves" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,66 C260,96 520,40 780,62 C1040,84 1260,52 1440,64 L1440,90 L0,90 Z" fill="#fbf8f1" />
      </svg>
    </section>
    <div class="max-w-6xl mx-auto px-4 -mt-8 relative z-10">
      <div v-if="loading" class="skeleton h-80"></div>
      <a-result v-else-if="error" status="404" :title="error" sub-title="Silakan hubungi pengelola tracer study untuk mendapatkan tautan yang benar.">
        <template #extra><a href="/"><a-button>Ke Beranda</a-button></a></template>
      </a-result>
      <survey-renderer v-else :schema="data.schema" :initial-answers="data.answers" :prefill="data.prefill"
        :status="data.status" :save-url="base + '/write'" :autosave="constant.token !== 'umum'" :allow-draft="constant.token !== 'umum'"
        :closed="!data.period.is_running" :readonly="data.status === 'submitted'" submit-label="Kirim Penilaian">
        <template #done-actions>
          <a href="/"><a-button type="primary" class="btn-brand">Selesai</a-button></a>
        </template>
      </survey-renderer>
    </div>
  </div>
</template>
