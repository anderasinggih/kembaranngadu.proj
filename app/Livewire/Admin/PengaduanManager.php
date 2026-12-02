<?php

namespace App\Livewire\Admin;

use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Models\PengaduanHistory;
use App\Notifications\Pengaduan\StatusUpdateNotification;
use App\Services\PengaduanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PengaduanManager extends Component
{
    use WithPagination, WithFileUploads;

    // WA Blast
    public bool $waBlastModal = false;
    public int $waBlastCurrentIndex = 0;
    public array $waBlastQueue = [];

    // Common Query Criteria
    #[Url]
    public $search = '';
    #[Url]
    public $ticketCodeFilter = '';
    #[Url]
    public $statusFilter = '';
    #[Url]
    public $prioritasFilter = '';
    #[Url]
    public $kategoriFilter = '';
    #[Url]
    public $slaFilter = '';
    public $startDate = '';
    public $endDate = '';
    public $orderBy = 'smart';
    public int $perPage = 15;
    public string $activePreset = 'all';

    // Bulk Selection
    public $bulkMode = false;
    public array $selectedIds = [];
    public $selectAll = false;

    public $selectedPengaduanId = null;
    public bool $filtersOpen = true;
    public array $currentPageIds = [];
    public array $finishedIds = [];

    // Update Status Modal State
    public $updateModal = false;
    public $update_status = '';
    public $update_foto;
    public $update_keterangan = '';
    public $waLink = null;
    public $updatedKodeTracking = null;

    // Referral / Link Properties
    public $linkModal = false;
    public $searchLinkedQuery = '';
    public $linkedReports = [];
    public $pengaduanToLink = null;

    public function mount()
    {
        abort_unless(in_array(auth()->user()->role, ['superadmin', 'admin', 'petugas']), 403);
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search', 'ticketCodeFilter', 'statusFilter', 'prioritasFilter',
            'kategoriFilter', 'slaFilter', 'startDate', 'endDate', 'orderBy', 'perPage',
        ], true)) {
            $this->resetPage();
        }
    }

    public function applyPreset(string $preset): void
    {
        $this->activePreset = $preset;
        $this->statusFilter = '';
        $this->prioritasFilter = '';
        $this->slaFilter = '';

        match ($preset) {
            'active' => $this->slaFilter = 'active_only',
            'overdue' => $this->slaFilter = 'overdue',
            'urgent' => $this->prioritasFilter = 'tinggi',
            'menunggu' => $this->statusFilter = 'menunggu',
            'diproses' => $this->statusFilter = 'diproses',
            'selesai' => $this->statusFilter = 'selesai',
            'ditolak' => $this->statusFilter = 'ditolak',
            default => null,
        };

        $this->resetPage();
    }

    public function executeQuery(): void
    {
        $this->resetPage();
    }

    public function toggleBulkMode()
    {
        $this->bulkMode = !$this->bulkMode;
        if (!$this->bulkMode) {
            $this->selectedIds = [];
            $this->selectAll = false;
        }
    }

    public function goToDetail($kode_tracking)
    {
        return $this->redirect(route('admin.pengaduan.detail', $kode_tracking), navigate: true);
    }

    public function openLinkModal($id = null)
    {
        if ($id) {
            $this->selectedIds = [(string) $id];
        }

        if (empty($this->selectedIds)) {
            $this->dispatch('toast', type: 'error', message: 'Pilih minimal satu laporan.');
            return;
        }

        $eligibleIds = Pengaduan::whereIn('id', $this->selectedIds)
            ->whereNotIn('status', ['selesai', 'ditolak'])
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        if (empty($eligibleIds)) {
            $this->dispatch('toast', type: 'error', message: 'Laporan yang dipilih sudah Selesai/Ditolak.');
            return;
        }

        $this->selectedIds = $eligibleIds;
        $this->searchLinkedQuery = '';
        $this->linkedReports = [];
        $this->linkModal = true;
    }

    public function updatedSearchLinkedQuery()
    {
        if (strlen($this->searchLinkedQuery) < 3) {
            $this->linkedReports = [];
            return;
        }

        $this->linkedReports = Pengaduan::where('status', 'selesai')
            ->whereNull('linked_id')
            ->whereNotIn('id', (array) $this->selectedIds)
            ->where(function ($q) {
                $q->where('judul', 'like', '%' . $this->searchLinkedQuery . '%')
                  ->orWhere('kode_tracking', 'like', '%' . $this->searchLinkedQuery . '%');
            })
            ->limit(5)
            ->get()
            ->toArray();
    }

    public function linkToReport($targetId)
    {
        $targetReport = Pengaduan::findOrFail($targetId);
        $count = 0;

        foreach ($this->selectedIds as $id) {
            $pengaduan = Pengaduan::find($id);
            if (!$pengaduan || in_array($pengaduan->status, ['selesai', 'ditolak'], true)) {
                continue;
            }

            $oldStatus = $pengaduan->status;

            $pengaduan->linked_id = $targetReport->id;
            $pengaduan->status = 'selesai';
            $pengaduan->foto_penyelesaian = $targetReport->foto_penyelesaian;
            $pengaduan->pesan_penutup = "Masalah pada laporan ini telah diselesaikan sebelumnya dengan merujuk pada laporan: "
                . $targetReport->kode_tracking
                . ". Seluruh keterangan penyelesaian ini adalah hasil tindak lanjut dari laporan referensi tersebut. \n\n"
                . $targetReport->pesan_penutup;
            $pengaduan->save();

            PengaduanHistory::create([
                'pengaduan_id' => $pengaduan->id,
                'user_id' => auth()->id(),
                'status_sebelumnya' => $oldStatus,
                'status_baru' => 'selesai',
                'keterangan_admin' => 'Laporan dirujuk ke laporan selesai (' . $targetReport->kode_tracking . ') [Bulk Action]',
                'foto_bukti' => $targetReport->foto_penyelesaian,
            ]);

            if ($pengaduan->user) {
                $pengaduan->user->notify(new StatusUpdateNotification($pengaduan));
            }

            $count++;
        }

        $this->linkModal = false;
        $this->selectedIds = [];
        $this->selectAll = false;
        session()->flash('success', $count . ' laporan berhasil dirujuk dan diselesaikan.');
    }

    public function toggleAll()
    {
        if ($this->selectAll) {
            $this->selectedIds = [];
            $this->selectAll = false;
        } else {
            $this->selectedIds = $this->getFilteredIds()
                ->map(fn($id) => (string) $id)
                ->toArray();
            $this->selectAll = true;
        }
    }

    public function toggleSelection($id)
    {
        $id = (int) $id;
        $currentIds = collect($this->selectedIds)->map(fn($val) => (int) $val);

        if ($currentIds->contains($id)) {
            $this->selectedIds = $currentIds->reject(fn($val) => $val === $id)->values()->toArray();
        } else {
            $this->selectedIds = $currentIds->push($id)->unique()->values()->toArray();
        }

        $totalVisible = $this->getFilteredIds()->count();
        $this->selectAll = count($this->selectedIds) === $totalVisible && $totalVisible > 0;
    }

    /**
     * Build the filtered Pengaduan query shared by table view, bulk selection, and export.
     */
    protected function buildFilteredQuery(): Builder
    {
        $query = Pengaduan::query();

        if ($this->ticketCodeFilter) {
            $query->where('kode_tracking', 'like', '%' . trim($this->ticketCodeFilter) . '%');
        }

        if ($this->search) {
            $term = trim($this->search);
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

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->prioritasFilter) {
            $query->where('prioritas', $this->prioritasFilter);
        }

        if ($this->kategoriFilter) {
            $query->where('kategori_id', $this->kategoriFilter);
        }

        if ($this->startDate) {
            $query->whereDate('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('created_at', '<=', $this->endDate);
        }

        if ($this->slaFilter) {
            $this->applySlaFilter($query, $this->slaFilter);
        }

        return $query;
    }

    /**
     * Apply cross-database SLA filter using category SLA hours.
     */
    protected function applySlaFilter(Builder $query, string $slaFilter): void
    {
        if ($slaFilter === 'active_only') {
            $query->whereIn('status', ['menunggu', 'diproses']);
            return;
        }

        $kategoris = Kategori::withTrashed()->pluck('sla_hari', 'id');
        if ($kategoris->isEmpty()) {
            return;
        }

        $query->whereIn('status', ['menunggu', 'diproses'])->where(function ($outer) use ($kategoris, $slaFilter) {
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

    protected function getFilteredIds()
    {
        return $this->buildFilteredQuery()->pluck('id');
    }

    public function startWaBlast()
    {
        if (empty($this->selectedIds)) {
            session()->flash('error', 'Pilih minimal satu laporan.');
            return;
        }

        $this->waBlastQueue = [];
        $reports = Pengaduan::whereIn('id', $this->selectedIds)->with('user')->get();

        foreach ($reports as $report) {
            $link = $report->generateWaLink();
            if ($link) {
                $this->waBlastQueue[] = [
                    'id' => $report->id,
                    'kode' => $report->kode_tracking,
                    'nama' => $report->user ? $report->user->name : ($report->guest_name ?? 'Pelapor'),
                    'link' => $link,
                ];
            }
        }

        if (empty($this->waBlastQueue)) {
            session()->flash('error', 'Tidak ada laporan terpilih yang memiliki nomor WhatsApp.');
            return;
        }

        $this->waBlastCurrentIndex = 0;
        $this->waBlastModal = true;
    }

    public function nextWaBlast()
    {
        if ($this->waBlastCurrentIndex < count($this->waBlastQueue) - 1) {
            $this->waBlastCurrentIndex++;
        } else {
            $this->waBlastModal = false;
            $this->selectedIds = [];
            $this->selectAll = false;
            session()->flash('success', 'Seluruh antrean pesan WhatsApp telah diproses.');
        }
    }

    public function openUpdateStatusModal($id, $newStatus)
    {
        $this->selectedPengaduanId = $id;
        $this->update_status = $newStatus;
        $this->update_keterangan = '';
        $this->update_foto = null;
        $this->updateModal = true;
    }

    public function saveStatusUpdate()
    {
        $rules = [
            'selectedPengaduanId' => 'required|exists:pengaduans,id',
            'update_status' => 'required|in:menunggu,diproses,selesai,ditolak',
            'update_keterangan' => 'nullable|string',
            'update_foto' => 'nullable|image|max:5120',
        ];

        if ($this->update_status === 'selesai' || $this->update_status === 'ditolak') {
            $rules['update_keterangan'] = 'required|string|min:5';
        }

        $this->validate($rules);

        $pengaduan = Pengaduan::findOrFail($this->selectedPengaduanId);

        $result = app(PengaduanService::class)->transitionStatus(
            $pengaduan,
            $this->update_status,
            $this->update_keterangan,
            $this->update_foto,
            auth()->user()
        );

        $this->waLink = $pengaduan->generateWaLink($result['is_update_only'] ? $this->update_keterangan : null);
        $this->updatedKodeTracking = $pengaduan->kode_tracking;

        $this->reset('updateModal', 'update_status', 'update_foto', 'update_keterangan', 'selectedPengaduanId');
        session()->flash('success', 'Status laporan berhasil diperbarui.');
    }

    public function clearWaLink()
    {
        $this->waLink = null;
        $this->updatedKodeTracking = null;
    }

    public function exportExcel()
    {
        $pengaduans = $this->buildFilteredQuery()
            ->with(['user', 'kategori'])
            ->latest()
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $columns = [
            'Kode Tracking', 'Tanggal Masuk', 'Pelapor', 'Judul Laporan',
            'Kategori', 'Lokasi', 'Status', 'Prioritas', 'Rating IKM', 'Komentar Pelayanan',
        ];

        foreach ($columns as $i => $title) {
            $sheet->setCellValue([$i + 1, 1], $title);
        }

        foreach ($pengaduans as $rowIndex => $p) {
            $sheet->setCellValue([1, $rowIndex + 2], $p->kode_tracking);
            $sheet->setCellValue([2, $rowIndex + 2], $p->created_at->format('Y-m-d H:i'));
            $sheet->setCellValue([3, $rowIndex + 2], $p->user ? $p->user->name : ($p->guest_name ?? 'Anonim'));
            $sheet->setCellValue([4, $rowIndex + 2], $p->judul);
            $sheet->setCellValue([5, $rowIndex + 2], $p->kategori->nama ?? '-');
            $sheet->setCellValue([6, $rowIndex + 2], $p->lokasi_kejadian);
            $sheet->setCellValue([7, $rowIndex + 2], ucfirst($p->status));
            $sheet->setCellValue([8, $rowIndex + 2], ucfirst($p->prioritas ?? 'sedang'));
            $sheet->setCellValue([9, $rowIndex + 2], $p->rating ?? '-');
            $sheet->setCellValue([10, $rowIndex + 2], $p->rating_komentar ?? '-');
        }

        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->getStyle('A1:J1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFDEEAF6');

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan-pengaduan-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName);
    }

    public function resetFilters()
    {
        $this->reset([
            'search', 'ticketCodeFilter', 'statusFilter', 'prioritasFilter',
            'kategoriFilter', 'slaFilter', 'startDate', 'endDate', 'orderBy',
        ]);
        $this->activePreset = 'all';
        $this->resetPage();
    }

    public function forceDelete($id)
    {
        abort_unless(auth()->user()->role === 'superadmin', 403);

        $pengaduan = Pengaduan::withTrashed()->findOrFail($id);

        if ($pengaduan->foto_bukti) {
            foreach ($pengaduan->foto_bukti as $foto) {
                Storage::disk('public')->delete($foto);
            }
        }
        if ($pengaduan->foto_penyelesaian) {
            Storage::disk('public')->delete($pengaduan->foto_penyelesaian);
        }

        $pengaduan->histories()->delete();
        $pengaduan->dukungans()->delete();
        $pengaduan->komentars()->delete();

        $pengaduan->forceDelete();

        session()->flash('success', 'Laporan #' . $pengaduan->kode_tracking . ' telah dihapus permanen dari sistem.');
    }

    /**
     * Compute SLA indicator metadata for display in the OWS ticket grid.
     *
     * @return array{label: string, badge: string}
     */
    public function getSlaBadgeData(Pengaduan $pengaduan): array
    {
        if ($pengaduan->status === 'selesai') {
            return ['label' => 'Resolved', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'];
        }
        if ($pengaduan->status === 'ditolak') {
            return ['label' => 'Closed / Rejected', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'];
        }

        $slaHours = max(1, (int) ($pengaduan->kategori?->sla_hari ?? 3)) * 24;
        $deadline = $pengaduan->created_at->copy()->addHours($slaHours);
        $remainingHours = (int) now()->diffInHours($deadline, false);

        if ($remainingHours < 0) {
            $lateHours = abs($remainingHours);
            $lateText = $lateHours >= 24 ? floor($lateHours / 24) . 'h ' . ($lateHours % 24) . 'j' : $lateHours . 'j';
            return ['label' => 'Overdue +' . $lateText, 'badge' => 'bg-rose-50 text-rose-700 border-rose-200 font-bold'];
        }

        if ($remainingHours <= (int) ceil($slaHours * 0.25)) {
            return ['label' => 'Warning ' . $remainingHours . 'j', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200 font-semibold'];
        }

        $leftText = $remainingHours >= 24 ? floor($remainingHours / 24) . 'h ' . ($remainingHours % 24) . 'j' : $remainingHours . 'j';
        return ['label' => 'SLA ' . $leftText, 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'];
    }

    public function render()
    {
        $query = $this->buildFilteredQuery()->with(['user', 'kategori'])->withCount('dukungans');

        if ($this->orderBy === 'latest') {
            $query->latest();
        } elseif ($this->orderBy === 'oldest') {
            $query->oldest();
        } elseif ($this->orderBy === 'priority') {
            $query->orderByRaw("CASE 
                WHEN prioritas = 'tinggi' THEN 1 
                WHEN prioritas = 'sedang' THEN 2 
                WHEN prioritas = 'rendah' THEN 3 
                ELSE 4 END ASC")
                ->latest();
        } elseif ($this->orderBy === 'upvotes') {
            $query->orderBy('dukungans_count', 'desc');
        } elseif ($this->orderBy === 'sla') {
            $query->orderByRaw("CASE WHEN status IN ('menunggu', 'diproses') THEN 1 ELSE 2 END ASC")
                  ->oldest();
        } elseif ($this->orderBy === 'smart') {
            $query->orderByRaw("CASE 
                WHEN status = 'menunggu' AND (dukungans_count >= 50 OR prioritas = 'tinggi') THEN 1
                WHEN status = 'menunggu' THEN 2
                WHEN status = 'diproses' THEN 3
                WHEN status = 'selesai' THEN 4
                WHEN status = 'ditolak' THEN 5
                ELSE 6 END ASC")
            ->latest();
        } else {
            $query->latest();
        }

        $perPage = in_array((int) $this->perPage, [15, 25, 50, 100], true) ? (int) $this->perPage : 15;
        $pengaduans = $query->paginate($perPage);
        $this->currentPageIds = $pengaduans->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->finishedIds = Pengaduan::whereIn('id', $this->selectedIds)
            ->whereIn('status', ['selesai', 'ditolak'])
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        $summaryCounts = [
            'all' => Pengaduan::count(),
            'active' => Pengaduan::whereIn('status', ['menunggu', 'diproses'])->count(),
            'menunggu' => Pengaduan::where('status', 'menunggu')->count(),
            'diproses' => Pengaduan::where('status', 'diproses')->count(),
            'selesai' => Pengaduan::where('status', 'selesai')->count(),
            'urgent' => Pengaduan::whereIn('status', ['menunggu', 'diproses'])->where('prioritas', 'tinggi')->count(),
            'overdue' => (function () {
                $q = Pengaduan::query();
                $this->applySlaFilter($q, 'overdue');
                return $q->count();
            })(),
        ];

        return view('livewire.admin.pengaduan-manager', [
            'pengaduans' => $pengaduans,
            'kategoris' => Kategori::all(),
            'summaryCounts' => $summaryCounts,
        ])->layout('layouts.app');
    }
}
