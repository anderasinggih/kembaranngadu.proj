<?php

namespace App\Livewire\Warga;

use Livewire\Component;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Models\PengaduanHistory;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use App\Models\Setting;
use App\Mail\Admin\NewReportNotification;

class PengaduanForm extends Component
{
    use WithFileUploads, Toast;

    public $judul;
    public $kategori_id;
    public $deskripsi;
    public $tanggal_kejadian;
    public $prioritas = 'sedang';
    public $harapan_pelapor;
    public $foto_bukti = [];
    public $lokasi_kejadian;
    public $latitude;
    public $longitude;
    public $is_anonymous = false;
    public $is_private = false;

    // Guest properties
    public $guest_name;
    public $guest_wa;
    public $waAdminLink = null;

    public $pengaduanId = null;
    public $isEdit = false;
    public $old_foto_bukti = [];

    // Similar Reports
    public $similarPengaduans = [];

    public function updatedJudul()
    {
        $this->searchSimilar();
    }

    public function updatedKategoriId()
    {
        $this->searchSimilar();
    }

    public function updatedDeskripsi()
    {
        $this->searchSimilar();
    }

    private function searchSimilar()
    {
        $searchText = trim(($this->judul ?? '') . ' ' . ($this->deskripsi ?? ''));
        
        if (strlen($searchText) < 5) {
            $this->similarPengaduans = [];
            return;
        }

        // Pecah kata-kata (Tokenizing), ambil kata yang panjangnya > 3 karakter
        $words = collect(explode(' ', $searchText))
            ->filter(fn($w) => strlen($w) > 3)
            ->unique()
            ->take(5); // Ambil 5 kata kunci utama saja biar performa aman

        if ($words->isEmpty()) {
            $this->similarPengaduans = [];
            return;
        }

        $this->similarPengaduans = Pengaduan::query()
            ->with('kategori')
            ->whereIn('status', ['menunggu', 'diproses']) // Cari yang masih aktif
            ->where('is_private', false) // Jangan tampilkan laporan private
            ->where(function($q) use ($words) {
                // Setiap kata HARUS cocok di judul atau deskripsi (AND per kata)
                // sehingga hanya laporan yang benar-benar relevan yang muncul
                foreach ($words as $word) {
                    $q->where(function($inner) use ($word) {
                        $inner->where('judul', 'like', '%' . $word . '%')
                              ->orWhere('deskripsi', 'like', '%' . $word . '%');
                    });
                }
            })
            ->where('id', '!=', $this->pengaduanId) // Jangan cari dirinya sendiri kalau lagi edit
            ->latest()
            ->limit(5) // Kurangi limit karena hasil sudah lebih presisi
            ->get()
            ->toArray();
    }

    // Success Modal Props
    public $showSuccessModal = false;
    public $lastSavedId = null;
    public $lastTrackingCode = null;

    public function rules()
    {
        $rules = [
            'judul' => 'required|string|max:100',
            'kategori_id' => 'required|exists:kategoris,id',
            'deskripsi' => 'required|string|max:2000',
            'tanggal_kejadian' => 'required|date|before_or_equal:today',
            'prioritas' => 'required|in:rendah,sedang,tinggi',
            'harapan_pelapor' => 'nullable|string|max:500',
            'foto_bukti.*' => 'image|max:10240',
            'lokasi_kejadian' => 'required|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_anonymous' => 'boolean',
            'is_private' => 'boolean',
        ];

        if (!auth()->check()) {
            $rules['guest_name'] = 'required|string|max:100';
            $rules['guest_wa'] = 'required|numeric|digits_between:10,15';
        }

        return $rules;
    }

    protected function messages()
    {
        return [
            'guest_name.required' => 'Nama Pelapor wajib diisi.',
            'guest_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'guest_wa.numeric' => 'Nomor WhatsApp harus berupa angka.',
            'guest_wa.digits_between' => 'Nomor WhatsApp harus di antara 10 hingga 15 digit.',
        ];
    }

    public function mount($id = null, $kode_tracking = null)
    {
        // Set default tanggal hari ini jika baru
        if (!$id && !$kode_tracking) {
            $this->tanggal_kejadian = now()->format('Y-m-d');
        }

        if ($id || $kode_tracking) {
            $pengaduan = $id 
                ? Pengaduan::where('id', $id)->where('user_id', auth()->id())->firstOrFail()
                : Pengaduan::where('kode_tracking', $kode_tracking)->where('user_id', auth()->id())->firstOrFail();

            if ($pengaduan->status !== 'menunggu') {
                session()->flash('error', 'Laporan yang sudah diproses tidak dapat diubah.');
                return redirect()->route('beranda');
            }

            $this->isEdit = true;
            $this->pengaduanId = $pengaduan->id;
            $this->judul = $pengaduan->judul;
            $this->kategori_id = $pengaduan->kategori_id;
            $this->deskripsi = $pengaduan->deskripsi;
            $this->tanggal_kejadian = $pengaduan->tanggal_kejadian ? $pengaduan->tanggal_kejadian->format('Y-m-d') : null;
            $this->prioritas = $pengaduan->prioritas ?? 'sedang';
            $this->harapan_pelapor = $pengaduan->harapan_pelapor;
            $this->lokasi_kejadian = $pengaduan->lokasi_kejadian;
            $this->latitude = $pengaduan->latitude;
            $this->longitude = $pengaduan->longitude;
            $this->is_anonymous = $pengaduan->is_anonymous;
            $this->is_private = $pengaduan->is_private;
            $this->old_foto_bukti = $pengaduan->foto_bukti ?? [];
        }
    }

    public function removeFoto($index)
    {
        if (isset($this->foto_bukti[$index])) {
            array_splice($this->foto_bukti, $index, 1);
        }
    }

    public function removeOldFoto($index)
    {
        if (isset($this->old_foto_bukti[$index])) {
            array_splice($this->old_foto_bukti, $index, 1);
        }
    }

    public function save()
    {
        $this->validate();

        $user = auth()->user();

        if (!$this->isEdit) {
            $settings = \App\Models\Setting::whereIn('key', ['anti_spam_aktif', 'anti_spam_limit'])->pluck('value', 'key');
            $antiSpamAktif = (bool) ($settings['anti_spam_aktif'] ?? true);
            $antiSpamLimit = (int) ($settings['anti_spam_limit'] ?? 3);

            if ($antiSpamAktif) {
                $deviceIdentifier = request()->cookie('_kn_dfp') ?? request()->ip();
                $rateLimitKey = 'pengaduan_' . ($user ? $user->id : $deviceIdentifier);
                if (RateLimiter::tooManyAttempts($rateLimitKey, $antiSpamLimit)) {
                    $this->error("Anti-Spam Aktif: Batas maksimal {$antiSpamLimit} laporan per hari tercapai.", position: 'toast-top toast-end');
                    $this->dispatch('scroll-to-top');
                    return;
                }
                RateLimiter::hit($rateLimitKey, 86400);
            }
        }

        $paths = $this->old_foto_bukti;
        
        if (!empty($this->foto_bukti)) {
            $manager = new ImageManager(new Driver());
            foreach ($this->foto_bukti as $foto) {
                if (count($paths) >= 4) break;

                $image = $manager->read($foto->getRealPath());
                $image->orient();
                if ($image->width() > 500) {
                    $image->scale(width: 500);
                }
                
                $filename = 'pengaduans/' . $foto->hashName();
                $encoded = $image->toJpeg(50);
                
                Storage::disk('public')->put($filename, (string) $encoded);
                $paths[] = $filename;
            }
        }

        $data = [
            'kategori_id' => $this->kategori_id,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'tanggal_kejadian' => $this->tanggal_kejadian,
            'prioritas' => $this->prioritas,
            'harapan_pelapor' => $this->harapan_pelapor,
            'foto_bukti' => $paths,
            'lokasi_kejadian' => $this->lokasi_kejadian,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_anonymous' => $this->is_anonymous,
            'is_private' => $this->is_private,
        ];

        if ($this->isEdit) {
            $pengaduan = Pengaduan::find($this->pengaduanId);
            $pengaduan->update($data);
            session()->flash('success', 'Laporan berhasil diperbarui.');
        }
        else {
            if ($user) {
                $data['user_id'] = $user->id;
            } else {
                $data['guest_name'] = $this->guest_name;
                $data['guest_wa'] = $this->guest_wa;
            }

            $service = app(\App\Services\PengaduanService::class);
            $pengaduan = $service->createReport($data, $user);

            $namaPelapor = $user ? $user->name : $this->guest_name;
            $this->waAdminLink = $service->buildAdminWhatsappConfirmUrl($pengaduan, $namaPelapor);

            session()->flash('success', 'Laporan berhasil disubmit. Kode Tracking Anda: ' . $pengaduan->kode_tracking);

            $this->lastSavedId = $pengaduan->id;
            $this->lastTrackingCode = $pengaduan->kode_tracking;
            $this->showSuccessModal = true;
            return;
        }

        return redirect()->route('beranda');
    }

    public function reverseGeocode($lat, $lng)
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'KembaranNgadu/1.0 (admin@kembaran.go.id)'
            ])->get("https://nominatim.openstreetmap.org/reverse", [
                'format' => 'json',
                'lat' => $lat,
                'lon' => $lng,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['display_name'])) {
                    $this->lokasi_kejadian = $data['display_name'];
                }
            } else {
                \Log::warning('Nominatim Geocode Failed: ' . $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Reverse Geocode Error: ' . $e->getMessage());
        }
    }

    public function searchLocation($query)
    {
        if (empty($query)) return;

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'KembaranNgadu/1.0 (admin@kembaran.go.id)'
            ])->get("https://nominatim.openstreetmap.org/search", [
                'format' => 'json',
                'q' => $query . ' Banyumas',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data)) {
                    $this->latitude = (float) $data[0]['lat'];
                    $this->longitude = (float) $data[0]['lon'];
                    $this->lokasi_kejadian = $data[0]['display_name'];
                    
                    // Dispatch event to update map
                    $this->dispatch('location-updated', 
                        lat: $this->latitude, 
                        lng: $this->longitude
                    );
                }
            }
        } catch (\Exception $e) {
            \Log::error('Search Location Error: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.warga.pengaduan-form', [
            'kategoris' => Kategori::all()
        ])->layout('layouts.app');
    }
}