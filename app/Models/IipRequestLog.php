<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IipRequestLog extends Model
{
    protected $table = 'iip_request_logs';

    protected $guarded = [];

    protected $casts = [
        'http_status' => 'integer',
        'duration_ms' => 'integer',
    ];
}
