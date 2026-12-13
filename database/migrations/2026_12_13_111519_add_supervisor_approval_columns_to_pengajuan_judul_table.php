<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengajuan_judul', function (Blueprint $table) {
            $table->string('pembimbing_1_status', 30)->nullable()->after('pembimbing_1_id');
            $table->string('pembimbing_2_status', 30)->nullable()->after('pembimbing_2_id');
            $table->string('revisi_oleh_peran', 100)->nullable()->after('catatan_kaprodi');
            $table->string('revisi_oleh_nama', 150)->nullable()->after('revisi_oleh_peran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengajuan_judul', function (Blueprint $table) {
            $table->dropColumn([
                'pembimbing_1_status',
                'pembimbing_2_status',
                'revisi_oleh_peran',
                'revisi_oleh_nama',
            ]);
        });
    }
};
