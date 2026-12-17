<script>
import { theme } from 'ant-design-vue'

export default {
  props: {
    menu: {
      type: Object,
      default: null
    }
  },

  data() {
    return {
      collapsed: false,
      drawerVisible: false,
      openKeys: [],
      selectedKeys: [],
      isMobile: window.innerWidth <= 768,
      notifications: [],
      isDark: false,
      isFullscreen: false,
      now: new Date(),
      searchText: '',
      searchOpen: false,
      clockTimer: null,

      darkAlgorithm: theme.darkAlgorithm,
      defaultAlgorithm: theme.defaultAlgorithm
    };
  },

  watch: {
    collapsed(value) {
      // di mobile sidebar dipaksa collapsed; jangan timpa preferensi desktop
      if (this.isMobile) return
      this.setLocalStorage('sidebar-collapsed', value)
    }
  },

  created() {
    // key menu = segmen pertama path (mis. /alumni/read -> alumni)
    const first = this.route.replace(/^\/+/, '').split('/')[0]
    this.openKeys = [first]
    this.selectedKeys = [first]

    if (this.isMobile) {
      this.collapsed = true // mobile default collapsed
    } else {
      this.collapsed = this.getLocalStorage('sidebar-collapsed', false)
    }

    const darkSaved = localStorage.getItem("darkmode")
    this.isDark = darkSaved === "true"

    // penting: app.scss membaca kelas ini untuk seluruh tema gelap
    document.body.classList.toggle("dark-mode", this.isDark)
  },

  mounted() {
    window.addEventListener("resize", this.handleResize)
    document.addEventListener("fullscreenchange", this.onFullscreenChange)
    // jam di navbar diperbarui tiap 20 detik (cukup untuk tampilan HH:mm)
    this.clockTimer = setInterval(() => { this.now = new Date() }, 20000)
  },

  beforeUnmount() {
    window.removeEventListener("resize", this.handleResize)
    document.removeEventListener("fullscreenchange", this.onFullscreenChange)
    if (this.clockTimer) clearInterval(this.clockTimer)
  },

  computed: {
    // navigasi bawah (mobile): hanya menu yang memang boleh diakses user ini
    bottomNav() {
      const flat = []
      for (const m of (this.menu || [])) {
        if (!m.key) continue
        if (m.submenu) flat.push(...m.submenu)
        else if (!m.external) flat.push(m)
      }
      const wanted = [
        ['dashboard', 'Beranda', 'solar:widget-2-linear'],
        ['alumni', 'Alumni', 'solar:users-group-rounded-linear'],
        ['responses', 'Respons', 'solar:clipboard-check-linear'],
        ['analytics', 'Analisis', 'solar:chart-2-linear'],
      ]
      const items = []
      for (const [key, label, icon] of wanted) {
        const found = flat.find(m => m.key === key)
        if (found) items.push({ key, label, icon, url: found.url })
      }
      // lengkapi sampai 4 dengan menu lain yang tersedia
      for (const m of flat) {
        if (items.length >= 4) break
        if (!items.some(i => i.key === m.key)) {
          items.push({ key: m.key, label: m.title.split(' ')[0], icon: m.icon || 'solar:widget-2-linear', url: m.url })
        }
      }
      return items
    },

    // daftar menu datar beserta nama kelompoknya (untuk judul header dan pencarian)
    flatMenu() {
      const out = []
      let group = ''
      for (const m of (this.menu || [])) {
        if (!m.key) { group = m.title; continue }
        if (m.submenu) m.submenu.forEach(sm => out.push({ ...sm, group: m.title }))
        else out.push({ ...m, group })
      }
      return out
    },

    currentMenu() {
      const first = this.route.replace(/^\/+/, '').split('/')[0]
      return this.flatMenu.find(m => m.key === first) || null
    },

    crumbText() {
      const c = this.currentMenu
      if (!c) return 'Beranda'
      return c.group ? `${c.group.charAt(0)}${c.group.slice(1).toLowerCase()}` : 'Beranda'
    },

    searchResults() {
      const q = this.searchText.trim().toLowerCase()
      if (!q) return []
      return this.flatMenu.filter(m => m.title.toLowerCase().includes(q)).slice(0, 8)
    },

    canReport() { return this.flatMenu.some(m => m.key === 'reports') },

    unreadCount() {
      return this.notifications.filter(n => !n.read).length
    },

    dateText() {
      return this.now.toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'short', year: 'numeric'
      })
    },

    timeText() {
      return this.now
        .toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false })
        .replace('.', ':')
    },

    antTheme() {
      const shared = {
        colorWarning: '#f59e0b',
        colorError: '#e11d48',
        colorSuccess: '#0d9488',
        colorInfo: '#0284c7',
        borderRadius: 8,
        fontFamily: "'Inter', -apple-system, 'Segoe UI', sans-serif",
      }

      const light = {
        ...shared,
        colorPrimary: '#d97706',   // amber
        colorLink: '#b45309',
        colorLinkHover: '#92400e',
        colorBgLayout: 'transparent',
        colorBorder: '#e7e5e4',
        colorBorderSecondary: '#f0efed',
        colorTextBase: '#1c1917',
      }

      const dark = {
        ...shared,
        colorPrimary: '#f59e0b',
        colorLink: '#fbbf24',
        colorBgBase: '#0f0e0d',
        colorBgContainer: '#1a1917',
        colorBgElevated: '#22201e',
        colorBgLayout: 'transparent',
        colorTextBase: '#f5f5f4',
        colorBorder: '#3d3a36',
        colorBorderSecondary: '#2e2b28',
      }

      // menu transparan supaya gradasi + pola sidebar dari app.scss terlihat
      const menuTransparent = {
        itemBg: 'transparent',
        subMenuItemBg: 'transparent',
        darkItemBg: 'transparent',
        darkSubMenuItemBg: 'transparent',
      }

      const lightComponents = {
        Card: { colorBorderSecondary: 'transparent' },
        Modal: { colorBorder: 'transparent' },
        Button: { primaryShadow: 'none' },
        Menu: menuTransparent,
      }

      const darkComponents = {
        Card: { colorBorderSecondary: '#2e2b28' },
        Modal: { colorBorder: '#2e2b28' },
        Button: { primaryShadow: 'none' },
        Menu: menuTransparent,
      }

      return {
        algorithm: this.isDark ? this.darkAlgorithm : this.defaultAlgorithm,
        token: this.isDark ? dark : light,
        components: this.isDark ? darkComponents : lightComponents
      }
    }
  },

  methods: {
    handleResize() {
      this.isMobile = window.innerWidth <= 768
      if (this.isMobile) {
        this.collapsed = true
      }
    },

    accordion() {
      if (this.openKeys.length > 1)
        this.openKeys.shift()
    },

    toggleLogoClick() {
      if (this.isMobile) {
        this.drawerVisible = true
      } else {
        this.collapsed = !this.collapsed
      }
    },

    async switchRole(id) {
      const vm = this;
      if (vm.user.active_role_id === id) return;
      vm.loadingTrue()
      const response = await vm.axios.post(`/user-profile/write`, { req: 'switch_role', role_id: id }).catch((e) => vm.$onAjaxError(e))
      if (response && response.data) {
        vm.openNotification('Berhasil mengubah role, memuat ulang...', 'success');
        setTimeout(() => window.location.replace('/dashboard'), 500)
      }
    },

    onSearchBlur() { setTimeout(() => { this.searchOpen = false }, 150) },

    goSearch(item) {
      this.searchOpen = false
      this.searchText = ''
      window.location.href = this.publicPath(item.url)
    },

    goFirstResult() {
      if (this.searchResults.length) this.goSearch(this.searchResults[0])
    },

    toggleFullscreen() {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.()
      } else {
        document.exitFullscreen?.()
      }
    },

    onFullscreenChange() {
      this.isFullscreen = !!document.fullscreenElement
    },

    toggleDark() {
      this.isDark = !this.isDark
      localStorage.setItem("darkmode", this.isDark ? "true" : "false")
      document.body.classList.toggle("dark-mode", this.isDark)
    },

    onImageError(event) {
      event.target.src = '/images/user-icon.webp';
    }
  }
};
</script>

<template>
  <a-config-provider :theme="antTheme">
    <a-layout class="min-h-screen h-full">

      <!-- ================= SIDEBAR DESKTOP ================= -->
      <a-layout-sider v-if="!isMobile" v-model:collapsed="collapsed" :trigger="null" theme="light" width="250"
        collapsed-width="65" collapsible class="app-sider !fixed left-0 top-0 bottom-0 h-screen">

        <!-- brand: tetap diam, tidak ikut tergulir -->
        <a class="brand-block shrink-0 cursor-pointer" @click.prevent="toggleLogoClick">
          <div class="brand-logo" :class="collapsed ? 'brand-logo--sm' : ''">
            <img :src="publicPath('images/tracer-logo.svg')" alt="Logo Tracer Study" />
          </div>
          <div class="brand-text" :class="{ 'brand-text--hidden': collapsed }">
            <h1 class="brand-title">Tracer Study</h1>
            <p class="brand-sub">Universitas Bunda Thamrin</p>
          </div>
        </a>

        <!-- daftar menu: hanya bagian ini yang bisa digulir -->
        <AppMenu theme="light" :menu="menu" :searchable="false" v-model:selectedKeys="selectedKeys" v-model:openKeys="openKeys"
          :collapsed="collapsed" :accordion="accordion" />

        <div class="sider-user shrink-0" :class="{ 'sider-user--sm': collapsed }">
          <img :src="user.photo ? user.photo : '/images/user-icon.webp'" @error="onImageError" alt="" />
          <div v-if="!collapsed" class="min-w-0">
            <div class="sider-user__name">{{ user.name }}</div>
            <div class="sider-user__role">{{ user.active_role?.display_name || 'Pengguna' }}</div>
          </div>
        </div>
      </a-layout-sider>

      <!-- ================= DRAWER MOBILE ================= -->
      <a-drawer v-model:open="drawerVisible" placement="left" :width="284" :closable="false"
        root-class-name="nav-drawer"
        :body-style="{ padding: 0, display: 'flex', flexDirection: 'column', overflow: 'hidden' }">
        <template #title>
          <div class="drawer-brand">
            <span class="drawer-brand__logo">
              <img :src="publicPath('images/tracer-logo.svg')" alt="Logo Tracer Study" />
            </span>
            <span class="drawer-brand__text">
              <span class="drawer-brand__name">Tracer Study</span>
              <span class="drawer-brand__sub">Univ. Bunda Thamrin</span>
            </span>
            <button @click="drawerVisible = false" aria-label="Tutup menu" class="drawer-brand__close">
              <Icon icon="bi:x-lg" class="text-lg" />
            </button>
          </div>
        </template>
        <AppMenu theme="light" :menu="menu" v-model:selectedKeys="selectedKeys" v-model:openKeys="openKeys"
          :collapsed="false" :accordion="accordion" />
        <template #footer>
          <div class="sider-version !border-0 !p-0">versi 1.0</div>
        </template>
      </a-drawer>

      <!-- ================= AREA KONTEN ================= -->
      <a-layout :class="[
        'app-shell',
        isMobile ? 'ml-0' : (collapsed ? 'ml-[65px]' : 'ml-[250px]')
      ]">

        <!-- HEADER (sticky: tetap di atas saat halaman digulir) -->
        <a-layout-header
          class="app-header !px-3 md:!px-6 !h-[64px] !leading-none flex items-center justify-between gap-3">

          <div class="flex min-w-0 items-center gap-x-3">
            <button v-if="!isMobile" class="hdr-btn" @click.prevent="toggleLogoClick" aria-label="Buka atau tutup menu">
              <Icon icon="solar:hamburger-menu-linear" class="text-2xl" />
            </button>
            <span v-if="isMobile" class="hdr-logo"><img :src="publicPath('images/tracer-logo.svg')" alt="Logo" /></span>
            <div class="hdr-title min-w-0">
              <div class="hdr-title__crumb">{{ crumbText }} <span v-if="currentMenu">/ {{ currentMenu.title }}</span></div>
              <div class="hdr-title__name">{{ currentMenu ? currentMenu.title : 'Tracer Study' }}</div>
            </div>
          </div>

          <div class="flex min-w-0 items-center gap-x-2 md:gap-x-3">

            <!-- cari menu -->
            <div v-if="!isMobile" class="hdr-search">
              <Icon icon="solar:magnifer-linear" class="hdr-search__icon" />
              <input v-model="searchText" type="search" placeholder="Cari menu…" aria-label="Cari menu"
                @focus="searchOpen = true" @blur="onSearchBlur" @keydown.enter="goFirstResult" />
              <div v-if="searchOpen && searchText" class="hdr-search__pop">
                <a v-for="m in searchResults" :key="m.key" :href="publicPath(m.url)" class="hdr-search__item" @mousedown.prevent="goSearch(m)">
                  <Icon :icon="m.icon || 'solar:widget-2-linear'" />
                  <span>{{ m.title }}</span>
                  <small>{{ m.group }}</small>
                </a>
                <div v-if="!searchResults.length" class="hdr-search__empty">Menu tidak ditemukan</div>
              </div>
            </div>

            <button class="hdr-btn" @click="toggleDark" :aria-label="isDark ? 'Mode terang' : 'Mode gelap'" :title="isDark ? 'Mode terang' : 'Mode gelap'">
              <Icon :icon="isDark ? 'solar:sun-2-linear' : 'solar:moon-linear'" class="text-2xl" />
            </button>

            <a-dropdown>
              <button class="hdr-btn relative" aria-label="Notifikasi">
                <Icon icon="solar:bell-linear" class="text-2xl" />
                <span v-if="unreadCount > 0" class="bell-dot"></span>
              </button>
              <template #overlay>
                <a-menu class="w-72">
                  <div class="flex items-center justify-between border-b border-hairline px-4 py-2.5">
                    <span class="font-semibold">Notifikasi</span>
                  </div>

                  <a-menu-item v-if="notifications.length === 0" class="!py-6 text-center !text-gray-400">
                    Tidak ada notifikasi baru
                  </a-menu-item>

                  <a-menu-item v-for="(notif, i) in notifications" :key="i" class="!h-auto !p-0">
                    <div class="flex cursor-pointer items-start gap-x-3 px-4 py-3">
                      <Icon :icon="notif.icon" class="mt-0.5 text-lg text-amber-700" />
                      <div class="flex-1 whitespace-normal">
                        <div class="text-sm font-semibold text-gray-800">{{ notif.title }}</div>
                        <div class="text-xs text-gray-500">{{ notif.message }}</div>
                        <div class="mt-0.5 text-[11px] text-gray-400">{{ notif.time }}</div>
                      </div>
                      <span v-if="!notif.read" class="mt-1 h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                    </div>
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>

            <a v-if="canReport && !isMobile" href="/reports" class="hdr-cta">
              <Icon icon="solar:document-text-linear" class="text-base" /> Laporan
            </a>

            <a-dropdown>
              <a class="user-link" aria-label="Profil">
                <span class="avatar-wrap">
                  <img :src="user.photo ? user.photo : '/images/user-icon.webp'" @error="onImageError"
                    class="avatar-ring h-10 w-10 rounded-full bg-white object-cover object-center" />
                </span>
              </a>

              <template #overlay>
                <a-menu class="w-72">
                  <div class="profile-head">
                    <img :src="user.photo ? user.photo : '/images/user-icon.webp'" @error="onImageError"
                      class="mx-auto h-14 w-14 rounded-full object-cover object-center border border-stone-200" />
                    <div class="mt-2">
                      <div class="p-name truncate">{{ user.name }}</div>
                      <div v-if="user.scope" class="mt-0.5 text-xs text-gray-500">{{ user.scope }}</div>
                      <span v-if="user.active_role" class="p-role">{{ user.active_role?.display_name }}</span>
                    </div>
                  </div>
                  <template v-if="(user.role_list || []).length > 1">
                    <div class="px-4 pb-1 pt-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">Ganti Role</div>
                    <a-menu-item v-for="r in user.role_list" :key="'role-' + r.id" @click="switchRole(r.id)">
                      <span class="flex items-center gap-2 font-medium">
                        <Icon :icon="r.id === user.active_role_id ? 'mdi:radiobox-marked' : 'mdi:radiobox-blank'" class="text-amber-600" />
                        {{ r.display_name }}
                      </span>
                    </a-menu-item>
                  </template>
                  <a-menu-item key="portal">
                    <a href="/" target="_blank" class="flex items-center font-medium">
                      <Icon icon="solar:global-linear" class="mr-2 text-stone-500" />
                      Buka Portal Alumni
                    </a>
                  </a-menu-item>
                  <a-menu-item key="logout">
                    <a href="/logout" class="flex items-center font-medium text-red-500 hover:text-red-600">
                      <Icon icon="solar:logout-2-linear" class="mr-2 text-red-500" />
                      Logout
                    </a>
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
          </div>
        </a-layout-header>

        <a-layout-content class="px-3 md:px-6 pb-6">
          <slot></slot>
        </a-layout-content>

        <!-- FOOTER (sticky di bawah, tinggi sama dengan baris versi sidebar): © 2026 - nama sistem -->
        <a-layout-footer class="sticky bottom-0 z-40 !bg-transparent !p-0">
          <div class="app-footer">
            <div class="app-footer__inner">
              <span>&copy; {{ currentYear }}</span>
              <span class="app-footer__sep"></span>
              <span class="app-footer__brand">Tracer Study Universitas Bunda Thamrin</span>
            </div>
          </div>
        </a-layout-footer>
      </a-layout>

      <!-- ================= NAVIGASI BAWAH (MOBILE) ================= -->
      <nav v-if="isMobile" class="bottom-nav" aria-label="Navigasi utama">
        <a v-for="item in bottomNav" :key="item.key" :href="publicPath(item.url)"
          :class="['bottom-nav__item', { 'is-active': selectedKeys.includes(item.key) }]">
          <Icon :icon="item.icon" class="bottom-nav__icon" />
          <span>{{ item.label }}</span>
        </a>
        <button type="button" class="bottom-nav__item" @click="drawerVisible = true">
          <Icon icon="solar:hamburger-menu-linear" class="bottom-nav__icon" />
          <span>Menu</span>
        </button>
      </nav>
    </a-layout>
  </a-config-provider>
</template>

<style scoped>
:deep(.ant-dropdown-menu-submenu-title) {
  display: flex !important;
  align-items: center !important;
}
</style>