<script>
// Kerangka halaman publik: landing, portal alumni, survei alumni & pengguna lulusan
export default {
  data() {
    return {
      portal: window._PORTAL || {},
      alumni: window._ALUMNI || null,
      open: false,
      scrolled: false,
      photoError: false,
      theme: {
        token: {
          colorPrimary: '#d97706',
          colorLink: '#b45309',
          colorLinkHover: '#92400e',
          colorBorder: '#e7e5e4',
          colorTextBase: '#1c1917',
          borderRadius: 8,
          fontFamily: "'Inter', system-ui, sans-serif",
        },
      },
    };
  },
  computed: {
    path() { return window.location.pathname; },
    links() {
      const l = [{ href: '/', label: 'Beranda', icon: 'solar:home-2-linear' }];
      if (this.alumni) l.push({ href: '/alumni-portal', label: 'Portal Saya', icon: 'solar:user-circle-linear' });
      l.push({ href: '/pengguna-lulusan/umum', label: 'Survei Pengguna Lulusan', icon: 'solar:buildings-2-linear' });
      return l;
    },
    year() { return new Date().getFullYear(); },
    loginUrl() { return this.portal.login_url || '/login'; },
    waLink() {
      const n = String(this.portal.contact_whatsapp || '').replace(/\D/g, '').replace(/^0/, '62');
      return n ? 'https://wa.me/' + n : null;
    },
  },
  mounted() {
    document.body.classList.remove('dark-mode');
    window.addEventListener('scroll', this.onScroll, { passive: true });
    this.onScroll();
  },
  beforeUnmount() { window.removeEventListener('scroll', this.onScroll); },
  methods: {
    onScroll() { this.scrolled = window.scrollY > 10; },
    active(href) { return href === '/' ? this.path === '/' : this.path.startsWith(href); },
  },
};
</script>

<template>
  <a-config-provider :theme="theme">
    <div class="min-h-screen flex flex-col">
      <header class="portal-nav" :class="{ 'shadow-sm': scrolled }">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center gap-3">
          <a href="/" class="flex items-center gap-2.5 min-w-0">
            <img :src="assetUrl('images/tracer-logo.svg')" class="w-9 h-9" alt="logo" />
            <div class="leading-tight min-w-0">
              <div class="font-bold text-[15px] text-stone-900 truncate">Tracer Study {{ portal.short || 'UBT' }}</div>
              <div class="text-[11px] text-stone-500 truncate">{{ portal.institution || 'Universitas Bunda Thamrin' }}</div>
            </div>
          </a>
          <div class="flex-1"></div>
          <nav class="hidden md:flex items-center gap-1">
            <a v-for="l in links" :key="l.href" :href="l.href"
              class="px-3 h-16 inline-flex items-center text-[14px] font-medium border-b-2 transition"
              :class="active(l.href) ? 'border-amber-600 text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-900'">{{ l.label }}</a>
          </nav>
          <template v-if="alumni">
            <a-dropdown placement="bottomRight">
              <button class="flex items-center gap-2 pl-1 pr-3 py-1 rounded-full bg-white border border-stone-200 hover:border-stone-300">
                <img v-if="alumni.photo && !photoError" :src="alumni.photo" class="w-8 h-8 rounded-full object-cover" alt="foto" @error="photoError = true" />
                <span v-else class="w-8 h-8 rounded-full grid place-items-center text-white font-bold text-sm" style="background:#d97706">{{ (alumni.name || '?').charAt(0) }}</span>
                <span class="hidden sm:inline text-sm font-semibold max-w-[140px] truncate">{{ alumni.name }}</span>
              </button>
              <template #overlay>
                <a-menu>
                  <a-menu-item key="nim" disabled>NIM {{ alumni.nim }}</a-menu-item>
                  <a-menu-item key="home"><a href="/alumni-portal">Portal Saya</a></a-menu-item>
                  <a-menu-divider />
                  <a-menu-item key="out"><a href="/alumni-portal/keluar" class="!text-rose-600">Keluar</a></a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
          </template>
          <a v-else-if="portal.is_admin" href="/dashboard" class="hidden sm:block">
            <a-button type="primary" class="btn-brand"><Icon icon="solar:widget-5-linear" class="inline mr-1" /> Dashboard</a-button>
          </a>
          <a v-else :href="loginUrl" class="hidden sm:block">
            <a-button type="primary" class="btn-brand">
              <Icon icon="solar:login-3-linear" class="inline mr-1" /> Masuk
            </a-button>
          </a>
          <button class="md:hidden w-10 h-10 rounded-lg grid place-items-center hover:bg-stone-100" aria-label="Menu" @click="open = true">
            <Icon icon="solar:hamburger-menu-linear" class="text-2xl" />
          </button>
        </div>
      </header>

      <a-drawer v-model:open="open" placement="right" :width="280" title="Menu">
        <div class="grid gap-1">
          <a v-for="l in links" :key="l.href" :href="l.href" class="flex items-center gap-3 px-3 py-3 rounded-lg font-medium"
            :class="active(l.href) ? 'bg-amber-50 text-amber-800' : 'text-stone-700'">
            <Icon :icon="l.icon" class="text-xl" /> {{ l.label }}
          </a>
          <a v-if="!alumni" :href="loginUrl" class="flex items-center gap-3 px-3 py-3 rounded-lg font-medium text-stone-700">
            <Icon icon="solar:login-3-linear" class="text-xl" /> Masuk dengan SI-DARA
          </a>
          <a v-else href="/alumni-portal/keluar" class="flex items-center gap-3 px-3 py-3 rounded-lg font-medium text-rose-600">
            <Icon icon="solar:logout-2-linear" class="text-xl" /> Keluar
          </a>
        </div>
      </a-drawer>

      <div class="flex-1">
        <slot></slot>
      </div>

      <footer class="portal-footer">
        <svg class="footer-waves" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true">
          <path d="M0,34 C240,6 480,58 760,30 C1020,4 1240,44 1440,22 L1440,60 L0,60 Z" fill="#f59e0b" fill-opacity=".55" />
          <path d="M0,44 C260,20 520,62 800,40 C1060,20 1260,52 1440,36 L1440,60 L0,60 Z" fill="#2b1d0e" />
        </svg>
        <div class="max-w-6xl mx-auto px-4 pt-8 pb-10 grid sm:grid-cols-2 md:grid-cols-[1.4fr_1fr_1fr] gap-8 text-sm">
          <div>
            <div class="flex items-center gap-3 mb-3">
              <span class="w-10 h-10 rounded-lg bg-white grid place-items-center"><img :src="assetUrl('images/tracer-logo.svg')" class="w-8 h-8" alt="logo" /></span>
              <div class="leading-tight">
                <div class="font-bold text-white text-[15px]">Tracer Study {{ portal.short || 'UBT' }}</div>
                <div class="text-xs text-[#b8a88f]">{{ portal.institution || 'Universitas Bunda Thamrin' }}</div>
              </div>
            </div>
            <p class="leading-relaxed m-0 max-w-sm">Penelusuran jejak alumni untuk penjaminan mutu, akreditasi, dan pengembangan kurikulum yang relevan dengan dunia kerja.</p>
          </div>
          <div>
            <div class="footer-title">Tautan</div>
            <div class="grid gap-2">
              <a href="/alumni-portal">Portal Alumni</a>
              <a href="/pengguna-lulusan/umum">Survei Pengguna Lulusan</a>
              <a :href="loginUrl">Masuk (SSO SI-DARA)</a>
              <a v-if="portal.website" :href="portal.website" target="_blank">Website Kampus</a>
            </div>
          </div>
          <div>
            <div class="footer-title">{{ portal.unit || 'Unit Layanan Karir dan Alumni' }}</div>
            <div class="grid gap-2">
              <a v-if="portal.contact_email" :href="'mailto:' + portal.contact_email" class="flex items-center gap-2"><Icon icon="solar:letter-linear" class="text-amber-300" /> {{ portal.contact_email }}</a>
              <a v-if="waLink" :href="waLink" target="_blank" class="flex items-center gap-2"><Icon icon="logos:whatsapp-icon" /> {{ portal.contact_whatsapp }}</a>
            </div>
          </div>
        </div>
        <div class="footer-bottom text-center text-xs py-4 px-4">© {{ year }} {{ portal.institution || 'Universitas Bunda Thamrin' }} · Tracer Study</div>
      </footer>
    </div>
  </a-config-provider>
</template>
