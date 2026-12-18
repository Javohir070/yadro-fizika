<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Xodim yozadigan oylik xulosa. `davr` — Toshkent vaqti bo'yicha oy: "2026-12" */
class MonthlyReport extends Model
{
    protected $table = 'radiation_monthly_reports';

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
