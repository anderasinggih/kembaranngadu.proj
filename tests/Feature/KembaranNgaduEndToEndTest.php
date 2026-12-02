<?php

use App\Models\Kategori;
use App\Models\Pengaduan;
use App\Models\PengaduanDukungan;
use App\Models\Setting;
use App\Models\User;
use App\Services\PengaduanService;

test('public pages load successfully', function () {
    $this->get('/')->assertOk();
    $this->get('/tentang-kami')->assertOk();
    $this->get('/pengaduan/create')->assertOk();
    $this->get('/admin/login')->assertOk();
});

test('guest report creation generates non-sequential tracking code and initial audit history', function () {
    $kategori = Kategori::create([
        'nama' => 'Infrastruktur Jalan',
        'sla_hari' => 3,
    ]);

    $service = app(PengaduanService::class);
    $pengaduan = $service->createReport([
        'guest_name' => 'Budi Santoso',
        'guest_wa' => '081234567890',
        'kategori_id' => $kategori->id,
        'judul' => 'Jalan Rusak Berat',
        'deskripsi' => 'Berlubang di depan balai desa.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'sedang',
        'lokasi_kejadian' => 'Desa Kembaran',
        'is_anonymous' => false,
        'is_private' => false,
    ]);

    expect($pengaduan->kode_tracking)->toStartWith('PKM-KBR/');
    expect($pengaduan->status)->toBe('menunggu');
    expect($pengaduan->histories()->count())->toBe(1);
    expect($pengaduan->histories()->first()->status_baru)->toBe('menunggu');

    $this->get(route('pengaduan.feed-detail', $pengaduan->kode_tracking))->assertOk();
});

test('print resi blocks sequential numeric idor and enforces policy via tracking code', function () {
    $kategori = Kategori::create(['nama' => 'Kebersihan', 'sla_hari' => 2]);
    $service = app(PengaduanService::class);

    $guestReport = $service->createReport([
        'guest_name' => 'Siti',
        'guest_wa' => '081299998888',
        'kategori_id' => $kategori->id,
        'judul' => 'Sampah Menumpuk',
        'deskripsi' => 'Perlu pengangkutan segera.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'rendah',
        'lokasi_kejadian' => 'RT 02 RW 01',
    ]);

    $warga = User::factory()->create(['role' => 'warga']);
    $ownedReport = $service->createReport([
        'user_id' => $warga->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Lampu PJU Mati',
        'deskripsi' => 'Gelap di jalan utama.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'sedang',
        'lokasi_kejadian' => 'Dukuhwaluh',
    ], $warga);

    // Sequential numeric ID endpoint must no longer exist
    $this->get('/pengaduan/' . $guestReport->id . '/print')->assertNotFound();

    // Guest report printable via secret tracking code
    $this->get(route('print.resi', $guestReport->kode_tracking))->assertOk();

    // Unauthenticated guest cannot print a registered user's report
    $this->get(route('print.resi', $ownedReport->kode_tracking))->assertForbidden();

    // Owner and admin can print owned report
    $this->actingAs($warga)
        ->get(route('print.resi', $ownedReport->kode_tracking))
        ->assertOk();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(route('print.resi', $ownedReport->kode_tracking))
        ->assertOk();
});

test('community upvote toggles support and escalates priority at 50 votes', function () {
    $kategori = Kategori::create(['nama' => 'Drainase', 'sla_hari' => 5]);
    $service = app(PengaduanService::class);

    $pengaduan = $service->createReport([
        'guest_name' => 'Warga',
        'guest_wa' => '081111111111',
        'kategori_id' => $kategori->id,
        'judul' => 'Saluran Air Tersumbat',
        'deskripsi' => 'Banjir saat hujan deras.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'rendah',
        'lokasi_kejadian' => 'Kembaran',
    ]);

    for ($i = 1; $i <= 49; $i++) {
        PengaduanDukungan::create([
            'pengaduan_id' => $pengaduan->id,
            'ip_address' => 'device-' . $i,
            'user_id' => null,
        ]);
    }

    $result = $service->toggleSupport($pengaduan, null, 'device-50');
    expect($result['ok'])->toBeTrue();
    expect($pengaduan->fresh()->prioritas)->toBe('tinggi');

    // Toggling again removes support
    $cancel = $service->toggleSupport($pengaduan, null, 'device-50');
    expect($cancel['ok'])->toBeTrue();
    expect($pengaduan->dukungans()->count())->toBe(49);
});

test('multi-criteria rating prevents duplicate device submission and updates report averages', function () {
    $kategori = Kategori::create(['nama' => 'Pelayanan', 'sla_hari' => 1]);
    $service = app(PengaduanService::class);

    $pengaduan = $service->createReport([
        'guest_name' => 'Warga',
        'guest_wa' => '081222222222',
        'kategori_id' => $kategori->id,
        'judul' => 'Pengurusan Surat',
        'deskripsi' => 'Mohon dipercepat.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'sedang',
        'lokasi_kejadian' => 'Kantor Kecamatan',
    ]);

    $service->transitionStatus($pengaduan, 'selesai', 'Permohonan telah diselesaikan.');

    $first = $service->submitRating($pengaduan, [
        'rating_pelayanan' => 5,
        'rating_respon' => 4,
        'rating_kompetensi' => 5,
        'rating_fasilitas' => 4,
        'rating_komentar' => 'Sangat membantu',
    ], null, 'device-a');

    expect($first)->not->toBeNull();
    expect($pengaduan->fresh()->rating)->toBe(5);
    expect($pengaduan->histories()->count())->toBe(2);

    // Duplicate from same device must be blocked
    $duplicate = $service->submitRating($pengaduan, [
        'rating_pelayanan' => 1,
        'rating_respon' => 1,
        'rating_kompetensi' => 1,
        'rating_fasilitas' => 1,
    ], null, 'device-a');

    expect($duplicate)->toBeNull();
});

test('admin routes enforce role-based access control', function () {
    $warga = User::factory()->create(['role' => 'warga']);
    $petugas = User::factory()->create(['role' => 'petugas']);
    $admin = User::factory()->create(['role' => 'admin']);

    // Warga blocked from all admin endpoints
    $this->actingAs($warga)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($warga)->get('/admin/users')->assertForbidden();
    $this->actingAs($warga)->get('/admin/pengaturan')->assertForbidden();
    $this->actingAs($warga)->get(route('print.laporan'))->assertForbidden();

    // Petugas can access dashboard & print laporan, but not user/settings management
    $this->actingAs($petugas)->get('/admin/dashboard')->assertOk();
    $this->actingAs($petugas)->get(route('print.laporan'))->assertOk();
    $this->actingAs($petugas)->get('/admin/users')->assertForbidden();
    $this->actingAs($petugas)->get('/admin/pengaturan')->assertForbidden();

    // Admin can access dashboard, users, and settings
    $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/pengaturan')->assertOk();
});

test('setting allCached invalidates automatically on update', function () {
    Setting::create(['key' => 'instansi_nama', 'value' => 'Kecamatan Kembaran']);
    expect(Setting::allCached()['instansi_nama'])->toBe('Kecamatan Kembaran');

    Setting::where('key', 'instansi_nama')->first()->update(['value' => 'Kecamatan Kembaran Baru']);
    expect(Setting::allCached()['instansi_nama'])->toBe('Kecamatan Kembaran Baru');
});

test('admin common query console filters by ticket code, priority, and sla overdue', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kategori = Kategori::create(['nama' => 'Jalan', 'sla_hari' => 2]);
    $service = app(PengaduanService::class);

    $overdueTicket = $service->createReport([
        'guest_name' => 'Ani',
        'guest_wa' => '081333333333',
        'kategori_id' => $kategori->id,
        'judul' => 'Jembatan Retak',
        'deskripsi' => 'Sangat berbahaya.',
        'tanggal_kejadian' => now()->subDays(5)->format('Y-m-d'),
        'prioritas' => 'tinggi',
        'lokasi_kejadian' => 'Kembaran',
    ]);
    Pengaduan::where('id', $overdueTicket->id)->update(['created_at' => now()->subDays(4)]);

    $freshTicket = $service->createReport([
        'guest_name' => 'Tono',
        'guest_wa' => '081444444444',
        'kategori_id' => $kategori->id,
        'judul' => 'Lampu Redup',
        'deskripsi' => 'Baru kemarin.',
        'tanggal_kejadian' => now()->format('Y-m-d'),
        'prioritas' => 'rendah',
        'lokasi_kejadian' => 'Pliken',
    ]);

    $this->actingAs($admin)->get('/admin/pengaduan')->assertOk()
        ->assertSee('Common Query');

    \Livewire\Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\PengaduanManager::class)
        ->call('applyPreset', 'overdue')
        ->assertSee($overdueTicket->kode_tracking)
        ->assertDontSee($freshTicket->kode_tracking)
        ->call('resetFilters')
        ->set('ticketCodeFilter', $freshTicket->kode_tracking)
        ->assertSee($freshTicket->kode_tracking)
        ->assertDontSee($overdueTicket->kode_tracking)
        ->call('inspectTicket', $freshTicket->id)
        ->assertSet('inspectDrawer', true)
        ->set('inspectorNote', 'Sudah koordinasi dengan Kasi Trantib')
        ->call('saveInspectorNote')
        ->set('selectedIds', [(string) $freshTicket->id, (string) $overdueTicket->id])
        ->set('batch_status', 'diproses')
        ->set('batch_keterangan', 'Disposisi massal ke tim lapangan')
        ->call('saveBatchStatusUpdate');

    expect($freshTicket->fresh()->catatan_internal)->toBe('Sudah koordinasi dengan Kasi Trantib');
    expect($freshTicket->fresh()->status)->toBe('diproses');
    expect($overdueTicket->fresh()->status)->toBe('diproses');

    // Admin Ticket Detail page loads with SLA Monitor & Audit Trail
    $this->actingAs($admin)
        ->get(route('admin.pengaduan.detail', $freshTicket->kode_tracking))
        ->assertOk()
        ->assertSee('Ticket Basic Information')
        ->assertSee('SLA Monitor')
        ->assertSee('Operation Log');
});
