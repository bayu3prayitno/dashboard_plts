<?php

namespace App\Models;

use App\Support\SettingsCache;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

#[Fillable(['device_id', 'packet_no', 'temperature', 'voltage', 'current', 'power', 'irradiance', 'rssi', 'snr', 'packet_loss', 'recorded_at'])]
class Measurement extends Model
{
    /** Tabel ini hanya punya created_at (tidak ada updated_at sesuai ERD). */
    public const UPDATED_AT = null;

    public const VISIBLE_FROM_SETTING = 'measurement_visible_from';

    public const VISIBLE_FROM_FILE = 'measurement-visible-from.txt';

    public const VISIBILITY_TIMEZONE = 'Asia/Jakarta';

    public static function visibleFrom(): string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::VISIBLE_FROM_FILE)) {
            return SettingsCache::get(self::VISIBLE_FROM_SETTING, '') ?? '';
        }

        $from = trim($disk->get(self::VISIBLE_FROM_FILE) ?? '');
        if ($from === 'off') {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $from, new DateTimeZone(self::VISIBILITY_TIMEZONE));
        if ($date === false || $date->format('Y-m-d H:i') !== $from) {
            throw new UnexpectedValueException('Konfigurasi waktu mulai data sensor tidak valid.');
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function scopeVisible(Builder $query, ?string $from = null): Builder
    {
        $from ??= self::visibleFrom();

        return $from === '' ? $query : $query->where('measurements.recorded_at', '>=', $from);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'voltage' => 'decimal:2',
            'current' => 'decimal:2',
            'power' => 'decimal:2',
            'irradiance' => 'decimal:2',
            'snr' => 'decimal:2',
            'packet_loss' => 'decimal:2',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
