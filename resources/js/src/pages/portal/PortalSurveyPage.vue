<script>
export default {
  props: { title: String, constant: { type: Object, default: () => ({}) } },
  data() { return { loading: true, data: null, error: null }; },
  computed: {
    base() { return '/alumni-portal/survei/' + this.constant.period_id; },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      this.loading = true;
      try {
        const { data } = await this.axios.get(this.base + '/read', { params: { req: 'schema' } });
        this.data = data;
      } catch (e) {
        this.error = e.response?.data?.message || 'Gagal memuat kuesioner.';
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
      <div class="relative z-10 max-w-6xl mx-auto px-4 pt-8 pb-14">
        <a href="/alumni-portal" class="text-sm font-bold text-stone-800/80 hover:text-stone-900"><Icon icon="solar:arrow-left-linear" class="inline" /> Portal Alumni</a>
        <h1 class="text-2xl md:text-4xl font-bold text-stone-900 mt-2 mb-1">{{ data?.period?.name || title }}</h1>
        <div v-if="data" class="flex flex-wrap gap-2 text-[12.5px] font-semibold">
          <span class="px-2.5 py-1 rounded-lg bg-white">{{ data.respondent.name }} · {{ data.respondent.nim }}</span>
          <span class="px-2.5 py-1 rounded-lg bg-white">{{ data.respondent.prodi }}</span>
          <span class="px-2.5 py-1 rounded-lg bg-white">Batas {{ dayjs(data.period.end_date).format('DD MMM YYYY') }}</span>
        </div>
      </div>
          <svg class="hero-waves" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,66 C260,96 520,40 780,62 C1040,84 1260,52 1440,64 L1440,90 L0,90 Z" fill="#fbf8f1" />
      </svg>
    </section>
    <div class="max-w-6xl mx-auto px-4 -mt-8 relative z-10">
      <div v-if="loading" class="skeleton h-80"></div>
      <a-result v-else-if="error" status="warning" :title="error">
        <template #extra><a href="/alumni-portal"><a-button>Kembali</a-button></a></template>
      </a-result>
      <survey-renderer v-else :schema="data.schema" :initial-answers="data.answers" :prefill="data.prefill"
        :status="data.status" :current-section="data.current_section" :save-url="base + '/write'"
        :closed="!data.period.is_running" :readonly="data.status === 'submitted'">
        <template #done-actions>
          <a href="/alumni-portal"><a-button type="primary" class="btn-brand">Kembali ke Portal</a-button></a>
        </template>
      </survey-renderer>
    </div>
  </div>
</template>
