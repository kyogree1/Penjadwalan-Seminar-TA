<?php

namespace Tests\Feature;

use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;
use App\Models\SchedulePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkflowFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_examiners_see_each_others_scores_only_after_both_submit(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $p1 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Satu']);
        $p2 = User::factory()->create(['role' => 'dosen', 'name' => 'Penguji Dua']);

        $exam = Penjadwalan::create([
            'tipe' => 'sempro',
            'pendaftaran_id' => 1,
            'mahasiswa_id' => $student->id,
            'penguji_1_id' => $p1->id,
            'penguji_2_id' => $p2->id,
            'tanggal' => '2026-10-15',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:30:00',
            'status' => 'terpublikasi',
        ]);

        $this->actingAs($p1)->post("/dosen/penilaian/{$exam->id}", [
            'nilai' => 80,
            'catatan' => 'Catatan penguji 1',
        ])->assertSessionHas('success');

        // Before second examiner submits, penilaian_penguji is hidden
        $this->actingAs($p1)->get('/dosen/penilaian')
            ->assertInertia(fn (Assert $page) => $page
                ->where('dbJadwalUji.0.penilaian_penguji', [])
                ->where('dbJadwalUji.0.nilai_akhir', null));

        $this->actingAs($p2)->post("/dosen/penilaian/{$exam->id}", [
            'nilai' => 90,
            'catatan' => 'Catatan penguji 2',
        ])->assertSessionHas('success');

        // After both submit, both examiners see each other's scores & notes
        $this->actingAs($p1)->get('/dosen/penilaian')
            ->assertInertia(fn (Assert $page) => $page
                ->where('dbJadwalUji.0.nilai_akhir', 85)
                ->has('dbJadwalUji.0.penilaian_penguji', 2)
                ->where('dbJadwalUji.0.penilaian_penguji.0.nama', 'Penguji Satu')
                ->where('dbJadwalUji.0.penilaian_penguji.0.peran', 'Penguji 1')
                ->where('dbJadwalUji.0.penilaian_penguji.0.nilai', 80)
                ->where('dbJadwalUji.0.penilaian_penguji.0.is_saya', true)
                ->where('dbJadwalUji.0.penilaian_penguji.1.nama', 'Penguji Dua')
                ->where('dbJadwalUji.0.penilaian_penguji.1.peran', 'Penguji 2')
                ->where('dbJadwalUji.0.penilaian_penguji.1.nilai', 90)
                ->where('dbJadwalUji.0.penilaian_penguji.1.is_saya', false));

        $this->actingAs($p2)->get('/dosen/penilaian')
            ->assertInertia(fn (Assert $page) => $page
                ->where('dbJadwalUji.0.penilaian_penguji.0.is_saya', false)
                ->where('dbJadwalUji.0.penilaian_penguji.1.is_saya', true));
    }

    public function test_bimbingan_is_blocked_during_active_sempro_allowed_after_assessed_and_blocked_after_sidang_registration(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $supervisor = User::factory()->create(['role' => 'dosen']);

        PengajuanJudul::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Judul Uji Alur',
            'bidang_penelitian' => 'AI',
            'pembimbing_1_id' => $supervisor->id,
            'status' => 'disetujui',
        ]);

        $payload = [
            'tanggal' => '2026-10-10',
            'dosen' => $supervisor->id,
            'rangkuman' => 'Konsultasi Bab 1',
            'keterangan' => '[Daring] Diskusi rumusan masalah',
        ];

        // 1. Before Sempro registration: allowed
        $this->actingAs($student)->get('/pendaftaran/bimbingan')
            ->assertInertia(fn (Assert $page) => $page->where('canAddBimbingan', true));
        $this->actingAs($student)->post('/pendaftaran/bimbingan', $payload)->assertSessionHas('success');

        // 2. Active Sempro (menunggu / terjadwal): blocked
        $sempro = PendaftaranSempro::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Judul Uji Alur',
            'bentuk_ta' => 'Skripsi',
            'gelombang' => 1,
            'status' => 'terjadwal',
            'status_akademik' => 'disetujui',
        ]);

        $this->actingAs($student)->get('/pendaftaran/bimbingan')
            ->assertInertia(fn (Assert $page) => $page->where('canAddBimbingan', false));
        $this->actingAs($student)->post('/pendaftaran/bimbingan', $payload)->assertSessionHasErrors('bimbingan');

        // 3. Sempro finished/assessed (status = selesai): allowed again for TA
        $sempro->update(['status' => 'selesai']);
        $this->actingAs($student)->get('/pendaftaran/bimbingan')
            ->assertInertia(fn (Assert $page) => $page->where('canAddBimbingan', true));
        $this->actingAs($student)->post('/pendaftaran/bimbingan', $payload)->assertSessionHas('success');

        // 4. After Sidang TA registration: blocked again
        PendaftaranSidang::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Judul Uji Alur',
            'gelombang' => 1,
            'status' => 'menunggu',
            'status_akademik' => 'menunggu',
        ]);

        $this->actingAs($student)->get('/pendaftaran/bimbingan')
            ->assertInertia(fn (Assert $page) => $page->where('canAddBimbingan', false));
        $this->actingAs($student)->post('/pendaftaran/bimbingan', $payload)->assertSessionHasErrors('bimbingan');
    }

    public function test_authorized_actors_can_open_uploaded_pdfs_and_unauthorized_users_receive_403(): void
    {
        Storage::fake('local');

        $student = User::factory()->create(['role' => 'mahasiswa']);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $supervisor = User::factory()->create(['role' => 'dosen']);
        $unrelatedDosen = User::factory()->create(['role' => 'dosen']);
        $tendik = User::factory()->create(['role' => 'tendik']);
        $kaprodi = User::factory()->create(['role' => 'kaprodi']);

        PengajuanJudul::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Judul PDF',
            'bidang_penelitian' => 'AI',
            'pembimbing_1_id' => $supervisor->id,
            'status' => 'disetujui',
        ]);

        $pdfPath = "dokumen/sempro/{$student->id}/proposal_test.pdf";
        Storage::disk('local')->put($pdfPath, '%PDF-1.4 test content');

        $sempro = PendaftaranSempro::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Judul PDF',
            'bentuk_ta' => 'Skripsi',
            'gelombang' => 1,
            'status' => 'menunggu',
            'proposal_file' => $pdfPath,
        ]);

        $url = "/dokumen/sempro/{$sempro->id}/proposal_file";

        // Tendik Verifikasi includes document URL
        $this->actingAs($tendik)->get('/tendik/verifikasi')
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengajuan.0.dokumen.1.url', $url));

        // Authorized actors: 200 OK
        foreach ([$student, $tendik, $kaprodi, $supervisor] as $actor) {
            $this->actingAs($actor)->get($url)
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }

        // Unauthorized actors: 403 Forbidden
        foreach ([$otherStudent, $unrelatedDosen] as $unauthorized) {
            $this->actingAs($unauthorized)->get($url)->assertForbidden();
        }
    }

    public function test_or_validation_allows_tendik_or_koordinator_and_exposes_validator_label(): void
    {
        $this->travelTo('2026-09-01');
        $kaprodi = User::factory()->create(['role' => 'kaprodi']);
        $sup = User::factory()->create(['role' => 'dosen']);
        User::factory()->count(2)->create(['role' => 'dosen']);

        $period = SchedulePeriod::create([
            'name' => '2026/2027',
            'tipe' => 'sempro',
            'gelombang' => 1,
            'capacity' => 20,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-02',
            'slots' => [
                ['tanggal' => '2026-10-01', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
                ['tanggal' => '2026-10-01', 'jam_mulai' => '11:00:00', 'jam_selesai' => '12:30:00'],
                ['tanggal' => '2026-10-02', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:30:00'],
            ],
            'is_open' => false,
            'is_published' => false,
        ]);

        $mkStudent = function (string $status, string $statusAkademik) use ($sup) {
            $stu = User::factory()->create(['role' => 'mahasiswa']);
            PengajuanJudul::create([
                'mahasiswa_id' => $stu->id,
                'judul_ta' => 'Judul '.$status.' '.$statusAkademik,
                'bidang_penelitian' => 'AI',
                'pembimbing_1_id' => $sup->id,
                'status' => 'disetujui',
            ]);

            return PendaftaranSempro::create([
                'mahasiswa_id' => $stu->id,
                'judul_ta' => 'Judul '.$status.' '.$statusAkademik,
                'bentuk_ta' => 'Skripsi',
                'gelombang' => 1,
                'status' => $status,
                'status_akademik' => $statusAkademik,
                'diverifikasi_tendik_at' => $status === 'verifikasi_tendik' ? now() : null,
            ]);
        };

        $onlyTendik = $mkStudent('verifikasi_tendik', 'menunggu');
        $onlyKoor = $mkStudent('menunggu', 'disetujui');
        $both = $mkStudent('verifikasi_tendik', 'disetujui');
        $neither = $mkStudent('menunggu', 'menunggu');
        $rejected = $mkStudent('verifikasi_tendik', 'ditolak');

        $this->actingAs($kaprodi)->get('/kaprodi/penjadwalan/plotting-sempro?period_id='.$period->id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('schedules', 3)
                ->where('schedules.0.pendaftaran_id', $onlyTendik->id)
                ->where('schedules.0.validator_label', 'Tendik')
                ->where('schedules.1.pendaftaran_id', $onlyKoor->id)
                ->where('schedules.1.validator_label', 'Kaprodi')
                ->where('schedules.2.pendaftaran_id', $both->id)
                ->where('schedules.2.validator_label', 'Tendik & Kaprodi'));

        $ga = $this->actingAs($kaprodi)->postJson('/kaprodi/penjadwalan/generate-ga', [
            'period_id' => $period->id,
            'popSize' => 10,
            'maxGenerations' => 10,
        ])->assertOk()->json();

        $scheduledIds = array_column($ga['schedule'], 'pendaftaran_id');
        $this->assertEqualsCanonicalizing([$onlyTendik->id, $onlyKoor->id, $both->id], $scheduledIds);
        $this->assertNotContains($neither->id, $scheduledIds);
        $this->assertNotContains($rejected->id, $scheduledIds);
    }
}
