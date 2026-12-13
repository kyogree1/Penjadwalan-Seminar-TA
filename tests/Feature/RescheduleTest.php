<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\PendaftaranSempro;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;
use App\Models\RescheduleRequest;
use App\Models\SchedulePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RescheduleTest extends TestCase
{
    use RefreshDatabase;

    private function createScheduleFixture(): array
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Test', 'nim_nip' => '11211001']);
        $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Satu', 'nim_nip' => '198001012005011001']);
        $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Dua', 'nim_nip' => '198001012005011002']);
        $pembimbing = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Satu', 'nim_nip' => '198001012005011003']);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Koordinator TA', 'nim_nip' => '197501012000011001']);

        $period = SchedulePeriod::create([
            'name' => 'Wave 1 Sempro',
            'tipe' => 'sempro',
            'gelombang' => 1,
            'capacity' => 20,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'is_open' => false,
            'is_published' => true,
            'slots' => [
                ['tanggal' => '2026-11-10', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
            ],
        ]);

        $reg = PendaftaranSempro::create([
            'mahasiswa_id' => $mahasiswa->id,
            'judul_ta' => 'Pengembangan Sistem AI',
            'bentuk_ta' => 'Reguler',
            'gelombang' => 1,
            'status' => 'terjadwal',
            'status_akademik' => 'disetujui',
        ]);

        $schedule = Penjadwalan::create([
            'tipe' => 'sempro',
            'pendaftaran_id' => $reg->id,
            'mahasiswa_id' => $mahasiswa->id,
            'pembimbing_1_id' => $pembimbing->id,
            'penguji_1_id' => $dosen1->id,
            'penguji_2_id' => $dosen2->id,
            'tanggal' => '2026-11-10',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:30:00',
            'status' => 'terpublikasi',
            'link_online' => 'Ruang Sidang 1',
        ]);

        return [$mahasiswa, $dosen1, $dosen2, $pembimbing, $kaprodi, $schedule];
    }

    public function test_involved_lecturer_can_submit_reschedule_request(): void
    {
        [$mahasiswa, $dosen1, , , $kaprodi, $schedule] = $this->createScheduleFixture();

        $this->actingAs($dosen1)
            ->post('/pengajuan/reschedule', [
                'penjadwalan_id' => $schedule->id,
                'alasan' => 'Bentrok Jadwal Mengajar',
                'catatan' => 'Mohon dimundurkan ke tanggal 12 Nov',
                'tanggal_usulan' => '2026-11-12',
                'jam_mulai_usulan' => '13:00:00',
                'jam_selesai_usulan' => '14:30:00',
                'ruangan_usulan' => 'Ruang Sidang 2',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reschedule_requests', [
            'penjadwalan_id' => $schedule->id,
            'diminta_oleh' => $dosen1->id,
            'alasan' => 'Bentrok Jadwal Mengajar',
            'status' => 'menunggu',
        ]);

        // Assert notification created for kaprodi
        $this->assertDatabaseHas('notifications', [
            'user_id' => $kaprodi->id,
            'title' => 'Permohonan Reschedule Jadwal',
        ]);
    }

    public function test_unauthorized_user_cannot_submit_reschedule_request(): void
    {
        [, , , , , $schedule] = $this->createScheduleFixture();
        $randomUser = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($randomUser)
            ->post('/pengajuan/reschedule', [
                'penjadwalan_id' => $schedule->id,
                'alasan' => 'Iseng',
            ])
            ->assertSessionHasErrors('penjadwalan_id');

        $this->assertDatabaseCount('reschedule_requests', 0);
    }

    public function test_kaprodi_can_approve_reschedule_request_and_schedule_updates(): void
    {
        [$mahasiswa, $dosen1, , , $kaprodi, $schedule] = $this->createScheduleFixture();

        $req = RescheduleRequest::create([
            'penjadwalan_id' => $schedule->id,
            'diminta_oleh' => $dosen1->id,
            'alasan' => 'Bentrok',
            'tanggal_usulan' => '2026-11-15',
            'jam_mulai_usulan' => '13:30:00',
            'jam_selesai_usulan' => '15:00:00',
            'ruangan_usulan' => 'Lab AI',
            'status' => 'menunggu',
        ]);

        $this->actingAs($kaprodi)
            ->patch("/persetujuan/reschedule/{$req->id}", [
                'status' => 'disetujui',
                'catatan_kaprodi' => 'Disetujui silakan pakai Lab AI',
            ])
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $req->fresh()->status);
        $this->assertSame('Disetujui silakan pakai Lab AI', $req->fresh()->catatan_kaprodi);
        $this->assertSame($kaprodi->id, $req->fresh()->diputuskan_oleh);

        // Schedule must be updated to the proposed date/time/room
        $this->assertSame('2026-11-15', $schedule->fresh()->tanggal->format('Y-m-d'));
        $this->assertSame('13:30:00', $schedule->fresh()->jam_mulai);
        $this->assertSame('15:00:00', $schedule->fresh()->jam_selesai);
        $this->assertSame('Lab AI', $schedule->fresh()->link_online);

        // Requester notified
        $this->assertDatabaseHas('notifications', [
            'user_id' => $dosen1->id,
            'title' => 'Reschedule Jadwal Disetujui',
        ]);
    }

    public function test_kaprodi_can_reject_reschedule_request(): void
    {
        [, $dosen1, , , $kaprodi, $schedule] = $this->createScheduleFixture();

        $req = RescheduleRequest::create([
            'penjadwalan_id' => $schedule->id,
            'diminta_oleh' => $dosen1->id,
            'alasan' => 'Bentrok',
            'tanggal_usulan' => '2026-11-15',
            'jam_mulai_usulan' => '13:30:00',
            'jam_selesai_usulan' => '15:00:00',
            'status' => 'menunggu',
        ]);

        $this->actingAs($kaprodi)
            ->patch("/persetujuan/reschedule/{$req->id}", [
                'status' => 'ditolak',
                'catatan_kaprodi' => 'Ruangan dan slot tidak tersedia',
            ])
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $req->fresh()->status);
        $this->assertSame('Ruangan dan slot tidak tersedia', $req->fresh()->catatan_kaprodi);

        // Schedule remains unchanged
        $this->assertSame('2026-11-10', $schedule->fresh()->tanggal->format('Y-m-d'));

        // Requester notified
        $this->assertDatabaseHas('notifications', [
            'user_id' => $dosen1->id,
            'title' => 'Reschedule Jadwal Ditolak',
        ]);
    }

    public function test_only_examiner_can_request_substitute_and_duplicates_are_blocked(): void
    {
        [, $dosen1, , $pembimbing, , $schedule] = $this->createScheduleFixture();

        $this->actingAs($pembimbing)
            ->post('/pengajuan/reschedule', ['penjadwalan_id' => $schedule->id, 'alasan' => 'Dinas', 'jenis' => 'ganti_penguji'])
            ->assertSessionHasErrors('jenis');

        $this->actingAs($dosen1)
            ->post('/pengajuan/reschedule', ['penjadwalan_id' => $schedule->id, 'alasan' => 'Dinas', 'jenis' => 'ganti_penguji'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('reschedule_requests', ['diminta_oleh' => $dosen1->id, 'jenis' => 'ganti_penguji', 'status' => 'menunggu']);

        $this->post('/pengajuan/reschedule', ['penjadwalan_id' => $schedule->id, 'alasan' => 'Lagi'])
            ->assertSessionHasErrors('penjadwalan_id');
        $this->assertDatabaseCount('reschedule_requests', 1);
    }

    public function test_approving_substitute_replaces_examiner_and_notifies_all_parties(): void
    {
        [$mahasiswa, $dosen1, $dosen2, $pembimbing, $kaprodi, $schedule] = $this->createScheduleFixture();
        $pengganti = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Pengganti']);
        $req = RescheduleRequest::create(['penjadwalan_id' => $schedule->id, 'diminta_oleh' => $dosen1->id, 'jenis' => 'ganti_penguji', 'alasan' => 'Dinas', 'status' => 'menunggu']);

        $this->actingAs($kaprodi)
            ->patch("/persetujuan/reschedule/{$req->id}", ['status' => 'disetujui', 'penguji_pengganti_id' => $pembimbing->id])
            ->assertSessionHasErrors('penguji_pengganti_id');
        $this->assertSame($dosen1->id, $schedule->fresh()->penguji_1_id);

        $this->patch("/persetujuan/reschedule/{$req->id}", ['status' => 'disetujui', 'penguji_pengganti_id' => $pengganti->id])
            ->assertSessionHas('success');

        $this->assertSame($pengganti->id, $schedule->fresh()->penguji_1_id);
        $this->assertSame('2026-11-10', $schedule->fresh()->tanggal->format('Y-m-d'));
        $this->assertSame($pengganti->id, $req->fresh()->penguji_pengganti_id);
        foreach ([$mahasiswa, $dosen2, $pembimbing, $pengganti] as $party) {
            $this->assertDatabaseHas('notifications', ['user_id' => $party->id, 'title' => 'Perubahan Jadwal Ujian']);
        }
        $this->assertDatabaseHas('notifications', ['user_id' => $dosen1->id, 'title' => 'Reschedule Jadwal Disetujui']);
    }

    public function test_approving_move_notifies_every_party_on_the_schedule(): void
    {
        [$mahasiswa, $dosen1, $dosen2, $pembimbing, $kaprodi, $schedule] = $this->createScheduleFixture();
        $req = RescheduleRequest::create(['penjadwalan_id' => $schedule->id, 'diminta_oleh' => $dosen1->id, 'alasan' => 'Dinas', 'status' => 'menunggu']);

        $this->actingAs($kaprodi)
            ->patch("/persetujuan/reschedule/{$req->id}", ['status' => 'disetujui', 'tanggal' => '2026-11-20', 'jam_mulai' => '13:00:00', 'jam_selesai' => '14:30:00'])
            ->assertSessionHas('success');

        $this->assertSame('2026-11-20', $schedule->fresh()->tanggal->format('Y-m-d'));
        foreach ([$mahasiswa, $dosen2, $pembimbing] as $party) {
            $this->assertDatabaseHas('notifications', ['user_id' => $party->id, 'title' => 'Perubahan Jadwal Ujian']);
        }
    }

    public function test_approval_screen_suggests_free_slots_and_ranked_substitutes(): void
    {
        $this->travelTo('2026-11-01');
        [$mahasiswa, $dosen1, $dosen2, $pembimbing, $kaprodi, $schedule] = $this->createScheduleFixture();
        $period = SchedulePeriod::first();
        $period->update(['slots' => [
            ['tanggal' => '2026-11-10', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
            ['tanggal' => '2026-11-11', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
            ['tanggal' => '2026-11-12', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
        ]]);
        $schedule->update(['period_id' => $period->id]);
        PengajuanJudul::create(['mahasiswa_id' => $mahasiswa->id, 'judul_ta' => 'Deteksi Objek dengan YOLO', 'bidang_penelitian' => 'Computer Vision', 'status' => 'disetujui', 'pembimbing_1_id' => $pembimbing->id]);
        $pembimbing->update(['keahlian' => ['yolo']]);
        $vision = User::factory()->create(['role' => 'dosen', 'keahlian' => ['computer vision', 'yolo', 'deteksi objek']]);
        $other = User::factory()->create(['role' => 'dosen', 'keahlian' => ['iot']]);
        $busy = User::factory()->create(['role' => 'dosen', 'keahlian' => ['computer vision', 'yolo']]);
        Penjadwalan::create(['tipe' => 'sempro', 'pendaftaran_id' => 99, 'mahasiswa_id' => User::factory()->create(['role' => 'mahasiswa'])->id, 'penguji_1_id' => $busy->id, 'penguji_2_id' => $dosen2->id, 'tanggal' => '2026-11-11', 'jam_mulai' => '08:30:00', 'jam_selesai' => '09:30:00', 'status' => 'terpublikasi']);
        Penjadwalan::create(['tipe' => 'sempro', 'pendaftaran_id' => 98, 'mahasiswa_id' => User::factory()->create(['role' => 'mahasiswa'])->id, 'penguji_1_id' => $busy->id, 'penguji_2_id' => $other->id, 'tanggal' => '2026-11-10', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:00:00', 'status' => 'terpublikasi']);
        $full = User::factory()->create(['role' => 'dosen', 'keahlian' => ['computer vision', 'yolo', 'deteksi objek'], 'kuota_menguji' => 1]);
        Penjadwalan::create(['period_id' => $period->id, 'tipe' => 'sempro', 'pendaftaran_id' => 97, 'mahasiswa_id' => User::factory()->create(['role' => 'mahasiswa'])->id, 'penguji_1_id' => $full->id, 'penguji_2_id' => $other->id, 'tanggal' => '2026-11-20', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00', 'status' => 'terpublikasi']);
        RescheduleRequest::create(['penjadwalan_id' => $schedule->id, 'diminta_oleh' => $dosen1->id, 'alasan' => 'Dinas', 'status' => 'menunggu']);
        RescheduleRequest::create(['penjadwalan_id' => $schedule->id, 'diminta_oleh' => $dosen1->id, 'jenis' => 'ganti_penguji', 'alasan' => 'Dinas', 'status' => 'menunggu']);

        $this->actingAs($kaprodi)->get('/kaprodi/persetujuan')->assertInertia(function (Assert $page) use ($vision, $other, $full) {
            $requests = collect($page->toArray()['props']['dbReschedule'])->keyBy('jenis');
            $this->assertSame(['2026-11-12 09:00:00', '2026-12-01 08:00:00', '2026-12-01 10:20:00', '2026-12-01 13:15:00', '2026-12-01 16:10:00'], array_map(fn ($slot) => $slot['tanggal'].' '.$slot['jam_mulai'], $requests['pindah_jadwal']['saranSlot']));
            $this->assertSame([$vision->id], array_column($requests['ganti_penguji']['saranPengganti'], 'id'));
            $this->assertSame(100, $requests['ganti_penguji']['saranPengganti'][0]['skor']);
            $this->assertNotContains($other->id, array_column($requests['ganti_penguji']['saranPengganti'], 'id'));
            $this->assertNotContains($full->id, array_column($requests['ganti_penguji']['saranPengganti'], 'id'));
            $this->assertSame(['hari' => null, 'tanggal' => null, 'jamMulai' => null, 'jamSelesai' => null, 'ruangan' => null], $requests['pindah_jadwal']['jadwalUsulan']);
            $this->assertSame('Deteksi Objek dengan YOLO', $requests['pindah_jadwal']['judulTa']);
        });
    }

    public function test_dosen_page_exposes_role_and_absence_request_status(): void
    {
        [, $dosen1, , $pembimbing, , $schedule] = $this->createScheduleFixture();
        RescheduleRequest::create(['penjadwalan_id' => $schedule->id, 'diminta_oleh' => $dosen1->id, 'alasan' => 'Dinas', 'status' => 'menunggu']);

        $this->actingAs($dosen1)->get('/dosen/penilaian')->assertInertia(fn (Assert $page) => $page
            ->where('dbJadwalUji.0.peran_saya', 'penguji')
            ->where('dbJadwalUji.0.pengajuan_berhalangan.status', 'menunggu'));
        $this->actingAs($pembimbing)->get('/dosen/penilaian')->assertInertia(fn (Assert $page) => $page
            ->where('dbJadwalUji.0.peran_saya', 'pembimbing')
            ->where('dbJadwalUji.0.pengajuan_berhalangan', null));
    }
}
