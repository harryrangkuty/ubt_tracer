<?php

namespace App\Console\Commands;

use App\Models\Tracer\Invitation;
use App\Models\Tracer\TracerPeriod;
use App\Services\InvitationService;
use Illuminate\Console\Command;

/**
 * Pengingat otomatis (Pedoman BAB V: pengingat berkala untuk menaikkan response rate).
 * Dijalankan oleh scheduler setiap hari; hanya periode yang sedang dibuka.
 */
class SendTracerReminders extends Command
{
    protected $signature = 'tracer:send-reminders
                            {--initial : Kirim juga undangan pertama yang belum terkirim}
                            {--max=3 : Maksimal jumlah pengingat per penerima}
                            {--limit=300 : Maksimal email per eksekusi}';

    protected $description = 'Kirim email pengingat tracer study ke penerima yang belum menyelesaikan kuesioner';

    public function handle(): int
    {
        $sent = 0;
        $limit = (int) $this->option('limit');

        foreach (TracerPeriod::running()->get() as $period) {
            $interval = max(1, (int) $period->reminder_interval_days);

            if ($this->option('initial')) {
                $pending = Invitation::with(['alumni.studyProgram', 'employer', 'period'])
                    ->where('tracer_period_id', $period->id)->where('target', '!=', 'employer')->whereIn('status', ['pending'])
                    ->limit(max(0, $limit - $sent))->get();
                foreach ($pending as $inv) {
                    $sent += InvitationService::sendEmail($inv) ? 1 : 0;
                }
            }

            $due = Invitation::with(['alumni.studyProgram', 'employer', 'period'])
                ->where('tracer_period_id', $period->id)
                ->where('target', '!=', 'employer')
                ->whereIn('status', ['sent', 'opened', 'started'])
                ->where('reminder_count', '<', (int) $this->option('max'))
                ->where(function ($q) use ($interval) {
                    $q->where(fn ($w) => $w->whereNull('last_reminded_at')->where('sent_at', '<=', now()->subDays($interval)))
                        ->orWhere('last_reminded_at', '<=', now()->subDays($interval));
                })
                ->limit(max(0, $limit - $sent))->get();

            foreach ($due as $inv) {
                $sent += InvitationService::sendEmail($inv, true) ? 1 : 0;
            }

            $this->info("{$period->name}: selesai diproses.");
            if ($sent >= $limit) {
                break;
            }
        }

        $this->info("Total email terkirim: {$sent}");

        return self::SUCCESS;
    }
}
