<script>
export default {
  props: { constant: { type: Object, default: () => ({}) } },
  data() { return { key: 1 }; },
};
</script>

<template>
  <div>
    <div class="bg-violet-600 text-white text-center text-sm font-semibold py-2 px-4">
      <Icon icon="solar:eye-bold" class="inline" /> Mode pratinjau kuesioner. Jawaban tidak disimpan.
      <a class="underline ml-2 !text-white" href="javascript:void(0)" @click="key++">Ulang dari awal</a>
    </div>
    <section class="portal-hero portal-hero--soft">
      <div class="relative z-10 max-w-6xl mx-auto px-4 pt-8 pb-14">
        <div class="text-xs font-semibold uppercase tracking-wider text-orange-700">{{ constant.schema.code }}</div>
        <h1 class="text-2xl md:text-4xl font-bold text-stone-900 mt-1">{{ constant.schema.title }}</h1>
      </div>
          <svg class="hero-waves" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,66 C260,96 520,40 780,62 C1040,84 1260,52 1440,64 L1440,90 L0,90 Z" fill="#fbf8f1" />
      </svg>
    </section>
    <div class="max-w-6xl mx-auto px-4 -mt-8 relative z-10">
      <survey-renderer :key="key" :schema="constant.schema" preview :prefill="{ name: 'Contoh Alumni', email: 'alumni@contoh.id', company_name: 'PT Contoh Jaya', alumni_name: 'Contoh Alumni' }" />
    </div>
  </div>
</template>
