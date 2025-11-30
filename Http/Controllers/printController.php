<?php

namespace App\Http\Controllers;

use App\Models\AddStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class printController extends Controller
{


    public function studentsList(Request $request)
    {
        $year = $request->input('year');

        $students = AddStudent::select(
            'id',
            'unique_id',
            'full_name',
            'email',
            'dob',
            'gender',
            'address',
            'phoneno',
            'remaining_fee',
            'course',
            'totalfee',
            'created_at'
        )
            ->when($year, function ($query) use ($year) {
                $query->whereYear('created_at', $year);
            })
           
            ->orderBy('totalfee', 'asc')
            ->get();

        // Fetch distinct years for dropdown
        $years = AddStudent::selectRaw('YEAR(created_at) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        return view('studentslists', compact('students', 'years', 'year'));
    }


    public function studentsWithPendingFees(Request $request)
{
    $year = $request->input('year');

    $students = AddStudent::select(
        'id',
        'unique_id',
        'full_name',
        'email',
        'dob',
        'gender',
        'address',
        'phoneno',
        'remaining_fee',
        'course',
        'totalfee',
        'created_at'
    )
        ->where('delete_status', 0)
        ->where('remaining_fee', '>', 0)
        ->when($year, function ($query) use ($year) {
            $query->whereYear('created_at', $year);
        })
        ->orderBy('totalfee', 'asc')
        ->get();

    // Get list of distinct years for dropdown
    $years = AddStudent::selectRaw('YEAR(created_at) as year')
        ->distinct()
        ->orderByDesc('year')
        ->pluck('year');

    return view('student_pending_fees', compact('students', 'years', 'year'));
}

}
