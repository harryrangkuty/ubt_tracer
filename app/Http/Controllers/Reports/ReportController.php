<?php

namespace App\Http\Controllers\Reports;

use App\Exports\ArrayExport;
use App\Exports\MultiSheetExport;
use App\Http\Controllers\AuthController;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\TracerPeriod;
use App\Services\DiktiExportService;
use App\Services\TracerAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Laporan tracer study (Pedoman BAB VI): laporan PDF tingkat prodi / universitas,
 * rekap indikator Excel, dan ekspor format Dikti.
 */
class ReportController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Laporan & Ekspor';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'stage']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
            'urls' => [
                'pdf' => route('reports.pdf', [], false),
                'excel' => route('reports.excel', [], false),
                'dikti' => route('reports.dikti', [], false),
                'raw' => route('responses.excel', [], false),
            ],
            'can_dikti' => $request->user()->hasRole('superadmin') || $request->user()->can('report.dikti'),
        ];
        $vue = "<report-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'preview') {
            $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());

            return response()->json($this->reportData($f, $request));
        }

        abort(404);
    }

    protected function reportData(array $f, Request $request): array
    {
        $period = $f['period_id'] ? TracerPeriod::find($f['period_id']) : null;
        $scopeName = 'Tingkat Universitas';
        if ($request->study_program_id) {
            $scopeName = 'Program Studi ' . (StudyProgram::find($request->study_program_id)?->full_name ?? '');
        } elseif ($request->faculty_id) {
            $scopeName = Faculty::find($request->faculty_id)?->name ?? 'Fakultas';
        }

        return [
            'period' => $period,
            'scope_name' => $scopeName,
            'overview' => TracerAnalyticsService::overview($f),
            'prodis' => TracerAnalyticsService::byStudyProgram($f),
            'satisfaction' => TracerAnalyticsService::matrixStats($f, 'satisfaction'),
            'competency' => TracerAnalyticsService::competencyGap($f),
            'improvement' => TracerAnalyticsService::choiceStats($f, 'improvement'),
            'employer' => TracerAnalyticsService::matrixStats(array_merge($f, ['target' => 'employer', 'period_id' => null]), 'employer_rating'),
        ];
    }

    public function pdf(Request $request)
    {
        $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());
        $data = $this->reportData($f, $request) + [
            'institution' => setting('institution_name'),
            'unit' => setting('unit_name'),
            'generated_at' => now()->translatedFormat('d F Y H:i'),
            'conclusion' => $request->conclusion,
        ];

        $pdf = Pdf::loadView('reports.tracer_report', $data)->setPaper('a4', 'portrait');

        return $pdf->stream('laporan-tracer-study-' . now()->format('Ymd') . '.pdf');
    }

    /** Rekap indikator (beberapa sheet) */
    public function excel(Request $request)
    {
        $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());
        $o = TracerAnalyticsService::overview($f);
        $k = $o['kpi'];

        $kpiRows = [
            ['Populasi (lulusan)', $k['population']], ['Diundang', $k['invited']], ['Mengisi (submit)', $k['submitted']],
            ['Data valid (>50% terisi)', $k['valid']], ['Response rate (%)', $k['response_rate']], ['Target response rate (%)', $k['target_rate']],
            ['Bekerja / berwirausaha (%)', $k['employed_rate']], ['Wiraswasta (%)', $k['entrepreneur_rate']],
            ['Melanjutkan studi (%)', $k['study_rate']], ['Mencari kerja (%)', $k['seeking_rate']],
            ['Rata-rata masa tunggu (bulan)', $k['avg_waiting']], ['Masa tunggu <= 6 bulan (%)', $k['waiting_le6']],
            ['Kesesuaian bidang (sangat+cukup) (%)', $k['field_match_rate']], ['Rata-rata pendapatan (Rp)', $k['avg_income']],
            ['Rata-rata kepuasan pendidikan (1-5)', $k['avg_satisfaction']],
        ];

        $dist = fn ($rows) => array_map(fn ($r) => [$r['name'], $r['value'], $r['pct']], $rows);
        $prodiRows = array_map(fn ($p) => [
            $p['faculty'], $p['name'], $p['population'], $p['invited'], $p['submitted'], $p['valid'], $p['response_rate'],
            $p['employed_rate'], $p['avg_waiting'], $p['field_match_rate'], $p['avg_income'],
        ], TracerAnalyticsService::byStudyProgram($f));

        $sat = TracerAnalyticsService::matrixStats($f, 'satisfaction');
        $comp = TracerAnalyticsService::competencyGap($f);

        $sheets = [
            new ArrayExport(['Indikator', 'Nilai'], $kpiRows, 'Ringkasan'),
            new ArrayExport(['Fakultas', 'Program Studi', 'Populasi', 'Diundang', 'Mengisi', 'Valid', 'Response Rate (%)', 'Bekerja (%)', 'Masa Tunggu (bln)', 'Kesesuaian Bidang (%)', 'Rata-rata Pendapatan'], $prodiRows, 'Per Prodi'),
            new ArrayExport(['Status Pekerjaan', 'Jumlah', '%'], $dist($o['employment']), 'Status Kerja'),
            new ArrayExport(['Masa Tunggu', 'Jumlah', '%'], $dist($o['waiting']), 'Masa Tunggu'),
            new ArrayExport(['Kesesuaian Bidang', 'Jumlah', '%'], $dist($o['field_match']), 'Kesesuaian Bidang'),
            new ArrayExport(['Kesesuaian Level', 'Jumlah', '%'], $dist($o['level_match']), 'Kesesuaian Level'),
            new ArrayExport(['Pendapatan', 'Jumlah', '%'], $dist($o['income']), 'Pendapatan'),
            new ArrayExport(['Jenis Instansi', 'Jumlah', '%'], $dist($o['company_type']), 'Jenis Instansi'),
            new ArrayExport(['Sektor', 'Jumlah', '%'], $dist($o['sector']), 'Sektor'),
            new ArrayExport(['Kode', 'Aspek', 'n', 'Rata-rata', 'Puas+Sangat Puas (%)'], array_map(fn ($r) => [$r['key'], $r['label'], $r['n'], $r['mean'], $r['top_box']], $sat['rows']), 'Kepuasan'),
            new ArrayExport(['Kode', 'Kompetensi', 'n', 'Penguasaan', 'Kebutuhan', 'Gap'], array_map(fn ($r) => [$r['key'], $r['label'], $r['n'], $r['mastery'], $r['required'], $r['gap']], $comp['rows']), 'Gap Kompetensi'),
        ];

        return Excel::download(new MultiSheetExport($sheets), 'rekap-tracer-study-' . now()->format('Ymd-His') . '.xlsx');
    }

    /** Format kolom kuesioner wajib Dikti */
    public function dikti(Request $request)
    {
        abort_unless($request->user()->hasRole('superadmin') || $request->user()->can('report.dikti'), 403);

        $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());
        $rows = DiktiExportService::rows(TracerAnalyticsService::responseQuery($f));

        $format = $request->format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;
        $ext = $request->format === 'csv' ? 'csv' : 'xlsx';

        return Excel::download(new ArrayExport(DiktiExportService::headings(), $rows, 'Dikti'), 'tracer-dikti-' . now()->format('Ymd-His') . '.' . $ext, $format);
    }
}
