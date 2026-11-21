<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\PermohonanRfc;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SlaNotificationService
{
    private const CACHE_KEY = 'si_rfc:sla_notif_check_lock';

    /**
     * Periksa RFC yang mendekati (< 4 jam) atau melewati batas SLA,
     * lalu buat notifikasi lonceng secara otomatis tanpa perlu schedule:work.
     *
     * @return array{critical: int, overdue: int, sent: int}
     */
    public static function checkAndNotify(bool $force = false): array
    {
        if (!$force && !Cache::add(self::CACHE_KEY, true, now()->addSeconds(60))) {
            return ['critical' => 0, 'overdue' => 0, 'sent' => 0];
        }

        try {
            $now = now();
            $sent = 0;

            $criticalRfcs = PermohonanRfc::whereIn('status_terkini', ['diajukan', 'menunggu_persetujuan', 'disetujui'])
                ->whereNotNull('target_sla')
                ->where('target_sla', '<=', $now->copy()->addHours(4))
                ->where('target_sla', '>', $now)
                ->with('eksekusiAktif.teknisi')
                ->get();

            foreach ($criticalRfcs as $rfc) {
                $sent += self::notifyForRfc($rfc, 'critical');
            }

            $overdueRfcs = PermohonanRfc::whereIn('status_terkini', ['diajukan', 'menunggu_persetujuan', 'disetujui'])
                ->whereNotNull('target_sla')
                ->where('target_sla', '<=', $now)
                ->with('eksekusiAktif.teknisi')
                ->get();

            foreach ($overdueRfcs as $rfc) {
                $sent += self::notifyForRfc($rfc, 'overdue');
            }

            return [
                'critical' => $criticalRfcs->count(),
                'overdue'  => $overdueRfcs->count(),
                'sent'     => $sent,
            ];
        } catch (\Throwable $e) {
            Log::warning('SlaNotificationService gagal memeriksa SLA: ' . $e->getMessage());
            return ['critical' => 0, 'overdue' => 0, 'sent' => 0];
        }
    }

    private static function notifyForRfc(PermohonanRfc $rfc, string $severity): int
    {
        $recipients = collect();

        if ($rfc->status_terkini === 'diajukan') {
            $recipients = User::whereHas('peran', fn ($q) => $q->where('nama_peran', 'verifikator'))->get();
        } elseif ($rfc->status_terkini === 'menunggu_persetujuan') {
            $recipients = User::whereHas('peran', fn ($q) => $q->where('nama_peran', 'pimpinan'))->get();
        } elseif ($rfc->status_terkini === 'disetujui') {
            $teknisi = $rfc->eksekusiAktif?->teknisi;
            if ($teknisi) {
                $recipients = collect([$teknisi]);
            }
        }

        if ($recipients->isEmpty()) {
            return 0;
        }

        $judul = $severity === 'critical' ? 'Peringatan SLA' : 'SLA Terlewati';
        $pesan = $severity === 'critical'
            ? sprintf('RFC %s mendekati batas SLA (< 4 jam). Segera lakukan tindak lanjut.', $rfc->kode_pelacakan)
            : sprintf('RFC %s telah melewati batas SLA. Segera prioritaskan penanganan.', $rfc->kode_pelacakan);
        $urlTujuan = "/rfc/{$rfc->kode_pelacakan}/workspace";

        $sent = 0;

        foreach ($recipients as $user) {
            $existing = Notifikasi::where('pengguna_id', $user->id)
                ->where('judul', $judul)
                ->where('url_tujuan', $urlTujuan)
                ->whereDate('dibuat_pada', today())
                ->exists();

            if (!$existing) {
                Notifikasi::create([
                    'pengguna_id'  => $user->id,
                    'judul'        => $judul,
                    'pesan'        => $pesan,
                    'sudah_dibaca' => false,
                    'url_tujuan'   => $urlTujuan,
                    'dibuat_pada'  => now(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }
}
