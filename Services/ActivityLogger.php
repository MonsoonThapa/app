<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $action, string $description = null, string $performedBy = null)
    {
        Activity::create([
            'action' => $action,
            'description' => $description,
            'performed_by' => $performedBy ?? (Auth::check() ? Auth::user()->name : 'System'),
        ]);
    }
}
