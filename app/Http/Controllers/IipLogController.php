<?php

namespace App\Http\Controllers;

use App\Models\IipRequestLog;
use Illuminate\View\View;

class IipLogController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.iip-logs.index', [
            'logs' => IipRequestLog::query()->latest('id')->paginate(50),
        ]);
    }
}
