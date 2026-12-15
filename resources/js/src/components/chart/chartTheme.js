// Palet & pembuat opsi ECharts untuk Tracer Study (warna dasar kuning-oranye + aksen)
export const PALETTE = ['#f59e0b', '#f97316', '#14b8a6', '#8b5cf6', '#f43f5e', '#0ea5e9', '#84cc16', '#eab308', '#ec4899', '#64748b'];

const isDark = () => document.body.classList.contains('dark-mode');
const textColor = () => (isDark() ? '#e7d3b0' : '#57534e');
const gridLine = () => (isDark() ? 'rgba(251,191,36,.12)' : '#f5ead6');

const tooltip = (extra = {}) => ({
  trigger: 'item',
  backgroundColor: 'rgba(255,251,235,.96)',
  borderColor: '#fcd34d',
  textStyle: { color: '#3b2410', fontSize: 12 },
  ...extra,
});

export function donut(data, { name = '', radius = ['48%', '74%'], legend = true, showPct = true } = {}) {
  return {
    color: PALETTE,
    tooltip: tooltip({ formatter: (p) => `${p.name}<br/><b>${p.value}</b> (${p.percent}%)` }),
    legend: legend ? { bottom: 0, type: 'scroll', textStyle: { color: textColor(), fontSize: 11 }, icon: 'circle', itemWidth: 9 } : undefined,
    series: [{
      name, type: 'pie', radius, center: ['50%', legend ? '44%' : '50%'],
      itemStyle: { borderRadius: 8, borderColor: isDark() ? '#1c1206' : '#fff', borderWidth: 2 },
      label: { show: showPct, formatter: '{d}%', color: textColor(), fontWeight: 700, fontSize: 11 },
      labelLine: { length: 6, length2: 6 },
      data: (data || []).map((d) => ({ name: d.name, value: d.value })),
    }],
  };
}

export function bar(categories, series, { horizontal = false, stack = false, percent = false, colors = PALETTE, rotate = null, max = null, markLine = null } = {}) {
  if (rotate === null) {
    const longest = Math.max(0, ...(categories || []).map((c) => String(c ?? '').length));
    rotate = !horizontal && (categories || []).length > 4 && longest > 8 ? 28 : 0;
  }
  const valueAxis = {
    type: 'value', max,
    axisLabel: { color: textColor(), formatter: percent ? '{value}%' : undefined },
    splitLine: { lineStyle: { color: gridLine(), type: 'dashed' } },
  };
  const catAxis = {
    type: 'category', data: categories,
    axisLabel: { color: textColor(), fontSize: 11, rotate, interval: 0, width: horizontal ? 150 : 90, overflow: 'truncate' },
    axisLine: { lineStyle: { color: gridLine() } },
    axisTick: { show: false },
    inverse: horizontal,
  };
  return {
    color: colors,
    tooltip: tooltip({ trigger: 'axis', axisPointer: { type: 'shadow' }, valueFormatter: percent ? (v) => v + '%' : undefined }),
    legend: series.length > 1 ? { top: 0, textStyle: { color: textColor() }, icon: 'roundRect', itemWidth: 10 } : undefined,
    grid: { left: 8, right: 18, top: series.length > 1 ? 32 : 12, bottom: 6, containLabel: true },
    xAxis: horizontal ? valueAxis : catAxis,
    yAxis: horizontal ? catAxis : valueAxis,
    series: series.map((s, i) => ({
      type: 'bar', barMaxWidth: 28, stack: stack ? 'total' : undefined,
      itemStyle: { borderRadius: stack ? 0 : (horizontal ? [0, 8, 8, 0] : [8, 8, 0, 0]) },
      label: s.label ? { show: true, position: horizontal ? 'right' : 'top', color: textColor(), fontSize: 11, fontWeight: 700, formatter: percent ? '{c}%' : '{c}' } : undefined,
      markLine: i === 0 && markLine ? { symbol: 'none', lineStyle: { color: '#e11d48', type: 'dashed' }, label: { formatter: markLine.label, color: '#e11d48' }, data: [horizontal ? { xAxis: markLine.value } : { yAxis: markLine.value }] } : undefined,
      ...s,
    })),
  };
}

export function line(categories, series, { area = true, percent = false } = {}) {
  return {
    color: PALETTE,
    tooltip: tooltip({ trigger: 'axis' }),
    legend: series.length > 1 ? { top: 0, textStyle: { color: textColor() } } : undefined,
    grid: { left: 8, right: 18, top: series.length > 1 ? 32 : 14, bottom: 6, containLabel: true },
    xAxis: { type: 'category', data: categories, boundaryGap: false, axisLabel: { color: textColor(), fontSize: 11 }, axisLine: { lineStyle: { color: gridLine() } } },
    yAxis: { type: 'value', axisLabel: { color: textColor(), formatter: percent ? '{value}%' : undefined }, splitLine: { lineStyle: { color: gridLine(), type: 'dashed' } } },
    series: series.map((s, i) => ({
      type: 'line', smooth: true, symbolSize: 7,
      lineStyle: { width: 3 },
      areaStyle: area ? {
        color: { type: 'linear', x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: PALETTE[i % PALETTE.length] + '55' }, { offset: 1, color: PALETTE[i % PALETTE.length] + '05' }] },
      } : undefined,
      ...s,
    })),
  };
}

export function radar(indicators, series) {
  return {
    color: ['#f59e0b', '#14b8a6', '#8b5cf6'],
    tooltip: tooltip(),
    legend: { bottom: 0, textStyle: { color: textColor() } },
    radar: {
      indicator: indicators,
      radius: '62%',
      axisName: { color: textColor(), fontSize: 10.5 },
      splitArea: { areaStyle: { color: isDark() ? ['transparent'] : ['#fffbeb', '#fff'] } },
      splitLine: { lineStyle: { color: gridLine() } },
      axisLine: { lineStyle: { color: gridLine() } },
    },
    series: [{ type: 'radar', symbolSize: 5, areaStyle: { opacity: 0.18 }, lineStyle: { width: 2.5 }, data: series }],
  };
}

export function gauge(value, { max = 100, suffix = '%', target = null } = {}) {
  return {
    series: [{
      type: 'gauge', startAngle: 205, endAngle: -25, min: 0, max,
      radius: '95%', center: ['50%', '60%'],
      progress: { show: true, width: 16, roundCap: true, itemStyle: { color: { type: 'linear', x: 0, y: 0, x2: 1, y2: 0, colorStops: [{ offset: 0, color: '#fbbf24' }, { offset: 1, color: '#f97316' }] } } },
      axisLine: { lineStyle: { width: 16, color: [[1, isDark() ? 'rgba(251,191,36,.12)' : '#fef3c7']] }, roundCap: true },
      axisTick: { show: false }, splitLine: { show: false }, axisLabel: { show: false }, pointer: { show: false },
      anchor: { show: false },
      title: { show: true, offsetCenter: [0, '38%'], color: textColor(), fontSize: 11 },
      detail: { valueAnimation: true, offsetCenter: [0, '0%'], fontSize: 28, fontWeight: 800, color: isDark() ? '#fde68a' : '#7c2d12', formatter: (v) => v + suffix },
      data: [{ value: value || 0, name: target !== null ? `Target ${target}${suffix}` : '' }],
    }],
  };
}
