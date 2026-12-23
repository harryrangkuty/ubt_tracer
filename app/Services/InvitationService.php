<?php

namespace App\Services;

use App\Mail\TracerInvitationMail;
use App\Models\MasterData\Alumni;
use App\Models\Portal\MessageTemplate;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\TracerPeriod;
use Illuminate\Support\Facades\Mail;

class InvitationService
{
    /** Buat undangan untuk seluruh alumni kohort periode (yang belum diundang) */
    public static function generateForPeriod(TracerPeriod $period, ?array $prodiIds = null): int
    {
        $existing = Invitation::where('tracer_period_id', $period->id)->where('target', 'alumni')->pluck('alumni_id')->all();

        $alumni = Alumni::query()
            ->when($period->graduation_year_from, fn ($q) => $q->where('graduation_year', '>=', $period->graduation_year_from))
            ->when($period->graduation_year_to, fn ($q) => $q->where('graduation_year', '<=', $period->graduation_year_to))
            ->when($prodiIds, fn ($q) => $q->whereIn('study_program_id', $prodiIds))
            ->whereNotIn('id', $existing ?: [0])
            ->get(['id', 'email', 'phone']);

        foreach ($alumni as $a) {
            Invitation::create([
                'tracer_period_id' => $period->id,
                'target' => 'alumni',
                'alumni_id' => $a->id,
                'email' => $a->email,
                'phone' => $a->phone,
                'status' => 'pending',
            ]);
        }

        return $alumni->count();
    }

    public static function vars(Invitation $inv): array
    {
        $inv->loadMissing(['alumni.studyProgram', 'employer', 'contact', 'period']);
        $name = $inv->target === 'employer'
            ? ($inv->contact?->name ?: $inv->employer?->contact_name ?: 'Bapak/Ibu Pimpinan ' . $inv->employer?->company_name)
            : $inv->alumni?->name;

        return [
            'nama' => $name,
            'nim' => $inv->alumni?->nim,
            'prodi' => $inv->alumni?->studyProgram?->full_name,
            'tahun_lulus' => $inv->alumni?->graduation_year,
            'alumni' => $inv->alumni?->name,
            'perusahaan' => $inv->employer?->company_name,
            'periode' => $inv->period?->name,
            'batas' => $inv->period?->end_date?->translatedFormat('d F Y'),
            'link' => $inv->survey_url,
            'kampus' => setting('institution_name'),
            'unit' => setting('unit_name'),
        ];
    }

    public static function template(Invitation $inv, string $channel, bool $reminder = false): array
    {
        $key = ($inv->target === 'employer' ? 'employer' : 'alumni') . '_' . ($reminder ? 'reminder' : 'invitation') . '_' . $channel;
        $tpl = MessageTemplate::where('key', $key)->where('is_active', true)->first()
            ?? MessageTemplate::where('key', ($inv->target === 'employer' ? 'employer' : 'alumni') . '_invitation_' . $channel)->first();

        if (! $tpl) {
            return [
                'subject' => 'Undangan Tracer Study ' . setting('institution_name'),
                'body' => "Yth. {$inv->alumni?->name},\n\nMohon kesediaan Anda mengisi tracer study melalui tautan berikut:\n{$inv->survey_url}\n\nTerima kasih.",
            ];
        }

        return $tpl->render(self::vars($inv));
    }

    /** Kirim email. Return true jika berhasil. */
    public static function sendEmail(Invitation $inv, bool $reminder = false): bool
    {
        $email = $inv->email ?: ($inv->target === 'employer' ? ($inv->contact?->email ?: $inv->employer?->email) : $inv->alumni?->email);
        if (! $email) {
            $inv->update(['error_message' => 'Email kosong']);

            return false;
        }

        $msg = self::template($inv, 'email', $reminder);
        $vars = self::vars($inv);

        try {
            Mail::to($email)->send(new TracerInvitationMail($msg['subject'], $msg['body'], $inv->survey_url, (string) $vars['nama']));
        } catch (\Throwable $e) {
            logger('Gagal kirim undangan tracer: ' . $e->getMessage());
            $inv->update(['status' => $inv->status === 'pending' ? 'failed' : $inv->status, 'error_message' => mb_substr($e->getMessage(), 0, 250)]);

            return false;
        }

        self::markSent($inv, 'email', $reminder);

        return true;
    }

    public static function markSent(Invitation $inv, string $channel, bool $reminder = false): void
    {
        $data = ['last_channel' => $channel, 'error_message' => null];
        if ($reminder || $inv->sent_at) {
            $data['reminder_count'] = $inv->reminder_count + ($inv->sent_at ? 1 : 0);
            $data['last_reminded_at'] = now();
        }
        if (! $inv->sent_at) {
            $data['sent_at'] = now();
        }
        if (in_array($inv->status, ['pending', 'failed'])) {
            $data['status'] = 'sent';
        }
        $inv->update($data);
    }

    /** Tautan wa.me berisi pesan undangan */
    public static function whatsappLink(Invitation $inv, bool $reminder = false): ?string
    {
        $phone = Alumni::normalizePhone($inv->phone ?: ($inv->target === 'employer' ? ($inv->contact?->phone ?: $inv->employer?->phone) : $inv->alumni?->phone));
        if (! $phone) {
            return null;
        }
        $msg = self::template($inv, 'whatsapp', $reminder);

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg['body']);
    }
}
