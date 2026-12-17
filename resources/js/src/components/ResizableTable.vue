<script setup>
import { h, shallowRef, ref, watch, computed, onMounted, onUpdated, onBeforeUnmount } from 'vue'
import { Table } from 'ant-design-vue'

defineOptions({ inheritAttrs: false })

const props = defineProps({
    columns: { type: Array, default: undefined },
    scroll: { type: Object, default: undefined },
    resizable: { type: Boolean, default: true },
    topScroll: { type: Boolean, default: true },
    pagination: { type: [Object, Boolean], default: undefined },
    dualPagination: { type: Boolean, default: true },
    showTotal: { type: Boolean, default: true },
    mobileBreakpoint: { type: Number, default: 640 },
    mobileCards: { type: Boolean, default: true },
})

/*
 * Opsi per kolom:
 *   className: 'column-action' -> lebar otomatis mengikuti jumlah tombol
 *   autoWidth: true / false    -> paksa / matikan lebar otomatis
 *   mobile: 'title' | 'hide' | 'action', mobileLabel: '...'
 */
const isMobile = ref(false)
let mq = null
const onMq = (e) => { isMobile.value = e.matches }
const cardMode = computed(() => isMobile.value && props.mobileCards)

/* ---------- pagination atas + bawah ---------- */
const innerPagination = computed(() => {
    const p = props.pagination
    if (p === false) return false
    const base = p && typeof p === 'object' ? { ...p } : {}

    if (props.dualPagination) base.position = base.position ?? ['topRight', 'bottomRight']

    if (isMobile.value) {
        base.simple = base.simple ?? true
        base.showSizeChanger = false
        base.showTotal = undefined
        return base
    }

    if (props.showTotal) {
        base.showTotal = base.showTotal ?? ((total, range) =>
            h('span', null, [
                'Menampilkan ',
                h('b', `${range[0]}–${range[1]}`),
                ' dari ',
                h('b', String(total)),
                ' data',
            ]))
    }
    if (!props.dualPagination && !props.showTotal) return p
    return base
})

/* ---------- kolom ---------- */
const keyOf = (c) => c.key ?? c.dataIndex
const EDGE = 5
const AUTO_FALLBACK = 100
const ACTION_SEL = '.ant-btn, button, a, [role="button"]'

const innerColumns = shallowRef(undefined)
const autoW = {} // key kolom -> lebar hasil ukur

function mobileModeOf(c) {
    if (c.mobile) return c.mobile
    if (typeof c.className === 'string' && c.className.includes('column-action')) return 'action'
    if (typeof c.title === 'string' && /^(no\.?|#)$/i.test(c.title.trim())) return 'hide'
    return 'normal'
}

watch(
    () => props.columns,
    (cols) => {
        if (!cols) {
            innerColumns.value = undefined
            return
        }
        // judul kartu di HP: kolom bertanda mobile:'title', bila tak ada pilih kolom nama/judul, atau kolom pertama
        let titleIdx = cols.findIndex((c) => c.mobile === 'title')
        if (titleIdx < 0) {
            titleIdx = cols.findIndex((c) => mobileModeOf(c) === 'normal' && typeof c.title === 'string' && /nama|judul|name|periode|kuesioner|template|unit|program|fakultas|role|permission|menu/i.test(c.title))
        }
        if (titleIdx < 0) titleIdx = cols.findIndex((c) => mobileModeOf(c) === 'normal')
        innerColumns.value = cols.map((c, ci) => {
            const mode = ci === titleIdx && mobileModeOf(c) === 'normal' ? 'title' : mobileModeOf(c)
            const label = c.mobileLabel ?? (typeof c.title === 'string' ? c.title : '')
            const rtAuto = c.autoWidth ?? (mode === 'action')
            const width = rtAuto
                ? (autoW[keyOf(c)] ?? (typeof c.width === 'number' ? c.width : AUTO_FALLBACK))
                : c.width
            return {
                ...c,
                width,
                resizable: false, // diganti handle sendiri
                rtAuto,
                rtResizable:
                    props.resizable &&
                    !rtAuto &&
                    c.resizable !== false &&
                    typeof c.width === 'number' &&
                    !c.fixed,
                minWidth: c.minWidth ?? (rtAuto ? 80 : 60),
                maxWidth: c.maxWidth ?? 600,
                className: [c.className, `rt-m-${mode}`].filter(Boolean).join(' '),
                customCell: (record, index, column) => ({
                    ...(c.customCell ? c.customCell(record, index, column) : {}),
                    'data-label': mode === 'action' || mode === 'title' ? '' : label,
                }),
            }
        })
    },
    { immediate: true }
)

const innerScroll = computed(() => {
    if (cardMode.value) return undefined
    if (!props.scroll) return props.scroll
    if (typeof props.scroll.x !== 'number' || !innerColumns.value) return props.scroll

    const sum = innerColumns.value.reduce((t, c) => t + (Number(c.width) || 0), 0)
    // ada kolom otomatis -> pakai jumlah lebar sebenarnya agar Action tidak melar
    const hasAuto = innerColumns.value.some((c) => c.rtAuto)
    return { ...props.scroll, x: hasAuto ? sum : Math.max(props.scroll.x, sum) }
})

const root = ref(null)
const guide = ref(null)
let dragging = false

const isTh = (el) => el.tagName === 'TH'
const isExtraCol = (el) => /ant-table-(selection-column|row-expand-icon-cell)/.test(el.className)

function mainWrapper() {
    return root.value?.querySelector('.ant-table-wrapper') || null
}

function headerInfo(wrapper) {
    const thead = Array.from(wrapper.querySelectorAll('.ant-table-thead')).find(
        (t) => t.closest('.ant-table-wrapper') === wrapper
    )
    const rows = thead?.querySelectorAll(':scope > tr')
    if (!rows || rows.length !== 1) return null
    const ths = Array.from(rows[0].children).filter(isTh)
    let offset = 0
    while (offset < ths.length && isExtraCol(ths[offset])) offset++
    return { ths, offset }
}

/* ---------- lebar otomatis kolom aksi ---------- */
const px = (v) => parseFloat(v) || 0

function cellWidth(td) {
    const btns = Array.from(td.querySelectorAll(ACTION_SEL)).filter(
        (b) => !b.parentElement.closest(ACTION_SEL)
    )
    const items = btns.length ? btns : Array.from(td.children)
    if (!items.length) return 0

    // <a-space> menaruh gap di .ant-space
    const box = td.querySelector('.ant-space') || items[0].parentElement
    const gap = px(getComputedStyle(box).columnGap)
    const inner = items.reduce((t, el) => {
        const s = getComputedStyle(el)
        return t + el.offsetWidth + px(s.marginLeft) + px(s.marginRight)
    }, 0) + gap * (items.length - 1)

    const cs = getComputedStyle(td)
    return inner + px(cs.paddingLeft) + px(cs.paddingRight) +
        px(cs.borderLeftWidth) + px(cs.borderRightWidth) + 2
}

function autoFit() {
    if (dragging || cardMode.value) return
    const wrapper = mainWrapper()
    const cols = innerColumns.value
    if (!wrapper || !cols || !cols.some((c) => c.rtAuto)) return

    const info = headerInfo(wrapper)
    if (!info) return

    const rows = Array.from(wrapper.querySelectorAll('.ant-table-tbody > tr')).filter(
        (tr) =>
            tr.closest('.ant-table-wrapper') === wrapper &&
            !tr.classList.contains('ant-table-measure-row') &&
            !tr.classList.contains('ant-table-placeholder')
    )
    if (!rows.length) return

    let changed = false
    const next = cols.map((c, i) => {
        if (!c.rtAuto) return c

        let max = 0
        rows.forEach((tr) => {
            const td = tr.children[i + info.offset]
            if (td) max = Math.max(max, cellWidth(td))
        })

        if (!max) return c
        const w = Math.ceil(Math.min(c.maxWidth, Math.max(c.minWidth, max)))
        if (Math.abs(w - Number(c.width)) <= 1) return c

        changed = true
        autoW[keyOf(c)] = w
        return { ...c, width: w }
    })

    if (changed) {
        innerColumns.value = next
        scheduleMeasure()
    }
}

/* ---------- handle di header ---------- */
function installHandles() {
    const wrapper = mainWrapper()
    const cols = innerColumns.value
    if (!wrapper || !cols || cols.some((c) => c.children)) return

    wrapper.querySelectorAll('.ant-table-thead').forEach((thead) => {
        if (thead.closest('.ant-table-wrapper') !== wrapper) return
        const rows = thead.querySelectorAll(':scope > tr')
        if (rows.length !== 1) return

        const ths = Array.from(rows[0].children).filter(isTh)
        let offset = 0
        while (offset < ths.length && isExtraCol(ths[offset])) offset++

        ths.forEach((th, i) => {
            const col = cols[i - offset]
            const existing = th.querySelector(':scope > .rt-handle')
            const ok = col && col.rtResizable && !th.classList.contains('ant-table-cell-scrollbar')

            if (!ok) {
                existing?.remove()
                return
            }
            if (existing) {
                existing.dataset.th = i
                existing.dataset.col = i - offset
                return
            }

            const el = document.createElement('span')
            el.className = 'rt-handle'
            el.title = 'Tarik untuk mengubah lebar kolom'
            el.dataset.th = i
            el.dataset.col = i - offset
            el.addEventListener('pointerdown', onHandleDown)
            el.addEventListener('click', (e) => e.stopPropagation())
            th.appendChild(el)
        })
    })
}

function onHandleDown(e) {
    if (cardMode.value) return
    if (e.button !== undefined && e.button !== 0) return
    e.preventDefault()
    e.stopPropagation()

    const handle = e.currentTarget
    const col = innerColumns.value?.[Number(handle.dataset.col)]
    if (!col) return

    startDrag(e, { th: handle.parentElement, thIdx: Number(handle.dataset.th), col, handle })
}

/* ---------- resize dari isi tabel ---------- */
function columnAt(e) {
    const td = e.target?.closest?.('td')
    if (!td || td.colSpan > 1) return null
    const tr = td.parentElement
    if (!tr || tr.classList.contains('ant-table-measure-row') || tr.classList.contains('ant-table-placeholder')) {
        return null
    }
    if (!tr.closest('.ant-table-tbody')) return null

    const wrapper = td.closest('.ant-table-wrapper')
    if (!wrapper || wrapper !== mainWrapper()) return null

    const rect = td.getBoundingClientRect()
    let idx = td.cellIndex
    let edgeX

    if (rect.right - e.clientX <= EDGE) {
        edgeX = rect.right
    } else if (e.clientX - rect.left <= EDGE && idx > 0) {
        idx -= 1
        edgeX = rect.left
    } else {
        return null
    }

    const info = headerInfo(wrapper)
    if (!info) return null
    const col = innerColumns.value?.[idx - info.offset]
    const th = info.ths[idx]
    if (!col || !col.rtResizable || !th) return null

    return { th, thIdx: idx, col, edgeX }
}

function showGuide(x) {
    const g = guide.value
    const cont = mainWrapper()?.querySelector('.ant-table-container')
    if (!g || !cont) return
    const r = root.value.getBoundingClientRect()
    const c = cont.getBoundingClientRect()
    if (x < c.left || x > c.right) {
        g.style.display = 'none'
        return
    }
    g.style.display = 'block'
    g.style.left = x - r.left - 1 + 'px'
    g.style.top = c.top - r.top + 'px'
    g.style.height = c.height + 'px'
}

function hideGuide() {
    if (guide.value) guide.value.style.display = 'none'
}

function onRootMove(e) {
    if (dragging || cardMode.value || e.pointerType === 'touch') return
    const hit = e.target?.closest?.('td') ? columnAt(e) : null
    root.value.classList.toggle('rt-col-resize', !!hit)
    if (hit) showGuide(hit.edgeX)
    else hideGuide()
}

function onRootLeave() {
    if (dragging) return
    root.value?.classList.remove('rt-col-resize')
    hideGuide()
}

function onRootDown(e) {
    if (dragging || cardMode.value || e.button !== 0 || e.pointerType === 'touch') return
    const hit = e.target?.closest?.('td') ? columnAt(e) : null
    if (!hit) return
    e.preventDefault()
    startDrag(e, hit)
}

/* ---------- inti drag ---------- */
function startDrag(e, { th, thIdx, col, handle = null }) {
    const wrapper = th.closest('.ant-table-wrapper')
    if (!wrapper) return

    const targets = Array.from(wrapper.querySelectorAll('table'))
        .filter((t) => t.closest('.ant-table-wrapper') === wrapper)
        .map((t) => {
            const colEl = t.querySelector(':scope > colgroup')?.children[thIdx]
            return colEl ? { t, colEl, tw: t.getBoundingClientRect().width } : null
        })
        .filter(Boolean)

    const startW = th.getBoundingClientRect().width
    const startX = e.clientX
    let w = startW
    let lastX = startX
    let raf = 0

    dragging = true
    handle?.classList.add('is-active')
    root.value.classList.add('rt-col-resize')
    document.body.style.cursor = 'col-resize'
    document.body.style.userSelect = 'none'

    const apply = () => {
        raf = 0
        w = Math.min(col.maxWidth, Math.max(col.minWidth, startW + (lastX - startX)))
        const d = w - startW
        targets.forEach(({ t, colEl, tw }) => {
            colEl.style.width = w + 'px'
            colEl.style.minWidth = w + 'px'
            t.style.width = tw + d + 'px'
        })
        showGuide(th.getBoundingClientRect().right)
    }

    const move = (ev) => {
        lastX = ev.clientX
        if (!raf) raf = requestAnimationFrame(apply)
    }

    const up = () => {
        window.removeEventListener('pointermove', move)
        window.removeEventListener('pointerup', up)
        window.removeEventListener('pointercancel', up)
        if (raf) cancelAnimationFrame(raf)
        apply()

        // batalkan "click" susulan setelah drag
        if (Math.abs(lastX - startX) > 2) {
            const stop = (ev) => {
                ev.stopPropagation()
                ev.preventDefault()
            }
            window.addEventListener('click', stop, true)
            setTimeout(() => window.removeEventListener('click', stop, true), 60)
        }

        handle?.classList.remove('is-active')
        root.value?.classList.remove('rt-col-resize')
        hideGuide()
        document.body.style.cursor = ''
        document.body.style.userSelect = ''
        dragging = false

        const key = keyOf(col)
        const finalW = Math.round(w)
        if (finalW !== Math.round(startW)) {
            innerColumns.value = innerColumns.value.map((c) =>
                keyOf(c) === key ? { ...c, width: finalW } : c
            )
        }
        syncTopBar()
        scheduleMeasure()
    }

    window.addEventListener('pointermove', move)
    window.addEventListener('pointerup', up)
    window.addEventListener('pointercancel', up)
}

/* ---------- scrollbar atas ---------- */
const topBar = ref(null)
const contentWidth = ref(0)
const showTop = ref(false)

let scroller = null
let ro = null
let mo = null
let measureRaf = 0
let installRaf = 0
let showTimer = null
let setTop = null
let setMain = null

function findScroller() {
    if (!root.value) return null
    return root.value.querySelector(innerScroll.value?.y ? '.ant-table-body' : '.ant-table-content')
}

function measure() {
    if (!scroller || dragging) return
    const t = scroller.querySelector(':scope > table')
    const w = t ? t.offsetWidth : scroller.scrollWidth
    contentWidth.value = w
    const next = !cardMode.value && w > scroller.clientWidth + 1
    clearTimeout(showTimer)
    showTimer = setTimeout(() => { showTop.value = next }, 150)
}

function scheduleMeasure() {
    if (measureRaf) return
    measureRaf = requestAnimationFrame(() => {
        measureRaf = 0
        measure()
    })
}

function scheduleInstall() {
    if (installRaf) return
    installRaf = requestAnimationFrame(() => {
        installRaf = 0
        installHandles()
        autoFit()
    })
}

function syncTopBar() {
    if (scroller && topBar.value) topBar.value.scrollLeft = scroller.scrollLeft
}

// event scroll "gema" dari set scrollLeft sendiri diabaikan agar tidak bergetar
function onScrollerScroll() {
    if (!dragging) hideGuide()
    if (dragging || !topBar.value) return
    if (setMain !== null && Math.abs(scroller.scrollLeft - setMain) <= 1) {
        setMain = null
        return
    }
    if (Math.abs(topBar.value.scrollLeft - scroller.scrollLeft) > 1) {
        topBar.value.scrollLeft = scroller.scrollLeft
        setTop = topBar.value.scrollLeft
    }
}

function onTopScroll() {
    if (dragging || !scroller) return
    if (setTop !== null && Math.abs(topBar.value.scrollLeft - setTop) <= 1) {
        setTop = null
        return
    }
    if (Math.abs(scroller.scrollLeft - topBar.value.scrollLeft) > 1) {
        scroller.scrollLeft = topBar.value.scrollLeft
        setMain = scroller.scrollLeft
    }
}

function attach() {
    scheduleInstall()
    const el = findScroller()
    if (!el || el === scroller) return

    detach()
    scroller = el
    scroller.addEventListener('scroll', onScrollerScroll, { passive: true })

    if (props.topScroll) {
        ro = new ResizeObserver(scheduleMeasure)
        ro.observe(scroller)
        if (scroller.firstElementChild) ro.observe(scroller.firstElementChild)
        measure()
    }
}

function detach() {
    if (scroller) scroller.removeEventListener('scroll', onScrollerScroll)
    if (ro) ro.disconnect()
    scroller = null
    ro = null
}

watch(cardMode, () => {
    hideGuide()
    scheduleMeasure()
    scheduleInstall()
})

onMounted(() => {
    mq = window.matchMedia(`(max-width: ${props.mobileBreakpoint}px)`)
    isMobile.value = mq.matches
    mq.addEventListener('change', onMq)

    attach()
    // render ulang / data baru -> pasang handle & ukur ulang kolom aksi
    mo = new MutationObserver(scheduleInstall)
    mo.observe(root.value, { childList: true, subtree: true })
})
onUpdated(attach)
onBeforeUnmount(() => {
    mq?.removeEventListener('change', onMq)
    detach()
    mo?.disconnect()
    cancelAnimationFrame(measureRaf)
    cancelAnimationFrame(installRaf)
    clearTimeout(showTimer)
})
</script>

<template>
    <div
        ref="root"
        class="rt-root"
        :class="{ 'rt-mobile': isMobile, 'rt-cards': cardMode }"
        @pointermove="onRootMove"
        @pointerleave="onRootLeave"
        @pointerdown="onRootDown"
    >
        <div
            v-if="topScroll"
            v-show="showTop"
            ref="topBar"
            class="rt-top-scroll"
            @scroll.passive="onTopScroll"
        >
            <div class="rt-top-inner" :style="{ width: contentWidth + 'px' }" />
        </div>

        <Table v-bind="$attrs" :columns="innerColumns" :scroll="innerScroll" :pagination="innerPagination">
            <template v-for="(_, name) in $slots" #[name]="slotProps">
                <slot :name="name" v-bind="slotProps || {}" />
            </template>
        </Table>

        <div ref="guide" class="rt-guide" />
    </div>
</template>