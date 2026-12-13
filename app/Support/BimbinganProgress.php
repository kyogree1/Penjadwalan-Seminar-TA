<?php

namespace App\Support;

use App\Models\Bimbingan;
use App\Models\PendaftaranSempro;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;

class BimbinganProgress
{
    public const REQUIRED_PER_SUPERVISOR = 5;

    public static function isSemproCompleted(int $studentId): bool
    {
        $sempro = PendaftaranSempro::where('mahasiswa_id', $studentId)
            ->latest('id')
            ->first();

        if ($sempro && $sempro->status === 'selesai') {
            return true;
        }

        return Penjadwalan::where('mahasiswa_id', $studentId)
            ->where('tipe', 'sempro')
            ->where('status', 'selesai')
            ->exists();
    }

    public static function currentTahap(int $studentId): string
    {
        return self::isSemproCompleted($studentId) ? 'sidang' : 'sempro';
    }

    /**
     * Compute per-supervisor approved bimbingan progress for Sempro and Sidang TA.
     */
    public static function forStudent(int $studentId): array
    {
        $semproSelesai = self::isSemproCompleted($studentId);
        $currentTahap = $semproSelesai ? 'sidang' : 'sempro';

        $approvedJudul = PengajuanJudul::with(['pembimbing1:id,name', 'pembimbing2:id,name'])
            ->where('mahasiswa_id', $studentId)
            ->where('status', 'disetujui')
            ->latest('id')
            ->first();

        $supervisors = [];
        if ($approvedJudul?->pembimbing1) {
            $supervisors[] = [
                'id' => $approvedJudul->pembimbing1->id,
                'role' => 'Pembimbing 1',
                'nama' => $approvedJudul->pembimbing1->name,
            ];
        }
        if ($approvedJudul?->pembimbing2) {
            $supervisors[] = [
                'id' => $approvedJudul->pembimbing2->id,
                'role' => 'Pembimbing 2',
                'nama' => $approvedJudul->pembimbing2->name,
            ];
        }

        $approvedLogs = Bimbingan::where('mahasiswa_id', $studentId)
            ->where('status', 'delivered')
            ->get(['dosen_id', 'tahap']);

        $rows = [];
        foreach ($supervisors as $sup) {
            $forDosen = $approvedLogs->where('dosen_id', $sup['id']);
            $semproCount = $forDosen->filter(fn ($b) => ($b->tahap ?? 'sempro') === 'sempro')->count();
            $sidangCount = $forDosen->filter(fn ($b) => $b->tahap === 'sidang')->count();
            $currentCount = $currentTahap === 'sidang' ? $sidangCount : $semproCount;

            $rows[] = [
                'id' => $sup['id'],
                'role' => $sup['role'],
                'nama' => $sup['nama'],
                'sempro_count' => $semproCount,
                'sidang_count' => $sidangCount,
                'current_count' => $currentCount,
                'sempro_met' => $semproCount >= self::REQUIRED_PER_SUPERVISOR,
                'sidang_met' => $sidangCount >= self::REQUIRED_PER_SUPERVISOR,
            ];
        }

        $hasSupervisors = count($rows) > 0;

        return [
            'required' => self::REQUIRED_PER_SUPERVISOR,
            'has_supervisors' => $hasSupervisors,
            'current_tahap' => $currentTahap,
            'sempro_selesai' => $semproSelesai,
            'supervisors' => $rows,
            'sempro_ready' => $hasSupervisors && collect($rows)->every(fn ($r) => $r['sempro_met']),
            'sidang_ready' => $hasSupervisors && collect($rows)->every(fn ($r) => $r['sidang_met']),
        ];
    }
}
