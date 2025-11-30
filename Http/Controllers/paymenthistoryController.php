<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AddStudent;
use App\Models\Fee;
use App\Models\Course;

class paymenthistoryController extends Controller
{

    public function send(Request $request)
    {


     
         Fee::where('delete_status', '!=', 1)->update(['delete_status' =>1]);
   $query = Fee::where('paid_amount', '>', 0);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', '%' . $search . '%');
                    
                   
                    
            });
        }

        // Year filter
        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }
        // Get total paid per student in a single query
        $paidSums = Fee::select('studentid', \DB::raw('SUM(paid_amount) as total_paid'))
            ->groupBy('studentid')
            ->pluck('total_paid', 'studentid');

            $fees = $query->latest()->paginate(30);

        return view('paymenthistory', compact('paidSums', 'fees'));
    }

    public function show($unique_id)
    {
        // Get the student (with delete_status = 0) or fail
        $student = AddStudent::where('unique_id', $unique_id)
            ->where('delete_status', 0)
            ->firstOrFail();

        // Get all related transactions for this student
        $transactions = Fee::where('studentid', $unique_id)
            ->orderBy('created_at', 'desc')
            ->paginate(40);

        return view('detail_history', compact('student', 'transactions'));
    }
}
