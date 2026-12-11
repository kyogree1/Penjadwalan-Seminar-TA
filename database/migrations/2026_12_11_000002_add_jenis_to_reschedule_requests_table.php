<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reschedule_requests', function (Blueprint $table) {
            $table->enum('jenis', ['pindah_jadwal', 'ganti_penguji'])->default('pindah_jadwal')->after('diminta_oleh');
            $table->foreignId('penguji_pengganti_id')->nullable()->after('ruangan_usulan')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reschedule_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penguji_pengganti_id');
            $table->dropColumn('jenis');
        });
    }
};
