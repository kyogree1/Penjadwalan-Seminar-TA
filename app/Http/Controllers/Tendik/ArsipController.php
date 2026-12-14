<?php

namespace App\Http\Controllers\Tendik;

use App\Http\Controllers\Controller;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\Penilaian;
use App\Models\Penjadwalan;
use App\Models\SchedulePeriod;
use Inertia\Inertia;
use Inertia\Response;

class ArsipController extends Controller
{
    public function index(): Response
    {
        // ── Ringkasan Sempro ──────────────────────────────────────────
        $totalSelesaiSempro = PendaftaranSempro::where('status', 'selesai')->count();

        // ── Ringkasan Sidang ──────────────────────────────────────────
        $totalSelesaiSidang = PendaftaranSidang::where('status', 'selesai')->count();

        // ── Total mahasiswa yang sudah lulus (sidang selesai) ─────────
        // Satu mahasiswa bisa dihitung sekali (distinct mahasiswa_id)
        $totalLulus = PendaftaranSidang::where('status', 'selesai')
            ->distinct('mahasiswa_id')
            ->count('mahasiswa_id');

        // ── Periode terakhir aktif ────────────────────────────────────
        $periodeTerakhir = SchedulePeriod::orderByDesc('start_date')
            ->value('name');

        $examLookup = function (string $tipe) {
            return Penjadwalan::with(['penilaian', 'pembimbing1:id,name', 'pembimbing2:id,name', 'penguji1:id,name', 'penguji2:id,name'])
                ->where('tipe', $tipe)
                ->whereIn('status', ['selesai', 'terpublikasi'])
                ->orderByDesc('id')
                ->get();
        };
        $semproExams = $examLookup('sempro');
        $sidangExams = $examLookup('sidang');

        $resolveExam = function ($exams, $row) {
            return $exams->firstWhere('pendaftaran_id', $row->id)
                ?? $exams->firstWhere('mahasiswa_id', $row->mahasiswa_id);
        };

        $extractScore = function (?Penjadwalan $exam): array {
            if (! $exam) {
                return [null, null];
            }
            $examinerIds = $exam->examinerIds();
            $scores = $examinerIds !== []
                ? $exam->penilaian->whereIn('dosen_id', $examinerIds)
                : $exam->penilaian;
            if ($scores->isEmpty()) {
                return [null, null];
            }
            $nilai = round((float) $scores->avg('nilai'), 2);

            return [$nilai, Penilaian::huruf($nilai)];
        };

        // ── Riwayat sempro selesai (untuk tabel arsip) ───────────────
        $arsipSempro = PendaftaranSempro::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->where('status', 'selesai')
            ->latest()
            ->get()
            ->map(function ($row) use ($semproExams, $resolveExam, $extractScore) {
                $exam = $resolveExam($semproExams, $row);
                [$nilai, $grade] = $extractScore($exam);
                $doneAt = $exam ? $exam->tanggal : $row->updated_at;

                return [
                    'id' => $row->id,
                    'tipe' => 'Seminar Proposal',
                    'mahasiswa' => $row->mahasiswa?->name,
                    'nim' => $row->mahasiswa?->username ?? $row->mahasiswa?->nim_nip,
                    'prodi' => $row->mahasiswa?->prodi,
                    'judul' => $row->judul_ta,
                    'tanggal_selesai' => $doneAt?->translatedFormat('d M Y'),
                    'nilai_akhir' => $nilai,
                    'grade' => $grade,
                    'pembimbing1' => $exam?->pembimbing1?->name,
                    'pembimbing2' => $exam?->pembimbing2?->name,
                    'penguji1' => $exam?->penguji1?->name,
                    'penguji2' => $exam?->penguji2?->name,
                    '_sort_ts' => $doneAt?->timestamp ?? 0,
                ];
            });

        // ── Riwayat sidang selesai (untuk tabel arsip) ───────────────
        $arsipSidang = PendaftaranSidang::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->where('status', 'selesai')
            ->latest()
            ->get()
            ->map(function ($row) use ($sidangExams, $resolveExam, $extractScore) {
                $exam = $resolveExam($sidangExams, $row);
                [$nilai, $grade] = $extractScore($exam);
                $doneAt = $exam ? $exam->tanggal : $row->updated_at;

                return [
                    'id' => $row->id,
                    'tipe' => 'Sidang Tugas Akhir',
                    'mahasiswa' => $row->mahasiswa?->name,
                    'nim' => $row->mahasiswa?->username ?? $row->mahasiswa?->nim_nip,
                    'prodi' => $row->mahasiswa?->prodi,
                    'judul' => $row->judul_ta,
                    'tanggal_selesai' => $doneAt?->translatedFormat('d M Y'),
                    'nilai_akhir' => $nilai,
                    'grade' => $grade,
                    'pembimbing1' => $exam?->pembimbing1?->name,
                    'pembimbing2' => $exam?->pembimbing2?->name,
                    'penguji1' => $exam?->penguji1?->name,
                    'penguji2' => $exam?->penguji2?->name,
                    '_sort_ts' => $doneAt?->timestamp ?? 0,
                ];
            });

        // ── Gabungkan & urutkan berdasarkan tanggal terbaru ──────────
        $arsipList = $arsipSempro->concat($arsipSidang)
            ->sortByDesc('_sort_ts')
            ->map(function (array $row) {
                unset($row['_sort_ts']);

                return $row;
            })
            ->values();

        // ── Kapasitas fitur arsip ─────────────────────────────────────
        // persistence: true  → data sudah tersimpan dari DB (bukan placeholder)
        // printing: false    → fitur cetak/unduh dokumen belum diimplementasi
        $archiveCapabilities = [
            'persistence' => true,
            'printing' => false,
        ];

        return Inertia::render('Tendik/Arsip', [
            'archiveCapabilities' => $archiveCapabilities,
            'summary' => [
                'totalSelesaiSempro' => $totalSelesaiSempro,
                'totalSelesaiSidang' => $totalSelesaiSidang,
                'totalLulus' => $totalLulus,
                'periodeTerakhir' => $periodeTerakhir,
            ],
            'arsipList' => $arsipList,
        ]);
    }

    /**
     * Ekspor data arsip kelulusan sempro & sidang ke CSV.
     */
    public function exportCsv()
    {
        $arsipSempro = PendaftaranSempro::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->where('status', 'selesai')
            ->latest()
            ->get();

        $arsipSidang = PendaftaranSidang::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->where('status', 'selesai')
            ->latest()
            ->get();

        $semproExams = Penjadwalan::with('penilaian')->where('tipe', 'sempro')->whereIn('status', ['selesai', 'terpublikasi'])->orderByDesc('id')->get();
        $sidangExams = Penjadwalan::with('penilaian')->where('tipe', 'sidang')->whereIn('status', ['selesai', 'terpublikasi'])->orderByDesc('id')->get();

        $resolveMetrics = function ($exams, $row): array {
            $exam = $exams->firstWhere('pendaftaran_id', $row->id) ?? $exams->firstWhere('mahasiswa_id', $row->mahasiswa_id);
            $tanggal = ($exam ? $exam->tanggal : $row->updated_at)?->format('Y-m-d') ?? '-';
            if (! $exam) {
                return [$tanggal, '-', '-'];
            }
            $ids = $exam->examinerIds();
            $scores = $ids !== [] ? $exam->penilaian->whereIn('dosen_id', $ids) : $exam->penilaian;
            if ($scores->isEmpty()) {
                return [$tanggal, '-', '-'];
            }
            $nilai = round((float) $scores->avg('nilai'), 2);

            return [$tanggal, (string) $nilai, Penilaian::huruf($nilai)];
        };

        return response()->streamDownload(function () use ($arsipSempro, $arsipSidang, $semproExams, $sidangExams, $resolveMetrics) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['No', 'Tipe Ujian', 'NIM', 'Nama Mahasiswa', 'Program Studi', 'Judul Tugas Akhir', 'Tanggal Selesai', 'Nilai Akhir', 'Grade']);

            $safeCell = fn ($val) => is_string($val) && preg_match('/^[\s]*[=+@-]/u', $val) ? "'".$val : $val;

            $no = 1;
            foreach ($arsipSempro as $row) {
                [$tanggal, $nilai, $grade] = $resolveMetrics($semproExams, $row);
                fputcsv($handle, array_map($safeCell, [
                    $no++,
                    'Seminar Proposal',
                    $row->mahasiswa?->nim_nip ?? $row->mahasiswa?->username ?? '-',
                    $row->mahasiswa?->name ?? '-',
                    $row->mahasiswa?->prodi ?? 'Informatika',
                    $row->judul_ta,
                    $tanggal,
                    $nilai,
                    $grade,
                ]));
            }
            foreach ($arsipSidang as $row) {
                [$tanggal, $nilai, $grade] = $resolveMetrics($sidangExams, $row);
                fputcsv($handle, array_map($safeCell, [
                    $no++,
                    'Sidang Tugas Akhir',
                    $row->mahasiswa?->nim_nip ?? $row->mahasiswa?->username ?? '-',
                    $row->mahasiswa?->name ?? '-',
                    $row->mahasiswa?->prodi ?? 'Informatika',
                    $row->judul_ta,
                    $tanggal,
                    $nilai,
                    $grade,
                ]));
            }
            fclose($handle);
        }, 'arsip-kelulusan-ta-'.date('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
