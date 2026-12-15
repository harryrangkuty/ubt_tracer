<script>
export default {
  props: {
    label: String,
    value: [String, Number],
    icon: { type: String, default: 'solar:chart-2-bold-duotone' },
    variant: { type: String, default: 'amber' },
    foot: String,
    loading: Boolean,
  },
};
</script>

<template>
  <div class="stat-card h-full" :class="'stat-card--' + variant">
    <div class="stat-orb"></div>
    <div class="flex items-start gap-3 relative">
      <div class="stat-icon shrink-0"><Icon :icon="icon" /></div>
      <div class="min-w-0 flex-1">
        <div class="stat-label leading-tight">{{ label }}</div>
        <div v-if="loading" class="skeleton h-7 w-20 mt-1"></div>
        <div v-else class="stat-value">{{ value ?? '-' }}</div>
        <div v-if="foot || $slots.foot" class="stat-foot"><slot name="foot">{{ foot }}</slot></div>
      </div>
    </div>
  </div>
</template>
