<?php

namespace App\Http\Controllers;
use App\Mail\PendingFeeReminder;
use App\Models\AddStudent;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Refund;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class viewstudentsController extends Controller
{


    public function send(Request $request)
    {
        $courses = Course::all();

        $query = AddStudent::where('delete_status', 0);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('unique_id', 'like', '%' . $search . '%')
                    ->orWhere('dob', 'like', '%' . $search . '%')
                    ->orWhere('gender', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhere('phoneno', 'like', '%' . $search . '%')
                    ->orWhere('course', 'like', '%' . $search . '%')
                    ->orWhere('remaining_fee', 'like', '%' . $search . '%')
                    ->orWhere('totalfee', 'like', '%' . $search . '%');
            });
        }

        // Year filter
        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }

        $students = $query->latest()->paginate(30);


        return view('view_students', compact('students', 'courses'));
    }

    public function show($unique_id)
    {
        $student = AddStudent::where('unique_id', $unique_id)->firstOrFail();

        $courses = Course::all(); // fetch all courses
        $totalPaid = Fee::where('studentid', $unique_id)->sum('paid_amount');
        $totalRefunded = Refund::where('studentid', $unique_id)->sum('paid_amount');
        $feePayments = Fee::where('studentid', $unique_id)->orderBy('created_at', 'desc')->get();
        $remainingFee = $student->totalfee - $totalPaid;
        return view('indi_students', compact('student', 'courses', 'totalPaid', 'feePayments', 'remainingFee','totalRefunded'));
    }
    public function send_indi(Request $request)
    {
        $email = $request->input('emails'); // singular

        $student = AddStudent::where('email', $email)->where('delete_status', 0)->first();

        if ($student && $student->remaining_fee > 0) {
            Mail::to($email)->send(new PendingFeeReminder($student));
        }

        return back()->with('success', 'Email sent to student.');
    }




}
