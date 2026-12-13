<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanJudul extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_judul';

    protected $fillable = [
        'mahasiswa_id',
        'judul_ta',
        'bidang_penelitian',
        'abstrak',
        'pembimbing_1_id',
        'pembimbing_1_status',
        'pembimbing_2_id',
        'pembimbing_2_status',
        'telah_konsultasi',
        'status',
        'catatan_kaprodi',
        'revisi_oleh_peran',
        'revisi_oleh_nama',
        'disetujui_oleh',
        'disetujui_at',
    ];

    protected $casts = [
        'telah_konsultasi' => 'boolean',
        'disetujui_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_2_id');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
