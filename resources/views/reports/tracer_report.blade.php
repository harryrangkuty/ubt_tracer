@php
    $k = $overview['kpi'];
    $fmt = fn ($n, $d = 0) => $n === null ? '-' : number_format((float) $n, $d, ',', '.');
    $bar = function ($pct, $color = '#f59e0b') {
        $w = max(0, min(100, (float) $pct));
        return '<div class="bar"><div class="fill" style="width:' . $w . '%;background:' . $color . '"></div></div>';
    };
    $colors = ['#f59e0b', '#f97316', '#0d9488', '#7c3aed', '#e11d48', '#0284c7', '#65a30d', '#a16207'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Tracer Study</title>
    <style>
        @page { margin: 28px 34px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #2b1d0a; }
        h1 { font-size: 20px; margin: 0; color: #7c2d12; }
        h2 { font-size: 13.5px; margin: 20px 0 8px; padding: 6px 10px; background: #fef3c7; border-left: 4px solid #f59e0b; color: #7c2d12; }
        h3 { font-size: 11.5px; margin: 12px 0 6px; color: #9a3412; }
        .cover { padding: 22px; border-radius: 10px; background: #f59e0b; color: #fff; margin-bottom: 14px; }
        .cover .sub { font-size: 11px; opacity: .95; margin-top: 4px; }
        .muted { color: #8a6a3a; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th { background: #fde68a; color: #4a2c06; font-weight: bold; text-align: left; padding: 5px 6px; font-size: 9.5px; border: 1px solid #f5d27a; }
        td { padding: 4px 6px; border: 1px solid #f3e3c0; font-size: 9.5px; vertical-align: middle; }
        tr:nth-child(even) td { background: #fffbeb; }
        .num { text-align: right; }
        .kpi { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 0 -6px; }
        .kpi td { border: 1px solid #fcd34d; background: #fffbeb; border-radius: 8px; padding: 10px; width: 25%; }
        .kpi .v { font-size: 17px; font-weight: bold; color: #c2410c; }
        .kpi .l { font-size: 9px; color: #8a6a3a; margin-top: 2px; }
        .bar { width: 100%; height: 8px; background: #fef3c7; border-radius: 4px; }
        .fill { height: 8px; border-radius: 4px; }
        .ok { color: #0f766e; font-weight: bold; }
        .bad { color: #be123c; font-weight: bold; }
        .note { padding: 8px 10px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 6px; margin: 6px 0; }
        .footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8.5px; color: #a08050; text-align: center; }
        .page-break { page-break-after: always; }
        ul { margin: 4px 0 4px 16px; padding: 0; }
        li { margin-bottom: 3px; }
    </style>
</head>
<body>
<div class="footer">{{ $institution }} &middot; Laporan Tracer Study &middot; dibuat {{ $generated_at }}</div>

<div class="cover">
    <div style="font-size:10px;letter-spacing:2px;">LAPORAN TRACER STUDY</div>
    <h1 style="color:#fff;margin-top:4px;">{{ $scope_name }}</h1>
    <div class="sub">{{ $period?->name ?? 'Semua Periode' }} &middot; {{ $institution }}</div>
    <div class="sub">{{ $unit }}</div>
</div>

<h2>1. Ringkasan Eksekutif</h2>
<table class="kpi">
    <tr>
        <td><div class="v">{{ $fmt($k['response_rate'], 1) }}%</div><div class="l">Response rate (target {{ $k['target_rate'] }}%)</div></td>
        <td><div class="v">{{ $fmt($k['employed_rate'], 1) }}%</div><div class="l">Bekerja / berwirausaha</div></td>
        <td><div class="v">{{ $fmt($k['avg_waiting'], 1) }} bln</div><div class="l">Rata-rata masa tunggu</div></td>
        <td><div class="v">{{ $fmt($k['field_match_rate'], 1) }}%</div><div class="l">Kesesuaian bidang kerja</div></td>
    </tr>
    <tr>
        <td><div class="v">Rp {{ $fmt($k['avg_income']) }}</div><div class="l">Rata-rata pendapatan / bulan</div></td>
        <td><div class="v">{{ $fmt($k['waiting_le6'], 1) }}%</div><div class="l">Dapat kerja &le; 6 bulan</div></td>
        <td><div class="v">{{ $fmt($k['avg_satisfaction'], 2) }}</div><div class="l">Kepuasan pendidikan (1-5)</div></td>
        <td><div class="v">{{ $fmt($employer['overall'], 2) }}</div><div class="l">Kepuasan pengguna (1-4)</div></td>
    </tr>
</table>
<p>
    Dari {{ $fmt($k['population']) }} lulusan pada populasi, sebanyak {{ $fmt($k['submitted']) }} alumni mengisi kuesioner
    (response rate {{ $fmt($k['response_rate'], 1) }}%;
    <span class="{{ $k['response_rate'] >= $k['target_rate'] ? 'ok' : 'bad' }}">{{ $k['response_rate'] >= $k['target_rate'] ? 'memenuhi' : 'belum memenuhi' }}</span>
    target {{ $k['target_rate'] }}%) dengan {{ $fmt($k['valid']) }} data valid. Sebanyak {{ $fmt($k['employed_rate'], 1) }}% responden telah bekerja
    atau berwirausaha dengan rata-rata masa tunggu {{ $fmt($k['avg_waiting'], 1) }} bulan.
</p>

<h2>2. Metodologi</h2>
<table>
    <tr><th style="width:40%">Komponen</th><th>Keterangan</th></tr>
    <tr><td>Populasi</td><td>{{ $fmt($k['population']) }} lulusan {{ $period && $period->graduation_year_from ? 'tahun ' . $period->graduation_year_from . ($period->graduation_year_to && $period->graduation_year_to != $period->graduation_year_from ? '-' . $period->graduation_year_to : '') : '' }}</td></tr>
    <tr><td>Jumlah diundang</td><td>{{ $fmt($k['invited']) }}</td></tr>
    <tr><td>Responden (submit) / valid</td><td>{{ $fmt($k['submitted']) }} / {{ $fmt($k['valid']) }} (valid = mengisi &gt; 50% pertanyaan)</td></tr>
    <tr><td>Response rate</td><td>{{ $fmt($k['response_rate'], 1) }}% (minimal Dikti 20%, target UBT {{ $k['target_rate'] }}%)</td></tr>
    <tr><td>Metode</td><td>Survei online melalui sistem tracer study (email &amp; WhatsApp) dan entri manual kuesioner cetak / wawancara</td></tr>
    <tr><td>Analisis</td><td>Statistik deskriptif (frekuensi, persentase, rata-rata)</td></tr>
</table>

<h2>3. Profil Responden per Program Studi</h2>
<table>
    <tr><th>Fak.</th><th>Program Studi</th><th class="num">Populasi</th><th class="num">Mengisi</th><th class="num">RR (%)</th><th style="width:22%">Capaian</th></tr>
    @foreach ($prodis as $p)
        <tr>
            <td>{{ $p['faculty'] }}</td><td>{{ $p['name'] }}</td><td class="num">{{ $fmt($p['population']) }}</td>
            <td class="num">{{ $fmt($p['submitted']) }}</td>
            <td class="num {{ $p['on_target'] ? 'ok' : 'bad' }}">{{ $fmt($p['response_rate'], 1) }}</td>
            <td>{!! $bar($p['response_rate'], $p['on_target'] ? '#0d9488' : '#f97316') !!}</td>
        </tr>
    @endforeach
</table>

<div class="page-break"></div>

<h2>4. Hasil dan Analisis Indikator Utama</h2>

@foreach ([
    ['Status Pekerjaan Saat Ini (C1)', $overview['employment']],
    ['Masa Tunggu Mendapat Pekerjaan Pertama (B6)', $overview['waiting']],
    ['Kesesuaian Bidang Kerja dengan Bidang Studi (C8)', $overview['field_match']],
    ['Kesesuaian Level Pendidikan (C10)', $overview['level_match']],
    ['Pendapatan Bersih per Bulan (C7)', $overview['income']],
    ['Jenis Instansi Tempat Bekerja (C3)', $overview['company_type']],
    ['Sektor Usaha (C4)', $overview['sector']],
] as $i => [$label, $rows])
    <h3>4.{{ $i + 1 }} {{ $label }}</h3>
    <table>
        <tr><th style="width:45%">Kategori</th><th class="num" style="width:10%">n</th><th class="num" style="width:10%">%</th><th></th></tr>
        @forelse ($rows as $j => $r)
            <tr><td>{{ $r['name'] }}</td><td class="num">{{ $r['value'] }}</td><td class="num">{{ $fmt($r['pct'], 1) }}</td><td>{!! $bar($r['pct'], $colors[$j % count($colors)]) !!}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">Belum ada data.</td></tr>
        @endforelse
    </table>
@endforeach

<h3>4.8 Kepuasan terhadap Pendidikan (D1-D12, skala 1-5)</h3>
<table>
    <tr><th style="width:5%">Kode</th><th>Aspek</th><th class="num">Rata-rata</th><th class="num">Puas (%)</th><th style="width:20%"></th></tr>
    @foreach ($satisfaction['rows'] as $r)
        <tr><td>{{ $r['key'] }}</td><td>{{ $r['label'] }}</td><td class="num">{{ $fmt($r['mean'], 2) }}</td><td class="num">{{ $fmt($r['top_box'], 1) }}</td><td>{!! $bar(($r['mean'] ?? 0) / 5 * 100, '#0d9488') !!}</td></tr>
    @endforeach
</table>

<h3>4.9 Gap Kompetensi (E1-E18): Penguasaan Saat Lulus vs Kebutuhan Pekerjaan</h3>
<table>
    <tr><th style="width:5%">Kode</th><th>Kompetensi</th><th class="num">Penguasaan</th><th class="num">Kebutuhan</th><th class="num">Gap</th></tr>
    @foreach ($competency['rows'] as $r)
        <tr><td>{{ $r['key'] }}</td><td>{{ $r['label'] }}</td><td class="num">{{ $fmt($r['mastery'], 2) }}</td><td class="num">{{ $fmt($r['required'], 2) }}</td>
            <td class="num {{ ($r['gap'] ?? 0) < -0.5 ? 'bad' : 'ok' }}">{{ $fmt($r['gap'], 2) }}</td></tr>
    @endforeach
</table>

<h3>4.10 Kepuasan Pengguna Lulusan (skala 1-4)</h3>
<table>
    <tr><th>Aspek</th><th class="num">n</th><th class="num">Rata-rata</th><th class="num">Baik+Sangat Baik (%)</th></tr>
    @forelse ($employer['rows'] as $r)
        <tr><td>{{ $r['label'] }}</td><td class="num">{{ $r['n'] }}</td><td class="num">{{ $fmt($r['mean'], 2) }}</td><td class="num">{{ $fmt($r['top_box'], 1) }}</td></tr>
    @empty
        <tr><td colspan="4" class="muted">Belum ada data survei pengguna lulusan.</td></tr>
    @endforelse
</table>

<h2>5. Perbandingan Antar Tahun Lulus (Longitudinal)</h2>
<table>
    <tr><th>Tahun Lulus</th><th class="num">Responden</th><th class="num">Bekerja (%)</th><th class="num">Masa Tunggu (bln)</th><th class="num">Kesesuaian (%)</th><th class="num">Rata-rata Pendapatan</th></tr>
    @foreach ($overview['by_year'] as $y)
        <tr><td>{{ $y['year'] }}</td><td class="num">{{ $y['responses'] }}</td><td class="num">{{ $fmt($y['employed_rate'], 1) }}</td><td class="num">{{ $fmt($y['avg_waiting'], 1) }}</td><td class="num">{{ $fmt($y['field_match_rate'], 1) }}</td><td class="num">Rp {{ $fmt($y['avg_income']) }}</td></tr>
    @endforeach
</table>

<h2>6. Perbandingan Antar Program Studi</h2>
<table>
    <tr><th>Program Studi</th><th class="num">Valid</th><th class="num">Bekerja (%)</th><th class="num">Masa Tunggu</th><th class="num">Kesesuaian (%)</th><th class="num">Pendapatan</th></tr>
    @foreach ($prodis as $p)
        <tr><td>{{ $p['name'] }}</td><td class="num">{{ $p['valid'] }}</td><td class="num">{{ $fmt($p['employed_rate'], 1) }}</td><td class="num">{{ $fmt($p['avg_waiting'], 1) }}</td><td class="num">{{ $fmt($p['field_match_rate'], 1) }}</td><td class="num">{{ $p['avg_income'] ? 'Rp ' . $fmt($p['avg_income']) : '-' }}</td></tr>
    @endforeach
</table>

<h2>7. Kesimpulan dan Rekomendasi</h2>
@php
    $gaps = collect($competency['rows'])->filter(fn ($r) => $r['gap'] !== null)->sortBy('gap')->take(3);
    $lowSat = collect($satisfaction['rows'])->filter(fn ($r) => $r['mean'] !== null)->sortBy('mean')->take(3);
    $topImprove = collect($improvement['rows'] ?? [])->take(3);
@endphp
@if ($conclusion)
    <div class="note">{!! nl2br(e($conclusion)) !!}</div>
@endif
<ul>
    <li>Response rate {{ $fmt($k['response_rate'], 1) }}% {{ $k['response_rate'] >= $k['target_rate'] ? 'telah memenuhi' : 'belum memenuhi' }} target {{ $k['target_rate'] }}%{{ $k['response_rate'] < $k['target_rate'] ? '; perlu intensifikasi pengingat dan pelibatan program studi.' : '.' }}</li>
    <li>Rata-rata masa tunggu {{ $fmt($k['avg_waiting'], 1) }} bulan dengan {{ $fmt($k['waiting_le6'], 1) }}% lulusan memperoleh pekerjaan pertama dalam &le; 6 bulan.</li>
    @if ($gaps->count())
        <li>Gap kompetensi terbesar (penguasaan di bawah kebutuhan): {{ $gaps->pluck('label')->implode('; ') }}. Direkomendasikan penguatan pada kurikulum dan kegiatan pendukung.</li>
    @endif
    @if ($lowSat->count())
        <li>Aspek kepuasan terendah: {{ $lowSat->pluck('label')->implode('; ') }}.</li>
    @endif
    @if ($topImprove->count())
        <li>Aspek yang paling banyak diusulkan alumni untuk ditingkatkan: {{ $topImprove->pluck('name')->implode('; ') }}.</li>
    @endif
    <li>Program studi dan fakultas menyusun Rencana Tindak Lanjut (RTL) paling lambat dua bulan setelah laporan disampaikan (Pedoman BAB VI 6.4).</li>
</ul>

<p class="muted" style="margin-top:14px;">Lampiran instrumen dan data mentah dapat diunduh dari menu Laporan &amp; Ekspor (Excel data mentah per periode).</p>
</body>
</html>
