<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleRequest extends Model
{
    use HasFactory;

    protected $table = 'reschedule_requests';

    protected $fillable = [
        'penjadwalan_id',
        'diminta_oleh',
        'jenis',
        'alasan',
        'catatan',
        'tanggal_semula',
        'jam_mulai_semula',
        'jam_selesai_semula',
        'tanggal_usulan',
        'jam_mulai_usulan',
        'jam_selesai_usulan',
        'ruangan_usulan',
        'penguji_pengganti_id',
        'status',
        'catatan_kaprodi',
        'diputuskan_oleh',
        'diputuskan_at',
    ];

    protected $casts = [
        'tanggal_usulan' => 'date',
        'tanggal_semula' => 'date',
        'diputuskan_at' => 'datetime',
    ];

    /** @return BelongsTo<Penjadwalan, $this> */
    public function penjadwalan(): BelongsTo
    {
        return $this->belongsTo(Penjadwalan::class, 'penjadwalan_id');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh');
    }

    public function pengujiPengganti(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_pengganti_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
