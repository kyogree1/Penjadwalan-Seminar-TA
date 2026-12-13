<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;
use App\Models\User;
use App\Support\BimbinganProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BimbinganController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $bimbinganList = Bimbingan::with('dosen:id,name')
            ->where('mahasiswa_id', $user->id)
            ->latest('tanggal')
            ->get();

        $dosenList = User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])
            ->whereIn('id', $this->supervisorIds($user->id))
            ->select('id', 'name')
            ->get();

        // Ambil data dosen pembimbing & penguji dari pengajuan judul dan penjadwalan
        $approvedJudul = PengajuanJudul::with(['pembimbing1:id,name', 'pembimbing2:id,name'])
            ->where('mahasiswa_id', $user->id)
            ->where('status', 'disetujui')
            ->latest('id')
            ->first();

        $pembimbingList = [];
        if ($approvedJudul?->pembimbing1) {
            $pembimbingList[] = [
                'nama' => $approvedJudul->pembimbing1->name,
                'role' => 'Pembimbing 1',
                'variant' => 'rose',
            ];
        }
        if ($approvedJudul?->pembimbing2) {
            $pembimbingList[] = [
                'nama' => $approvedJudul->pembimbing2->name,
                'role' => 'Pembimbing 2',
                'variant' => 'rose',
            ];
        }

        $jadwal = Penjadwalan::with(['penguji1:id,name', 'penguji2:id,name'])
            ->where('mahasiswa_id', $user->id)
            ->latest('id')
            ->first();

        $pengujiList = [];
        if ($jadwal?->penguji1) {
            $pengujiList[] = [
                'nama' => $jadwal->penguji1->name,
                'role' => 'Penguji 1',
                'variant' => 'rose',
            ];
        }
        if ($jadwal?->penguji2) {
            $pengujiList[] = [
                'nama' => $jadwal->penguji2->name,
                'role' => 'Penguji 2',
                'variant' => 'rose',
            ];
        }

        $blockReason = $this->bimbinganBlockReason($user->id);

        return Inertia::render('Pendaftaran/Bimbingan', [
            'bimbinganList' => $bimbinganList,
            'dosenList' => $dosenList,
            'pembimbingList' => $pembimbingList,
            'pengujiList' => $pengujiList,
            'canAddBimbingan' => $blockReason === null,
            'bimbinganLockReason' => $blockReason,
            'bimbinganProgress' => BimbinganProgress::forStudent($user->id),
        ]);
    }

    private function bimbinganBlockReason(int $studentId): ?string
    {
        $sidang = PendaftaranSidang::where('mahasiswa_id', $studentId)
            ->latest('id')
            ->first();

        if ($sidang && in_array($sidang->status, ['menunggu', 'verifikasi_tendik', 'terjadwal', 'selesai'], true)) {
            return 'Anda sudah mendaftar Sidang Tugas Akhir sehingga tidak dapat menambah logbook bimbingan baru.';
        }

        $sempro = PendaftaranSempro::where('mahasiswa_id', $studentId)
            ->latest('id')
            ->first();

        if ($sempro && in_array($sempro->status, ['menunggu', 'verifikasi_tendik', 'terjadwal'], true)) {
            return 'Anda sedang dalam tahap Seminar Proposal (belum selesai dinilai), sehingga belum dapat menambah logbook bimbingan baru.';
        }

        return null;
    }

    // This is an assigned-supervisor logbook, not a pre-assignment consultation queue.
    private function supervisorIds(int $studentId): array
    {
        return PengajuanJudul::where('mahasiswa_id', $studentId)->where('status', 'disetujui')
            ->get(['pembimbing_1_id', 'pembimbing_2_id'])
            ->flatMap(fn ($title) => [$title->pembimbing_1_id, $title->pembimbing_2_id])
            ->filter()->unique()->values()->all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'dosen' => ['required'],
            'rangkuman' => ['required', 'string'],
            'keterangan' => ['required', 'string'],
        ]);

        $user = Auth::user();

        if ($blockReason = $this->bimbinganBlockReason($user->id)) {
            throw ValidationException::withMessages(['bimbingan' => $blockReason]);
        }

        // Cari dosen
        $dosenId = is_numeric($validated['dosen'])
            ? (int) $validated['dosen']
            : User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])->where('name', $validated['dosen'])->value('id');

        if (! $dosenId || ! in_array($dosenId, $this->supervisorIds($user->id)) || ! User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])->whereKey($dosenId)->exists()) {
            throw ValidationException::withMessages(['dosen' => 'Logbook hanya untuk pembimbing pada judul yang disetujui.']);
        }

        Bimbingan::create([
            'mahasiswa_id' => $user->id,
            'dosen_id' => $dosenId,
            'tanggal' => $validated['tanggal'],
            'rangkuman' => $validated['rangkuman'],
            'keterangan' => $validated['keterangan'],
            'status' => 'process',
            'tahap' => BimbinganProgress::currentTahap($user->id),
        ]);

        return redirect()->back()->with('success', 'Logbook bimbingan berhasil ditambahkan!');
    }
}
