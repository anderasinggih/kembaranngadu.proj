<div class="w-full max-w-full mx-auto px-2 sm:px-3 lg:px-4 py-3 sm:py-4 text-base-content"
    x-data="{
        copied: false,
        copyTicket(code) {
            navigator.clipboard?.writeText(code);
            this.copied = true;
            setTimeout(() => this.copied = false, 1500);
        }
    }">

    {{-- OWS Top Ticket Operation Bar --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-3 sm:p-4 mb-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            {{-- Left: Back + Ticket ID + Badges + Title --}}
            <div class="min-w-0 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <a href="{{ route('admin.pengaduan') }}" wire:navigate
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition-colors">
                        <x-icon name="o-arrow-left" class="w-3.5 h-3.5" /> Common Query
                    </a>
                    <span class="text-slate-300">/</span>
                    <span class="font-mono font-black text-primary text-xs sm:text-sm">{{ $this->pengaduan->kode_tracking }}</span>
                    <button type="button" @click="copyTicket(@js($this->pengaduan->kode_tracking))"
                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded border border-slate-200 text-[10px] font-semibold text-slate-500 hover:text-primary hover:border-primary/40">
                        <span x-show="!copied">Salin ID</span>
                        <span x-show="copied" class="text-emerald-600 font-bold">Tersalin ✓</span>
                    </button>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $statusBadge['class'] }}">
                        {{ $statusBadge['label'] }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $priorityBadge['class'] }}">
                        {{ $priorityBadge['label'] }}
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] {{ $sla['badge'] }}">
                        {{ $sla['label'] }}
                    </span>
                </div>
                <h1 class="text-base sm:text-xl font-black text-slate-900 leading-snug">
                    {{ $this->pengaduan->judul }}
                </h1>
            </div>

            {{-- Right: OWS Direct Workflow Toolbar --}}
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                @if($this->pengaduan->status === 'menunggu')
                    <button type="button" wire:click="openUpdateStatusModal('diproses')"
                        class="btn btn-xs sm:btn-sm btn-info text-white rounded-lg font-bold shadow-sm">
                        <x-icon name="o-play" class="w-3.5 h-3.5" /> Proses Tiket
                    </button>
                    <button type="button" wire:click="openUpdateStatusModal('ditolak')"
                        class="btn btn-xs sm:btn-sm btn-outline btn-error rounded-lg font-bold">
                        <x-icon name="o-x-circle" class="w-3.5 h-3.5" /> Tolak
                    </button>
                @elseif($this->pengaduan->status === 'diproses')
                    <button type="button" wire:click="openUpdateStatusModal('selesai')"
                        class="btn btn-xs sm:btn-sm btn-success text-white rounded-lg font-bold shadow-sm">
                        <x-icon name="o-check-circle" class="w-3.5 h-3.5" /> Selesaikan
                    </button>
                    <button type="button" wire:click="openUpdateStatusModal('diproses')"
                        class="btn btn-xs sm:btn-sm btn-outline btn-info rounded-lg font-bold">
                        <x-icon name="o-pencil" class="w-3.5 h-3.5" /> + Progres
                    </button>
                    <button type="button" wire:click="openUpdateStatusModal('menunggu')"
                        class="btn btn-xs sm:btn-sm btn-ghost border border-slate-200 rounded-lg font-semibold">
                        Batalkan
                    </button>
                @elseif($this->pengaduan->status === 'selesai')
                    <button type="button" wire:click="openUpdateStatusModal('diproses')"
                        class="btn btn-xs sm:btn-sm btn-outline btn-info rounded-lg font-bold">
                        <x-icon name="o-arrow-path" class="w-3.5 h-3.5" /> Buka Kembali
                    </button>
                @elseif($this->pengaduan->status === 'ditolak')
                    <button type="button" wire:click="openUpdateStatusModal('menunggu')"
                        class="btn btn-xs sm:btn-sm btn-outline btn-warning rounded-lg font-bold">
                        <x-icon name="o-arrow-path" class="w-3.5 h-3.5" /> Pulihkan
                    </button>
                @endif

                @if(!in_array($this->pengaduan->status, ['selesai', 'ditolak'], true))
                    <button type="button" wire:click="$set('linkModal', true)"
                        class="btn btn-xs sm:btn-sm btn-outline btn-primary rounded-lg font-bold">
                        <x-icon name="o-document-duplicate" class="w-3.5 h-3.5" /> Rujuk
                    </button>
                @endif

                <div class="hidden sm:block h-5 w-px bg-slate-200 mx-0.5"></div>

                <a href="{{ route('print.resi', $this->pengaduan->kode_tracking) }}" target="_blank"
                    class="btn btn-xs sm:btn-sm btn-ghost border border-slate-300 text-slate-700 rounded-lg font-semibold">
                    <x-icon name="o-printer" class="w-3.5 h-3.5" /> Resi
                </a>

                @if($this->pengaduan->user?->no_wa || $this->pengaduan->guest_wa)
                    <a href="{{ $this->pengaduan->generateWaLink() }}" target="_blank"
                        class="btn btn-xs sm:btn-sm bg-emerald-600 hover:bg-emerald-700 text-white border-0 rounded-lg font-bold">
                        <x-icon name="o-chat-bubble-left-right" class="w-3.5 h-3.5" /> WA
                    </a>
                @endif

                <button type="button"
                    onclick="nativeShare({{ json_encode('LAPORAN: ' . $this->pengaduan->judul) }}, {{ json_encode('📢 Bantu dukung laporan warga ini agar segera ditindaklanjuti melalui aplikasi Kembaran Ngadu.') }}, {{ json_encode(route('pengaduan.feed-detail', $this->pengaduan->kode_tracking)) }})"
                    class="btn btn-xs sm:btn-sm btn-ghost border border-slate-300 text-slate-700 rounded-lg font-semibold">
                    <x-icon name="o-share" class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        {{-- OWS Horizontal Lifecycle Process Stepper --}}
        @php
            $status = $this->pengaduan->status;
            $steps = [
                ['label' => '1. Ticket Created', 'sub' => 'Masuk Antrean', 'active' => true, 'current' => $status === 'menunggu'],
                ['label' => '2. Verification', 'sub' => 'Validasi Petugas', 'active' => in_array($status, ['diproses', 'selesai', 'ditolak'], true), 'current' => false],
                ['label' => '3. In Progress', 'sub' => 'Penanganan Lapangan', 'active' => in_array($status, ['diproses', 'selesai'], true), 'current' => $status === 'diproses'],
                ['label' => '4. Resolved', 'sub' => 'Selesai & Rating', 'active' => $status === 'selesai', 'current' => $status === 'selesai'],
            ];
            if ($status === 'ditolak') {
                $steps[2] = ['label' => '3. Rejected / Closed', 'sub' => 'Laporan Ditolak', 'active' => true, 'current' => true, 'error' => true];
                unset($steps[3]);
            }
        @endphp

        <div class="mt-3 pt-3 border-t border-slate-100">
            <div class="grid grid-cols-2 sm:grid-cols-{{ count($steps) }} gap-2">
                @foreach($steps as $idx => $step)
                    <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs
                        {{ !empty($step['error'])
                            ? 'bg-rose-50 border-rose-200 text-rose-800'
                            : ($step['current']
                                ? 'bg-primary/10 border-primary/30 text-primary'
                                : ($step['active']
                                    ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800'
                                    : 'bg-slate-50 border-slate-200 text-slate-400')) }}">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-black shrink-0
                            {{ !empty($step['error'])
                                ? 'bg-rose-600 text-white'
                                : ($step['current']
                                    ? 'bg-primary text-white'
                                    : ($step['active']
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-slate-200 text-slate-500')) }}">
                            {{ $step['active'] ? (!empty($step['error']) ? '✕' : '✓') : ($idx + 1) }}
                        </span>
                        <div class="min-w-0">
                            <p class="font-bold leading-tight truncate">{{ $step['label'] }}</p>
                            <p class="text-[10px] opacity-75 truncate">{{ $step['sub'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session()->has('success'))
        <x-alert icon="o-check-circle" class="mb-4 shadow-sm alert-success rounded-xl py-2 px-3 text-xs sm:text-sm">
            {{ session('success') }}
        </x-alert>
    @endif

    {{-- WA Notifikasi Banner --}}
    @if($waLink)
    <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center shrink-0">
                <x-icon name="o-chat-bubble-left-right" class="w-4 h-4 text-white" />
            </div>
            <div>
                <p class="text-xs font-bold text-emerald-900">Status tiket berhasil diperbarui!</p>
                <p class="text-[11px] text-emerald-700">Kirim notifikasi update ke pelapor via WhatsApp?</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ $waLink }}" target="_blank" class="btn btn-xs bg-emerald-600 hover:bg-emerald-700 text-white border-0 rounded-lg font-bold">Kirim WA</a>
            <button wire:click="clearWaLink" class="btn btn-xs btn-ghost rounded-lg text-emerald-800">✕</button>
        </div>
    </div>
    @endif

    {{-- OWS 2-Column Split Workspace --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">

        {{-- Left Main Workspace (8 cols) --}}
        <div class="xl:col-span-8 space-y-4">

            {{-- Section 1: OWS Structured Ticket Attributes Table --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="o-document-text" class="w-4 h-4 text-primary" /> Ticket Basic Information
                    </h2>
                    <span class="text-[11px] text-slate-400 font-mono">Created: {{ $this->pengaduan->created_at->format('d M Y, H:i') }} WIB</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-slate-100 text-xs">
                    <div class="divide-y divide-slate-100">
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Ticket ID</span>
                            <span class="col-span-2 font-mono font-bold text-slate-900">{{ $this->pengaduan->kode_tracking }}</span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Kategori</span>
                            <span class="col-span-2 font-bold text-primary">{{ $this->pengaduan->kategori?->nama ?? 'Kategori Terhapus' }}</span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Lokasi Kejadian</span>
                            <span class="col-span-2 text-slate-800 font-medium">
                                {{ $this->pengaduan->lokasi_kejadian ?: '-' }}
                                @if($this->pengaduan->latitude)
                                    <a href="https://maps.google.com/?q={{ $this->pengaduan->latitude }},{{ $this->pengaduan->longitude }}" target="_blank" class="ml-1 text-primary font-bold hover:underline">Maps ↗</a>
                                @endif
                            </span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Tanggal Kejadian</span>
                            <span class="col-span-2 text-slate-800 font-medium">{{ $this->pengaduan->tanggal_kejadian ? $this->pengaduan->tanggal_kejadian->format('d F Y') : '-' }}</span>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Prioritas</span>
                            <span class="col-span-2 font-bold uppercase text-slate-800">{{ $priorityBadge['label'] }}</span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Dukungan Warga</span>
                            <span class="col-span-2 font-bold text-slate-800">{{ $this->pengaduan->dukungans()->count() }} dukungan</span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Visibilitas / Privasi</span>
                            <span class="col-span-2 text-slate-800">
                                {{ $this->pengaduan->is_private ? 'Privat (Internal)' : 'Publik' }}
                                @if($this->pengaduan->is_anonymous) · <span class="font-semibold text-amber-700">Anonim</span> @endif
                            </span>
                        </div>
                        <div class="grid grid-cols-3 px-4 py-2.5">
                            <span class="text-slate-500 font-semibold">Tiket Rujukan</span>
                            <span class="col-span-2">
                                @if($this->pengaduan->linked_id && $this->pengaduan->linkedReport)
                                    <a href="{{ route('admin.pengaduan.detail', $this->pengaduan->linkedReport->kode_tracking) }}" wire:navigate
                                        class="font-mono font-bold text-primary hover:underline">
                                        {{ $this->pengaduan->linkedReport->kode_tracking }} ↗
                                    </a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Problem Description, Expectation & Evidence Media --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="o-clipboard-document-list" class="w-4 h-4 text-primary" /> Problem Description &amp; Evidence
                    </h2>
                </div>

                <div class="p-4 space-y-4">
                    <div class="text-sm leading-relaxed text-slate-800 whitespace-pre-line break-words">
                        {{ $this->pengaduan->deskripsi }}
                    </div>

                    @if($this->pengaduan->harapan_pelapor)
                    <div class="p-3 bg-sky-50/70 border-l-4 border-primary rounded-r-lg">
                        <p class="text-[10px] font-bold text-primary uppercase tracking-wider mb-0.5">Harapan Pelapor</p>
                        <p class="text-xs font-medium text-slate-700 italic">"{{ $this->pengaduan->harapan_pelapor }}"</p>
                    </div>
                    @endif

                    @if($this->pengaduan->foto_bukti && count($this->pengaduan->foto_bukti) > 0)
                    <div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">
                            Lampiran Foto Bukti ({{ count($this->pengaduan->foto_bukti) }})
                        </p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                            @foreach($this->pengaduan->foto_bukti as $index => $foto)
                            <div class="group relative aspect-square rounded-lg overflow-hidden border border-slate-200 bg-slate-100 cursor-zoom-in"
                                wire:click="openPreview('{{ Storage::url($foto) }}')">
                                <img src="{{ Storage::url($foto) }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1.5 right-1.5 bg-slate-900/70 text-white text-[10px] px-1.5 py-0.5 rounded font-mono">
                                    #{{ $index + 1 }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Section 3: Resolution / Closure Information --}}
            @if(in_array($this->pengaduan->status, ['selesai', 'ditolak'], true) && ($this->pengaduan->pesan_penutup || $this->pengaduan->foto_penyelesaian))
            <div class="bg-white border {{ $this->pengaduan->status === 'selesai' ? 'border-emerald-200' : 'border-rose-200' }} rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 {{ $this->pengaduan->status === 'selesai' ? 'bg-emerald-50 border-b border-emerald-200' : 'bg-rose-50 border-b border-rose-200' }}">
                    <h2 class="text-xs font-bold {{ $this->pengaduan->status === 'selesai' ? 'text-emerald-800' : 'text-rose-800' }} uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="o-check-badge" class="w-4 h-4" /> Resolution / Closure Summary
                    </h2>
                </div>
                <div class="p-4 flex flex-col sm:flex-row gap-4 items-start">
                    @if($this->pengaduan->foto_penyelesaian)
                        <img src="{{ Storage::url($this->pengaduan->foto_penyelesaian) }}"
                            class="w-32 h-32 object-cover rounded-lg border border-slate-200 cursor-zoom-in shrink-0"
                            wire:click="openPreview('{{ Storage::url($this->pengaduan->foto_penyelesaian) }}')">
                    @endif
                    <div class="text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                        {{ $this->pengaduan->pesan_penutup }}
                    </div>
                </div>
            </div>
            @endif

            {{-- Section 4: OWS Operation Log / Audit Trail Table --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-2">
                        <x-icon name="o-clock" class="w-4 h-4 text-primary" /> Operation Log &amp; Audit Trail ({{ $this->pengaduan->histories->count() }})
                    </h2>
                </div>

                @if($this->pengaduan->histories->count() > 0)
                <div class="overflow-x-auto">
                    <table class="table table-xs w-full">
                        <thead class="bg-slate-100/80 text-slate-600 text-[10px] uppercase tracking-wider">
                            <tr>
                                <th class="py-2 px-3">Waktu</th>
                                <th class="py-2">Operator / Aktor</th>
                                <th class="py-2">Transisi Status</th>
                                <th class="py-2">Worklog / Catatan</th>
                                <th class="py-2 px-3 text-right">Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($this->pengaduan->histories->sortByDesc('created_at') as $history)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                    {{ $history->created_at->format('d/m/y H:i') }}
                                </td>
                                <td class="py-2.5 whitespace-nowrap font-semibold text-slate-800">
                                    @if($history->user)
                                        {{ $history->user->name }} <span class="text-[10px] text-slate-400 font-normal">({{ ucfirst($history->user->role) }})</span>
                                    @elseif($history->status_sebelumnya === null)
                                        {{ $this->pengaduan->user ? $this->pengaduan->user->name : ($this->pengaduan->guest_name ?? 'Pelapor') }} <span class="text-[10px] text-slate-400 font-normal">(Pelapor)</span>
                                    @else
                                        Sistem / Dihapus
                                    @endif
                                </td>
                                <td class="py-2.5 whitespace-nowrap">
                                    @if($history->status_sebelumnya)
                                        <span class="text-[10px] uppercase text-slate-400">{{ $history->status_sebelumnya }}</span>
                                        <span class="mx-1 text-slate-300">→</span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-800">{{ $history->status_baru }}</span>
                                </td>
                                <td class="py-2.5 text-slate-600 max-w-md">
                                    @if($history->keterangan_admin)
                                        {!! \App\Models\Pengaduan::formatMessageWithLinks($history->keterangan_admin, true) !!}
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    @if($history->foto_bukti)
                                        <img src="{{ Storage::url($history->foto_bukti) }}"
                                            class="h-8 w-8 object-cover rounded border border-slate-200 cursor-zoom-in inline-block"
                                            wire:click="openPreview('{{ Storage::url($history->foto_bukti) }}')">
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="p-6 text-center text-xs text-slate-400">Belum ada log operasi.</div>
                @endif
            </div>

            {{-- Section 5: Public Discussion --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                @livewire('pengaduan-komentar', ['pengaduan_id' => $this->pengaduan->id])
            </div>
        </div>

        {{-- Right Sticky Inspector Sidebar (4 cols) --}}
        <div class="xl:col-span-4 space-y-4">

            {{-- SLA Monitor Card --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="o-clock" class="w-4 h-4 text-primary" /> SLA Monitor
                    </h2>
                    <span class="px-2 py-0.5 rounded border text-[10px] {{ $sla['badge'] }}">{{ $sla['label'] }}</span>
                </div>
                <div class="p-3.5 space-y-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Target SLA Kategori</span>
                        <span class="font-bold text-slate-800">{{ $this->pengaduan->kategori?->sla_hari ?? 3 }} Hari ({{ ($this->pengaduan->kategori?->sla_hari ?? 3) * 24 }} Jam)</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Batas Waktu (Deadline)</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $sla['deadline'] ?? 'Closed' }}</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full {{ $sla['bar_class'] }} transition-all" style="width: {{ $sla['percent'] }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Reporter Information Card --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="o-user" class="w-4 h-4 text-primary" /> Reporter Information
                    </h2>
                </div>
                <div class="p-3.5 space-y-3 text-xs">
                    <div class="flex items-center gap-3">
                        @if($this->pengaduan->user)
                            <x-user-avatar :user="$this->pengaduan->user" size="w-9 h-9" />
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $this->pengaduan->user->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $this->pengaduan->user->email }}</p>
                            </div>
                        @else
                            <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
                                <x-icon name="o-user" class="w-4 h-4 text-slate-500" />
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $this->pengaduan->guest_name ?? 'Guest' }}</p>
                                <p class="text-[11px] text-slate-500">Pelapor Publik (Guest)</p>
                            </div>
                        @endif
                    </div>

                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tipe Akun</span>
                            <span class="font-semibold text-slate-800">{{ $this->pengaduan->user ? 'Terdaftar' : 'Guest' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. WhatsApp</span>
                            <span class="font-mono font-bold text-slate-800">{{ $this->pengaduan->user ? ($this->pengaduan->user->no_wa ?? '-') : ($this->pengaduan->guest_wa ?? '-') }}</span>
                        </div>
                    </div>

                    @if($this->pengaduan->user?->no_wa || $this->pengaduan->guest_wa)
                        <a href="{{ $this->pengaduan->generateWaLink() }}" target="_blank"
                            class="btn btn-xs w-full bg-emerald-600 hover:bg-emerald-700 text-white border-0 rounded-lg font-bold">
                            <x-icon name="o-chat-bubble-left-right" class="w-3.5 h-3.5" /> Hubungi via WhatsApp
                        </a>
                    @endif
                </div>
            </div>

            {{-- Internal Coordination Notes --}}
            <div class="bg-white border border-amber-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-3.5 py-2.5 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="o-pencil-square" class="w-4 h-4 text-amber-700" /> Internal Notes
                    </h2>
                    @if(session()->has('success_catatan'))
                        <span class="text-[10px] font-bold text-emerald-700">Tersimpan ✓</span>
                    @endif
                </div>
                <div class="p-3.5">
                    <x-form wire:submit="saveCatatanInternal">
                        <x-textarea wire:model="catatan_internal"
                            placeholder="Catatan koordinasi internal petugas (tidak tampil ke warga)..."
                            rows="3" class="text-xs bg-amber-50/30 border-amber-200 focus:border-amber-400" />
                        <div class="mt-2 flex justify-end">
                            <x-button label="Simpan Catatan" type="submit" icon="o-check" class="btn-xs bg-amber-600 hover:bg-amber-700 text-white border-0 font-bold" spinner="saveCatatanInternal" />
                        </div>
                    </x-form>
                </div>
            </div>

            {{-- Mini Map Card --}}
            @if($this->pengaduan->latitude && $this->pengaduan->longitude)
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden relative z-0">
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="o-map-pin" class="w-4 h-4 text-rose-600" /> Geo-Location
                    </h2>
                    <a href="https://maps.google.com/?q={{ $this->pengaduan->latitude }},{{ $this->pengaduan->longitude }}" target="_blank" class="text-[11px] text-primary font-bold hover:underline">Buka Maps ↗</a>
                </div>
                <div id="admin-mini-map" style="height: 210px; width: 100%;" class="relative z-0"></div>
                <div class="px-3 py-1.5 text-[10px] text-slate-500 font-mono border-t border-slate-100 bg-slate-50">
                    {{ $this->pengaduan->latitude }}, {{ $this->pengaduan->longitude }}
                </div>
            </div>
            <script>
                function initAdminMap() {
                    var el = document.getElementById('admin-mini-map');
                    if (el && typeof L !== 'undefined' && !el._leaflet_id) {
                        var lat = {{ $this->pengaduan->latitude }};
                        var lng = {{ $this->pengaduan->longitude }};
                        var map = L.map('admin-mini-map', {
                            zoomControl: true,
                            scrollWheelZoom: true,
                            attributionControl: false
                        }).setView([lat, lng], 16);
                        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}').addTo(map);
                        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', { opacity: 1 }).addTo(map);
                        L.circleMarker([lat, lng], {
                            radius: 10,
                            color: '#ef4444',
                            fillColor: '#ef4444',
                            fillOpacity: 0.8,
                            weight: 3
                        }).addTo(map);
                    }
                }
                document.addEventListener('livewire:navigated', initAdminMap);
                document.addEventListener('DOMContentLoaded', initAdminMap);
            </script>
            @endif

            {{-- IKM Rating Card --}}
            @if($this->pengaduan->rating)
            <div class="bg-white rounded-xl shadow-sm border border-amber-200 overflow-hidden">
                <div class="px-3.5 py-2.5 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                    <h2 class="font-bold text-amber-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <x-icon name="o-star" class="w-4 h-4 text-amber-600" /> Kepuasan Layanan (IKM)
                    </h2>
                    <span class="badge badge-warning badge-xs font-black">{{ $this->pengaduan->rating }} / 5</span>
                </div>
                <div class="p-3.5 space-y-2 text-xs">
                    <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                        <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between"><span>Pelayanan</span><b>{{ $this->pengaduan->rating_pelayanan ?? '-' }}/5</b></div>
                        <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between"><span>Respon</span><b>{{ $this->pengaduan->rating_respon ?? '-' }}/5</b></div>
                        <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between"><span>Kompetensi</span><b>{{ $this->pengaduan->rating_kompetensi ?? '-' }}/5</b></div>
                        <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between"><span>Fasilitas</span><b>{{ $this->pengaduan->rating_fasilitas ?? '-' }}/5</b></div>
                    </div>
                    @if($this->pengaduan->rating_komentar)
                        <p class="text-[11px] italic text-slate-600 bg-slate-50 p-2 rounded border border-slate-100">"{{ $this->pengaduan->rating_komentar }}"</p>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Modal Update Status -->
    <x-modal wire:model="updateModal" :title="$update_status === 'diproses' && $this->pengaduan->status === 'diproses' ? 'Tambah Update Progres' : 'Perbarui Status Laporan'" subtitle="Tambahkan catatan dan foto dokumentasi (opsional) untuk update ini.">
        <x-form wire:submit="saveStatusUpdate">
            <div x-data="{
                uploading: false,
                async handleFileSelect(event) {
                    const files = event.target.files;
                    if (!files.length) return;

                    this.uploading = true;
                    try {
                        const compressed = await this.compressImage(files[0], 500, 0.12);
                        @this.upload('update_foto', compressed,
                            () => { this.uploading = false; },
                            () => { this.uploading = false; alert('Gagal mengunggah foto.'); }
                        );
                    } catch (e) {
                        console.error('Gagal mengompres gambar:', e);
                        @this.upload('update_foto', files[0],
                            () => { this.uploading = false; },
                            () => { this.uploading = false; alert('Gagal mengunggah foto.'); }
                        );
                    }
                },
                compressImage(file, maxWidth = 500, quality = 0.12) {
                    return new Promise((resolve) => {
                        const reader = new FileReader();
                        reader.readAsDataURL(file);
                        reader.onload = (event) => {
                            const img = new Image();
                            img.src = event.target.result;
                            img.onload = () => {
                                const canvas = document.createElement('canvas');
                                let width = img.width;
                                let height = img.height;

                                if (width > maxWidth) {
                                    height = Math.round((height * maxWidth) / width);
                                    width = maxWidth;
                                }

                                canvas.width = width;
                                canvas.height = height;

                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, width, height);

                                canvas.toBlob((blob) => {
                                    if (blob) {
                                        const compressedFile = new File([blob], file.name.substring(0, file.name.lastIndexOf('.')) + '.jpg', {
                                            type: 'image/jpeg',
                                            lastModified: Date.now(),
                                        });
                                        resolve(compressedFile);
                                    } else {
                                        resolve(file);
                                    }
                                }, 'image/jpeg', quality);
                            };
                            img.onerror = () => resolve(file);
                        };
                        reader.onerror = () => resolve(file);
                    });
                }
            }" class="space-y-2">
                <label class="label pb-0">
                    <span class="label-text font-bold text-base-content/80">
                        Foto Dokumentasi (Opsional)
                    </span>
                </label>

                <div class="flex items-center gap-3">
                    <input type="file" id="update_foto_input" @change="handleFileSelect" accept="image/*" class="hidden" x-ref="fileInput">
                    <button type="button" @click="$refs.fileInput.click()"
                            class="btn btn-outline btn-sm rounded-xl border-base-300">
                        <x-icon name="o-camera" class="w-4 h-4 mr-1" />
                        Pilih Foto
                    </button>
                    <span class="text-xs text-base-content/60" x-show="!uploading">
                        @if($update_foto)
                            Foto terpilih
                        @else
                            Belum ada foto
                        @endif
                    </span>
                </div>

                <div x-show="uploading" class="mt-2">
                    <progress class="progress progress-primary w-full h-1" value="100" max="100"></progress>
                    <span class="text-[10px] font-bold text-primary animate-pulse">Sedang mengunggah & mengompres...</span>
                </div>

                <p class="text-[10px] text-base-content/50">Lampirkan foto pendukung bila ada.</p>
            </div>

            @if ($update_foto)
            <div class="mt-2 text-center border border-dashed rounded-lg p-2 bg-base-100">
                <img src="{{ $update_foto->temporaryUrl() }}" class="rounded shadow w-48 mx-auto mt-1 border border-base-300">
            </div>
            @endif
            <x-textarea label="Catatan / Tindak Lanjut" wire:model="update_keterangan" placeholder="Catat detail aktivitas / alasan perubahan status..." rows="3" :required="in_array($update_status, ['selesai', 'ditolak'])" />
            <x-slot:actions>
                <x-button label="Batal" @click="$wire.updateModal = false" class="btn-ghost" />
                <x-button label="Simpan Pembaruan" type="submit" icon="o-check-circle" class="btn-primary text-white" spinner="saveStatusUpdate" />
            </x-slot:actions>
        </x-form>
    </x-modal>

    <!-- Modal Rujuk Laporan Selesai (Duplicate Handling) -->
    <x-modal wire:model="linkModal" title="Rujuk ke Laporan Selesai" subtitle="Gunakan fitur ini jika masalah ini merupakan duplikat dan sudah diselesaikan pada laporan lain.">
        <div class="space-y-4">
            <x-input wire:model.live.debounce.300ms="searchLinkedQuery" placeholder="Cari Kode Tracking atau Judul..." icon="o-magnifying-glass" hint="Ketik minimal 3 karakter untuk mencari laporan yang sudah berstatus 'Selesai'." />

            <div class="mt-4">
                @if(strlen($searchLinkedQuery) >= 3)
                    @if(count($linkedReports) > 0)
                        <div class="space-y-2">
                            @foreach($linkedReports as $lr)
                            <div class="flex items-center justify-between p-3 border border-base-300 rounded-xl bg-base-200/50 hover:border-primary transition-colors">
                                <div class="overflow-hidden">
                                    <div class="font-mono text-[10px] text-base-content/50">{{ $lr['kode_tracking'] }}</div>
                                    <div class="font-bold text-xs truncate">{{ $lr['judul'] }}</div>
                                </div>
                                <x-button label="Pilih & Selesaikan" wire:click="linkToReport({{ $lr['id'] }})" wire:confirm="Yakin ingin merujuk laporan ini? Status otomatis menjadi Selesai." class="btn-sm btn-primary text-white" />
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 text-center text-xs text-base-content/50 border border-dashed rounded-xl">
                            Tidak ditemukan laporan selesai yang cocok.
                        </div>
                    @endif
                @endif
            </div>
        </div>
        <x-slot:actions>
            <x-button label="Batal" @click="$wire.linkModal = false" class="btn-ghost" />
        </x-slot:actions>
    </x-modal>

    <!-- Modal Preview Foto -->
    <x-modal wire:model="previewModal" class="backdrop-blur">
        <div class="p-1">
            <img src="{{ $previewImageUrl }}" class="w-full h-auto rounded-xl shadow-2xl">
        </div>
        <x-slot:actions>
            <x-button label="Tutup" @click="$wire.previewModal = false" class="btn-ghost" />
            <a href="{{ $previewImageUrl }}" download class="btn btn-primary text-white">Unduh Foto</a>
        </x-slot:actions>
    </x-modal>
</div>
