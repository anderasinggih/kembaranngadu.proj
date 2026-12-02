<?php

namespace App\Services;

use App\Models\Kategori;
use App\Models\Pengaduan;
use Illuminate\Database\Eloquent\Builder;

class SlaService
{
    /**
     * Evaluate SLA state, deadline, remaining/overdue time, and progress percentage.
     *
     * @return array{state: string, label: string, badge: string, percent: int, bar_class: string, deadline: string|null}
     */
    public function evaluate(Pengaduan $pengaduan): array
    {
        if ($pengaduan->status === 'selesai') {
            return [
                'state' => 'resolved',
                'label' => 'Resolved',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'percent' => 100,
                'bar_class' => 'bg-emerald-500',
                'deadline' => null,
            ];
        }

        if ($pengaduan->status === 'ditolak') {
            return [
                'state' => 'closed',
                'label' => 'Closed / Rejected',
                'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
                'percent' => 100,
                'bar_class' => 'bg-slate-400',
                'deadline' => null,
            ];
        }

        $slaHours = max(1, (int) ($pengaduan->kategori?->sla_hari ?? 3)) * 24;
        $deadline = $pengaduan->created_at->copy()->addHours($slaHours);
        $elapsedHours = max(0, (int) $pengaduan->created_at->diffInHours(now()));
        $remainingHours = (int) now()->diffInHours($deadline, false);
        $percent = min(100, max(0, (int) round(($elapsedHours / $slaHours) * 100)));

        if ($remainingHours < 0) {
            $lateHours = abs($remainingHours);
            $lateText = $this->formatDuration($lateHours);

            return [
                'state' => 'overdue',
                'label' => 'Overdue +' . $lateText,
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200 font-bold',
                'percent' => 100,
                'bar_class' => 'bg-rose-600',
                'deadline' => $deadline->format('d M Y, H:i'),
            ];
        }

        if ($remainingHours <= (int) ceil($slaHours * 0.25)) {
            return [
                'state' => 'warning',
                'label' => 'Warning ' . $this->formatDuration($remainingHours),
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200 font-semibold',
                'percent' => $percent,
                'bar_class' => 'bg-amber-500',
                'deadline' => $deadline->format('d M Y, H:i'),
            ];
        }

        return [
            'state' => 'ontrack',
            'label' => 'SLA ' . $this->formatDuration($remainingHours),
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
            'percent' => $percent,
            'bar_class' => 'bg-sky-500',
            'deadline' => $deadline->format('d M Y, H:i'),
        ];
    }

    /**
     * Apply cross-database SLA filter using category SLA thresholds.
     */
    public function applySlaScope(Builder $query, string $slaFilter): Builder
    {
        if ($slaFilter === 'active_only') {
            return $query->whereIn('status', ['menunggu', 'diproses']);
        }

        $kategoris = Kategori::withTrashed()->pluck('sla_hari', 'id');
        if ($kategoris->isEmpty()) {
            return $query;
        }

        return $query->whereIn('status', ['menunggu', 'diproses'])->where(function ($outer) use ($kategoris, $slaFilter) {
            foreach ($kategoris as $katId => $slaHari) {
                $slaHours = max(1, (int) ($slaHari ?: 3)) * 24;
                $deadlineCutoff = now()->subHours($slaHours);
                $warningCutoff = now()->subHours((int) floor($slaHours * 0.75));

                $outer->orWhere(function ($q) use ($katId, $slaFilter, $deadlineCutoff, $warningCutoff) {
                    $q->where('kategori_id', $katId);

                    if ($slaFilter === 'overdue') {
                        $q->where('created_at', '<', $deadlineCutoff);
                    } elseif ($slaFilter === 'warning') {
                        $q->where('created_at', '>=', $deadlineCutoff)
                          ->where('created_at', '<=', $warningCutoff);
                    } elseif ($slaFilter === 'ontrack') {
                        $q->where('created_at', '>', $warningCutoff);
                    }
                });
            }
        });
    }

    public function countOverdue(): int
    {
        $query = Pengaduan::query();
        $this->applySlaScope($query, 'overdue');

        return $query->count();
    }

    private function formatDuration(int $hours): string
    {
        if ($hours >= 24) {
            return floor($hours / 24) . 'h ' . ($hours % 24) . 'j';
        }

        return $hours . 'j';
    }
}
