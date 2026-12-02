<?php

namespace App\Services;

use App\Models\Pengaduan;
use Illuminate\Database\Eloquent\Builder;

class TicketQueryService
{
    public function __construct(
        protected SlaService $slaService
    ) {}

    /**
     * Build a multi-criteria ticket query for Common Query, bulk operations, and export.
     */
    public function buildFilteredQuery(array $filters): Builder
    {
        $query = Pengaduan::query();

        if (!empty($filters['ticketCode'])) {
            $query->where('kode_tracking', 'like', '%' . trim($filters['ticketCode']) . '%');
        }

        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function ($q) use ($term) {
                $q->where('judul', 'like', '%' . $term . '%')
                  ->orWhere('deskripsi', 'like', '%' . $term . '%')
                  ->orWhere('kode_tracking', 'like', '%' . $term . '%')
                  ->orWhere('lokasi_kejadian', 'like', '%' . $term . '%')
                  ->orWhere('guest_name', 'like', '%' . $term . '%')
                  ->orWhere('guest_wa', 'like', '%' . $term . '%')
                  ->orWhereHas('user', function ($uq) use ($term) {
                      $uq->where('name', 'like', '%' . $term . '%')
                        ->orWhere('no_wa', 'like', '%' . $term . '%');
                  })
                  ->orWhereHas('kategori', function ($kq) use ($term) {
                      $kq->where('nama', 'like', '%' . $term . '%');
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['prioritas'])) {
            $query->where('prioritas', $filters['prioritas']);
        }

        if (!empty($filters['kategori_id'])) {
            $query->where('kategori_id', $filters['kategori_id']);
        }

        if (!empty($filters['startDate'])) {
            $query->whereDate('created_at', '>=', $filters['startDate']);
        }

        if (!empty($filters['endDate'])) {
            $query->whereDate('created_at', '<=', $filters['endDate']);
        }

        if (!empty($filters['sla'])) {
            $this->slaService->applySlaScope($query, $filters['sla']);
        }

        return $query;
    }

    /**
     * Apply sorting strategy to a ticket query.
     */
    public function applySorting(Builder $query, string $orderBy): Builder
    {
        return match ($orderBy) {
            'oldest' => $query->oldest(),
            'priority' => $query->orderByRaw("CASE 
                WHEN prioritas = 'tinggi' THEN 1 
                WHEN prioritas = 'sedang' THEN 2 
                WHEN prioritas = 'rendah' THEN 3 
                ELSE 4 END ASC")->latest(),
            'upvotes' => $query->orderBy('dukungans_count', 'desc'),
            'sla' => $query->orderByRaw("CASE WHEN status IN ('menunggu', 'diproses') THEN 1 ELSE 2 END ASC")->oldest(),
            'smart' => $query->orderByRaw("CASE 
                WHEN status = 'menunggu' AND (dukungans_count >= 50 OR prioritas = 'tinggi') THEN 1
                WHEN status = 'menunggu' THEN 2
                WHEN status = 'diproses' THEN 3
                WHEN status = 'selesai' THEN 4
                WHEN status = 'ditolak' THEN 5
                ELSE 6 END ASC")->latest(),
            default => $query->latest(),
        };
    }

    /**
     * Retrieve OWS preset bar summary counts.
     *
     * @return array<string, int>
     */
    public function getSummaryCounts(): array
    {
        return [
            'all' => Pengaduan::count(),
            'active' => Pengaduan::whereIn('status', ['menunggu', 'diproses'])->count(),
            'menunggu' => Pengaduan::where('status', 'menunggu')->count(),
            'diproses' => Pengaduan::where('status', 'diproses')->count(),
            'selesai' => Pengaduan::where('status', 'selesai')->count(),
            'ditolak' => Pengaduan::where('status', 'ditolak')->count(),
            'urgent' => Pengaduan::whereIn('status', ['menunggu', 'diproses'])->where('prioritas', 'tinggi')->count(),
            'overdue' => $this->slaService->countOverdue(),
        ];
    }
}
