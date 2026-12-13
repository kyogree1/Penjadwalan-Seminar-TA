<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_periods', function (Blueprint $table) {
            $table->date('tutup_pendaftaran')->nullable()->after('capacity');
        });
    }

    public function down(): void
    {
        Schema::table('schedule_periods', function (Blueprint $table) {
            $table->dropColumn('tutup_pendaftaran');
        });
    }
};
