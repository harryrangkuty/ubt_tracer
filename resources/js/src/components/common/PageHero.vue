<script>
export default {
  props: {
    title: String,
    sub: String,
    icon: { type: String, default: 'solar:star-bold-duotone' },
  },
};
</script>

<template>
  <div class="page-hero">
    <div class="relative flex flex-col md:flex-row md:items-center gap-3">
      <div class="hero-icon shrink-0">
        <Icon :icon="icon" class="text-[28px]" />
      </div>
      <div class="flex-1 min-w-0">
        <h1 class="hero-title">{{ title }}</h1>
        <div v-if="sub" class="hero-sub">{{ sub }}</div>
        <slot name="sub"></slot>
      </div>
      <div class="page-hero-actions flex flex-wrap gap-2 items-center">
        <slot></slot>
      </div>
    </div>
  </div>
</template>
