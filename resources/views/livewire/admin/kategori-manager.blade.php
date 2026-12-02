<div class="w-full max-w-full mx-auto px-2 sm:px-3 lg:px-4 py-3 sm:py-4">
    <div class="flex flex-col gap-3 mb-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center shrink-0">
                <x-icon name="o-folder-open" class="w-5 h-5 text-primary" />
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg sm:text-2xl font-black tracking-tight text-slate-900">Manajemen Kategori &amp; SLA</h1>
                    <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 uppercase tracking-wider">
                        Master Data
                    </span>
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500">Pengaturan dataset kategori pengaduan dan batas waktu SLA penanganan.</p>
            </div>
        </div>
        <div>
            <x-button label="Tambah Kategori" icon="o-plus" class="shadow-sm btn-primary btn-xs sm:btn-sm rounded-lg text-white font-bold"
                wire:click="create" />
        </div>
    </div>

    @if (session()->has('success'))
    <x-alert icon="o-check-circle" class="mb-5 shadow-sm alert-success rounded-xl">
        {{ session('success') }}
    </x-alert>
    @endif

    @if (session()->has('error'))
    <x-alert icon="o-exclamation-triangle" class="mb-5 shadow-sm alert-error rounded-xl">
        {{ session('error') }}
    </x-alert>
    @endif

    <div class="mb-6 flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <x-input placeholder="Cari kategori..." wire:model.live.debounce.500ms="search" icon="o-magnifying-glass"
                class="w-full sm:max-w-md bg-base-100" />
            
            <div class="flex justify-start sm:justify-end">
                <x-toggle label="Tampilkan Terhapus" wire:model.live="showDeleted" class="toggle-primary" />
            </div>
        </div>
    </div>

    <div class="bg-white border border-slate-200 shadow-sm rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-xs sm:table-sm w-full">
                <thead class="bg-slate-100/90 text-slate-600 text-[11px] uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="rounded-tl-lg whitespace-nowrap">No</th>
                        <th class="whitespace-nowrap">Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th class="text-right rounded-tr-lg whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-base-200">
                    @forelse($kategoris as $index => $kategori)
                    <tr class="transition-colors hover:bg-base-200/30 {{ $kategori->trashed() ? 'bg-error/5 italic opacity-70' : '' }}">
                        <td class="text-xs md:text-sm whitespace-nowrap text-base-content/80">
                            {{ $kategoris->firstItem() + $index }}
                        </td>
                        <td class="text-xs md:text-sm font-bold text-base-content whitespace-nowrap">
                            @if($kategori->trashed()) <span class="badge badge-error badge-xs mr-1">Terhapus</span> @endif
                            {{ $kategori->nama }}
                        </td>
                        <td class="text-xs md:text-sm text-base-content/80">
                            {{ $kategori->deskripsi ?: '-' }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1 md:gap-2">
                                @if($kategori->trashed())
                                    <x-button icon="o-arrow-path"
                                        class="rounded-lg btn-xs md:btn-sm btn-ghost text-success hover:bg-success/10"
                                        tooltip="Aktifkan Kembali" wire:click="restore({{ $kategori->id }})" />
                                @else
                                    <x-button icon="o-pencil-square"
                                        class="rounded-lg btn-xs md:btn-sm btn-ghost text-warning hover:bg-warning/10"
                                        tooltip="Edit Kategori" wire:click="edit({{ $kategori->id }})" />

                                    <x-button icon="o-trash"
                                        class="rounded-lg btn-xs md:btn-sm btn-ghost text-error hover:bg-error/10"
                                        tooltip="Hapus Kategori" wire:click="delete({{ $kategori->id }})"
                                        wire:confirm="Yakin ingin menonaktifkan kategori ini? Kategori tidak akan muncul lagi di formulir laporan baru." />
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center border-b border-base-200 text-base-content/50">
                            <div class="flex flex-col items-center justify-center">
                                <div class="p-3 mb-3 rounded-full bg-base-200">
                                    <x-icon name="o-folder-open" class="w-8 h-8 opacity-50 text-base-content/50" />
                                </div>
                                <span class="text-xs md:text-sm font-medium">Data kategori tidak ditemukan.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-base-200">
            {{ $kategoris->links() }}
        </div>
    </div>

    <!-- Modal Form Kategori -->
    <x-modal wire:model="showModal" title="{{ $isEdit ? 'Edit Kategori' : 'Tambah Kategori Baru' }}"
        subtitle="Silakan isi detail kategori di bawah ini" separator>
        <x-form wire:submit="{{ $isEdit ? 'update' : 'store' }}">
            <div class="grid grid-cols-1 gap-4">
                <x-input label="Nama Kategori" wire:model="nama" placeholder="Contoh: Infrastruktur" required
                    icon="o-tag" class="w-full" />

                <x-textarea label="Deskripsi (Opsional)" wire:model="deskripsi"
                    placeholder="Penjelasan singkat mengenai kategori ini..." rows="3" class="w-full" />
            </div>

            <x-slot:actions>
                <div class="flex justify-end gap-3 mt-4">
                    <x-button label="Batal" wire:click="closeModal" class="btn-ghost" />
                    <x-button label="{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}" type="submit"
                        class="btn-primary p-4" spinner="{{ $isEdit ? 'update' : 'store' }}" />
                </div>
            </x-slot:actions>
        </x-form>
    </x-modal>
</div>