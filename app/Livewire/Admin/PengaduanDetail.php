<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Pengaduan;
use App\Models\PengaduanHistory;
use App\Models\User;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;
use App\Notifications\Pengaduan\StatusUpdateNotification;

class PengaduanDetail extends Component
{
    use WithFileUploads;

    public Pengaduan $pengaduan;

    public function mount($kode_tracking)
    {
        abort_unless(in_array(auth()->user()->role, ['superadmin', 'admin', 'petugas']), 403);

        $this->pengaduan = Pengaduan::with(['user', 'kategori', 'histories.user', 'linkedReport'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        $this->catatan_internal = $this->pengaduan->catatan_internal;
    }

    public $updateModal = false;
    public $update_status = '';
    public $update_foto;
    public $update_keterangan = '';
    public $catatan_internal = '';

    // Referral / Link Properties
    public $linkModal = false;
    public $searchLinkedQuery = '';
    public $linkedReports = [];

    public function updatedSearchLinkedQuery()
    {
        if (strlen($this->searchLinkedQuery) < 3) {
            $this->linkedReports = [];
            return;
        }

        $this->linkedReports = Pengaduan::where('status', 'selesai')
            ->whereNull('linked_id') // Hanya bisa merujuk ke laporan yang selesai "asli" (bukan rujukan juga)
            ->where('id', '!=', $this->pengaduan->id)
            ->where(function($q) {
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

        app(\App\Services\PengaduanService::class)->referToReport(
            $this->pengaduan,
            $targetReport,
            auth()->user(),
            false
        );

        $this->linkModal = false;
        session()->flash('success', 'Laporan berhasil dirujuk dan diselesaikan.');
        $this->pengaduan->refresh();
    }

    public function saveCatatanInternal()
    {
        $this->validate([
            'catatan_internal' => 'nullable|string|max:2000'
        ]);

        $this->pengaduan->catatan_internal = $this->catatan_internal;
        $this->pengaduan->save();

        session()->flash('success_catatan', 'Catatan internal berhasil disimpan.');
    }

    public function openUpdateStatusModal($newStatus)
    {
        $this->update_status = $newStatus;
        $this->updateModal = true;
    }

    public function saveStatusUpdate()
    {
        $rules = [
            'update_status' => 'required|in:menunggu,diproses,selesai,ditolak',
            'update_keterangan' => 'nullable|string',
            'update_foto' => 'nullable|image|max:5120',
        ];

        if ($this->update_status === 'selesai' || $this->update_status === 'ditolak') {
            $rules['update_keterangan'] = 'required|string|min:5';
        }

        $this->validate($rules);

        $result = app(\App\Services\PengaduanService::class)->transitionStatus(
            $this->pengaduan,
            $this->update_status,
            $this->update_keterangan,
            $this->update_foto,
            auth()->user()
        );

        // Generate WA notification link
        $this->waLink = $this->generateWaLink($result['is_update_only']);


        $this->reset('updateModal', 'update_status', 'update_foto', 'update_keterangan');
        session()->flash('success', 'Status laporan berhasil diperbarui.');
        $this->pengaduan->refresh();
    }

    public $waLink = null;
    public $previewModal = false;
    public $previewImageUrl = '';

    public function openPreview($url)
    {
        $this->previewImageUrl = $url;
        $this->previewModal = true;
    }

    public function clearWaLink()
    {
        $this->waLink = null;
    }

    public function generateWaLink($isUpdateOnly = false)
    {
        return $this->pengaduan->generateWaLink($isUpdateOnly ? $this->update_keterangan : null);
    }

    public function render()
    {
        $sla = app(\App\Services\SlaService::class)->evaluate($this->pengaduan);
        $statusEnum = \App\Enums\TicketStatus::tryFrom($this->pengaduan->status);
        $priorityEnum = \App\Enums\TicketPriority::tryFrom((string) $this->pengaduan->prioritas) ?? \App\Enums\TicketPriority::SEDANG;

        return view('livewire.admin.pengaduan-detail', [
            'sla' => $sla,
            'statusBadge' => [
                'label' => $statusEnum?->label() ?? ucfirst($this->pengaduan->status),
                'class' => $statusEnum?->badgeClasses() ?? 'bg-slate-100 text-slate-700 border-slate-200',
            ],
            'priorityBadge' => [
                'label' => $priorityEnum->label(),
                'class' => $priorityEnum->badgeClasses(),
            ],
        ])->layout('layouts.app');
    }
}