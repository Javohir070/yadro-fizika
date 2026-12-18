<?php

namespace App\Models;

use App\Support\RadiationCatalogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'olchangan_vaqt' => 'datetime',
        'qiymat' => 'float',
        'ogohlantirish_darajasi' => 'float',
        'nazorat_darajasi' => 'float',
        'holat_kodi' => 'integer',
    ];

    public function point(): BelongsTo
    {
        return $this->belongsTo(MonitoringPoint::class, 'monitoring_point_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getHolatAttribute(): ?string
    {
        return RadiationCatalogs::OLCHOV_HOLATI[$this->holat_kodi] ?? null;
    }

    public function getXizmatNomiAttribute(): ?string
    {
        return RadiationCatalogs::XIZMAT[$this->xizmat] ?? null;
    }
}
