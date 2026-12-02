<?php

namespace App\Livewire\Admin;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Services\PengaduanService;
use App\Services\ReportExportService;
use App\Services\SlaService;
use App\Services\TicketQueryService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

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

    // Batch Status Modal State
    public bool $batchUpdateModal = false;
    public string $batch_status = 'diproses';
    public string $batch_keterangan = '';

    // Quick Inspector Drawer State
    public bool $inspectDrawer = false;
    public ?int $inspectedId = null;
    public string $inspectorNote = '';

    // Referral / Link Properties
    public $linkModal = false;
    public $searchLinkedQuery = '';
    public $linkedReports = [];
    public $pengaduanToLink = null;

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, ['superadmin', 'admin', 'petugas'], true), 403);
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

    protected function queryFilters(): array
    {
        return [
            'ticketCode' => $this->ticketCodeFilter,
            'search' => $this->search,
            'status' => $this->statusFilter,
            'prioritas' => $this->prioritasFilter,
            'kategori_id' => $this->kategoriFilter,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'sla' => $this->slaFilter,
        ];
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

    public function toggleBulkMode(): void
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

    // --- Quick Inspector Drawer (OWS Ticket Preview) ---
    public function inspectTicket(int $id): void
    {
        $ticket = Pengaduan::findOrFail($id);
        $this->inspectedId = $ticket->id;
        $this->inspectorNote = (string) ($ticket->catatan_internal ?? '');
        $this->inspectDrawer = true;
    }

    public function closeInspector(): void
    {
        $this->inspectDrawer = false;
        $this->inspectedId = null;
        $this->inspectorNote = '';
    }

    public function saveInspectorNote(): void
    {
        if (!$this->inspectedId) {
            return;
        }

        $this->validate([
            'inspectorNote' => 'nullable|string|max:2000',
        ]);

        Pengaduan::where('id', $this->inspectedId)->update([
            'catatan_internal' => $this->inspectorNote,
        ]);

        session()->flash('success', 'Catatan internal berhasil disimpan.');
    }

    // --- Referral / Duplicate Link ---
    public function openLinkModal($id = null): void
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

    public function updatedSearchLinkedQuery(): void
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

    public function linkToReport($targetId, PengaduanService $service): void
    {
        $targetReport = Pengaduan::findOrFail($targetId);
        $count = 0;

        foreach ($this->selectedIds as $id) {
            $pengaduan = Pengaduan::find($id);
            if ($pengaduan && $service->referToReport($pengaduan, $targetReport, auth()->user(), true)) {
                $count++;
            }
        }

        $this->linkModal = false;
        $this->selectedIds = [];
        $this->selectAll = false;
        session()->flash('success', $count . ' laporan berhasil dirujuk dan diselesaikan.');
    }

    // --- Selection & Batch Operations ---
    public function toggleAll(TicketQueryService $queryService): void
    {
        if ($this->selectAll) {
            $this->selectedIds = [];
            $this->selectAll = false;
        } else {
            $this->selectedIds = $queryService->buildFilteredQuery($this->queryFilters())
                ->pluck('id')
                ->map(fn($id) => (string) $id)
                ->toArray();
            $this->selectAll = true;
        }
    }

    public function openBatchUpdateModal(): void
    {
        if (empty($this->selectedIds)) {
            session()->flash('error', 'Pilih minimal satu tiket terlebih dahulu.');
            return;
        }

        $this->batch_status = 'diproses';
        $this->batch_keterangan = '';
        $this->batchUpdateModal = true;
    }

    public function saveBatchStatusUpdate(PengaduanService $service): void
    {
        $this->validate([
            'batch_status' => 'required|in:menunggu,diproses,selesai,ditolak',
            'batch_keterangan' => 'required|string|min:5|max:1000',
        ]);

        $count = $service->batchTransitionStatus(
            $this->selectedIds,
            $this->batch_status,
            $this->batch_keterangan,
            auth()->user()
        );

        $this->batchUpdateModal = false;
        $this->selectedIds = [];
        $this->selectAll = false;
        session()->flash('success', $count . ' tiket berhasil diperbarui statusnya secara massal.');
    }

    public function startWaBlast(): void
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

    public function nextWaBlast(): void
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

    // --- Single Status Transition ---
    public function openUpdateStatusModal($id, $newStatus): void
    {
        $this->selectedPengaduanId = $id;
        $this->update_status = $newStatus;
        $this->update_keterangan = '';
        $this->update_foto = null;
        $this->updateModal = true;
    }

    public function saveStatusUpdate(PengaduanService $service): void
    {
        $rules = [
            'selectedPengaduanId' => 'required|exists:pengaduans,id',
            'update_status' => 'required|in:menunggu,diproses,selesai,ditolak',
            'update_keterangan' => 'nullable|string',
            'update_foto' => 'nullable|image|max:5120',
        ];

        if (in_array($this->update_status, ['selesai', 'ditolak'], true)) {
            $rules['update_keterangan'] = 'required|string|min:5';
        }

        $this->validate($rules);

        $pengaduan = Pengaduan::findOrFail($this->selectedPengaduanId);

        $result = $service->transitionStatus(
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

    public function clearWaLink(): void
    {
        $this->waLink = null;
        $this->updatedKodeTracking = null;
    }

    public function exportExcel(TicketQueryService $queryService, ReportExportService $exportService)
    {
        $pengaduans = $queryService->buildFilteredQuery($this->queryFilters())
            ->with(['user', 'kategori'])
            ->latest()
            ->get();

        return $exportService->exportTicketsXlsx($pengaduans);
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search', 'ticketCodeFilter', 'statusFilter', 'prioritasFilter',
            'kategoriFilter', 'slaFilter', 'startDate', 'endDate', 'orderBy',
        ]);
        $this->activePreset = 'all';
        $this->resetPage();
    }

    public function forceDelete($id): void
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

        if ($this->inspectedId === (int) $id) {
            $this->closeInspector();
        }

        session()->flash('success', 'Laporan #' . $pengaduan->kode_tracking . ' telah dihapus permanen dari sistem.');
    }

    public function getSlaBadgeData(Pengaduan $pengaduan): array
    {
        return app(SlaService::class)->evaluate($pengaduan);
    }

    public function getStatusBadge(string $status): array
    {
        $enum = TicketStatus::tryFrom($status);

        return [
            'label' => $enum?->label() ?? ucfirst($status),
            'class' => $enum?->badgeClasses() ?? 'bg-slate-100 text-slate-700 border-slate-200',
        ];
    }

    public function getPriorityBadge(?string $priority): array
    {
        $enum = TicketPriority::tryFrom((string) $priority) ?? TicketPriority::SEDANG;

        return [
            'label' => $enum->label(),
            'class' => $enum->badgeClasses(),
        ];
    }

    public function render(TicketQueryService $queryService, SlaService $slaService)
    {
        $query = $queryService->buildFilteredQuery($this->queryFilters())
            ->with(['user', 'kategori'])
            ->withCount('dukungans');

        $queryService->applySorting($query, (string) $this->orderBy);

        $perPage = in_array((int) $this->perPage, [15, 25, 50, 100], true) ? (int) $this->perPage : 15;
        $pengaduans = $query->paginate($perPage);

        $this->currentPageIds = $pengaduans->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->finishedIds = Pengaduan::whereIn('id', $this->selectedIds)
            ->whereIn('status', ['selesai', 'ditolak'])
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        $inspectedTicket = null;
        $inspectedSla = null;
        if ($this->inspectDrawer && $this->inspectedId) {
            $inspectedTicket = Pengaduan::with([
                'user', 'kategori', 'linkedReport',
                'histories' => fn($q) => $q->latest(),
                'histories.user',
            ])->withCount('dukungans')->find($this->inspectedId);

            if ($inspectedTicket) {
                $inspectedSla = $slaService->evaluate($inspectedTicket);
            }
        }

        return view('livewire.admin.pengaduan-manager', [
            'pengaduans' => $pengaduans,
            'kategoris' => Kategori::all(),
            'summaryCounts' => $queryService->getSummaryCounts(),
            'inspectedTicket' => $inspectedTicket,
            'inspectedSla' => $inspectedSla,
        ])->layout('layouts.app');
    }
}
