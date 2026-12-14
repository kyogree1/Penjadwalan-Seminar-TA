<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penilaian;
use App\Models\Penjadwalan;
use App\Models\RescheduleRequest;
use App\Models\SchedulePeriod;
use App\Models\User;
use App\Services\GeneticAlgorithm\ExpertiseMatcher;
use App\Services\GeneticAlgorithm\ScheduleOptimizer;
use App\Support\LecturerAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PersetujuanController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $judulQuery = PengajuanJudul::with([
            'mahasiswa:id,name,username,nim_nip,angkatan',
            'pembimbing1:id,name',
            'pembimbing2:id,name',
        ]);

        if ($user) {
            $judulQuery->where(function ($query) use ($user) {
                $query->where('pembimbing_1_id', $user->id)
                    ->orWhere('pembimbing_2_id', $user->id);
            });
        }

        $judulList = $judulQuery->latest()->get();

        $semproList = PendaftaranSempro::with([
            'mahasiswa:id,name,username,nim_nip,angkatan',
            'penjadwalan.penilaian',
            'penjadwalan.pembimbing1:id,name',
            'penjadwalan.pembimbing2:id,name',
            'penjadwalan.penguji1:id,name',
            'penjadwalan.penguji2:id,name',
        ])
            ->latest()
            ->get()
            ->map(function ($sempro) {
                $jadwal = $sempro->penjadwalan;
                $penilaian = $jadwal?->penilaian ?? collect();
                $semproArr = $sempro->toArray();
                $semproArr['penjadwalan_id'] = $jadwal?->id;
                $semproArr['penguji1'] = $jadwal?->penguji1?->name;
                $semproArr['penguji2'] = $jadwal?->penguji2?->name;
                $semproArr['pembimbing1'] = $jadwal?->pembimbing1?->name;
                $semproArr['pembimbing2'] = $jadwal?->pembimbing2?->name;
                $semproArr['tanggal'] = $jadwal?->tanggal ? $jadwal->tanggal->translatedFormat('l, d M Y') : null;
                $semproArr['waktu'] = $jadwal ? (substr($jadwal->jam_mulai, 0, 5).' - '.substr($jadwal->jam_selesai, 0, 5)) : null;
                $semproArr['nilai'] = $penilaian->count() > 0 ? (string) round($penilaian->avg('nilai'), 2) : null;

                return $semproArr;
            });

        $sidangList = PendaftaranSidang::with([
            'mahasiswa:id,name,username,nim_nip,angkatan',
            'penjadwalan.penilaian',
            'penjadwalan.pembimbing1:id,name',
            'penjadwalan.pembimbing2:id,name',
            'penjadwalan.penguji1:id,name',
            'penjadwalan.penguji2:id,name',
        ])
            ->latest()
            ->get()
            ->map(function ($sidang) {
                $jadwal = $sidang->penjadwalan;
                $penilaian = $jadwal?->penilaian ?? collect();
                $nilaiAvg = null;
                $nilaiHuruf = null;

                if ($penilaian->isNotEmpty()) {
                    $nilaiAvg = round($penilaian->avg('nilai'), 2);
                    $nilaiHuruf = Penilaian::huruf($nilaiAvg);
                }

                $sidangArr = $sidang->toArray();
                $sidangArr['penjadwalan_id'] = $jadwal?->id;
                $sidangArr['nilai'] = $nilaiHuruf ?? ($nilaiAvg ? (string) $nilaiAvg : null);
                $sidangArr['nilai_angka'] = $nilaiAvg;
                $sidangArr['jumlah_penilai'] = $penilaian->count();
                $sidangArr['penguji1'] = $jadwal?->penguji1?->name;
                $sidangArr['penguji2'] = $jadwal?->penguji2?->name;
                $sidangArr['pembimbing1'] = $jadwal?->pembimbing1?->name;
                $sidangArr['pembimbing2'] = $jadwal?->pembimbing2?->name;
                $sidangArr['tanggal'] = $jadwal?->tanggal ? $jadwal->tanggal->translatedFormat('l, d M Y') : null;
                $sidangArr['waktu'] = $jadwal ? (substr($jadwal->jam_mulai, 0, 5).' - '.substr($jadwal->jam_selesai, 0, 5)) : null;

                return $sidangArr;
            });

        $suggest = $this->rescheduleAdvisor();
        $rescheduleList = RescheduleRequest::with([
            'pengujiPengganti',
            'penjadwalan.mahasiswa',
            'penjadwalan.pembimbing1',
            'penjadwalan.pembimbing2',
            'penjadwalan.penguji1',
            'penjadwalan.penguji2',
            'pemohon',
            'pemutus',
        ])
            ->latest()
            ->get();
        $judulMap = PengajuanJudul::whereIn('mahasiswa_id', $rescheduleList->pluck('penjadwalan.mahasiswa_id')->filter()->unique())
            ->where('status', 'disetujui')->orderBy('id')->get(['mahasiswa_id', 'judul_ta'])->keyBy('mahasiswa_id');
        $rescheduleList = $rescheduleList
            ->map(function ($req) use ($suggest, $judulMap) {
                $exam = $req->penjadwalan;
                $mahasiswa = $exam?->mahasiswa;
                $pemohon = $req->pemohon;
                $pemutus = $req->pemutus;

                $dosenRole = 'Penguji 1';
                if ($exam && $pemohon) {
                    if ($pemohon->id === $exam->mahasiswa_id) {
                        $dosenRole = 'Mahasiswa';
                    } elseif ($pemohon->id === $exam->pembimbing_1_id) {
                        $dosenRole = 'Pembimbing 1';
                    } elseif ($pemohon->id === $exam->pembimbing_2_id) {
                        $dosenRole = 'Pembimbing 2';
                    } elseif ($pemohon->id === $exam->penguji_2_id) {
                        $dosenRole = 'Penguji 2';
                    }
                }

                $angkatan = $mahasiswa?->angkatan;
                if (! $angkatan && $mahasiswa?->nim_nip) {
                    $angkatan = '20'.substr((string) $mahasiswa->nim_nip, 2, 2);
                }

                $tanggalLama = $req->tanggal_semula ?? $exam?->tanggal;
                $mulaiLama = $req->jam_mulai_semula ?? $exam?->jam_mulai;
                $selesaiLama = $req->jam_selesai_semula ?? $exam?->jam_selesai;
                $jadwalLamaHari = $tanggalLama?->translatedFormat('l');
                $jadwalLamaTgl = $tanggalLama?->translatedFormat('d M Y');
                $jadwalLamaMulai = $mulaiLama ? substr($mulaiLama, 0, 5) : null;
                $jadwalLamaSelesai = $selesaiLama ? substr($selesaiLama, 0, 5) : null;

                $usulanHari = $req->tanggal_usulan?->translatedFormat('l');
                $usulanTgl = $req->tanggal_usulan?->translatedFormat('d M Y');
                $usulanMulai = $req->jam_mulai_usulan ? substr($req->jam_mulai_usulan, 0, 5) : null;
                $usulanSelesai = $req->jam_selesai_usulan ? substr($req->jam_selesai_usulan, 0, 5) : null;

                return [
                    'id' => $req->id,
                    'dosenId' => $pemohon?->id ?? 0,
                    'dosenNama' => $pemohon?->name ?? 'Dosen Pemohon',
                    'dosenNip' => $pemohon?->nim_nip ?? '—',
                    'dosenRole' => $dosenRole,
                    'mahasiswaId' => $mahasiswa?->id ?? 0,
                    'mahasiswaNama' => $mahasiswa?->name ?? 'Mahasiswa',
                    'mahasiswaNim' => $mahasiswa?->nim_nip ?? '—',
                    'mahasiswaAngkatan' => $angkatan ? (string) $angkatan : null,
                    'tipeUjian' => $exam?->tipe ?? 'sempro',
                    'judulTa' => $judulMap->get($exam?->mahasiswa_id)?->judul_ta,
                    'jadwalAsli' => [
                        'hari' => $jadwalLamaHari,
                        'tanggal' => $jadwalLamaTgl,
                        'jamMulai' => $jadwalLamaMulai,
                        'jamSelesai' => $jadwalLamaSelesai,
                        'ruangan' => $exam?->link_online,
                    ],
                    'jadwalUsulan' => [
                        'hari' => $usulanHari,
                        'tanggal' => $usulanTgl,
                        'jamMulai' => $usulanMulai,
                        'jamSelesai' => $usulanSelesai,
                        'ruangan' => $req->ruangan_usulan,
                    ],
                    'alasan' => $req->alasan,
                    'catatanDosen' => $req->catatan ?? '-',
                    'tanggalPengajuan' => $req->created_at ? $req->created_at->translatedFormat('d M Y') : 'Hari ini',
                    'status' => $req->status,
                    'catatanKoorprodi' => $req->catatan_kaprodi,
                    'disetujuiAt' => $req->diputuskan_at ? $req->diputuskan_at->translatedFormat('d M Y, H:i') : null,
                    'disetujuiOleh' => $pemutus?->name,
                    'jenis' => $req->jenis,
                    'pengujiPengganti' => $req->pengujiPengganti?->name,
                ] + ($req->status === 'menunggu' && $exam ? $suggest($req, $exam) : ['saranSlot' => [], 'saranPengganti' => []]);
            });

        return Inertia::render('Kaprodi/Persetujuan', [
            'dbJudul' => $judulList,
            'dbSempro' => $semproList,
            'dbSidang' => $sidangList,
            'dbReschedule' => $rescheduleList,
            'dosenOptions' => User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function rescheduleAdvisor(): \Closure
    {
        $bookings = Penjadwalan::whereIn('status', ['draft', 'terpublikasi', 'selesai'])->get()
            ->map(fn ($row) => array_merge($row->toArray(), ['tanggal' => $row->tanggal->format('Y-m-d')]));
        $allLecturers = User::whereIn('role', ['dosen', 'kaprodi', 'koordinator'])->get(['id', 'name', 'keahlian', 'kuota_menguji', 'ketersediaan_waktu'])->keyBy('id');
        $lecturers = $allLecturers->filter(fn (User $lecturer) => ! empty($lecturer->keahlian))->values();
        $optimizer = new ScheduleOptimizer;
        $matcher = new ExpertiseMatcher;
        $today = now()->format('Y-m-d');

        return function (RescheduleRequest $req, Penjadwalan $exam) use ($bookings, $allLecturers, $lecturers, $optimizer, $matcher, $today) {
            $others = $bookings->where('id', '!=', $exam->id)->values()->all();
            $base = $exam->only(['mahasiswa_id', 'pembimbing_1_id', 'pembimbing_2_id', 'penguji_1_id', 'penguji_2_id', 'jam_mulai', 'jam_selesai']) + ['tanggal' => $exam->tanggal->format('Y-m-d')];

            if ($req->jenis !== 'ganti_penguji') {
                $p1 = $allLecturers->get($exam->penguji_1_id);
                $p2 = $allLecturers->get($exam->penguji_2_id);
                $period = SchedulePeriod::find($exam->period_id);
                $after = [];
                for ($day = $period?->end_date->addDay(); $day && count($after) < 40; $day = $day->addDay()) {
                    if ($day->isWeekday()) {
                        foreach (SchedulePeriod::SESSIONS as [$mulai, $selesai]) {
                            $after[] = ['tanggal' => $day->format('Y-m-d'), 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];
                        }
                    }
                }
                $slots = collect(array_merge($period?->slots ?? [], $after))
                    ->unique(fn ($slot) => $slot['tanggal'].$slot['jam_mulai'])
                    ->filter(fn ($slot) => $slot['tanggal'] >= $today && ! ($slot['tanggal'] === $base['tanggal'] && $slot['jam_mulai'] === $base['jam_mulai'])
                        && ! ($slot['tanggal'] === $req->tanggal_usulan?->format('Y-m-d') && $slot['jam_mulai'] === $req->jam_mulai_usulan))
                    ->filter(fn ($slot) => ! $optimizer->conflicts(array_merge($base, $slot), $others)
                        && ! $optimizer->slotTaken(array_merge($base, $slot), $others)
                        && LecturerAvailability::isAvailableForSlot($p1?->ketersediaan_waktu, $slot)
                        && LecturerAvailability::isAvailableForSlot($p2?->ketersediaan_waktu, $slot))
                    ->sortBy(fn ($slot) => $slot['tanggal'].$slot['jam_mulai'])
                    ->take(5)->values()->all();

                return ['saranSlot' => $slots, 'saranPengganti' => []];
            }

            $slot = (int) $exam->penguji_1_id === (int) $req->diminta_oleh ? 'penguji_1_id' : 'penguji_2_id';
            $title = PengajuanJudul::where('mahasiswa_id', $exam->mahasiswa_id)->where('status', 'disetujui')->latest('id')->first();
            $periodLoads = collect($others)->where('period_id', $exam->period_id)->flatMap(fn ($row) => [$row['penguji_1_id'], $row['penguji_2_id']])->countBy();
            $examSlot = ['tanggal' => $base['tanggal'], 'jam_mulai' => $base['jam_mulai'], 'jam_selesai' => $base['jam_selesai']];
            $pool = $lecturers->filter(fn (User $lecturer) => ! $optimizer->conflicts(array_merge($base, [$slot => $lecturer->id]), $others) && $lecturer->id !== (int) $req->diminta_oleh
                && LecturerAvailability::isAvailableForSlot($lecturer->ketersediaan_waktu, $examSlot)
                && ($lecturer->kuota_menguji === null || $periodLoads->get($lecturer->id, 0) < $lecturer->kuota_menguji));
            $scores = $matcher->score([['pendaftaran_id' => 0, 'judul' => $title?->judul_ta, 'kbk' => $title?->bidang_penelitian]], $pool->map->only(['id', 'keahlian'])->all())[0] ?? [];
            $substitutes = $pool->map(fn (User $lecturer) => ['id' => $lecturer->id, 'nama' => $lecturer->name, 'skor' => (int) round(($scores[$lecturer->id] ?? 0) * 100)])
                ->sortByDesc('skor')->take(5)->values()->all();

            return ['saranSlot' => [], 'saranPengganti' => $substitutes];
        };
    }

    public function updateJudul(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak,revisi'],
            'catatan_kaprodi' => ['nullable', 'string'],
            'pembimbing_1_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', ['dosen', 'kaprodi', 'koordinator']);
                }),
            ],
            'pembimbing_2_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', ['dosen', 'kaprodi', 'koordinator']);
                }),
            ],
        ]);

        $judul = PengajuanJudul::findOrFail($id);
        $user = Auth::user();
        $p1 = array_key_exists('pembimbing_1_id', $validated) ? $validated['pembimbing_1_id'] : $judul->pembimbing_1_id;
        $p2 = array_key_exists('pembimbing_2_id', $validated) ? $validated['pembimbing_2_id'] : $judul->pembimbing_2_id;
        if ($p1 && $p1 === $p2) {
            throw ValidationException::withMessages(['pembimbing_2_id' => 'Pembimbing harus berbeda.']);
        }
        if ($judul->status === 'draft') {
            throw ValidationException::withMessages(['status' => 'Draft belum diajukan.']);
        }

        $isP1 = $user && $p1 && (int) $user->id === (int) $p1;
        $isP2 = $user && $p2 && (int) $user->id === (int) $p2;
        $isSupervisorReviewer = $isP1 || $isP2;

        $p1Status = $judul->pembimbing_1_status ?? ($p1 ? 'menunggu' : null);
        $p2Status = $judul->pembimbing_2_status ?? ($p2 ? 'menunggu' : null);

        $updateData = [
            'catatan_kaprodi' => $validated['catatan_kaprodi'] ?? null,
        ];
        if (array_key_exists('pembimbing_1_id', $validated)) {
            $updateData['pembimbing_1_id'] = $validated['pembimbing_1_id'];
        }
        if (array_key_exists('pembimbing_2_id', $validated)) {
            $updateData['pembimbing_2_id'] = $validated['pembimbing_2_id'];
        }

        if ($isSupervisorReviewer) {
            if ($isP1) {
                $p1Status = $validated['status'];
            }
            if ($isP2) {
                $p2Status = $validated['status'];
            }
            $updateData['pembimbing_1_status'] = $p1 ? $p1Status : null;
            $updateData['pembimbing_2_status'] = $p2 ? $p2Status : null;

            if ($validated['status'] === 'disetujui') {
                $allSupervisorsApproved = $p1Status === 'disetujui' && (! $p2 || $p2Status === 'disetujui');
                $updateData['status'] = $allSupervisorsApproved ? 'disetujui' : 'menunggu';
                $updateData['disetujui_oleh'] = $allSupervisorsApproved ? $user->id : null;
                $updateData['disetujui_at'] = $allSupervisorsApproved ? now() : null;
                $updateData['revisi_oleh_peran'] = null;
                $updateData['revisi_oleh_nama'] = null;
            } else {
                $updateData['status'] = $validated['status'];
                $updateData['disetujui_oleh'] = null;
                $updateData['disetujui_at'] = null;
                $updateData['revisi_oleh_peran'] = $isP1 ? 'Dosen Pembimbing 1' : 'Dosen Pembimbing 2';
                $updateData['revisi_oleh_nama'] = $user->name;
            }
        } else {
            $updateData['status'] = $validated['status'];
            $updateData['disetujui_oleh'] = $validated['status'] === 'disetujui' ? $user->id : null;
            $updateData['disetujui_at'] = $validated['status'] === 'disetujui' ? now() : null;
            if ($validated['status'] === 'disetujui') {
                $updateData['pembimbing_1_status'] = $p1 ? 'disetujui' : null;
                $updateData['pembimbing_2_status'] = $p2 ? 'disetujui' : null;
                $updateData['revisi_oleh_peran'] = null;
                $updateData['revisi_oleh_nama'] = null;
            } else {
                $updateData['revisi_oleh_peran'] = 'Koordinator TA / Kaprodi';
                $updateData['revisi_oleh_nama'] = $user?->name;
            }
        }

        $judul->update($updateData);

        // Notify student of title approval / revision / rejection
        $actorLabel = $isSupervisorReviewer
            ? (($isP1 ? 'Dosen Pembimbing 1' : 'Dosen Pembimbing 2')." ({$user->name})")
            : 'Koordinator TA';
        $notifMessage = match (true) {
            $updateData['status'] === 'disetujui' && $isSupervisorReviewer => $p2
                ? "Pengajuan judul TA Anda '{$judul->judul_ta}' telah disetujui oleh Dosen Pembimbing 1 dan Dosen Pembimbing 2."
                : "Pengajuan judul TA Anda '{$judul->judul_ta}' telah disetujui oleh {$actorLabel}.",
            $updateData['status'] === 'menunggu' && $isSupervisorReviewer => "Pengajuan judul TA Anda '{$judul->judul_ta}' telah disetujui oleh {$actorLabel}. Menunggu persetujuan ".($isP1 ? 'Dosen Pembimbing 2' : 'Dosen Pembimbing 1').'.',
            $validated['status'] === 'revisi' => "Pengajuan judul TA Anda '{$judul->judul_ta}' diminta revisi oleh {$actorLabel}.",
            $validated['status'] === 'ditolak' => "Pengajuan judul TA Anda '{$judul->judul_ta}' ditolak oleh {$actorLabel}.",
            default => "Pengajuan judul TA Anda '{$judul->judul_ta}' telah {$validated['status']} oleh {$actorLabel}.",
        };
        if (! empty($validated['catatan_kaprodi'])) {
            $notifMessage .= " Catatan: {$validated['catatan_kaprodi']}";
        }
        Notification::create([
            'user_id' => $judul->mahasiswa_id,
            'title' => 'Status Pengajuan Judul TA',
            'message' => $notifMessage,
            'type' => $updateData['status'] === 'disetujui' ? 'success' : ($updateData['status'] === 'menunggu' ? 'info' : 'warning'),
            'link' => '/pendaftaran/judul',
        ]);

        if (! empty($updateData['pembimbing_1_id'])) {
            Notification::create([
                'user_id' => $updateData['pembimbing_1_id'],
                'title' => 'Penugasan Pembimbing 1',
                'message' => "Anda telah ditugaskan sebagai Pembimbing 1 untuk mahasiswa {$judul->mahasiswa?->name} pada judul '{$judul->judul_ta}'.",
                'type' => 'info',
                'link' => '/dosen/bimbingan',
            ]);
        }
        if (! empty($updateData['pembimbing_2_id'])) {
            Notification::create([
                'user_id' => $updateData['pembimbing_2_id'],
                'title' => 'Penugasan Pembimbing 2',
                'message' => "Anda telah ditugaskan sebagai Pembimbing 2 untuk mahasiswa {$judul->mahasiswa?->name} pada judul '{$judul->judul_ta}'.",
                'type' => 'info',
                'link' => '/dosen/bimbingan',
            ]);
        }

        return redirect()->back()->with('success', 'Keputusan persetujuan judul berhasil disimpan!');
    }

    public function destroyJudul($id)
    {
        $judul = PengajuanJudul::findOrFail($id);
        $judul->delete();

        return redirect()->back()->with('success', 'Pengajuan judul berhasil dihapus!');
    }

    public function updateSempro(Request $request, $id)
    {
        return $this->handleAcademicReview(
            $request,
            PendaftaranSempro::findOrFail($id),
            'Seminar Proposal',
            '/pendaftaran/sempro'
        );
    }

    public function updateSidang(Request $request, $id)
    {
        return $this->handleAcademicReview(
            $request,
            PendaftaranSidang::findOrFail($id),
            'Sidang TA',
            '/pendaftaran/sidang'
        );
    }

    private function handleAcademicReview(Request $request, PendaftaranSempro|PendaftaranSidang $row, string $label, string $link)
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:menunggu,verifikasi_tendik,terjadwal,selesai,ditolak'],
            'status_akademik' => ['sometimes', 'in:menunggu,disetujui,revisi,ditolak'],
            'catatan_kaprodi' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);
        if (isset($validated['status']) && $validated['status'] !== $row->status) {
            throw ValidationException::withMessages(['status' => 'Status administrasi dan ujian bukan keputusan akademik.']);
        }
        if (in_array($row->status, ['terjadwal', 'selesai']) && isset($validated['status_akademik']) && $validated['status_akademik'] !== $row->status_akademik) {
            throw ValidationException::withMessages(['status_akademik' => 'Review jadwal aktif atau selesai tidak dapat diubah.']);
        }
        if (! array_key_exists('catatan_kaprodi', $validated) && array_key_exists('catatan', $validated)) {
            $validated['catatan_kaprodi'] = $validated['catatan'];
        }
        if (($validated['status_akademik'] ?? null) === 'ditolak' && trim((string) ($validated['catatan_kaprodi'] ?? '')) === '') {
            throw ValidationException::withMessages(['catatan_kaprodi' => 'Alasan penolakan wajib diisi.']);
        }
        if (($validated['status_akademik'] ?? null) === 'disetujui' && $row->status === 'ditolak') {
            throw ValidationException::withMessages(['status_akademik' => 'Berkas sudah ditolak oleh Tendik. Tunggu mahasiswa mengajukan ulang.']);
        }
        $row->update(array_intersect_key($validated, array_flip(['status_akademik', 'catatan_kaprodi'])));

        if (isset($validated['status_akademik'])) {
            $statusIndo = match ($validated['status_akademik']) {
                'disetujui' => 'disetujui',
                'revisi' => 'diminta revisi',
                'ditolak' => 'ditolak',
                default => $validated['status_akademik'],
            };
            Notification::create([
                'user_id' => $row->mahasiswa_id,
                'title' => "Tinjauan Akademik {$label}",
                'message' => "Status akademik pendaftaran {$label} Anda telah {$statusIndo} oleh Kaprodi."
                    .(! empty($validated['catatan_kaprodi']) ? " Catatan: {$validated['catatan_kaprodi']}" : ''),
                'type' => $validated['status_akademik'] === 'disetujui' ? 'success' : 'warning',
                'link' => $link,
            ]);
        }

        return redirect()->back()->with('success', 'Tinjauan akademik berhasil disimpan!');
    }
}
