<?php

namespace Tests\Feature;

use App\Models\PengajuanJudul;
use App\Models\SchedulePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_dapat_login_menggunakan_nim(): void
    {
        $user = User::factory()->create([
            'username' => '11231006',
            'email' => 'mahasiswa@student.itk.ac.id',
            'password' => bcrypt('password123'),
            'role' => 'mahasiswa',
        ]);

        $response = $this->post('/login', [
            'email' => '11231006',
            'password' => 'password123',
            'remember' => true,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_mahasiswa_dapat_mengajukan_judul_ta(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Hendra Wijaya']);

        $response = $this->actingAs($mahasiswa)->post('/pendaftaran/judul', [
            'judul_ta' => 'Implementasi Machine Learning untuk Prediksi Cuaca',
            'bidang_penelitian' => 'Kecerdasan Buatan',
            'pembimbing_1' => $dosen->id,
            'telah_konsultasi' => true,
        ]);

        $response->assertStatus(302); // Redirect back with flash
        $this->assertDatabaseHas('pengajuan_judul', [
            'mahasiswa_id' => $mahasiswa->id,
            'judul_ta' => 'Implementasi Machine Learning untuk Prediksi Cuaca',
            'bidang_penelitian' => 'Kecerdasan Buatan',
            'status' => 'menunggu',
        ]);
    }

    public function test_mahasiswa_dapat_menginput_logbook_bimbingan(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $dosen = User::factory()->create(['role' => 'dosen']);
        PengajuanJudul::create(['mahasiswa_id' => $mahasiswa->id, 'judul_ta' => 'Approved logbook title', 'bidang_penelitian' => 'AI', 'status' => 'disetujui', 'pembimbing_1_id' => $dosen->id]);

        $response = $this->actingAs($mahasiswa)->post('/pendaftaran/bimbingan', [
            'tanggal' => now()->format('Y-m-d'),
            'dosen' => $dosen->id,
            'rangkuman' => 'Membahas bab 1 dan tinjauan pustaka',
            'keterangan' => 'Tatap Muka di Lab',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('bimbingan', [
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'rangkuman' => 'Membahas bab 1 dan tinjauan pustaka',
            'status' => 'process',
        ]);
    }

    public function test_skor_iaet_melebihi_batas_ditolak_validasi(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        SchedulePeriod::create(['name' => 'Open wave', 'tipe' => 'sempro', 'gelombang' => 99, 'capacity' => 10, 'start_date' => '2026-11-01', 'end_date' => '2026-11-02', 'slots' => [], 'is_open' => true]);

        $response = $this->actingAs($mahasiswa)->post('/pendaftaran/sempro', [
            'judul_ta' => 'Judul Uji Coba IAET',
            'bentuk_ta' => 'Skripsi',
            'skor_iaet' => 999999,
        ]);

        $response->assertSessionHasErrors('skor_iaet');
    }
}
