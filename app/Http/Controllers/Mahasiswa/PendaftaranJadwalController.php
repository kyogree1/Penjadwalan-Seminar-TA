<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\Penjadwalan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PendaftaranJadwalController extends Controller
{
    public function index(Request $request): Response
    {
        $registrants = collect(['Sempro' => PendaftaranSempro::class, 'Sidang TA' => PendaftaranSidang::class])
            ->flatMap(fn (string $model, string $jenis) => $model::with('mahasiswa:id,name,username,nim_nip')->latest()->take(20)->get()
                ->map(fn ($item) => [
                    'key' => $jenis.'-'.$item->id,
                    'name' => $item->mahasiswa?->name ?? 'Mahasiswa',
                    'nim' => $item->mahasiswa?->nim_nip ?? '-',
                    'jenis' => $jenis,
                    'registered' => $item->created_at->translatedFormat('d M Y'),
                    'wave' => (string) $item->gelombang,
                    'status' => match ($item->status) {
                        'terjadwal' => 'Terjadwal',
                        'selesai' => 'Selesai',
                        'verifikasi_tendik' => 'Diverifikasi',
                        'ditolak' => 'Ditolak',
                        default => 'Menunggu',
                    },
                ]))
            ->values();

        // 2. Jadwal sempro & sidang
        $jadwalSempro = Penjadwalan::with(['mahasiswa:id,name,username,nim_nip', 'pembimbing1:id,name', 'pembimbing2:id,name', 'penguji1:id,name', 'penguji2:id,name'])
            ->where('tipe', 'sempro')
            ->whereIn('status', ['terpublikasi', 'selesai'])
            ->latest('tanggal')
            ->get();

        $jadwalSidang = Penjadwalan::with(['mahasiswa:id,name,username,nim_nip', 'pembimbing1:id,name', 'pembimbing2:id,name', 'penguji1:id,name', 'penguji2:id,name'])
            ->where('tipe', 'sidang')
            ->whereIn('status', ['terpublikasi', 'selesai'])
            ->latest('tanggal')
            ->get();

        return Inertia::render('Mahasiswa/PendaftaranJadwal', [
            'registrantsData' => $registrants,
            'jadwalSempro' => $jadwalSempro,
            'jadwalSidang' => $jadwalSidang,
        ]);
    }
}
