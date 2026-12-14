<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanJudul;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PendaftaranJudulController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        // Ambil riwayat pengajuan judul mahasiswa saat ini
        $pengajuan = PengajuanJudul::with(['pembimbing1:id,name', 'pembimbing2:id,name'])
            ->where('mahasiswa_id', $user->id)
            ->latest()
            ->first();

        // Ambil daftar dosen untuk dropdown
        $dosenList = User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])
            ->select('id', 'name', 'username')
            ->get();

        return Inertia::render('Pendaftaran/Judul', [
            'pengajuan' => $pengajuan,
            'dosenList' => $dosenList,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul_ta' => ['required', 'string', 'max:255'],
            'bidang_penelitian' => ['required', 'string', 'max:100'],
            'abstrak' => ['nullable', 'string', 'max:3000'],
            'pembimbing_1' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['dosen', 'kaprodi', 'koordinator'])],
            'pembimbing_2' => ['nullable', 'integer', 'different:pembimbing_1', Rule::exists('users', 'id')->whereIn('role', ['dosen', 'kaprodi', 'koordinator'])],
            'telah_konsultasi' => ['boolean'],
        ]);

        $user = Auth::user();

        $pemb1Id = $validated['pembimbing_1'] ?? null;
        $pemb2Id = $validated['pembimbing_2'] ?? null;

        PengajuanJudul::updateOrCreate(
            ['mahasiswa_id' => $user->id],
            [
                'judul_ta' => $validated['judul_ta'],
                'bidang_penelitian' => $validated['bidang_penelitian'],
                'abstrak' => $validated['abstrak'] ?? null,
                'pembimbing_1_id' => $pemb1Id,
                'pembimbing_1_status' => $pemb1Id ? 'menunggu' : null,
                'pembimbing_2_id' => $pemb2Id,
                'pembimbing_2_status' => $pemb2Id ? 'menunggu' : null,
                'telah_konsultasi' => $validated['telah_konsultasi'] ?? false,
                'status' => 'menunggu',
                'catatan_kaprodi' => null,
                'revisi_oleh_peran' => null,
                'revisi_oleh_nama' => null,
                'disetujui_oleh' => null,
                'disetujui_at' => null,
            ]
        );

        return redirect()->back()->with('success', 'Pengajuan judul tugas akhir berhasil disimpan!');
    }
}
