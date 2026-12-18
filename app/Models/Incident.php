<?php

namespace App\Models;

use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'boshlangan_vaqt' => 'datetime',
        'tugagan_vaqt' => 'datetime',
        'xavf_darajasi_kodi' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('tugagan_vaqt');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getXavfDarajasiAttribute(): ?string
    {
        return RadiationCatalogs::XAVF_DARAJASI[$this->xavf_darajasi_kodi] ?? null;
    }

    /** IIP javobidagi avariya holati maydonlari (TY 6.2). Xabar berilgan tashkilotlar egovga berilmaydi. */
    public function iipFields(): array
    {
        return [
            'id' => $this->id,
            'xavf_darajasi_kodi' => $this->xavf_darajasi_kodi,
            'xavf_darajasi' => $this->xavf_darajasi,
            'obyekt' => $this->obyekt,
            'boshlangan_vaqt' => LocalTime::format($this->boshlangan_vaqt, 'Y-m-d H:i:s'),
            'tavsif' => $this->tavsif,
            'korilgan_choralar' => $this->korilgan_choralar,
        ];
    }

    public function isActive(): bool
    {
        return $this->tugagan_vaqt === null;
    }
}
