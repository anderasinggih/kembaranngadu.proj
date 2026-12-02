<div class="w-full max-w-full mx-auto px-2 sm:px-3 lg:px-4 py-3 sm:py-4">
    <div class="flex flex-col gap-3 mb-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center shrink-0">
                <x-icon name="o-users" class="w-5 h-5 text-primary" />
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg sm:text-2xl font-black tracking-tight text-slate-900">Manajemen Pengguna &amp; Akses</h1>
                    <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 uppercase tracking-wider">
                        RBAC Console
                    </span>
                </div>
                <p class="text-[11px] sm:text-xs text-slate-500">Pengelolaan akun petugas, admin, dan hak akses operasional sistem.</p>
            </div>
        </div>
        <div>
            <x-button label="Tambah Pengguna" icon="o-user-plus" class="shadow-sm btn-primary btn-xs sm:btn-sm rounded-lg text-white font-bold"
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

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <x-input placeholder="Cari nama atau email..." wire:model.live.debounce.500ms="search"
            icon="o-magnifying-glass" class="w-full max-w-md bg-base-100" />
        
        <x-checkbox label="Lihat Akun Terhapus" wire:model.live="showDeleted" class="checkbox-sm" />
    </div>

    <div class="bg-white border border-slate-200 shadow-sm rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-xs sm:table-sm w-full">
                <thead class="bg-slate-100/90 text-slate-600 text-[11px] uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="rounded-tl-lg whitespace-nowrap">Nama Identitas</th>
                        <th class="whitespace-nowrap">Kontak</th>
                        <th>Peran (Role)</th>
                        <th class="text-right rounded-tr-lg whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-base-200">
                    @forelse($users as $user)
                    <tr class="transition-colors hover:bg-base-200/30 {{ $user->trashed() ? 'bg-error/5 opacity-80' : '' }}">
                        <td class="text-xs md:text-sm text-base-content whitespace-nowrap">
                            <div class="font-bold flex items-center gap-2">
                                {{ $user->name }}
                                @if($user->trashed())
                                    <span class="badge badge-error badge-xs font-bold">Terhapus</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-xs md:text-sm text-base-content/80 whitespace-nowrap">
                            <div class="flex items-center gap-1"><x-icon name="o-envelope" class="w-3.5 h-3.5" /> {{
                                $user->email ?: '-' }}</div>
                            <div class="flex items-center gap-1 mt-0.5"><x-icon name="o-phone" class="w-3.5 h-3.5" /> {{
                                $user->no_wa }}</div>
                        </td>
                        <td class="text-xs md:text-sm text-base-content/80 whitespace-nowrap">
                            @if($user->role === 'superadmin')
                            <x-badge value="Superadmin" class="badge-neutral border-base-300 badge-sm font-black" />
                            @elseif($user->role === 'admin')
                            <x-badge value="Admin" class="badge-error badge-sm" />
                            @elseif($user->role === 'petugas')
                            <x-badge value="Petugas" class="badge-warning badge-sm" />
                            @else
                            <x-badge value="Warga" class="badge-success badge-sm" />
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1 md:gap-2">
                                    @if($user->trashed())
                                        @if(auth()->user()->role === 'superadmin' || $user->role !== 'superadmin')
                                            <x-button icon="o-arrow-path"
                                                class="rounded-lg btn-xs md:btn-sm btn-outline btn-success"
                                                tooltip="Pulihkan Akun" wire:click="restore({{ $user->id }})"
                                                wire:confirm="Pulihkan akun ini? Pengguna akan bisa masuk kembali." />
                                        @endif
                                    @else
                                        @if(!$user->hasVerifiedEmail() && $user->email && (auth()->user()->role === 'superadmin' || $user->role !== 'superadmin'))
                                            <x-button icon="o-check-badge"
                                                class="rounded-lg btn-xs md:btn-sm btn-ghost text-success hover:bg-success/10"
                                                tooltip="Bypass Verifikasi" wire:click="verifyEmail({{ $user->id }})"
                                                wire:confirm="Verifikasi email akun ini secara manual?" />
                                        @endif

                                        @if(auth()->user()->role === 'superadmin' || $user->role !== 'superadmin')
                                            <x-button icon="o-pencil-square"
                                                class="rounded-lg btn-xs md:btn-sm btn-ghost text-warning hover:bg-warning/10"
                                                tooltip="Edit Pengguna" wire:click="edit({{ $user->id }})" />
                                        @endif

                                        @if($user->id !== auth()->id())
                                            @if(auth()->user()->role === 'superadmin' || $user->role !== 'superadmin')
                                                <x-dropdown>
                                                    <x-slot:trigger>
                                                        <x-button icon="o-ellipsis-vertical" class="btn-ghost btn-xs" />
                                                    </x-slot:trigger>
                                                    <x-menu-item title="Hapus Pengguna" icon="o-trash" class="text-error"
                                                        wire:click="delete({{ $user->id }})"
                                                        wire:confirm="Yakin ingin menghapus pengguna ini? Semua data terkait (termasuk laporan jika ada) tetap aman tersimpan namun akun tidak bisa masuk." />
                                                    @if(auth()->user()->role === 'superadmin')
                                                        <div class="my-1 opacity-20 divider"></div>
                                                        <x-menu-item title="Login Sebagai" icon="o-finger-print" class="text-primary font-bold py-2"
                                                            wire:click="impersonate({{ $user->id }})" wire:confirm="Anda akan masuk ke akun ini. Anda dapat kembali ke akun Admin melalui banner di bagian atas layar. Lanjutkan?" />
                                                        <div class="my-1 opacity-20 divider"></div>
                                                        <x-menu-item title="Hapus Permanen" icon="o-trash" class="text-error font-black py-2"
                                                            wire:click="forceDelete({{ $user->id }})" wire:confirm="PERINGATAN: Akun ini akan dihapus permanen dari sistem. Tindakan ini tidak dapat dibatalkan. Lanjutkan?" />
                                                    @endif
                                                </x-dropdown>
                                            @endif
                                        @else
                                            <span class="text-[10px] font-bold text-primary px-2 opacity-50 italic">Akun Anda</span>
                                        @endif
                                    @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center border-b border-base-200 text-base-content/50">
                            <div class="flex flex-col items-center justify-center">
                                <div class="p-3 mb-3 rounded-full bg-base-200">
                                    <x-icon name="o-users" class="w-8 h-8 opacity-50 text-base-content/50" />
                                </div>
                                <span class="text-xs md:text-sm font-medium">Data pengguna tidak ditemukan.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-base-200 flex justify-center sm:justify-end">
            <div class="w-full sm:w-auto">
                {{ $users->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Form User -->
    <x-modal wire:model="showModal" title="{{ $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}"
        subtitle="Silakan isi form profil dan hak akses di bawah ini" separator>
        <x-form wire:submit="{{ $isEdit ? 'update' : 'store' }}">
            <div class="mb-4">
                <x-input label="Nama Lengkap" wire:model="name" placeholder="Nama Lengkap" required icon="o-user" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <x-input label="No WhatsApp" wire:model="no_wa" type="number" placeholder="08..." required
                    icon="o-phone" />
                <x-input label="Alamat Email (Opsional)" wire:model="email" type="email" placeholder="example@mail.com"
                    icon="o-envelope" />
            </div>

            <div class="mb-4">
                @php
                    $roleOptions = [['id' => 'warga', 'name' => 'Warga'], ['id' => 'petugas', 'name' => 'Petugas'], ['id' => 'admin', 'name' => 'Admin']];
                    if (auth()->user()->role === 'superadmin') {
                        $roleOptions[] = ['id' => 'superadmin', 'name' => 'Superadmin'];
                    }
                @endphp
                <x-select label="Peran (Role)" wire:model="role"
                    :options="$roleOptions"
                    option-value="id" option-label="name" required icon="o-shield-check" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <x-input label="{{ $isEdit ? 'Password Baru' : 'Password' }}" wire:model="password" type="password"
                    :required="!$isEdit" icon="o-lock-closed" />
                <x-input label="Konfirmasi Password" wire:model="password_confirmation" type="password"
                    :required="!$isEdit" icon="o-check-circle" />
            </div>
            @if(!$isEdit || $password)
            <p class="text-xs text-base-content/60 pb-2">Minimal 8 karakter, wajib kombinasi huruf dan angka.</p>
            @endif

            <x-slot:actions>
                <div class="flex justify-end gap-3 mt-4">
                    <x-button label="Batal" wire:click="closeModal" class="btn-ghost" />
                    <x-button label="{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna' }}" type="submit"
                        class="btn-primary p-4" spinner="{{ $isEdit ? 'update' : 'store' }}" />
                </div>
            </x-slot:actions>
        </x-form>
    </x-modal>
    <style>
        /* Sembunyikan panah atas-bawah di input type="number" */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            -moz-appearance: textfield;
        }

        /* Fix pagination spacing */
        nav[role="navigation"] > div:last-child {
            gap: 1rem;
        }
    </style>
</div>