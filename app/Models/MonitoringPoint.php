<?php

namespace App\Models;

use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MonitoringPoint extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'ogohlantirish_darajasi' => 'float',
        'nazorat_darajasi' => 'float',
        'faol' => 'boolean',
    ];

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    public function latestMeasurement(): HasOne
    {
        return $this->hasOne(Measurement::class)->ofMany('olchangan_vaqt', 'max');
    }

    /** Hisobot oylik: `shu_oy_soni` — shu oy (Toshkent vaqti bilan) kiritilgan o'lchovlar soni */
    public function scopeWithThisMonthCount(Builder $query): void
    {
        $query->withCount(['measurements as shu_oy_soni' => fn (Builder $measurements) => $measurements
            ->where('olchangan_vaqt', '>=', LocalTime::toApp(LocalTime::now()->startOfMonth()))]);
    }

    public function getOlchovTuriNomiAttribute(): ?string
    {
        return RadiationCatalogs::olchovTuriNomi($this->olchov_turi);
    }

    public function hasThresholds(): bool
    {
        return $this->ogohlantirish_darajasi !== null || $this->nazorat_darajasi !== null;
    }
}
