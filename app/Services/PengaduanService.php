<?php

namespace App\Services;

use App\Mail\Pengaduan\StatusUpdate;
use App\Models\Pengaduan;
use App\Models\PengaduanDukungan;
use App\Models\PengaduanHistory;
use App\Models\PengaduanRating;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Pengaduan\StatusUpdateNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class PengaduanService
{
    private const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Generate a unique, non-sequential tracking code (PKM-KBR/{6-CHAR}/{ROMAN}/{YEAR}).
     */
    public function generateUniqueTrackingCode(): string
    {
        $bulan = self::ROMAN_MONTHS[now()->month - 1];
        $tahun = now()->year;

        do {
            $entropy = microtime(true) . bin2hex(random_bytes(4));
            $randomCode = str_pad(
                strtoupper(substr(base_convert(abs(crc32($entropy)), 10, 36), 0, 6)),
                6,
                '0',
                STR_PAD_LEFT
            );
            $candidate = "PKM-KBR/{$randomCode}/{$bulan}/{$tahun}";
        } while (Pengaduan::where('kode_tracking', $candidate)->exists());

        return $candidate;
    }

    /**
     * Persist a new report and create its initial audit history entry atomically.
     */
    public function createReport(array $data, ?User $user = null): Pengaduan
    {
        return DB::transaction(function () use ($data, $user) {
            $data['status'] = 'menunggu';
            $data['kode_tracking'] = $this->generateUniqueTrackingCode();

            $pengaduan = Pengaduan::create($data);

            PengaduanHistory::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $user?->id,
                'status_sebelumnya' => null,
                'status_baru' => 'menunggu',
                'keterangan_admin' => 'Laporan berhasil dibuat warga dan masuk ke antrean kecamatan.',
            ]);

            return $pengaduan;
        });
    }

    /**
     * Store and compress an uploaded resolution proof image.
     */
    public function storeResolutionImage(UploadedFile $file): string
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->read($file->getRealPath());
        $image->orient();

        if ($image->width() > 500) {
            $image->scale(width: 500);
        }

        $filename = 'bukti_selesai/' . $file->hashName();
        Storage::disk('public')->put($filename, (string) $image->toJpeg(50));

        return $filename;
    }

    /**
     * Transition a report status, write the audit trail, and notify the reporter.
     *
     * @return array{is_update_only: bool}
     */
    public function transitionStatus(
        Pengaduan $pengaduan,
        string $newStatus,
        ?string $keterangan,
        ?UploadedFile $foto = null,
        ?User $actor = null
    ): array {
        $path = $foto ? $this->storeResolutionImage($foto) : null;
        $oldStatus = $pengaduan->getOriginal('status') ?? $pengaduan->status;
        $isUpdateOnly = ($oldStatus === $newStatus);

        DB::transaction(function () use ($pengaduan, $newStatus, $keterangan, $path, $oldStatus, $isUpdateOnly, $actor) {
            $pengaduan->status = $newStatus;

            if (in_array($newStatus, ['selesai', 'ditolak'], true)) {
                $pengaduan->pesan_penutup = $keterangan;
                if ($newStatus === 'selesai' && $path) {
                    $pengaduan->foto_penyelesaian = $path;
                }
            }

            $pengaduan->save();

            PengaduanHistory::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $actor?->id,
                'status_sebelumnya' => $oldStatus,
                'status_baru' => $newStatus,
                'keterangan_admin' => $isUpdateOnly ? '[Update Progress] ' . $keterangan : $keterangan,
                'foto_bukti' => $path,
            ]);
        });

        if ($pengaduan->user) {
            $pengaduan->user->notify(new StatusUpdateNotification($pengaduan));

            if ($pengaduan->user->email) {
                try {
                    Mail::to($pengaduan->user->email)->send(new StatusUpdate($pengaduan));
                } catch (\Throwable $e) {
                    Log::error('Gagal mengirim email update status: ' . $e->getMessage());
                }
            }
        }

        return ['is_update_only' => $isUpdateOnly];
    }

    /**
     * Resolve a duplicate ticket by linking it to an already-resolved primary ticket.
     */
    public function referToReport(
        Pengaduan $pengaduan,
        Pengaduan $targetReport,
        ?User $actor = null,
        bool $isBulk = false
    ): bool {
        if (in_array($pengaduan->status, ['selesai', 'ditolak'], true)) {
            return false;
        }

        $oldStatus = $pengaduan->status;

        DB::transaction(function () use ($pengaduan, $targetReport, $oldStatus, $actor, $isBulk) {
            $pengaduan->linked_id = $targetReport->id;
            $pengaduan->status = 'selesai';
            $pengaduan->foto_penyelesaian = $targetReport->foto_penyelesaian;
            $pengaduan->pesan_penutup = "Masalah pada laporan ini telah diselesaikan sebelumnya dengan merujuk pada laporan: "
                . $targetReport->kode_tracking
                . ". Seluruh keterangan penyelesaian ini adalah hasil tindak lanjut dari laporan referensi tersebut. \n\n"
                . $targetReport->pesan_penutup;
            $pengaduan->save();

            $suffix = $isBulk ? ' [Bulk Action]' : '';
            PengaduanHistory::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => $actor?->id,
                'status_sebelumnya' => $oldStatus,
                'status_baru' => 'selesai',
                'keterangan_admin' => 'Laporan dirujuk ke laporan selesai (' . $targetReport->kode_tracking . ')' . $suffix,
                'foto_bukti' => $targetReport->foto_penyelesaian,
            ]);
        });

        if ($pengaduan->user) {
            $pengaduan->user->notify(new StatusUpdateNotification($pengaduan));

            if ($pengaduan->user->email) {
                try {
                    Mail::to($pengaduan->user->email)->send(new StatusUpdate($pengaduan));
                } catch (\Throwable $e) {
                    Log::error('Gagal mengirim email rujukan laporan: ' . $e->getMessage());
                }
            }
        }

        return true;
    }

    /**
     * Batch-transition multiple tickets to a new status with consistent audit logging.
     */
    public function batchTransitionStatus(
        array $ids,
        string $newStatus,
        string $keterangan,
        ?User $actor = null
    ): int {
        $tickets = Pengaduan::whereIn('id', $ids)->with('user')->get();
        $updated = 0;

        foreach ($tickets as $ticket) {
            $this->transitionStatus($ticket, $newStatus, $keterangan, null, $actor);
            $updated++;
        }

        return $updated;
    }

    /**
     * Toggle community support (upvote) and escalate priority at 50+ supports.
     *
     * @return array{ok: bool, type: 'success'|'error', message: string}
     */
    public function toggleSupport(Pengaduan $pengaduan, ?User $user, string $deviceIdentifier): array
    {
        if (!in_array($pengaduan->status, ['menunggu', 'diproses'], true)) {
            return [
                'ok' => false,
                'type' => 'error',
                'message' => 'Dukungan hanya dapat diberikan pada laporan yang sedang aktif.',
            ];
        }

        if ($user) {
            if ($user->role !== 'warga') {
                return [
                    'ok' => false,
                    'type' => 'error',
                    'message' => 'Silakan login sebagai warga untuk memberikan dukungan.',
                ];
            }

            if ($pengaduan->user_id === $user->id) {
                return [
                    'ok' => false,
                    'type' => 'error',
                    'message' => 'Anda tidak dapat memberikan dukungan pada laporan sendiri.',
                ];
            }

            $existing = PengaduanDukungan::where('pengaduan_id', $pengaduan->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                $existing->delete();
                $message = 'Dukungan dibatalkan.';
            } else {
                PengaduanDukungan::create([
                    'pengaduan_id' => $pengaduan->id,
                    'user_id' => $user->id,
                ]);
                $message = 'Terima kasih atas dukungan Anda!';
            }
        } else {
            $existing = PengaduanDukungan::where('pengaduan_id', $pengaduan->id)
                ->where('ip_address', $deviceIdentifier)
                ->whereNull('user_id')
                ->first();

            if ($existing) {
                $existing->delete();
                $message = 'Dukungan dibatalkan.';
            } else {
                PengaduanDukungan::create([
                    'pengaduan_id' => $pengaduan->id,
                    'ip_address' => $deviceIdentifier,
                    'user_id' => null,
                ]);
                $message = 'Terima kasih atas dukungan Anda!';
            }
        }

        // Escalate priority when community support reaches threshold
        $count = $pengaduan->dukungans()->count();
        if ($count >= 50 && $pengaduan->prioritas !== 'tinggi') {
            $pengaduan->update(['prioritas' => 'tinggi']);
        }

        return [
            'ok' => true,
            'type' => 'success',
            'message' => $message,
        ];
    }

    /**
     * Record a multi-criteria rating and recalculate aggregate averages on the report.
     */
    public function submitRating(
        Pengaduan $pengaduan,
        array $scores,
        ?User $user,
        string $deviceIdentifier
    ): ?PengaduanRating {
        $alreadyRated = $pengaduan->ratings()->where(function ($query) use ($deviceIdentifier, $user) {
            $query->where('ip_address', $deviceIdentifier);
            if ($user) {
                $query->orWhere('user_id', $user->id);
            }
        })->exists();

        if ($alreadyRated) {
            return null;
        }

        return DB::transaction(function () use ($pengaduan, $scores, $user, $deviceIdentifier) {
            $avgSingle = round((
                $scores['rating_pelayanan']
                + $scores['rating_respon']
                + $scores['rating_kompetensi']
                + $scores['rating_fasilitas']
            ) / 4);

            $rating = $pengaduan->ratings()->create([
                'user_id' => $user?->id,
                'ip_address' => $deviceIdentifier,
                'rating_pelayanan' => $scores['rating_pelayanan'],
                'rating_respon' => $scores['rating_respon'],
                'rating_kompetensi' => $scores['rating_kompetensi'],
                'rating_fasilitas' => $scores['rating_fasilitas'],
                'rating' => $avgSingle,
                'rating_komentar' => $scores['rating_komentar'] ?? null,
            ]);

            $pengaduan->update([
                'rating' => round($pengaduan->ratings()->avg('rating')),
                'rating_pelayanan' => round($pengaduan->ratings()->avg('rating_pelayanan')),
                'rating_respon' => round($pengaduan->ratings()->avg('rating_respon')),
                'rating_kompetensi' => round($pengaduan->ratings()->avg('rating_kompetensi')),
                'rating_fasilitas' => round($pengaduan->ratings()->avg('rating_fasilitas')),
            ]);

            return $rating;
        });
    }

    /**
     * Build the WhatsApp confirmation link to admin for a newly submitted report.
     */
    public function buildAdminWhatsappConfirmUrl(Pengaduan $pengaduan, string $pelaporName): string
    {
        $waAdmin = Setting::get('whatsapp_admin', '628123456789');
        $tgl = $pengaduan->tanggal_kejadian
            ? $pengaduan->tanggal_kejadian->format('d-m-Y')
            : now()->format('d-m-Y');

        $pesan = "Halo Admin Kecamatan Kembaran, saya ingin mengonfirmasi laporan pengaduan baru di website Kembaran Ngadu.\n\n"
            . "Detail Laporan:\n"
            . "- Kode Tracking: {$pengaduan->kode_tracking}\n"
            . "- Nama Pelapor: {$pelaporName}\n"
            . "- Judul Laporan: {$pengaduan->judul}\n"
            . "- Tanggal Kejadian: {$tgl}\n\n"
            . "Mohon untuk segera diverifikasi dan ditindaklanjuti. Terima kasih.";

        return 'https://wa.me/' . preg_replace('/[^0-9]/', '', $waAdmin) . '?text=' . rawurlencode($pesan);
    }
}
