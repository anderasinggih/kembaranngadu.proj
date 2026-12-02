<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="night">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' - Kembaran Ngadu' : 'Kembaran Ngadu' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    
    
    {{-- PWA Meta Tags --}}

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Kembaran Ngadu">
    @php
        $appLogo = \App\Models\Setting::get('app_logo');
        $appLogoSekunder = \App\Models\Setting::get('app_logo_sekunder');
    @endphp
    @if($appLogo)
    <link rel="apple-touch-icon" href="{{ asset('storage/' . $appLogo) }}">
    @endif
    
    @stack('meta')

    @stack('styles')
    <style>
        [wire\:loading], [wire\:loading\.delay], [wire\:loading\.delay\.long] {
            display: none !important;
        }
        .livewire-progress-bar {
            display: none !important;
        }
        /* Sembunyikan indikator koneksi Livewire (kotak pojok kanan bawah) */
        [wire\:offline],
        .livewire-failed-to-connect,
        .livewire-connection-warning {
            display: none !important;
        }
        /* Sembunyikan toast container MaryUI sebelum Alpine.js load (x-cloak fix) */
        [x-cloak] {
            display: none !important;
        }
        /* Sembunyikan toast container MaryUI saat tidak ada notifikasi */
        .toast:empty {
            display: none !important;
        }
        html {
            scroll-behavior: smooth;
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
            background-color: #f8fafc; /* Default putih; beranda akan override via JS */
        }
        html::-webkit-scrollbar {
            display: none;
        }
        body {
            touch-action: manipulation;
            width: 100%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #f8fafc; /* Default putih untuk semua halaman */
        }
        /* Khusus beranda: body dan overscroll gelap (sinkron dengan footer dark) */
        body.page-beranda {
            background-color: #111111;
        }
        main {
            flex-grow: 1; /* Mendorong footer agar berada paling bawah secara penuh */
            background-color: #f8fafc; /* Warna putih area konten utama */
            width: 100%;
        }
        .toast {
            z-index: 2000 !important;
        }
        .toast-top {
            margin-top: 5rem !important;
        }
        .sticky-nav {
            position: sticky;
            top: calc(0.5rem + env(safe-area-inset-top, 0px));
            z-index: 1000;
        }
        @media (min-width: 1024px) {
            .sticky-nav {
                top: 1.5rem; /* Lebih kebawah sedikit di desktop */
            }
        }
        /* Fallback styling jika Leaflet CSS gagal diload dari CDN */
        #map, #admin-mini-map, .leaflet-container {
            position: relative !important;
            overflow: hidden !important;
            background-color: #e5e7eb !important;
        }
    </style>

</head>

<body class="font-sans antialiased min-h-screen{{ request()->routeIs('beranda', 'tentang-kami') ? ' page-beranda' : '' }}">
    {{-- Impersonation Banner --}}
    <livewire:impersonation-banner />

    {{-- Wrapper untuk ngatur posisi melayang (ada jarak dari atas dan samping) --}}
    <div class="sticky-nav w-full {{ request()->routeIs('admin.*') ? 'max-w-full px-2 sm:px-3 lg:px-4' : 'max-w-7xl px-4 sm:px-6 lg:px-8' }} mx-auto transition-all print:hidden">

        {{-- Navbar utamanya dibikin melengkung, blur tinggi, dan ada border kaca --}}
        <div
            class="navbar {{ request()->routeIs('admin.*') ? 'bg-white/95 border-slate-200 shadow-sm rounded-xl px-3 sm:px-5' : 'bg-base-100/40 backdrop-blur-sm border-white/30 dark:border-white/10 shadow-[0_8px_30px_rgb(0,0,0,0.12)] rounded-[2rem] px-4 sm:px-6' }} border min-h-[3.2rem] py-0">

            <div class="navbar-start ">
                <details class="dropdown">
                    <summary class="btn btn-ghost lg:hidden rounded-full list-none [&::-webkit-details-marker]:hidden">
                        <x-icon name="o-bars-3" class="w-6 h-6" />
                    </summary>
                    <ul onclick="if(event.target.closest('a')) this.closest('details').removeAttribute('open')"
                        class="menu dropdown-content mt-5 z-[50] p-2 shadow-2xl bg-base-100 rounded-2xl w-64 border border-base-200">
                        <li><a href="/" class="{{ request()->is('/') ? 'active' : '' }} py-2.5 text-sm font-bold"><x-icon name="o-home"
                                     class="w-4.5 h-4.5" /> Beranda</a></li>
                        <li><a href="{{ route('tentang-kami') }}" wire:navigate class="{{ request()->is('tentang-kami') ? 'active' : '' }} py-2.5 text-sm font-bold"><x-icon name="o-information-circle"
                                     class="w-4.5 h-4.5" /> Tentang Kami</a></li>
                        @auth
                        @if(in_array(auth()->user()->role, ['superadmin', 'admin', 'petugas']))
                        <li><a href="/admin/dashboard"
                                class="{{ request()->is('admin/dashboard') ? 'active' : '' }} py-2.5 text-sm font-bold"><x-icon
                                    name="o-chart-bar" class="w-4.5 h-4.5" /> Dashboard Admin</a></li>
                        <li><a href="/admin/pengaduan"
                                 class="{{ request()->is('admin/pengaduan') ? 'active' : '' }} py-2.5 text-sm font-bold"><x-icon
                                     name="o-inbox-stack" class="w-4.5 h-4.5" /> Kelola Pengaduan</a></li>
                        
                        @if(in_array(auth()->user()->role, ['superadmin', 'admin']))
                        <li>
                            {{-- MOBILE: Hapus 'open', tambah class hidden arrow --}}
                            <details class="[&>summary::after]:hidden">
                                <summary
                                    class="{{ request()->is('admin/kategori') || request()->is('admin/users') ? 'active' : '' }} py-2.5 text-sm font-bold">
                                    <x-icon name="o-circle-stack" class="w-4.5 h-4.5" /> Data Set
                                </summary>
                                <ul class="mt-1 ml-4 border-l border-base-200 pl-2">
                                    <li><a href="/admin/kategori"
                                            onclick="this.closest('details').removeAttribute('open')"
                                            class="{{ request()->is('admin/kategori') ? 'active' : '' }} py-2 text-xs font-bold"><x-icon
                                                name="o-folder-open" class="w-4 h-4" /> Kategori</a></li>
                                    <li><a href="/admin/users" onclick="this.closest('details').removeAttribute('open')"
                                            class="{{ request()->is('admin/users') ? 'active' : '' }} py-2 text-xs font-bold"><x-icon
                                                name="o-users" class="w-4 h-4" /> Pengguna</a></li>
                                    <div class="my-1 opacity-20 divider"></div>
                                    <li><a href="/admin/pengaturan" onclick="this.closest('details').removeAttribute('open')"
                                            class="{{ request()->is('admin/pengaturan') ? 'active' : '' }} py-2 text-xs font-bold"><x-icon
                                                name="o-cog-8-tooth" class="w-4 h-4" /> Pengaturan Web</a></li>
                                </ul>
                            </details>
                        </li>
                        @endif
                        @endif

                        @endauth
                    </ul>
                </details>
                <a href="/"
                    class="text-xl font-bold text-brand flex items-center gap-2 lg:ml-2 whitespace-nowrap hover:scale-105 transition-transform">
                    @if($appLogoSekunder)
                    <img src="{{ asset('storage/' . $appLogoSekunder) }}" alt="Logo App"
                        class="w-7 h-7 object-contain drop-shadow-sm" />
                    @endif
                    <span class="{{ $appLogoSekunder ? 'hidden lg:block' : '' }} text-base-content/90">Kembaran Ngadu</span>
                </a>

            </div>

            <div class="navbar-center hidden lg:flex">
                <ul class="menu menu-horizontal px-1 gap-1 text-sm font-bold text-base-content/80">
                    <li><a href="/" wire:navigate
                            class="{{ request()->is('/') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                 name="o-home" class="w-4 h-4" /> Beranda</a></li>
                    <li><a href="{{ route('tentang-kami') }}" wire:navigate
                            class="{{ request()->is('tentang-kami') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                 name="o-information-circle" class="w-4 h-4" /> Tentang Kami</a></li>
                    @auth
                    @if(in_array(auth()->user()->role, ['superadmin', 'admin', 'petugas']))
                    <li><a href="/admin/dashboard"
                            class="{{ request()->is('admin/dashboard') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                name="o-chart-bar" class="w-4 h-4" /> Dashboard</a></li>
                    <li><a href="/admin/pengaduan"
                            class="{{ request()->is('admin/pengaduan') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                name="o-inbox-stack" class="w-4 h-4" /> Kelola Aduan</a></li>
                    
                    @if(in_array(auth()->user()->role, ['superadmin', 'admin']))
                    <li>
                        {{-- DESKTOP: Hapus 'open', tambah class hidden arrow --}}
                        <details class="[&>summary::after]:hidden">
                            <summary
                                class="{{ request()->is('admin/kategori') || request()->is('admin/users') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5">
                                <x-icon name="o-circle-stack" class="w-4 h-4" /> Data Set
                            </summary>
                            <ul class="p-2 bg-base-100 rounded-2xl shadow-xl w-48 mt-3 z-[100] border border-base-200">
                                <li><a href="/admin/kategori" onclick="this.closest('details').removeAttribute('open')"
                                        class="{{ request()->is('admin/kategori') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all mb-1"><x-icon
                                            name="o-folder-open" class="w-4 h-4" /> Kategori</a></li>
                                <li><a href="/admin/users" onclick="this.closest('details').removeAttribute('open')"
                                        class="{{ request()->is('admin/users') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                            name="o-users" class="w-4 h-4" /> Pengguna</a></li>
                                <div class="my-1 opacity-20 divider"></div>
                                <li><a href="/admin/pengaturan" onclick="this.closest('details').removeAttribute('open')"
                                        class="{{ request()->is('admin/pengaturan') ? 'active bg-base-200/50 text-primary shadow-sm' : 'hover:bg-base-200/30' }} rounded-xl transition-all py-1.5"><x-icon
                                            name="o-cog-8-tooth" class="w-4 h-4" /> Pengaturan Web</a></li>
                            </ul>
                        </details>
                    </li>
                    @endif
                    @endif

                    @endauth
                </ul>
            </div>

            <div class="navbar-end gap-2">
                @auth
                {{-- Notification Bell --}}
                @livewire('warga.notification-bell')

                @php
                $nameParts = explode(' ', auth()->user()->name);
                $initials = collect($nameParts)->map(fn($part) => substr($part, 0, 1))->take(2)->join('');
                @endphp
                <details class="dropdown dropdown-end">
                    <summary class="avatar placeholder flex items-center justify-center cursor-pointer hover:opacity-80 transition-opacity ml-2 list-none [&::-webkit-details-marker]:hidden">
                        <div class="bg-primary text-primary-content rounded-full w-8 h-8 shadow-md flex items-center justify-center">
                            <span class="text-[10px] font-black tracking-tighter">{{ $initials }}</span>
                        </div>
                    </summary>
                <ul onclick="if(event.target.closest('a')) this.closest('details').removeAttribute('open')"
                    class="menu menu-sm dropdown-content mt-3 z-[100] p-2 shadow-2xl bg-base-100 rounded-2xl w-64 border border-base-200">
                    <li class="px-4 py-3 border-b border-base-200/50 mb-1 pointer-events-none">
                        <div class="flex flex-col w-full min-w-0 overflow-hidden items-start gap-0.5 !bg-transparent !p-0">
                            <span class="text-[10px] font-black text-primary uppercase leading-none mb-1">{{ auth()->user()->role }}</span>
                            <span class="font-black text-sm truncate w-full text-base-content" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span>
                            <span class="text-[11px] text-base-content/60 truncate w-full font-medium block" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
                        </div>
                    </li>
                        <li><a href="/admin/dashboard" wire:navigate class="py-2.5 rounded-xl font-bold"><x-icon name="o-squares-2x2"
                                    class="w-4 h-4 opacity-70" /> Dashboard Admin</a></li>
                        <div class="divider my-0 opacity-30"></div>
                        <li><a href="/logout"
                                class="py-2.5 text-error hover:bg-error/10 hover:text-error rounded-xl font-bold"><x-icon
                                    name="o-arrow-right-start-on-rectangle" class="w-4 h-4" /> Log Out</a></li>
                    </ul>
                </details>
                @endauth
            </div>
        </div>
    </div>

    {{-- Main Content --}}
    <main class="flex-grow w-full {{ request()->routeIs('admin.*') ? 'pt-2 sm:pt-3' : 'pt-6 sm:pt-10' }}">
        @isset($header)
        <div class="px-4 py-4 mx-auto mb-6 shadow-sm {{ request()->routeIs('admin.*') ? 'max-w-full sm:px-4' : 'max-w-7xl sm:px-6 lg:px-8' }} bg-base-100 rounded-2xl border border-base-200">
            {{ $header }}
        </div>
        @endisset

        {{ $slot }}
    </main>

    {{-- Centralized Footer --}}
    @if(request()->routeIs('beranda', 'tentang-kami'))
    <div class="print:hidden">
        <x-footer />
    </div>
    @endif

    <x-toast />
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').then(function (registration) {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }, function (err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            }); 
        }
        // Global Share Function
        window.nativeShare = function(title, text, url) {
            window.openShareModal(title, text, url);
        }

        window.openShareModal = function(title, text, url) {
            const modal = document.getElementById('global_share_modal');
            const waBtn = document.getElementById('share_wa_btn');
            const copyBtn = document.getElementById('share_copy_btn');
            const copyText = document.getElementById('share_copy_text');
            
            if (!modal) {
                console.error("Modal global_share_modal tidak ditemukan di DOM!");
                return;
            }
            
            // Format WhatsApp template
            const shareMessage = `Ayo dukung laporan ini agar segera ditindaklanjuti:\n\n*${title}*\n_${text}_\n\nLink Laporan:\n${url}\n\nKembaran Ngadu 2026`;
            
            // Set WhatsApp link
            waBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                window.open(`https://wa.me/?text=${encodeURIComponent(shareMessage)}`, '_blank');
            };
            
            // Set Copy link
            copyBtn.onclick = (e) => {
                e.preventDefault();
                e.stopPropagation();
                navigator.clipboard.writeText(url).then(() => {
                    copyText.textContent = 'Tersalin!';
                    copyBtn.classList.remove('bg-base-200');
                    copyBtn.classList.add('bg-success', 'text-white');
                    setTimeout(() => {
                        copyText.textContent = 'Salin Link';
                        copyBtn.classList.remove('bg-success', 'text-white');
                        copyBtn.classList.add('bg-base-200');
                    }, 2000);
                }).catch(err => {
                    // Fallback copy if navigator.clipboard is blocked by browser security
                    const el = document.createElement('textarea');
                    el.value = url;
                    document.body.appendChild(el);
                    el.select();
                    document.execCommand('copy');
                    document.body.removeChild(el);
                    
                    copyText.textContent = 'Tersalin!';
                    copyBtn.classList.remove('bg-base-200');
                    copyBtn.classList.add('bg-success', 'text-white');
                    setTimeout(() => {
                        copyText.textContent = 'Salin Link';
                        copyBtn.classList.remove('bg-success', 'text-white');
                        copyBtn.classList.add('bg-base-200');
                    }, 2000);
                });
            };
            
            if (typeof modal.showModal === 'function') {
                modal.showModal();
            } else {
                modal.setAttribute('open', 'true');
            }
        }

        // Scroll Restoration for Livewire Navigate
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        document.addEventListener('livewire:navigating', () => {
            sessionStorage.setItem('scroll_' + window.location.href, window.scrollY);
            sessionStorage.setItem('spa_navigating', 'true');
        });

        document.addEventListener('livewire:navigated', () => {
            // Always scroll to top on any navigation
            window.scrollTo(0, 0);
            
            sessionStorage.removeItem('spa_navigating');

            // --- DROPDOWN SYNC & CLICK-OUTSIDE LOGIC ---
            // Ensure only one <details> dropdown is open and handle click-outside
            document.addEventListener('click', (e) => {
                const allDetails = document.querySelectorAll('details.dropdown');
                const targetSummary = e.target.closest('details.dropdown summary');
                const targetDetails = e.target.closest('details.dropdown');

                // 1. Handle Closing others when opening one
                if (targetSummary) {
                    const parent = targetSummary.closest('details.dropdown');
                    if (parent && !parent.open) {
                        allDetails.forEach(detail => {
                            if (detail !== parent) detail.removeAttribute('open');
                        });
                    }
                    return;
                }

                // 2. Handle Click Outside
                if (!targetDetails) {
                    allDetails.forEach(detail => detail.removeAttribute('open'));
                }
            }, true);
            // ----------------------------
        });
    </script>

    {{-- Global Share Modal --}}
    <dialog id="global_share_modal" class="modal modal-bottom sm:modal-middle">
        <div class="modal-box bg-base-100 p-0 overflow-hidden border-t sm:border border-base-200">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-black text-xl">Bagikan Laporan</h3>
                    <form method="dialog">
                        <button class="btn btn-lg btn-circle btn-ghost w-12 h-12 flex items-center justify-center text-2xl font-black text-base-content/70 hover:bg-base-200">✕</button>
                    </form>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <button id="share_wa_btn" class="btn btn-lg h-24 flex-col gap-2 bg-[#25D366] hover:bg-[#20bd5a] text-white border-none transition-all hover:scale-95">
                        <x-icon name="o-chat-bubble-left-right" class="w-8 h-8" />
                        <span class="text-xs font-bold">WhatsApp</span>
                    </button>
                    
                    <button id="share_copy_btn" class="btn btn-lg h-24 flex-col gap-2 bg-base-200 hover:bg-base-300 border-none transition-all hover:scale-95">
                        <x-icon name="o-link" class="w-8 h-8" />
                        <span id="share_copy_text" class="text-xs font-bold">Salin Link</span>
                    </button>
                </div>
            </div>
            
            <div class="bg-base-100 p-4 text-center border-t border-base-200/50">
                <p class="text-[10px] font-bold opacity-50">Kembaran Ngadu 2026</p>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop bg-black/40">
            <button>close</button>
        </form>
    </dialog>

    @livewireScripts
    <script>
        // UUID Generator Lokal (Tanpa dependensi CDN luar agar 100% andal di jaringan apapun)
        (function() {
            let visitorId = localStorage.getItem('_kn_did');
            if (!visitorId) {
                // Generate UUID v4 random
                visitorId = 'did_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
                localStorage.setItem('_kn_did', visitorId);
            }
            // Selalu set cookie agar sinkron dengan backend PHP
            document.cookie = "_kn_dfp=" + visitorId + "; path=/; max-age=31536000; SameSite=Lax";
        })();

        let isFormSubmitting = false;
        
        document.addEventListener('submit', () => {
            isFormSubmitting = true;
        });

        document.addEventListener('click', (e) => {
            if (e.target.closest('button[type="submit"]') || e.target.closest('input[type="submit"]')) {
                isFormSubmitting = true;
            }
        });

        document.addEventListener('livewire:init', () => {
            // Livewire progress bar is already hidden via CSS
            
            // Auto scroll ke input yang error hanya jika tombol kirim ditekan (validasi gagal)
            Livewire.hook('commit', ({ component, succeed, fail }) => {
                succeed(({ snapshot, effect }) => {
                    if (isFormSubmitting) {
                        isFormSubmitting = false;
                        setTimeout(() => {
                            const firstError = document.querySelector('.text-error, .invalid-feedback, .has-error, [class*="text-red-"], [class*="text-error"]');
                            if (firstError) {
                                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                const input = firstError.closest('.form-control, div')?.querySelector('input, textarea, select');
                                if (input) input.focus();
                            }
                        }, 100);
                    }
                });
            });
        });

        // Sembunyikan toast container MaryUI sampai ada toast sungguhan
        (function() {
            var style = document.createElement('style');
            style.id = '__toast_hide__';
            style.textContent = '.toast.rounded-box.fixed { display: none !important; }';
            document.head.appendChild(style);

            window.addEventListener('mary-toast', function() {
                var s = document.getElementById('__toast_hide__');
                if (s) s.remove();
                // Tambahkan kembali setelah toast selesai (4 detik)
                setTimeout(function() {
                    var s2 = document.createElement('style');
                    s2.id = '__toast_hide__';
                    s2.textContent = '.toast.rounded-box.fixed { display: none !important; }';
                    document.head.appendChild(s2);
                }, 4000);
            });
        })();
    </script>
    @stack('scripts')
</body>

</html>