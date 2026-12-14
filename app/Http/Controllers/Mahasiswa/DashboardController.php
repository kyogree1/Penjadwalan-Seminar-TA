<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Bimbingan;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penilaian;
use App\Models\Penjadwalan;
use App\Models\SchedulePeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        // 1. Data Pengajuan
        $judul = PengajuanJudul::where('mahasiswa_id', $user->id)->latest()->first();
        $approvedTitle = PengajuanJudul::with(['pembimbing1:id,name', 'pembimbing2:id,name'])
            ->where('mahasiswa_id', $user->id)->where('status', 'disetujui')
            ->latest()->orderByDesc('id')->first();
        $sempro = PendaftaranSempro::where('mahasiswa_id', $user->id)->latest()->first();
        $sidang = PendaftaranSidang::where('mahasiswa_id', $user->id)->latest()->first();

        // 1b. Periode Aktif / Berjalan (Opsi A: tetap tampilkan periode berjalan/terbaru meski pendaftaran tutup)
        $today = now()->toDateString();
        $periodsByType = collect(['sempro', 'sidang'])
            ->map(function (string $tipe) use ($today) {
                $open = SchedulePeriod::where('tipe', $tipe)
                    ->terbuka()
                    ->orderByDesc('id')
                    ->first();

                if ($open) {
                    return $open;
                }

                return SchedulePeriod::where('tipe', $tipe)
                    ->whereDate('end_date', '>=', $today)
                    ->orderBy('start_date')
                    ->first()
                    ?? SchedulePeriod::where('tipe', $tipe)->orderByDesc('end_date')->orderByDesc('id')->first();
            })
            ->filter();

        $activePeriods = $periodsByType
            ->map(function ($period) use ($today) {
                $isSempro = $period->tipe === 'sempro';
                $isOpen = $period->pendaftaranTerbuka();
                $isOngoing = $period->end_date->toDateString() >= $today;
                $start = Carbon::parse($period->start_date)->translatedFormat('d M');
                $end = Carbon::parse($period->end_date)->translatedFormat('d M Y');

                return [
                    'id' => (string) $period->id,
                    'type' => $period->tipe,
                    'title' => $period->name,
                    'semester' => $period->semester,
                    'academicYear' => $period->start_date->month >= 7 ? $period->start_date->year.'/'.($period->start_date->year + 1) : ($period->start_date->year - 1).'/'.$period->start_date->year,
                    'gelombang' => (string) $period->gelombang,
                    'startDate' => $start,
                    'endDate' => $end,
                    'isOpen' => $isOpen,
                    'statusLabel' => $isOpen ? 'Pendaftaran Dibuka' : ($isOngoing ? 'Berlangsung' : 'Pendaftaran Ditutup'),
                    'colorTheme' => $isSempro
                        ? [
                            'bg' => 'bg-emerald-50/70 dark:bg-emerald-950/20',
                            'badgeBg' => 'bg-emerald-100 dark:bg-emerald-900/60',
                            'text' => 'text-emerald-900 dark:text-emerald-200',
                            'accentText' => 'text-emerald-700 dark:text-emerald-300',
                            'border' => 'border-emerald-200 dark:border-emerald-800',
                        ]
                        : [
                            'bg' => 'bg-purple-50/70 dark:bg-purple-950/20',
                            'badgeBg' => 'bg-purple-100 dark:bg-purple-900/60',
                            'text' => 'text-purple-900 dark:text-purple-200',
                            'accentText' => 'text-purple-700 dark:text-purple-300',
                            'border' => 'border-purple-200 dark:border-purple-800',
                        ],
                ];
            });

        // 2. Total Bimbingan yang telah disetujui (delivered)
        $totalBimbinganAcc = Bimbingan::where('mahasiswa_id', $user->id)
            ->where('status', 'delivered')
            ->count();

        // Only this student's published exams belong in the personal agenda.
        $jadwalList = Penjadwalan::with(['pembimbing1:id,name', 'pembimbing2:id,name', 'penguji1:id,name', 'penguji2:id,name', 'penilaian.dosen:id,name'])
            ->where('mahasiswa_id', $user->id)
            ->whereIn('status', ['terpublikasi', 'selesai'])
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')
            ->get();
        $jadwalAktif = $jadwalList->last();

        $assessments = $jadwalList->map(function (Penjadwalan $exam) {
            $scores = $exam->penilaian->whereIn('dosen_id', $exam->examinerIds());
            if ($scores->count() < 2) {
                return null;
            }
            $nilai = round($scores->avg('nilai'), 2);

            return [
                'id' => (string) $exam->id,
                'tipe' => $exam->tipe,
                'title' => $exam->tipe === 'sempro' ? 'Seminar Proposal' : 'Sidang Tugas Akhir',
                'period' => 'Gelombang '.$exam->gelombang.' · '.$exam->tanggal->translatedFormat('d M Y'),
                'pembimbing' => collect([$exam->pembimbing1?->name, $exam->pembimbing2?->name])->filter()->join(', '),
                'penguji' => collect([$exam->penguji1?->name, $exam->penguji2?->name])->filter()->values(),
                'status' => $nilai >= 50 ? 'Lulus' : 'Tidak Lulus',
                'finalScore' => $nilai,
                'grade' => Penilaian::huruf($nilai),
                'examinerNotes' => $scores->map(fn (Penilaian $p) => ['by' => $p->dosen?->name ?? 'Dosen Penguji', 'nilai' => $p->nilai, 'note' => $p->catatan ?: '-'])->values(),
            ];
        })->filter()->values();
        $nilaiAkhir = fn (string $tipe) => $assessments->firstWhere('tipe', $tipe)['finalScore'] ?? null;
        $jadwalLabel = function (string $tipe) use ($jadwalList): ?string {
            /** @var Penjadwalan|null $exam */
            $exam = $jadwalList->where('tipe', $tipe)->last();
            if (! $exam) {
                return null;
            }
            $jam = $exam->jam_mulai ? substr($exam->jam_mulai, 0, 5) : null;

            return $exam->tanggal->translatedFormat('d M Y').($jam ? ' · '.$jam : '');
        };

        // 4. Hitung Roadmap Sempro
        $semproSteps = [
            [
                'name' => 'Pengajuan',
                'status' => $sempro ? 'completed' : 'pending',
                'date' => $sempro ? $sempro->created_at->translatedFormat('d M Y') : 'Belum diajukan',
            ],
            [
                'name' => 'Verifikasi',
                'status' => match ($sempro?->status) {
                    'verifikasi_tendik', 'terjadwal', 'selesai' => 'completed',
                    'menunggu' => 'in_progress',
                    default => 'pending',
                },
                'date' => match ($sempro?->status) {
                    'verifikasi_tendik', 'terjadwal', 'selesai' => 'Diverifikasi',
                    'menunggu' => 'Antrean Tendik',
                    default => 'Menunggu pengajuan',
                },
            ],
            [
                'name' => 'Penilaian',
                'status' => match ($sempro?->status) {
                    'selesai' => 'completed',
                    'terjadwal' => 'in_progress',
                    default => 'pending',
                },
                'date' => match ($sempro?->status) {
                    'selesai' => ($n = $nilaiAkhir('sempro')) !== null ? 'Nilai akhir '.$n : 'Selesai (nilai belum tersedia)',
                    'terjadwal' => $jadwalLabel('sempro') ?? 'Terjadwal',
                    default => 'Belum seminar',
                },
            ],
            [
                'name' => 'Hasil Seminar',
                'status' => $sempro?->status === 'selesai' ? 'completed' : 'pending',
                'date' => $sempro?->status === 'selesai' ? 'Selesai' : 'TBA',
            ],
        ];

        // 5. Hitung Roadmap Sidang
        $sidangSteps = [
            [
                'name' => 'Pengajuan',
                'status' => $sidang ? 'completed' : 'pending',
                'date' => $sidang ? $sidang->created_at->translatedFormat('d M Y') : 'Belum diajukan',
            ],
            [
                'name' => 'Verifikasi',
                'status' => match ($sidang?->status) {
                    'verifikasi_tendik', 'terjadwal', 'selesai' => 'completed',
                    'menunggu' => 'in_progress',
                    default => 'pending',
                },
                'date' => match ($sidang?->status) {
                    'verifikasi_tendik', 'terjadwal', 'selesai' => 'Diverifikasi',
                    'menunggu' => 'Antrean Tendik',
                    default => 'Menunggu pengajuan',
                },
            ],
            [
                'name' => 'Penilaian',
                'status' => match ($sidang?->status) {
                    'selesai' => 'completed',
                    'terjadwal' => 'in_progress',
                    default => 'pending',
                },
                'date' => match ($sidang?->status) {
                    'selesai' => ($n = $nilaiAkhir('sidang')) !== null ? 'Nilai akhir '.$n : 'Selesai (nilai belum tersedia)',
                    'terjadwal' => $jadwalLabel('sidang') ?? 'Terjadwal',
                    default => 'Belum sidang',
                },
            ],
            [
                'name' => 'Hasil Sidang',
                'status' => $sidang?->status === 'selesai' ? 'completed' : 'pending',
                'date' => $sidang?->status === 'selesai' ? 'Selesai' : 'TBA',
            ],
        ];

        return Inertia::render('Dashboard', [
            'dbJudul' => $judul,
            'dbApprovedTitle' => $approvedTitle,
            'dbSempro' => $sempro,
            'dbSidang' => $sidang,
            'activePeriods' => $activePeriods,
            'dbTotalBimbinganAcc' => $totalBimbinganAcc,
            'dbJadwal' => $jadwalAktif,
            'dbJadwalList' => $jadwalList,
            'dbSemproSteps' => $semproSteps,
            'dbSidangSteps' => $sidangSteps,
            'assessments' => $assessments,
        ]);
    }
}
