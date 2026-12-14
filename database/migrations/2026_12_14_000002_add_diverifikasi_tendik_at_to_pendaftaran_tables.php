<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pendaftaran_sempro', 'pendaftaran_sidang'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->timestamp('diverifikasi_tendik_at')->nullable()->after('status'));
            DB::table($table)
                ->where(fn ($q) => $q->where('status', 'verifikasi_tendik')
                    ->orWhere(fn ($q) => $q->whereIn('status', ['terjadwal', 'selesai'])->where('status_akademik', '!=', 'disetujui')))
                ->update(['diverifikasi_tendik_at' => DB::raw('updated_at')]);
        }
    }

    public function down(): void
    {
        foreach (['pendaftaran_sempro', 'pendaftaran_sidang'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('diverifikasi_tendik_at'));
        }
    }
};
