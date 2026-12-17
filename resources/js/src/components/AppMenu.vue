<script>
export default {
    emits: ["update:selectedKeys", "update:openKeys"],
    props: {
        menu: { type: Array, default: () => [] },
        selectedKeys: { type: Array, default: () => [] },
        openKeys: { type: Array, default: () => [] },
        collapsed: { type: Boolean, default: false },
        accordion: { type: Function, default: null },
        theme: { type: String, default: 'dark' },
        searchable: { type: Boolean, default: true }
    },
    data() {
        return {
            ready: false,
            search: ''
        }
    },
    watch: {
        // kotak cari disembunyikan saat collapsed; reset supaya menu tidak tetap terfilter
        collapsed(value) {
            if (value) this.search = ''
        }
    },
    mounted() {
        this.initializeMenu()
    },
    computed: {
        filteredMenu() {
            if (!this.search) return this.menu

            const keyword = this.search.trim().toLowerCase()
            if (!keyword) return this.menu

            const result = []

            let currentGroup = null
            let currentItems = []
            let groupMatched = false

            const pushGroup = () => {
                if (currentGroup && currentItems.length) {
                    result.push(currentGroup)
                    result.push(...currentItems)
                } else if (!currentGroup) {
                    result.push(...currentItems)
                }
            }

            for (const item of this.menu) {

                // GROUP TITLE
                if (!item.key) {
                    pushGroup()

                    currentGroup = item
                    currentItems = []

                    groupMatched =
                        item.title &&
                        item.title.toLowerCase().includes(keyword)

                    continue
                }

                let matched = null

                // kalau group match -> tampilkan semua isi group
                if (groupMatched) {
                    matched = item
                }

                // SUBMENU
                else if (item.submenu) {
                    const parentMatch = item.title.toLowerCase().includes(keyword)
                    const filteredSubmenu = item.submenu.filter(sm =>
                        sm.title.toLowerCase().includes(keyword)
                    )

                    if (parentMatch || filteredSubmenu.length) {
                        matched = {
                            ...item,
                            // judul induk cocok -> tampilkan semua anak
                            submenu: parentMatch ? item.submenu : filteredSubmenu
                        }
                    }
                }

                // MENU BIASA
                else if (item.title.toLowerCase().includes(keyword)) {
                    matched = item
                }

                if (matched) {
                    currentItems.push(matched)
                }
            }

            pushGroup()

            return result
        },

        // saat mencari, semua submenu hasil pencarian dibuka otomatis
        effectiveOpenKeys() {
            if (!this.search) return this.openKeys
            return this.filteredMenu.filter(m => m.key && m.submenu).map(m => m.key)
        },

        // jumlah menu hasil pencarian (tanpa judul kelompok)
        resultCount() {
            return this.filteredMenu.filter(m => m.key).length
        }
    },
    methods: {
        onSelect(keys) {
            this.$emit("update:selectedKeys", keys);
        },
        onOpenChange(keys) {
            // jangan timpa state buka/tutup asli saat sedang mencari
            if (this.search) return
            this.$emit("update:openKeys", keys);
        },
        initializeMenu() {
            const keys = this.selectedKeys

            if (keys && keys.length) {
                const activeKey = keys[0]

                const parent = this.menu.find(m =>
                    m.submenu?.some(sm => sm.key === activeKey)
                )

                if (parent && !this.openKeys.includes(parent.key)) {
                    const newOpenKeys = [...this.openKeys, parent.key]
                    this.$emit("update:openKeys", newOpenKeys)
                }
            }

            this.$nextTick(() => {
                this.ready = true
                this.scrollToActive()
            })
        },
        scrollToActive() {
            this.$nextTick(() => {
                const box = this.$refs.scrollBox
                const active = box?.querySelector(".ant-menu-item-selected")
                if (!active) return

                // gulir vertikal saja, item aktif ke tengah area menu
                const a = active.getBoundingClientRect()
                const b = box.getBoundingClientRect()
                box.scrollTop += (a.top - b.top) - (box.clientHeight / 2) + (a.height / 2)
            })
        }
    }
};
</script>

<template>
    <div class="app-menu-root">
        <!-- pencarian menu -->
        <div v-if="!collapsed && searchable" class="menu-search-wrap">
            <div class="menu-search">
                <Icon icon="mdi:magnify" class="menu-search__icon" />
                <a-input v-model:value="search" placeholder="Cari menu..." allow-clear :bordered="false"
                    @keydown.esc="search = ''" />
            </div>
            <div v-if="search" class="menu-search__count">{{ resultCount }} menu ditemukan</div>
        </div>

        <!-- hanya area ini yang bisa digulir -->
        <div ref="scrollBox" class="menu-scroll">
            <a-menu v-if="ready" :theme="theme" :selectedKeys="selectedKeys" :openKeys="effectiveOpenKeys"
                mode="inline" :inline-collapsed="collapsed" class="app-menu" @select="onSelect" @openChange="onOpenChange">

                <template v-for="m in filteredMenu" :key="m.key ?? m.title">

                    <!-- JUDUL KELOMPOK -->
                    <template v-if="!m.key">
                        <div v-if="collapsed" class="menu-group-rule"></div>
                        <div v-else class="menu-group">
                            <span class="menu-group__title module-grouping-title">{{ m.title }}</span>
                            <span class="menu-group__line"></span>
                        </div>
                    </template>

                    <template v-else-if="m.submenu">
                        <a-sub-menu :key="m.key" :title="m.title">
                            <template v-if="m.icon" #icon>
                                <Icon :icon="m.icon" class="!text-xl" />
                            </template>
                            <a-menu-item v-for="sm in m.submenu" :key="sm.key">
                                <template v-if="sm.icon" #icon>
                                    <Icon :icon="sm.icon" class="!text-base" />
                                </template>
                                <a :href="publicPath(sm.url)" :title="sm.title">{{ sm.title }}</a>
                            </a-menu-item>
                        </a-sub-menu>
                    </template>

                    <template v-else>
                        <a-menu-item :key="m.key">
                            <template v-if="m.icon" #icon>
                                <Icon :icon="m.icon" class="!text-xl" />
                            </template>
                            <a v-if="m.external" :href="m.url" target="_blank" rel="noopener" :title="m.title">
                                {{ m.title }}
                            </a>
                            <a v-else :href="publicPath(m.url)" :title="m.title">{{ m.title }}</a>
                        </a-menu-item>
                    </template>
                </template>
            </a-menu>

            <div v-if="search && filteredMenu.length === 0" class="menu-empty">
                <Icon icon="mdi:magnify-close" class="mb-2 text-4xl opacity-70" />
                <div class="text-center text-sm font-semibold">
                    Tidak ada menu, submenu atau header seperti itu
                </div>
                <div class="mt-1 text-center text-xs opacity-70">
                    Coba gunakan kata kunci lain
                </div>
            </div>
        </div>
    </div>
</template>