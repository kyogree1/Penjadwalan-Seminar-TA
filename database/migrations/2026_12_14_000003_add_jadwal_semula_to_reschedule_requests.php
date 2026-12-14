<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reschedule_requests', function (Blueprint $table) {
            $table->date('tanggal_semula')->nullable()->after('catatan');
            $table->time('jam_mulai_semula')->nullable()->after('tanggal_semula');
            $table->time('jam_selesai_semula')->nullable()->after('jam_mulai_semula');
        });
        DB::table('reschedule_requests')->where('status', '!=', 'disetujui')->orderBy('id')->each(function ($req) {
            $exam = DB::table('penjadwalan')->find($req->penjadwalan_id);
            DB::table('reschedule_requests')->where('id', $req->id)->update([
                'tanggal_semula' => $exam?->tanggal,
                'jam_mulai_semula' => $exam?->jam_mulai,
                'jam_selesai_semula' => $exam?->jam_selesai,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('reschedule_requests', fn (Blueprint $table) => $table->dropColumn(['tanggal_semula', 'jam_mulai_semula', 'jam_selesai_semula']));
    }
};
