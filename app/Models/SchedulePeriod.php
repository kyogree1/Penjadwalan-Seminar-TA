<?php

namespace App\Models;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SchedulePeriod extends Model
{
    public const SESSIONS = [['08:00:00', '10:00:00'], ['10:20:00', '12:20:00'], ['13:15:00', '15:15:00'], ['16:10:00', '18:10:00']];

    protected $fillable = [
        'name',
        'tipe',
        'semester',
        'prodi',
        'gelombang',
        'capacity',
        'tutup_pendaftaran',
        'start_date',
        'end_date',
        'slots',
        'is_open',
        'is_published',
        'google_calendar_synced',
        'google_calendar_synced_at',
    ];

    protected $casts = [
        'slots' => 'array',
        'is_open' => 'boolean',
        'is_published' => 'boolean',
        'google_calendar_synced' => 'boolean',
        'google_calendar_synced_at' => 'datetime',
        'tutup_pendaftaran' => 'date:Y-m-d',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    public function pendaftaranTerbuka(): bool
    {
        return $this->is_open && (! $this->tutup_pendaftaran || $this->tutup_pendaftaran->toDateString() >= now()->toDateString());
    }

    /** @param array<string, mixed> $slot */
    public function allowsSlot(array $slot, bool $move = false): bool
    {
        $slot = ['tanggal' => $slot['tanggal'], 'jam_mulai' => $slot['jam_mulai'], 'jam_selesai' => $slot['jam_selesai']];
        if (in_array($slot, $this->slots ?? [])) {
            return true;
        }

        return $move
            && $slot['tanggal'] > $this->end_date->format('Y-m-d')
            && Carbon::parse($slot['tanggal'])->isWeekday()
            && in_array([$slot['jam_mulai'], $slot['jam_selesai']], self::SESSIONS);
    }

    public static function whereTerbuka(Builder $query): Builder
    {
        return $query->where('is_open', true)->where(fn ($q) => $q->whereNull('tutup_pendaftaran')->orWhereDate('tutup_pendaftaran', '>=', now()->toDateString()));
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return self::whereTerbuka($query);
    }

    public function penjadwalan()
    {
        return $this->hasMany(Penjadwalan::class, 'period_id');
    }
}
