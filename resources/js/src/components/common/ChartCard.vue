<script>
// Kartu berisi grafik ECharts; tinggi bisa diatur, menampilkan "Belum ada data" bila kosong
export default {
  props: {
    title: String,
    icon: String,
    option: Object,
    height: { type: [Number, String], default: 300 },
    empty: Boolean,
    loading: Boolean,
  },
};
</script>

<template>
  <a-card :bordered="false" class="h-full" :body-style="{ padding: '14px 16px' }">
    <template #title>
      <div class="flex items-center gap-2">
        <Icon v-if="icon" :icon="icon" class="text-amber-600 text-lg" />
        <span>{{ title }}</span>
      </div>
    </template>
    <template #extra><slot name="extra"></slot></template>
    <div v-if="loading" class="skeleton" :style="{ height: height + 'px' }"></div>
    <a-empty v-else-if="empty" description="Belum ada data" class="py-10" />
    <v-chart v-else :option="option" autoresize :style="{ height: height + 'px', width: '100%' }" />
    <slot></slot>
  </a-card>
</template>
