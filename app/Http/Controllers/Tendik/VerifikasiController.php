<?php

namespace App\Http\Controllers\Tendik;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiController extends Controller
{
    public function index(): Response
    {
        $semproList = PendaftaranSempro::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->latest()
            ->get();

        $sidangList = PendaftaranSidang::with('mahasiswa:id,name,username,nim_nip,prodi')
            ->latest()
            ->get();

        return Inertia::render('Tendik/Verifikasi', [
            'pengajuan' => $semproList->map(fn ($row) => $this->serialize($row, 'sempro'))
                ->concat($sidangList->map(fn ($row) => $this->serialize($row, 'sidang')))->values(),
        ]);
    }

    private function serialize(PendaftaranSempro|PendaftaranSidang $row, string $type): array
    {
        $fields = $type === 'sempro'
            ? ['lembar_kehadiran_file' => 'Lembar Kehadiran', 'proposal_file' => 'Proposal', 'turnitin_file' => 'Turnitin', 'iaet_file' => 'Skor IAET']
            : ['skor_iaet_file' => 'Skor IAET', 'draft_laporan_file' => 'Draft Laporan', 'turnitin_file' => 'Turnitin'];

        $byTendik = $row->diverifikasi_tendik_at !== null;
        $byKoor = $row->status_akademik === 'disetujui';
        $validatorLabel = match (true) {
            $byTendik && $byKoor => 'Tendik & Kaprodi',
            $byTendik => 'Tendik',
            $byKoor => 'Kaprodi',
            default => null,
        };

        $rejectedByTendik = $row->status === 'ditolak';
        $rejectedByKoor = $row->status_akademik === 'ditolak';
        $rejectionActor = match (true) {
            $rejectedByTendik && $rejectedByKoor => 'Tendik & Kaprodi',
            $rejectedByTendik => 'Tendik',
            $rejectedByKoor => 'Kaprodi',
            default => null,
        };

        return [
            'id' => $row->id,
            'tipe' => $type,
            'nama' => $row->mahasiswa?->name,
            'nim' => $row->mahasiswa?->nim_nip,
            'judul' => $row->judul_ta,
            'tanggalDaftar' => $row->created_at?->toISOString(),
            'status' => $row->status,
            'status_akademik' => $row->status_akademik,
            'validator_label' => $validatorLabel,
            'rejection_actor' => $rejectionActor,
            'catatan' => $row->catatan,
            'catatan_kaprodi' => $row->catatan_kaprodi,
            'dokumen' => collect($fields)->map(fn ($label, $field) => [
                'label' => $label,
                'path' => $row->{$field},
                'url' => $row->{$field} ? "/dokumen/{$type}/{$row->id}/{$field}" : null,
                'skor' => str_contains($field, 'iaet') ? $row->skor_iaet : null,
            ])->values()->all(),
        ];
    }

    public function verifySempro(Request $request, $id)
    {
        return $this->verifyRegistration(
            $request,
            PendaftaranSempro::findOrFail($id),
            'Seminar Proposal',
            '/pendaftaran/sempro'
        );
    }

    public function verifySidang(Request $request, $id)
    {
        return $this->verifyRegistration(
            $request,
            PendaftaranSidang::findOrFail($id),
            'Sidang TA',
            '/pendaftaran/sidang'
        );
    }

    private function verifyRegistration(Request $request, PendaftaranSempro|PendaftaranSidang $row, string $label, string $link)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:verifikasi_tendik,ditolak,menunggu'],
            'catatan' => ['nullable', 'string'],
        ]);

        if (in_array($row->status, ['terjadwal', 'selesai'])) {
            throw ValidationException::withMessages(['status' => 'Pendaftaran terjadwal atau selesai tidak dapat diverifikasi ulang.']);
        }
        if ($validated['status'] === 'ditolak' && trim((string) ($validated['catatan'] ?? '')) === '') {
            throw ValidationException::withMessages(['catatan' => 'Alasan penolakan wajib diisi.']);
        }
        if ($validated['status'] === 'verifikasi_tendik' && $row->status_akademik === 'ditolak') {
            throw ValidationException::withMessages(['status' => 'Berkas sudah ditolak oleh Kaprodi. Tunggu mahasiswa mengajukan ulang.']);
        }
        if ($row->status_akademik === 'disetujui') {
            throw ValidationException::withMessages(['status' => 'Berkas sudah disetujui Kaprodi dan tidak dapat diubah Tendik.']);
        }

        $row->update([...$validated, 'diverifikasi_tendik_at' => $validated['status'] === 'verifikasi_tendik' ? now() : null]);

        $statusLabel = match ($validated['status']) {
            'verifikasi_tendik' => 'diverifikasi dan dinyatakan lengkap oleh Tendik',
            'ditolak' => 'ditolak oleh Tendik',
            default => 'berstatus menunggu verifikasi',
        };
        Notification::create([
            'user_id' => $row->mahasiswa_id,
            'title' => "Verifikasi Berkas {$label}",
            'message' => "Berkas pendaftaran {$label} Anda {$statusLabel}.".(! empty($validated['catatan']) ? " Catatan: {$validated['catatan']}" : ''),
            'type' => $validated['status'] === 'ditolak' ? 'warning' : 'info',
            'link' => $link,
        ]);

        return redirect()->back()->with('success', "Verifikasi berkas {$label} berhasil disimpan!");
    }
}
