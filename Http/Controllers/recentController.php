<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;

class recentController extends Controller
{
 public function fetchRecent(Request $request)
{
    $query = Activity::query()->latest();

    // 🔍 Unified search: search both action and performed_by
    if ($request->filled('search')) {
        $query->where(function ($q) use ($request) {
            $q->where('action', 'like', '%' . $request->search . '%')
              ->orWhere('performed_by', 'like', '%' . $request->search . '%');
        });
    }

    // 📅 Year filter
    if ($request->filled('year')) {
        $query->whereYear('created_at', $request->year);
    }

    $recents = $query->paginate(30);

    return view('recents', compact('recents'));
}

public function latestRecentsJson()
{
    $recents = Activity::latest()->take(4)->get();

    return response()->json($recents);
}



}
