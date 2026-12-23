<?php

namespace App\Http\Controllers\Tracer;

use App\Exports\ArrayExport;
use App\Http\Controllers\AuthController;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\TracerPeriod;
use App\Services\InvitationService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Undangan & pengingat (email + tautan WhatsApp) per periode.
 */
class InvitationController extends AuthController
{
    public const STATUS = [
        'pending' => 'Belum Dikirim',
        'sent' => 'Terkirim',
        'opened' => 'Dibuka',
        'started' => 'Sedang Mengisi',
        'completed' => 'Selesai',
        'failed' => 'Gagal',
    ];

    public function __invoke(Request $request)
    {
        $title = 'Undangan & Pengingat';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'stage', 'status']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
            'statuses' => self::STATUS,
            'urls' => ['excel' => route('invitations.excel', [], false)],
        ];
        $vue = "<invitation-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    protected function query(Request $request)
    {
        $scoped = $request->user()->scopedStudyProgramIds();

        return Invitation::query()
            ->with(['alumni:id,nim,name,study_program_id,graduation_year,email,phone', 'alumni.studyProgram:id,name,level', 'employer:id,company_name,contact_name,email,phone', 'contact:id,employer_id,name,position,field,email,phone', 'period:id,name,stage'])
            ->when($request->period_id, fn ($q) => $q->where('tracer_period_id', $request->period_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($scoped !== null, fn ($q) => $q->whereHas('alumni', fn ($a) => $a->whereIn('study_program_id', $scoped ?: [0])))
            ->when($request->study_program_id, fn ($q) => $q->whereHas('alumni', fn ($a) => $a->where('study_program_id', $request->study_program_id)))
            ->when($request->faculty_id, fn ($q) => $q->whereHas('alumni.studyProgram', fn ($a) => $a->where('faculty_id', $request->faculty_id)))
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('alumni', fn ($a) => $a->where('name', 'like', "%{$request->search}%")->orWhere('nim', 'like', "%{$request->search}%"))
                ->orWhereHas('employer', fn ($e) => $e->where('company_name', 'like', "%{$request->search}%"))
                ->orWhere('email', 'like', "%{$request->search}%")));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = $this->query($request)->latest('id')->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'summary') {
            $base = $this->query($request->merge(['status' => null]));
            $counts = (clone $base)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

            return response()->json([
                'total' => $counts->sum(),
                'by_status' => collect(self::STATUS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (int) ($counts[$key] ?? 0)])->values(),
            ]);
        }

        if ($request->req === 'whatsapp') {
            $inv = Invitation::with(['alumni', 'employer', 'period'])->findOrFail($request->id);
            $link = InvitationService::whatsappLink($inv, (bool) $request->reminder);
            if (! $link) {
                return response()->json(['message' => 'Nomor WhatsApp tidak tersedia.'], 422);
            }

            return response()->json(['url' => $link]);
        }

        if ($request->req === 'preview') {
            $inv = Invitation::with(['alumni.studyProgram', 'employer', 'period'])->findOrFail($request->id);

            return response()->json([
                'email' => InvitationService::template($inv, 'email', (bool) $request->reminder),
                'whatsapp' => InvitationService::template($inv, 'whatsapp', (bool) $request->reminder),
                'url' => $inv->survey_url,
            ]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'generate') {
            $this->validate($request, ['period_id' => 'required|exists:tracer_periods,id'], ['period_id.required' => 'Pilih periode survei.']);
            $period = TracerPeriod::findOrFail($request->period_id);
            if ($period->stage === 'user_survey') {
                return response()->json(['message' => 'Undangan pengguna lulusan dibuat otomatis dari nominasi alumni atau dari menu Pengguna Lulusan.'], 422);
            }

            $scoped = $request->user()->scopedStudyProgramIds();
            $prodi = $request->study_program_id ? [(int) $request->study_program_id] : $scoped;
            $count = InvitationService::generateForPeriod($period, $prodi);

            return response()->json(['created' => $count]);
        }

        // kirim email ke banyak undangan sekaligus (ids) atau semua pending pada periode
        if (in_array($request->req, ['send_email', 'remind_email'])) {
            $reminder = $request->req === 'remind_email';
            $q = Invitation::query()->with(['alumni.studyProgram', 'employer', 'period']);
            if (! empty($request->ids)) {
                $q->whereIn('id', (array) $request->ids);
            } else {
                $this->validate($request, ['period_id' => 'required'], ['period_id.required' => 'Pilih periode survei.']);
                $q->where('tracer_period_id', $request->period_id)
                    ->when(! $reminder, fn ($w) => $w->whereIn('status', ['pending', 'failed']))
                    ->when($reminder, fn ($w) => $w->whereIn('status', ['sent', 'opened', 'started']));
            }
            // undangan pengguna lulusan tidak dikirim otomatis; admin menyalin tautannya
            $q->where('status', '!=', 'completed')->where('target', '!=', 'employer');

            $ok = 0;
            $fail = 0;
            foreach ($q->limit((int) ($request->limit ?: 200))->get() as $inv) {
                InvitationService::sendEmail($inv, $reminder || (bool) $inv->sent_at) ? $ok++ : $fail++;
            }

            return response()->json(['sent' => $ok, 'failed' => $fail]);
        }

        // ganti contact person penerima undangan pengguna lulusan
        if ($request->req === 'set_contact') {
            $inv = Invitation::where('target', 'employer')->findOrFail($request->id);
            if ($inv->status === 'completed') {
                return response()->json(['message' => 'Undangan yang sudah selesai tidak dapat diubah.'], 422);
            }
            $emp = \App\Models\MasterData\Employer::with('contacts')->findOrFail($inv->employer_id);
            $contact = $this->pickContact($emp, $request->employer_contact_id);
            if (! $contact) {
                return response()->json(['message' => 'Contact person tidak ditemukan pada instansi ini.'], 422);
            }
            $inv->update(['employer_contact_id' => $contact->id, 'email' => $contact->email ?: $emp->email, 'phone' => $contact->phone ?: $emp->phone]);

            return response()->json(true);
        }

        if ($request->req === 'mark_manual') {
            $inv = Invitation::findOrFail($request->id);
            InvitationService::markSent($inv, 'manual', (bool) $inv->sent_at);

            return response()->json(true);
        }

        if ($request->req === 'mark_whatsapp') {
            $inv = Invitation::findOrFail($request->id);
            InvitationService::markSent($inv, 'whatsapp', (bool) $inv->sent_at);

            return response()->json(true);
        }

        if ($request->req === 'create_employer') {
            $this->validate($request, [
                'period_id' => 'required|exists:tracer_periods,id',
                'employer_id' => 'required|exists:employers,id',
                'alumni_id' => 'nullable|exists:alumni,id',
                'employer_contact_id' => 'nullable|exists:employer_contacts,id',
            ], [
                'period_id.required' => 'Pilih periode survei pengguna.',
                'employer_id.required' => 'Pilih instansi.',
            ]);
            $emp = \App\Models\MasterData\Employer::with('contacts')->find($request->employer_id);
            $contact = $this->pickContact($emp, $request->employer_contact_id);
            if ($emp->contacts->isNotEmpty() && ! $contact) {
                return response()->json(['message' => 'Pilih contact person yang menerima undangan ini.'], 422);
            }
            $inv = Invitation::firstOrCreate(
                ['tracer_period_id' => $request->period_id, 'target' => 'employer', 'employer_id' => $emp->id, 'alumni_id' => $request->alumni_id],
                ['employer_contact_id' => $contact?->id, 'email' => $contact?->email ?: $emp->email, 'phone' => $contact?->phone ?: $emp->phone]
            );
            // undangan sudah ada (instansi + alumni sama): arahkan ke contact person yang dipilih
            if (! $inv->wasRecentlyCreated && $contact && $inv->status !== 'completed') {
                $inv->update(['employer_contact_id' => $contact->id, 'email' => $contact->email ?: $emp->email, 'phone' => $contact->phone ?: $emp->phone]);
            }

            return response()->json(['id' => $inv->id, 'url' => $inv->survey_url]);
        }

        if ($request->req === 'delete') {
            $inv = Invitation::find($request->id);
            if (! $inv) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            if ($inv->status === 'completed') {
                return response()->json(['message' => 'Undangan yang sudah selesai tidak dapat dihapus.'], 422);
            }
            $inv->delete();

            return response()->json(true);
        }

        abort(404);
    }

    public function excel(Request $request)
    {
        $rows = $this->query($request)->latest('id')->get()->map(fn ($i) => [
            $i->period?->name,
            $i->target === 'employer' ? 'Pengguna Lulusan' : 'Alumni',
            $i->alumni?->nim, $i->alumni?->name, $i->alumni?->studyProgram?->full_name, $i->employer?->company_name,
            $i->email, $i->phone, self::STATUS[$i->status] ?? $i->status, $i->sent_at?->format('Y-m-d H:i'),
            $i->opened_at?->format('Y-m-d H:i'), $i->completed_at?->format('Y-m-d H:i'), $i->reminder_count, $i->survey_url,
        ])->all();

        return Excel::download(new ArrayExport([
            'Periode', 'Sasaran', 'NIM', 'Nama Alumni', 'Prodi', 'Instansi', 'Email', 'No. HP', 'Status', 'Dikirim', 'Dibuka',
            'Selesai', 'Pengingat', 'Tautan Survei',
        ], $rows, 'Undangan'), 'undangan-tracer-' . now()->format('Ymd-His') . '.xlsx');
    }

    /** Contact person harus milik instansi yang sama. */
    protected function pickContact($employer, $id)
    {
        return $id ? $employer->contacts->firstWhere('id', (int) $id) : null;
    }
}
