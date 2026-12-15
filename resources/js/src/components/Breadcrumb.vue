<script>
// Breadcrumb sticky di bawah header. Saat menempel (digulir): melebar penuh sampai tepi,
// sudut rata, latar gradasi hijau lembut dengan garis emas tipis di dasar.
// Semua warna dari token app.scss (.crumb-bar), jadi light/dark mode otomatis.
export default {
  props: {
    // [{ label: 'Dashboard', icon: 'mdi:view-dashboard-outline', link: '/dashboard' }, { label, icon }]
    items: {
      type: Array,
      default: () => [],
    },
    showBackButton: {
      type: Boolean,
      default: true
    },
    // tinggi header sticky SIA (!h-[52px]); breadcrumb menempel tepat di bawahnya
    offset: {
      type: Number,
      default: 52
    }
  },
  data() {
    return {
      stuck: false
    }
  },
  mounted() {
    // capture: ikut menangkap scroll bila halaman digulir di dalam kontainer, bukan hanya window
    window.addEventListener('scroll', this.onScroll, { passive: true, capture: true })
    window.addEventListener('resize', this.onScroll)
    this.$nextTick(this.onScroll)
  },
  beforeUnmount() {
    window.removeEventListener('scroll', this.onScroll, { capture: true })
    window.removeEventListener('resize', this.onScroll)
  },
  methods: {
    // menempel = posisi atas breadcrumb sudah sampai di bawah header
    // Catatan: JANGAN taruh komentar HTML di awal <template>; di mode dev itu membuat root
    // menjadi Fragment sehingga this.$el bukan elemen. Karena itu dipakai ref="root".
    onScroll() {
      const el = this.$refs.root
      if (!el) return
      this.stuck = el.getBoundingClientRect().top <= this.offset + 1
    },
    isCurrent(item, idx) {
      // tanpa link, atau item terakhir = halaman yang sedang dibuka
      return !item.link || idx === this.items.length - 1
    },
    goBack() {
      if (window.history.length > 1) {
        window.history.back();
      } else {
        window.location.href = '/';
      }
    }
  }
}
</script>

<template>
  <div ref="root" class="sticky z-40 mb-2 transition-all duration-300"
    :style="{ top: offset + 'px' }"
    :class="stuck ? '-mx-1 lg:-mx-2' : ''">
    <div class="crumb-bar" :class="{ 'crumb-bar--stuck': stuck }">

      <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
        <ol class="flex items-center gap-1 overflow-x-auto whitespace-nowrap text-[13px] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          <li v-for="(item, idx) in items" :key="idx" class="flex shrink-0 items-center gap-1">

            <!-- halaman aktif: di HP dipotong 240px, di layar sm ke atas tampil penuh -->
            <span v-if="isCurrent(item, idx)" aria-current="page"
              class="crumb-current flex max-w-[240px] items-center gap-1.5 font-semibold sm:max-w-none">
              <Icon v-if="item.icon" :icon="item.icon" class="text-base" />
              <span class="truncate">{{ item.label }}</span>
            </span>

            <a v-else :href="item.link"
              class="crumb-link flex max-w-[200px] items-center gap-1.5 sm:max-w-[320px]">
              <Icon v-if="item.icon" :icon="item.icon" class="text-base" />
              <span class="truncate">{{ item.label }}</span>
            </a>

            <Icon v-if="idx < items.length - 1" icon="mdi:chevron-right" class="crumb-sep text-base" />
          </li>
        </ol>
      </nav>

      <button v-if="showBackButton" type="button" @click="goBack" aria-label="Kembali" class="crumb-back">
        <Icon icon="mdi:arrow-left" class="text-sm" />
        <span class="hidden sm:inline">Kembali</span>
      </button>
    </div>
  </div>
</template>