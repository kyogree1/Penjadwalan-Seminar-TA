<?php

namespace Tests\Feature;

use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;
use App\Models\RescheduleRequest;
use App\Models\SchedulePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturerAvailabilityGaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-01');
    }

    public function test_lecturer_and_kaprodi_can_update_availability_while_student_is_forbidden(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $kaprodi = User::factory()->create(['role' => 'kaprodi']);

        $this->actingAs($student)
            ->patch('/profile/availability', ['ketersediaan_waktu' => []])
            ->assertForbidden();

        $this->actingAs($dosen)
            ->patch('/profile/availability', [
                'ketersediaan_waktu' => [['hari' => 9, 'jam_mulai' => 'bad', 'jam_selesai' => '10:00']],
            ])
            ->assertSessionHasErrors(['ketersediaan_waktu.0.hari', 'ketersediaan_waktu.0.jam_mulai']);

        $this->actingAs($dosen)
            ->patch('/profile/availability', [
                'ketersediaan_waktu' => [
                    ['hari' => 2, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
                    ['hari' => 2, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame([
            ['hari' => 2, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
        ], $dosen->fresh()->ketersediaan_waktu);

        // Kaprodi can manage availability from /kaprodi/dosen and reset to null (all slots).
        $this->actingAs($kaprodi)
            ->put('/kaprodi/dosen/'.$dosen->id, [
                'name' => $dosen->name,
                'email' => $dosen->email,
                'nip' => $dosen->nim_nip ?? '19880101',
                'prodi' => 'Informatika',
                'ketersediaan_waktu' => null,
            ])
            ->assertRedirect();

        $this->assertNull($dosen->fresh()->ketersediaan_waktu);
    }

    public function test_ga_sempro_schedules_only_into_lecturer_available_day_and_session(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $supervisor = User::factory()->create(['role' => 'dosen']);
        // 2026-11-02 is Monday (hari 1); 2026-11-03 is Tuesday (hari 2).
        $examiner1 = User::factory()->create([
            'role' => 'dosen',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 2, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
        ]);
        $examiner2 = User::factory()->create([
            'role' => 'dosen',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 2, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
        ]);

        PengajuanJudul::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Optimasi AI',
            'bidang_penelitian' => 'AI',
            'status' => 'disetujui',
            'pembimbing_1_id' => $supervisor->id,
        ]);
        PendaftaranSempro::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Optimasi AI',
            'bentuk_ta' => 'Skripsi',
            'gelombang' => 1,
            'status' => 'verifikasi_tendik',
            'status_akademik' => 'disetujui',
        ]);

        $period = SchedulePeriod::create([
            'name' => 'Gelombang 1',
            'tipe' => 'sempro',
            'gelombang' => 1,
            'capacity' => 10,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-03',
            'slots' => [
                ['tanggal' => '2026-11-02', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
                ['tanggal' => '2026-11-03', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
            'is_open' => false,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'kaprodi']));

        mt_srand(12);
        $res = $this->postJson('/kaprodi/penjadwalan/generate-ga', [
            'period_id' => $period->id,
            'popSize' => 20,
            'maxGenerations' => 30,
        ])->assertOk()->json();

        $this->assertSame('complete', $res['outcome']);
        $this->assertSame(0, $res['violations']);
        $this->assertSame('2026-11-03', $res['schedule'][0]['tanggal']);
        $this->assertEqualsCanonicalizing([$examiner1->id, $examiner2->id], [
            $res['schedule'][0]['penguji_1_id'],
            $res['schedule'][0]['penguji_2_id'],
        ]);
        $this->assertStringContainsString('Ketersediaan waktu dosen aktif dipakai', implode(' ', $res['limitations']));
    }

    public function test_ga_returns_infeasible_when_all_examiners_unavailable_in_period_slots(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $supervisor = User::factory()->create(['role' => 'dosen']);
        User::factory()->count(2)->create([
            'role' => 'dosen',
            'keahlian' => ['ai'],
            // Available only on Friday (hari 5), while period only has Monday (hari 1).
            'ketersediaan_waktu' => [
                ['hari' => 5, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
        ]);

        PengajuanJudul::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Sistem Cerdas',
            'bidang_penelitian' => 'AI',
            'status' => 'disetujui',
            'pembimbing_1_id' => $supervisor->id,
        ]);
        PendaftaranSempro::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Sistem Cerdas',
            'bentuk_ta' => 'Skripsi',
            'gelombang' => 1,
            'status' => 'verifikasi_tendik',
            'status_akademik' => 'disetujui',
        ]);

        $period = SchedulePeriod::create([
            'name' => 'Gelombang Terbatas',
            'tipe' => 'sempro',
            'gelombang' => 1,
            'capacity' => 5,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-02',
            'slots' => [
                ['tanggal' => '2026-11-02', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
            'is_open' => false,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'kaprodi']));

        $res = $this->postJson('/kaprodi/penjadwalan/generate-ga', [
            'period_id' => $period->id,
            'popSize' => 10,
            'maxGenerations' => 20,
        ])->assertOk()->json();

        $this->assertSame('infeasible', $res['outcome']);
        $this->assertEmpty($res['schedule']);
        $this->assertCount(1, $res['unscheduled']);
    }

    public function test_ga_sidang_and_reschedule_advisor_respect_lecturer_availability(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $supervisor = User::factory()->create(['role' => 'dosen']);
        // Fixed examiners available only on Wednesday (2026-11-04, hari 3).
        $examiner1 = User::factory()->create([
            'role' => 'dosen',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 3, 'jam_mulai' => '10:20:00', 'jam_selesai' => '12:20:00'],
            ],
        ]);
        $examiner2 = User::factory()->create([
            'role' => 'dosen',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 3, 'jam_mulai' => '10:20:00', 'jam_selesai' => '12:20:00'],
            ],
        ]);

        PengajuanJudul::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Sidang AI',
            'bidang_penelitian' => 'AI',
            'status' => 'disetujui',
            'pembimbing_1_id' => $supervisor->id,
        ]);
        $semproReg = PendaftaranSempro::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Sidang AI',
            'bentuk_ta' => 'Skripsi',
            'gelombang' => 1,
            'status' => 'selesai',
            'status_akademik' => 'disetujui',
        ]);
        Penjadwalan::create([
            'tipe' => 'sempro',
            'pendaftaran_id' => $semproReg->id,
            'mahasiswa_id' => $student->id,
            'pembimbing_1_id' => $supervisor->id,
            'penguji_1_id' => $examiner1->id,
            'penguji_2_id' => $examiner2->id,
            'tanggal' => '2026-10-05',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'selesai',
        ]);
        PendaftaranSidang::create([
            'mahasiswa_id' => $student->id,
            'judul_ta' => 'Sidang AI',
            'gelombang' => 1,
            'status' => 'verifikasi_tendik',
            'status_akademik' => 'disetujui',
        ]);

        $sidangPeriod = SchedulePeriod::create([
            'name' => 'Gelombang Sidang',
            'tipe' => 'sidang',
            'gelombang' => 1,
            'capacity' => 5,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-04',
            'slots' => [
                ['tanggal' => '2026-11-02', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
                ['tanggal' => '2026-11-04', 'jam_mulai' => '10:20:00', 'jam_selesai' => '12:20:00'],
            ],
            'is_open' => false,
        ]);

        $kaprodi = User::factory()->create(['role' => 'kaprodi']);
        $this->actingAs($kaprodi);

        mt_srand(15);
        $res = $this->postJson('/kaprodi/penjadwalan/generate-ga', [
            'period_id' => $sidangPeriod->id,
            'popSize' => 15,
            'maxGenerations' => 20,
        ])->assertOk()->json();

        $this->assertSame('complete', $res['outcome']);
        $this->assertSame('2026-11-04', $res['schedule'][0]['tanggal']);
        $this->assertSame('10:20:00', $res['schedule'][0]['jam_mulai']);

        // Reschedule ganti_penguji only recommends substitutes available at the exam slot.
        $exam = Penjadwalan::create([
            'period_id' => $sidangPeriod->id,
            'tipe' => 'sidang',
            'pendaftaran_id' => 999,
            'mahasiswa_id' => $student->id,
            'pembimbing_1_id' => $supervisor->id,
            'penguji_1_id' => $examiner1->id,
            'penguji_2_id' => $examiner2->id,
            'tanggal' => '2026-11-04',
            'jam_mulai' => '10:20:00',
            'jam_selesai' => '12:20:00',
            'status' => 'terpublikasi',
        ]);
        $unavailableSub = User::factory()->create([
            'role' => 'dosen',
            'name' => 'Dosen Sibuk Rabu',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 1, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ],
        ]);
        $availableSub = User::factory()->create([
            'role' => 'dosen',
            'name' => 'Dosen Luang Rabu',
            'keahlian' => ['ai'],
            'ketersediaan_waktu' => [
                ['hari' => 3, 'jam_mulai' => '10:20:00', 'jam_selesai' => '12:20:00'],
            ],
        ]);

        RescheduleRequest::create([
            'penjadwalan_id' => $exam->id,
            'diminta_oleh' => $examiner1->id,
            'jenis' => 'ganti_penguji',
            'alasan' => 'Bentrok mengajar',
            'status' => 'menunggu',
        ]);

        $page = $this->get('/kaprodi/persetujuan')->assertOk()->viewData('page');
        $rawSubstitutes = is_array($page) ? ($page['props']['dbReschedule'][0]['saranPengganti'] ?? []) : [];
        $substitutes = array_column(is_array($rawSubstitutes) ? $rawSubstitutes : [], 'id');
        $this->assertContains($availableSub->id, $substitutes);
        $this->assertNotContains($unavailableSub->id, $substitutes);
    }
}
