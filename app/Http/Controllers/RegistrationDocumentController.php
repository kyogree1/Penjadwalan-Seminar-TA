<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Dosen\ExamDocumentController;
use App\Models\PendaftaranSempro;
use App\Models\PendaftaranSidang;
use App\Models\PengajuanJudul;
use App\Models\Penjadwalan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RegistrationDocumentController extends Controller
{
    public function __invoke(Request $request, string $tipe, int $id, string $field)
    {
        abort_unless(in_array($tipe, ['sempro', 'sidang'], true), 404);
        $fields = ExamDocumentController::fields($tipe);
        abort_unless(in_array($field, $fields, true), 404);

        $model = $tipe === 'sempro' ? PendaftaranSempro::class : PendaftaranSidang::class;
        $registration = $model::findOrFail($id);

        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canAccess($user, $registration, $tipe), 403);

        $path = $registration->{$field};
        abort_unless(
            is_string($path)
            && str_starts_with($path, "dokumen/{$tipe}/{$registration->mahasiswa_id}/")
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\'),
            404,
        );

        $disk = Storage::disk('local')->exists($path)
            ? 'local'
            : (Storage::disk('public')->exists($path) ? 'public' : null);

        abort_if($disk === null, 404);

        return Storage::disk($disk)->response($path, $field.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
        ]);
    }

    private function canAccess(User $user, PendaftaranSempro|PendaftaranSidang $registration, string $tipe): bool
    {
        if ($user->id === $registration->mahasiswa_id) {
            return true;
        }

        if (in_array($user->role, ['tendik', 'kaprodi', 'koordinator'], true)) {
            return true;
        }

        if ($user->role !== 'dosen') {
            return false;
        }

        $isSupervisor = PengajuanJudul::where('mahasiswa_id', $registration->mahasiswa_id)
            ->where(function ($q) use ($user) {
                $q->where('pembimbing_1_id', $user->id)
                    ->orWhere('pembimbing_2_id', $user->id);
            })
            ->exists();

        if ($isSupervisor) {
            return true;
        }

        return Penjadwalan::where('tipe', $tipe)
            ->where('pendaftaran_id', $registration->id)
            ->where(function ($q) use ($user) {
                $q->where('penguji_1_id', $user->id)
                    ->orWhere('penguji_2_id', $user->id)
                    ->orWhere('pembimbing_1_id', $user->id)
                    ->orWhere('pembimbing_2_id', $user->id);
            })
            ->exists();
    }
}
