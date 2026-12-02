<div class="w-full max-w-full mx-auto px-2 sm:px-3 lg:px-4 py-3 sm:py-4 text-base-content"
    x-data="{
        selectedIds: @entangle('selectedIds').live,
        bulkMode: @entangle('bulkMode').live,
        currentPageIds: @entangle('currentPageIds'),
        finishedIds: @entangle('finishedIds'),
        lastSelectedIndex: null,
        copiedCode: null,
        colMenuOpen: false,
        cols: (() => {
            try {
                return JSON.parse(localStorage.getItem('kn_ows_cols_v1')) || { kategori: true, prioritas: true, sla: true, pelapor: true, waktu: true };
            } catch {
                return { kategori: true, prioritas: true, sla: true, pelapor: true, waktu: true };
            }
        })(),
        toggleCol(key) {
            this.cols[key] = !this.cols[key];
            try { localStorage.setItem('kn_ows_cols_v1', JSON.stringify(this.cols)); } catch {}
        },
        toggle(id, index, event, forceAllow = false) {
            if (!this.bulkMode && !forceAllow) return;
            id = String(id);

            if (event.shiftKey && this.lastSelectedIndex !== null) {
                let start = Math.min(this.lastSelectedIndex, index);
                let end = Math.max(this.lastSelectedIndex, index);
                let rangeIds = this.currentPageIds.slice(start, end + 1);
                let shouldSelect = !this.selectedIds.includes(id);

                if (shouldSelect) {
                    this.selectedIds = [...new Set([...this.selectedIds, ...rangeIds])];
                } else {
                    this.selectedIds = this.selectedIds.filter(i => !rangeIds.includes(i));
                }
            } else {
                if (this.selectedIds.includes(id)) {
                    this.selectedIds = this.selectedIds.filter(i => i !== id);
                } else {
                    this.selectedIds.push(id);
                }
            }
            this.lastSelectedIndex = index;
        },
        copyTicket(code) {
            navigator.clipboard?.writeText(code);
            this.copiedCode = code;
            setTimeout(() => { if (this.copiedCode === code) this.copiedCode = null; }, 1500);
        },
        get canBulkRefer() {
            return this.selectedIds.length > 0 && !this.selectedIds.some(id => this.finishedIds.includes(id));
        }
    }">
    <style>
        .custom-scrollbar::-webkit-scrollbar { height: 5px; width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgba(0, 0, 0, 0.04); border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(var(--p), 0.25); border-radius: 10px; }
        nav[role="navigation"] > div:last-child { gap: 1rem; }
        input[type="text"] { text-align: left !important; }
        .mary-select-menu, .dropdown-content, .popover-content, [role="listbox"], .select-content {
            background-color: white !important;
            background: white !important;
            opacity: 1 !important;
            z-index: 9999 !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1) !important;
        }
    </style>

    {{-- OWS Console Top Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center shrink-0">
                <x-icon name="o-table-cells" class="w-5 h-5 text-primary" />
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight">Common Query — Kelola Aduan</h1>
                    <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 uppercase tracking-wider">
                        Ticket Console
                    </span>
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500">Pencarian multi-kriteria, pemantauan SLA, Quick Inspector, dan operasi batch tiket.</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap sm:flex-nowrap">
            <x-button label="Aduan Internal" icon="o-chat-bubble-bottom-center-text"
                class="btn-primary rounded-lg btn-xs sm:btn-sm shadow-sm text-white whitespace-nowrap"
                link="/admin/aduan-internal" />
            <x-button label="{{ $bulkMode ? 'Selesai Pilih' : 'Mode Pilih' }}"
                icon="{{ $bulkMode ? 'o-check' : 'o-cursor-arrow-rays' }}"
                class="md:hidden btn-outline btn-primary rounded-lg btn-xs {{ $bulkMode ? '!bg-success !text-white !border-success' : '' }}"
                wire:click="toggleBulkMode" />
            <a href="{{ route('print.laporan', array_filter(['status' => $statusFilter, 'kategori_id' => $kategoriFilter, 'start_date' => $startDate, 'end_date' => $endDate])) }}"
                target="_blank" class="btn btn-outline border-slate-300 text-slate-700 hover:bg-slate-100 rounded-lg btn-xs sm:btn-sm px-2.5">
                <x-icon name="o-printer" class="w-3.5 h-3.5" /> <span class="text-[11px] font-bold">PDF</span>
            </a>
            <x-button label="Export Excel" icon="o-document-arrow-down"
                class="btn-outline border-slate-300 text-slate-700 hover:bg-slate-100 rounded-lg btn-xs sm:btn-sm px-2.5 text-[11px] font-bold"
                wire:click="exportExcel" spinner="exportExcel" />
        </div>
    </div>

    {{-- Alerts --}}
    @if (session()->has('success'))
        <x-alert icon="o-check-circle" class="mb-3 shadow-sm alert-success rounded-xl py-2 px-3 text-xs sm:text-sm">
            {{ session('success') }}
        </x-alert>
    @endif

    @if (session()->has('error'))
        <x-alert icon="o-exclamation-triangle" class="mb-3 shadow-sm alert-error rounded-xl py-2 px-3 text-xs sm:text-sm">
            {{ session('error') }}
        </x-alert>
    @endif

    {{-- WA Notifikasi Banner --}}
    @if($waLink)
    <div class="mb-3 p-2.5 sm:p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center shrink-0">
                <x-icon name="o-chat-bubble-left-right" class="w-4 h-4 text-white" />
            </div>
            <div>
                <p class="text-xs font-bold text-emerald-900 leading-tight">Tiket Diperbarui: <span class="font-mono underline">{{ $updatedKodeTracking }}</span></p>
                <p class="text-[10px] text-emerald-700 leading-tight">Kirim notifikasi progres via WhatsApp ke pelapor?</p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <a href="{{ $waLink }}" target="_blank" class="btn btn-xs bg-emerald-600 hover:bg-emerald-700 text-white border-0 rounded-lg font-bold">Kirim WA</a>
            <button wire:click="clearWaLink" class="btn btn-xs btn-ghost rounded-lg text-emerald-800">✕</button>
        </div>
    </div>
    @endif

    {{-- OWS Quick Query Preset Bar --}}
    <div class="flex items-center gap-1.5 overflow-x-auto pb-2 mb-3 custom-scrollbar">
        @php
            $presets = [
                ['key' => 'all', 'label' => 'Semua Tiket', 'count' => $summaryCounts['all']],
                ['key' => 'active', 'label' => 'Open / Aktif', 'count' => $summaryCounts['active']],
                ['key' => 'overdue', 'label' => 'Overdue SLA', 'count' => $summaryCounts['overdue']],
                ['key' => 'urgent', 'label' => 'Prioritas Tinggi', 'count' => $summaryCounts['urgent']],
                ['key' => 'menunggu', 'label' => 'Menunggu', 'count' => $summaryCounts['menunggu']],
                ['key' => 'diproses', 'label' => 'Diproses', 'count' => $summaryCounts['diproses']],
                ['key' => 'selesai', 'label' => 'Selesai', 'count' => $summaryCounts['selesai']],
            ];
        @endphp
        @foreach($presets as $p)
            @php $isActive = $activePreset === $p['key']; @endphp
            <button type="button" wire:click="applyPreset('{{ $p['key'] }}')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border whitespace-nowrap transition-all
                {{ $isActive
                    ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                    : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:border-slate-300' }}">
                <span>{{ $p['label'] }}</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold
                    {{ $isActive
                        ? 'bg-white/20 text-white'
                        : ($p['key'] === 'overdue' && $p['count'] > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                    {{ $p['count'] }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- OWS Multi-Criteria Query Panel --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm mb-4 overflow-hidden">
        <div class="flex items-center justify-between px-3.5 py-2 bg-slate-50 border-b border-slate-200">
            <div class="flex items-center gap-2">
                <x-icon name="o-funnel" class="w-4 h-4 text-primary" />
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Query Criteria</span>
                @if($ticketCodeFilter || $search || $statusFilter || $prioritasFilter || $kategoriFilter || $slaFilter || $startDate || $endDate)
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-primary/10 text-primary">Filter Aktif</span>
                @endif
            </div>
            <button type="button" wire:click="$toggle('filtersOpen')"
                class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 flex items-center gap-1">
                <span>{{ $filtersOpen ? 'Sembunyikan' : 'Tampilkan' }}</span>
                <x-icon name="{{ $filtersOpen ? 'o-chevron-up' : 'o-chevron-down' }}" class="w-3.5 h-3.5" />
            </button>
        </div>

        @if($filtersOpen)
        <form wire:submit.prevent="executeQuery" class="p-3 sm:p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-2.5 sm:gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kode Tiket</label>
                    <input type="text" wire:model.live.debounce.400ms="ticketCodeFilter"
                        placeholder="PKM-KBR/..."
                        class="input input-sm w-full rounded-lg border-slate-300 bg-white font-mono text-xs focus:border-primary" />
                </div>

                <div class="sm:col-span-2 md:col-span-2 lg:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kata Kunci (Judul / Lokasi / Pelapor / WA)</label>
                    <div class="relative">
                        <input type="text" wire:model.live.debounce.400ms="search"
                            placeholder="Cari judul, deskripsi, desa, nama atau no WA..."
                            class="input input-sm w-full rounded-lg border-slate-300 bg-white text-xs pr-8 focus:border-primary" />
                        @if($search)
                            <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">✕</button>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kategori</label>
                    <select wire:model.live="kategoriFilter" class="select select-sm w-full rounded-lg border-slate-300 bg-white text-xs">
                        <option value="">Semua Kategori</option>
                        @foreach($kategoris as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Tiket</label>
                    <select wire:model.live="statusFilter" class="select select-sm w-full rounded-lg border-slate-300 bg-white text-xs">
                        <option value="">Semua Status</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="diproses">Diproses</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Prioritas</label>
                    <select wire:model.live="prioritasFilter" class="select select-sm w-full rounded-lg border-slate-300 bg-white text-xs">
                        <option value="">Semua Prioritas</option>
                        <option value="tinggi">Tinggi (Urgent)</option>
                        <option value="sedang">Sedang</option>
                        <option value="rendah">Rendah</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status SLA</label>
                    <select wire:model.live="slaFilter" class="select select-sm w-full rounded-lg border-slate-300 bg-white text-xs">
                        <option value="">Semua SLA</option>
                        <option value="active_only">Hanya Tiket Aktif</option>
                        <option value="overdue">Overdue (Melewati SLA)</option>
                        <option value="warning">Warning (&ge;75% SLA)</option>
                        <option value="ontrack">On Track</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                    <input type="date" wire:model.live="startDate" class="input input-sm w-full rounded-lg border-slate-300 bg-white text-xs" />
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                    <input type="date" wire:model.live="endDate" class="input input-sm w-full rounded-lg border-slate-300 bg-white text-xs" />
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Urutkan</label>
                    <select wire:model.live="orderBy" class="select select-sm w-full rounded-lg border-slate-300 bg-white text-xs">
                        <option value="smart">Smart Priority (Default)</option>
                        <option value="sla">SLA Terdekat / Terlama</option>
                        <option value="latest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                        <option value="priority">Level Prioritas</option>
                        <option value="upvotes">Dukungan Terbanyak</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 mt-3 pt-2.5 border-t border-slate-100">
                <button type="button" wire:click="resetFilters"
                    class="btn btn-xs sm:btn-sm btn-ghost text-slate-600 hover:bg-slate-100 rounded-lg font-semibold">
                    <x-icon name="o-arrow-path" class="w-3.5 h-3.5" /> Reset
                </button>
                <button type="submit"
                    class="btn btn-xs sm:btn-sm btn-primary text-white rounded-lg font-bold px-4 shadow-sm">
                    <x-icon name="o-magnifying-glass" class="w-3.5 h-3.5" /> Query
                </button>
            </div>
        </form>
        @endif
    </div>

    {{-- OWS Data Grid Container --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        {{-- Data Grid Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-slate-700">
                    Query Result: <span class="text-primary">{{ $pengaduans->total() }}</span> tiket
                </span>

                @if(count($selectedIds) > 0)
                    <span class="text-slate-300">|</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-primary/10 text-primary text-xs font-bold">
                        {{ count($selectedIds) }} dipilih
                    </span>
                    <button type="button" wire:click="openBatchUpdateModal"
                        class="btn btn-xs bg-slate-800 hover:bg-slate-900 text-white border-0 rounded-md font-bold">
                        <x-icon name="o-arrow-path" class="w-3 h-3" /> Update Status
                    </button>
                    <template x-if="canBulkRefer">
                        <button type="button" wire:click="openLinkModal"
                            class="btn btn-xs btn-primary text-white rounded-md font-bold">
                            <x-icon name="o-document-duplicate" class="w-3 h-3" /> Rujuk Duplikat
                        </button>
                    </template>
                    <button type="button" wire:click="startWaBlast"
                        class="btn btn-xs bg-emerald-600 hover:bg-emerald-700 text-white border-0 rounded-md font-bold">
                        <x-icon name="o-chat-bubble-left-right" class="w-3 h-3" /> WA Blast
                    </button>
                    <button type="button" wire:click="$set('selectedIds', [])"
                        class="btn btn-xs btn-ghost text-slate-500 rounded-md">
                        Batal
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2 relative">
                {{-- OWS Column Chooser --}}
                <div class="hidden md:block relative" @click.outside="colMenuOpen = false">
                    <button type="button" @click="colMenuOpen = !colMenuOpen"
                        class="btn btn-xs btn-ghost border border-slate-300 bg-white rounded-md text-slate-700 font-semibold">
                        <x-icon name="o-view-columns" class="w-3.5 h-3.5" /> Kolom
                    </button>
                    <div x-show="colMenuOpen" x-transition
                        class="absolute right-0 mt-1 w-44 bg-white border border-slate-200 rounded-lg shadow-lg p-2 z-50 space-y-1 text-xs">
                        <p class="text-[10px] font-bold text-slate-400 uppercase px-1 pb-1 border-b border-slate-100">Tampilkan Kolom</p>
                        @foreach(['kategori' => 'Kategori', 'prioritas' => 'Prioritas', 'sla' => 'SLA / Aging', 'pelapor' => 'Pelapor', 'waktu' => 'Waktu Masuk'] as $colKey => $colLabel)
                        <label class="flex items-center gap-2 px-1 py-1 rounded hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" class="checkbox checkbox-xs" :checked="cols.{{ $colKey }}" @change="toggleCol('{{ $colKey }}')" />
                            <span class="font-medium text-slate-700">{{ $colLabel }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <label class="text-[11px] font-semibold text-slate-500">Baris:</label>
                <select wire:model.live="perPage" class="select select-xs rounded-md border-slate-300 bg-white text-xs font-semibold">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        {{-- Desktop OWS High-Density Data Grid --}}
        <div class="hidden md:block overflow-x-auto lg:overflow-visible custom-scrollbar min-h-[380px]">
            <table class="table table-xs w-full">
                <thead class="bg-slate-100/90 text-slate-600 text-[11px] uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="w-8 px-3 py-2.5">
                            <input type="checkbox" wire:click="toggleAll" class="checkbox checkbox-xs rounded" {{ $selectAll ? 'checked' : '' }} />
                        </th>
                        <th class="py-2.5">Ticket ID</th>
                        <th class="py-2.5">Subjek & Lokasi</th>
                        <th class="py-2.5" x-show="cols.kategori">Kategori</th>
                        <th class="py-2.5 text-center" x-show="cols.prioritas">Prioritas</th>
                        <th class="py-2.5 text-center">Status</th>
                        <th class="py-2.5 text-center" x-show="cols.sla">SLA / Aging</th>
                        <th class="py-2.5" x-show="cols.pelapor">Pelapor</th>
                        <th class="py-2.5" x-show="cols.waktu">Waktu Masuk</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($pengaduans as $index => $pengaduan)
                        @php
                            $sla = $this->getSlaBadgeData($pengaduan);
                            $currStatus = $this->getStatusBadge($pengaduan->status);
                            $currPriority = $this->getPriorityBadge($pengaduan->prioritas);
                        @endphp
                        <tr class="transition-colors cursor-pointer hover:bg-blue-50/40 group {{ $index % 2 === 1 ? 'bg-slate-50/40' : 'bg-white' }}"
                            :class="selectedIds.includes(String({{ $pengaduan->id }})) ? '!bg-blue-50/90' : ''"
                            wire:key="desktop-{{ $pengaduan->id }}"
                            @click="$wire.inspectTicket({{ $pengaduan->id }})">
                            <td class="px-3 py-2" @click.stop="">
                                <input type="checkbox"
                                    class="checkbox checkbox-xs rounded"
                                    :checked="selectedIds.includes(String({{ $pengaduan->id }}))"
                                    @click.stop="toggle({{ $pengaduan->id }}, {{ $index }}, $event, true)" />
                            </td>

                            <td class="py-2 whitespace-nowrap" @click.stop="">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('admin.pengaduan.detail', $pengaduan->kode_tracking) }}" wire:navigate
                                        class="font-mono text-[11px] font-bold text-primary hover:underline">
                                        {{ $pengaduan->kode_tracking }}
                                    </a>
                                    <button type="button" @click="copyTicket(@js($pengaduan->kode_tracking))"
                                        class="text-slate-400 hover:text-primary p-0.5 rounded" title="Salin Kode">
                                        <span x-show="copiedCode !== @js($pengaduan->kode_tracking)">
                                            <x-icon name="o-clipboard" class="w-3 h-3" />
                                        </span>
                                        <span x-show="copiedCode === @js($pengaduan->kode_tracking)" class="text-emerald-600 font-bold text-[10px]">✓</span>
                                    </button>
                                </div>
                                @if($pengaduan->linked_id)
                                    <span class="inline-block mt-0.5 px-1.5 py-0 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Rujukan</span>
                                @endif
                            </td>

                            <td class="py-2 max-w-[280px]">
                                <div class="font-bold text-slate-800 truncate group-hover:text-primary transition-colors" title="{{ $pengaduan->judul }}">
                                    {{ $pengaduan->judul }}
                                </div>
                                <div class="text-[11px] text-slate-500 truncate flex items-center gap-1 mt-0.5">
                                    <x-icon name="o-map-pin" class="w-3 h-3 shrink-0 text-slate-400" />
                                    <span class="truncate">{{ $pengaduan->lokasi_kejadian ?: '-' }}</span>
                                </div>
                            </td>

                            <td class="py-2 whitespace-nowrap text-slate-700 font-medium" x-show="cols.kategori">
                                {{ $pengaduan->kategori?->nama ?? 'N/A' }}
                            </td>

                            <td class="py-2 text-center whitespace-nowrap" x-show="cols.prioritas">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $currPriority['class'] }}">
                                    {{ $currPriority['label'] }}
                                </span>
                                @if($pengaduan->dukungans_count >= 50)
                                    <span class="ml-0.5 inline-flex items-center px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-black" title="Dukungan warga >= 50">
                                        🔥 {{ $pengaduan->dukungans_count }}
                                    </span>
                                @elseif($pengaduan->dukungans_count > 0)
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $pengaduan->dukungans_count }} dukungan</span>
                                @endif
                            </td>

                            <td class="py-2 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $currStatus['class'] }}">
                                    {{ $currStatus['label'] }}
                                </span>
                            </td>

                            <td class="py-2 text-center whitespace-nowrap" x-show="cols.sla">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] {{ $sla['badge'] }}">
                                    {{ $sla['label'] }}
                                </span>
                            </td>

                            <td class="py-2 whitespace-nowrap" x-show="cols.pelapor">
                                <div class="font-semibold text-slate-800">{{ $pengaduan->user ? $pengaduan->user->name : ($pengaduan->guest_name ?? 'Guest') }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $pengaduan->user ? ($pengaduan->user->no_wa ?? 'Terdaftar') : ($pengaduan->guest_wa ?? 'Guest') }}</div>
                            </td>

                            <td class="py-2 whitespace-nowrap text-slate-600 font-mono text-[11px]" x-show="cols.waktu">
                                {{ $pengaduan->created_at->format('d/m/y H:i') }}
                            </td>

                            <td class="px-3 py-2 text-right" @click.stop="">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" wire:click="inspectTicket({{ $pengaduan->id }})"
                                        class="btn btn-ghost border border-slate-200 rounded-lg btn-xs text-slate-600 hover:text-primary" title="Quick Inspect">
                                        <x-icon name="o-eye" class="w-3.5 h-3.5" />
                                    </button>
                                    <x-dropdown class="dropdown-end {{ $loop->remaining < 3 ? 'dropdown-top' : '' }}">
                                        <x-slot:trigger>
                                            <x-button icon="o-ellipsis-horizontal"
                                                class="btn-ghost border border-slate-200 rounded-lg btn-xs hover:bg-primary hover:text-white"
                                                tooltip="Aksi Tiket" />
                                        </x-slot:trigger>

                                        <x-menu-item title="Buka Detail Penuh" icon="o-arrow-top-right-on-square" class="font-bold !py-1 text-xs"
                                            link="{{ route('admin.pengaduan.detail', $pengaduan->kode_tracking) }}" wire:navigate />
                                        <div class="my-0.5 opacity-50 divider mt-0 px-2"><span class="text-[9px] font-bold uppercase tracking-tighter">Workflow Status</span></div>

                                        @if($pengaduan->status === 'menunggu')
                                            <x-menu-item title="Mulai Proses" icon="o-arrow-path" class="font-bold text-info !py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'diproses')" />
                                            <x-menu-item title="Tolak Laporan" icon="o-x-circle" class="text-error !py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'ditolak')" />
                                        @endif

                                        @if(!in_array($pengaduan->status, ['selesai', 'ditolak'], true))
                                            <div class="my-0.5 opacity-30 divider mt-0"></div>
                                            <x-menu-item title="Rujuk (Duplikat)" icon="o-document-duplicate" class="font-bold text-primary !py-1 text-xs"
                                                wire:click="openLinkModal({{ $pengaduan->id }})" />
                                        @endif

                                        @if($pengaduan->status === 'diproses')
                                            <div class="my-0.5 opacity-30 divider mt-0"></div>
                                            <x-menu-item title="Tambah Progres" icon="o-pencil" class="font-bold text-info !py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'diproses')" />
                                            <x-menu-item title="Selesaikan" icon="o-check-circle" class="font-bold text-success !py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'selesai')" />
                                            <x-menu-item title="Batalkan" icon="o-clock" class="!py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'menunggu')" />
                                        @endif

                                        @if($pengaduan->status === 'selesai')
                                            <x-menu-item title="Buka Kembali" icon="o-arrow-path" class="!py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'diproses')" />
                                        @endif

                                        @if($pengaduan->status === 'ditolak')
                                            <x-menu-item title="Pulihkan" icon="o-clock" class="!py-1 text-xs"
                                                wire:click="openUpdateStatusModal({{ $pengaduan->id }}, 'menunggu')" />
                                        @endif

                                        <div class="my-0.5 opacity-30 divider mt-0"></div>
                                        <x-menu-item title="Cetak Resi" icon="o-printer" class="!py-1 text-xs"
                                            link="{{ route('print.resi', $pengaduan->kode_tracking) }}" external target="_blank" />

                                        @if($pengaduan->user?->no_wa || $pengaduan->guest_wa)
                                        <x-menu-item title="WhatsApp" icon="o-chat-bubble-left-right" class="text-green-600 font-bold !py-1 text-xs"
                                            link="{{ $pengaduan->generateWaLink() }}" external target="_blank" />
                                        @endif

                                        @if(auth()->user()->role === 'superadmin')
                                        <div class="my-0.5 opacity-30 divider mt-0"></div>
                                        <x-menu-item title="Hapus Permanen" icon="o-trash" class="text-error font-black !py-1 text-xs"
                                            wire:click="forceDelete({{ $pengaduan->id }})" wire:confirm="PERINGATAN: Laporan ini akan dihapus permanen beserta seluruh riwayat dan datanya. Tindakan ini tidak dapat dibatalkan. Lanjutkan?" />
                                        @endif
                                    </x-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-16 text-center">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center">
                                        <x-icon name="o-magnifying-glass" class="w-6 h-6 text-slate-400" />
                                    </div>
                                    <p class="text-sm font-bold text-slate-600">Tidak ada tiket yang cocok dengan kriteria query</p>
                                    <button type="button" wire:click="resetFilters" class="btn btn-xs btn-ghost text-primary font-bold">Reset Kriteria</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List (< md) --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($pengaduans as $index => $pengaduan)
                @php
                    $sla = $this->getSlaBadgeData($pengaduan);
                    $currStatus = $this->getStatusBadge($pengaduan->status);
                @endphp
                <div class="p-3 transition-colors"
                    :class="selectedIds.includes(String({{ $pengaduan->id }})) ? 'bg-blue-50' : 'bg-white'"
                    wire:key="mobile-{{ $pengaduan->id }}"
                    @click="bulkMode ? toggle({{ $pengaduan->id }}, {{ $index }}, $event) : $wire.inspectTicket({{ $pengaduan->id }})">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($bulkMode)
                                <input type="checkbox" class="checkbox checkbox-xs" :checked="selectedIds.includes(String({{ $pengaduan->id }}))"
                                    @click.stop="toggle({{ $pengaduan->id }}, {{ $index }}, $event)" />
                            @endif
                            <span class="font-mono text-[10px] font-bold text-primary truncate">{{ $pengaduan->kode_tracking }}</span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <span class="px-1.5 py-0.5 rounded border text-[9px] {{ $sla['badge'] }}">{{ $sla['label'] }}</span>
                            <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold {{ $currStatus['class'] }}">{{ $currStatus['label'] }}</span>
                        </div>
                    </div>
                    <p class="font-bold text-xs text-slate-900 mt-1 line-clamp-1">{{ $pengaduan->judul }}</p>
                    <div class="flex items-center justify-between text-[10px] text-slate-500 mt-1">
                        <span>{{ $pengaduan->user ? $pengaduan->user->name : ($pengaduan->guest_name ?? 'Guest') }} • {{ $pengaduan->kategori?->nama ?? '-' }}</span>
                        <span>{{ $pengaduan->created_at->format('d/m/y') }}</span>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-xs text-slate-500">Tidak ada tiket ditemukan.</div>
            @endforelse
        </div>

        {{-- Footer Pagination --}}
        <div class="px-3.5 py-3 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="text-[11px] text-slate-500 font-medium">
                @if($pengaduans->total() > 0)
                    Menampilkan <span class="font-bold text-slate-700">{{ $pengaduans->firstItem() }}–{{ $pengaduans->lastItem() }}</span> dari <span class="font-bold text-slate-700">{{ $pengaduans->total() }}</span> tiket
                @else
                    0 tiket ditemukan
                @endif
            </div>
            <div class="w-full sm:w-auto">
                {{ $pengaduans->links() }}
            </div>
        </div>
    </div>

    {{-- OWS Quick Inspector Slide-Over Drawer --}}
    @if($inspectDrawer && $inspectedTicket)
        @php
            $dStatus = $this->getStatusBadge($inspectedTicket->status);
            $dPriority = $this->getPriorityBadge($inspectedTicket->prioritas);
        @endphp
        <div class="fixed inset-0 z-[100] flex justify-end bg-slate-900/40 backdrop-blur-[1px]" wire:click.self="closeInspector">
            <div class="w-full max-w-lg bg-white h-full shadow-2xl border-l border-slate-200 flex flex-col overflow-hidden">
                {{-- Drawer Header --}}
                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-sky-300">{{ $inspectedTicket->kode_tracking }}</span>
                            <button type="button" @click="copyTicket(@js($inspectedTicket->kode_tracking))" class="text-slate-300 hover:text-white text-[11px]">
                                <span x-show="copiedCode !== @js($inspectedTicket->kode_tracking)">Salin</span>
                                <span x-show="copiedCode === @js($inspectedTicket->kode_tracking)" class="text-emerald-400 font-bold">Tersalin ✓</span>
                            </button>
                        </div>
                        <h3 class="font-bold text-sm truncate mt-0.5">{{ $inspectedTicket->judul }}</h3>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('admin.pengaduan.detail', $inspectedTicket->kode_tracking) }}" wire:navigate
                            class="btn btn-xs bg-white/15 hover:bg-white/25 text-white border-0 rounded-md">
                            Detail Penuh ↗
                        </a>
                        <button type="button" wire:click="closeInspector" class="btn btn-xs btn-ghost text-slate-300 hover:text-white">✕</button>
                    </div>
                </div>

                {{-- Drawer Body --}}
                <div class="flex-1 overflow-y-auto p-4 space-y-4 custom-scrollbar">
                    {{-- Status + Priority + SLA Progress --}}
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $dStatus['class'] }}">{{ $dStatus['label'] }}</span>
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $dPriority['class'] }}">{{ $dPriority['label'] }}</span>
                            </div>
                            @if($inspectedSla)
                                <span class="px-2 py-0.5 rounded-md border text-[10px] {{ $inspectedSla['badge'] }}">{{ $inspectedSla['label'] }}</span>
                            @endif
                        </div>

                        @if($inspectedSla)
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-500 mb-1">
                                    <span>SLA Target: {{ $inspectedTicket->kategori?->sla_hari ?? 3 }} hari</span>
                                    <span>{{ $inspectedSla['deadline'] ? 'Batas: ' . $inspectedSla['deadline'] : 'Selesai / Ditutup' }}</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full {{ $inspectedSla['bar_class'] }} transition-all" style="width: {{ $inspectedSla['percent'] }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Metadata Grid --}}
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg border border-slate-200">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Pelapor</p>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $inspectedTicket->user ? $inspectedTicket->user->name : ($inspectedTicket->guest_name ?? 'Guest') }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">{{ $inspectedTicket->user ? ($inspectedTicket->user->no_wa ?? '-') : ($inspectedTicket->guest_wa ?? '-') }}</p>
                        </div>
                        <div class="p-2.5 rounded-lg border border-slate-200">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Kategori & Dukungan</p>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $inspectedTicket->kategori?->nama ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500">{{ $inspectedTicket->dukungans_count }} dukungan warga</p>
                        </div>
                        <div class="col-span-2 p-2.5 rounded-lg border border-slate-200">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Lokasi Kejadian</p>
                            <p class="text-slate-700 mt-0.5">{{ $inspectedTicket->lokasi_kejadian ?: '-' }}</p>
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="p-3 rounded-lg border border-slate-200">
                        <p class="text-[10px] font-bold text-slate-400 uppercase mb-1">Uraian Aduan</p>
                        <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed">{{ $inspectedTicket->deskripsi }}</p>
                    </div>

                    {{-- Inline Catatan Internal --}}
                    <div class="p-3 rounded-lg border border-amber-200 bg-amber-50/50 space-y-2">
                        <p class="text-[10px] font-bold text-amber-800 uppercase">Catatan Internal Petugas</p>
                        <textarea wire:model="inspectorNote" rows="2"
                            placeholder="Tambahkan catatan koordinasi internal..."
                            class="textarea textarea-sm w-full rounded-lg border-amber-300 bg-white text-xs"></textarea>
                        <div class="flex justify-end">
                            <button type="button" wire:click="saveInspectorNote"
                                class="btn btn-xs bg-amber-600 hover:bg-amber-700 text-white border-0 rounded-md font-bold">
                                Simpan Catatan
                            </button>
                        </div>
                    </div>

                    {{-- Audit Trail Timeline --}}
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Audit Trail ({{ $inspectedTicket->histories->count() }})</p>
                        <div class="space-y-2 border-l-2 border-slate-200 ml-2 pl-3">
                            @foreach($inspectedTicket->histories as $h)
                                <div class="text-xs relative">
                                    <span class="w-2 h-2 rounded-full bg-primary absolute -left-[17px] top-1.5"></span>
                                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                                        <span class="font-bold text-slate-700 uppercase">{{ $h->status_baru }}</span>
                                        <span>{{ $h->created_at->format('d/m/y H:i') }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 mt-0.5">{{ $h->keterangan_admin }}</p>
                                    @if($h->user)
                                        <p class="text-[10px] text-slate-400">oleh {{ $h->user->name }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Drawer Quick Workflow Footer --}}
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($inspectedTicket->status === 'menunggu')
                            <button type="button" wire:click="openUpdateStatusModal({{ $inspectedTicket->id }}, 'diproses')" class="btn btn-xs btn-info text-white rounded-md font-bold">Proses</button>
                            <button type="button" wire:click="openUpdateStatusModal({{ $inspectedTicket->id }}, 'ditolak')" class="btn btn-xs btn-error text-white rounded-md font-bold">Tolak</button>
                        @elseif($inspectedTicket->status === 'diproses')
                            <button type="button" wire:click="openUpdateStatusModal({{ $inspectedTicket->id }}, 'selesai')" class="btn btn-xs btn-success text-white rounded-md font-bold">Selesaikan</button>
                            <button type="button" wire:click="openUpdateStatusModal({{ $inspectedTicket->id }}, 'diproses')" class="btn btn-xs btn-outline rounded-md font-bold">+ Progres</button>
                        @endif
                        @if(!in_array($inspectedTicket->status, ['selesai', 'ditolak'], true))
                            <button type="button" wire:click="openLinkModal({{ $inspectedTicket->id }})" class="btn btn-xs btn-outline btn-primary rounded-md font-bold">Rujuk</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('print.resi', $inspectedTicket->kode_tracking) }}" target="_blank" class="btn btn-xs btn-ghost border border-slate-300 rounded-md">Resi</a>
                        @if($inspectedTicket->user?->no_wa || $inspectedTicket->guest_wa)
                            <a href="{{ $inspectedTicket->generateWaLink() }}" target="_blank" class="btn btn-xs bg-emerald-600 text-white border-0 rounded-md">WA</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Batch Update Status -->
    <x-modal wire:model="batchUpdateModal" title="Update Status Massal" subtitle="Terapkan perubahan status dan catatan audit trail ke seluruh tiket terpilih.">
        <x-form wire:submit="saveBatchStatusUpdate">
            <div class="space-y-3">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                    Jumlah tiket terpilih: <span class="text-primary font-black">{{ count($selectedIds) }} tiket</span>
                </div>

                <div>
                    <label class="label pb-1"><span class="label-text font-bold text-xs">Status Tujuan</span></label>
                    <select wire:model="batch_status" class="select select-bordered w-full rounded-xl text-sm">
                        <option value="menunggu">Menunggu</option>
                        <option value="diproses">Diproses</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>

                <x-textarea label="Catatan / Tindak Lanjut Massal" wire:model="batch_keterangan"
                    placeholder="Contoh: Tiket telah didisposisikan ke tim lapangan untuk peninjauan..." rows="3" required />
            </div>

            <x-slot:actions>
                <x-button label="Batal" @click="$wire.batchUpdateModal = false" class="btn-ghost" />
                <x-button label="Terapkan ke {{ count($selectedIds) }} Tiket" type="submit" icon="o-check-circle" class="btn-primary text-white"
                    spinner="saveBatchStatusUpdate" />
            </x-slot:actions>
        </x-form>
    </x-modal>

    <!-- Modal Update Status -->
    <x-modal wire:model="updateModal" :title="$update_status === 'diproses' && ($selectedPengaduanId ? \App\Models\Pengaduan::find($selectedPengaduanId)?->status : '') === 'diproses' ? 'Tambah Update Progres' : 'Perbarui Status Laporan'"
        subtitle="Tambahkan catatan dan foto dokumentasi (opsional) untuk update ini.">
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
                    <input type="file" id="update_foto_input_manager" @change="handleFileSelect" accept="image/*" class="hidden" x-ref="fileInput">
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
                    <span class="text-sm font-semibold text-gray-500 block">Preview Foto:</span>
                    <img src="{{ $update_foto->temporaryUrl() }}"
                        class="rounded shadow w-48 mx-auto mt-1 border border-base-300">
                </div>
            @endif

            <x-textarea label="Catatan / Tindak Lanjut" wire:model="update_keterangan"
                placeholder="Catat detail aktivitas / alasan perubahan status..." rows="3"
                :required="in_array($update_status, ['selesai', 'ditolak'])" />

            <x-slot:actions>
                <x-button label="Batal" @click="$wire.updateModal = false" class="btn-ghost" />
                <x-button label="Simpan Pembaruan" type="submit" icon="o-check-circle" class="btn-primary text-white"
                    spinner="saveStatusUpdate" />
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
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3 sm:p-4 border border-base-300 rounded-2xl bg-base-200/50 hover:border-primary transition-all gap-3">
                                <div class="overflow-hidden flex-1">
                                    <div class="font-mono text-[9px] sm:text-[10px] text-base-content/50 leading-none mb-1">{{ $lr['kode_tracking'] }}</div>
                                    <div class="font-bold text-xs sm:text-sm text-base-content truncate pr-4">{{ $lr['judul'] }}</div>
                                </div>
                                <x-button label="Pilih & Selesaikan"
                                    icon="o-check"
                                    wire:click="linkToReport({{ $lr['id'] }})"
                                    wire:confirm="Yakin ingin merujuk laporan ini? Status otomatis menjadi Selesai."
                                    class="btn-xs sm:btn-sm btn-primary text-white font-bold rounded-xl sm:w-auto w-full" />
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

    {{-- Bulk Action Floating Bar (Mobile) --}}
    @if(count($selectedIds) > 0)
    <div class="md:hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-auto max-w-[95vw]">
        <div class="bg-base-100 border border-primary/20 shadow-2xl rounded-full p-1.5 flex items-center gap-2 backdrop-blur-md bg-opacity-90">
            <div class="bg-primary text-primary-content text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center shrink-0">
                {{ count($selectedIds) }}
            </div>
            <div class="flex items-center gap-1.5">
                <x-button label="Status" icon="o-arrow-path"
                    class="btn-xs bg-slate-800 text-white rounded-full font-bold shadow-sm border-0"
                    wire:click="openBatchUpdateModal" />
                <template x-if="canBulkRefer">
                    <x-button label="Rujuk" icon="o-document-duplicate"
                        class="btn-xs btn-primary text-white rounded-full font-bold shadow-sm"
                        wire:click="openLinkModal" />
                </template>
                <x-button label="WA" icon="o-chat-bubble-left-right"
                    class="btn-xs bg-green-500 !text-white rounded-full font-bold shadow-sm border-0 hover:bg-green-600"
                    wire:click="startWaBlast" />
                <x-button icon="o-x-mark" class="btn-xs btn-ghost btn-circle" wire:click="$set('selectedIds', [])" />
            </div>
        </div>
    </div>
    @endif

    {{-- WA Sequential Blast Modal --}}
    <x-modal wire:model="waBlastModal" title="Kirim WhatsApp Massal" subtitle="Proses pengiriman satu per satu agar aman" separator>
        <div class="text-center py-4">
            @if(!empty($waBlastQueue))
                @php $current = $waBlastQueue[$waBlastCurrentIndex]; @endphp

                <div class="mb-6">
                    <div class="text-[10px] font-black text-primary uppercase tracking-widest mb-2">PROGRES PENGIRIMAN</div>
                    <div class="flex items-center justify-center gap-2">
                        <span class="text-4xl font-black text-base-content leading-none">{{ $waBlastCurrentIndex + 1 }}</span>
                        <span class="text-xl text-base-content/30 font-bold">/ {{ count($waBlastQueue) }}</span>
                    </div>
                </div>

                <div class="p-6 bg-base-200/50 rounded-2xl border border-base-200 mb-8">
                    <div class="flex flex-col items-center gap-3">
                        <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center">
                            <x-icon name="o-user" class="w-6 h-6 text-primary" />
                        </div>
                        <div class="text-center">
                            <div class="font-black text-lg text-base-content">{{ $current['nama'] }}</div>
                            <div class="text-[10px] font-black text-base-content/40 uppercase tracking-tighter">{{ $current['kode'] }}</div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <a href="{{ $current['link'] }}" target="_blank" wire:click="nextWaBlast"
                        class="btn btn-primary bg-green-500 hover:bg-green-600 border-0 !text-white rounded-2xl font-black py-4 h-auto shadow-lg shadow-green-500/20">
                        <x-icon name="o-paper-airplane" class="w-5 h-5 mr-2" />
                        BUKA WHATSAPP & LANJUT
                    </a>

                    <x-button label="Lewati / Selesai" wire:click="nextWaBlast" class="btn-ghost text-base-content/40 font-bold" />
                </div>
            @endif
        </div>
    </x-modal>
</div>
