<?php

namespace App\Http\Controllers;

use App\Mail\PendingFeeReminder;
use Illuminate\Http\Request;
use App\Models\AddStudent;
use App\Models\Course;
use Illuminate\Support\Facades\Mail;
class pendingControler extends Controller
{
 public function show(Request $request)
{
    $courses = Course::all();

    // Start query
    $query = AddStudent::where('delete_status', 0)
                       ->where('remaining_fee', '>', 0); // Only students with pending fees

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
        $query->whereYear('created_at', $request->year);
    }

    // Final result
    $students = $query->orderBy('full_name', 'asc')->paginate(20);

    return view('pendings', compact('students', 'courses'));
}

    public function sendBulk(Request $request)
    {
        $emails = $request->input('emails', []);
        $count=0;
        foreach ($emails as $email) {
            $student = AddStudent::where('email', $email)->where('delete_status', 0)->first();

            if ($student && $student->remaining_fee > 0) {
                Mail::to($email)->send(new PendingFeeReminder($student));
            }
            $count++;
           
        }

        return back()->with('success', 'Emails sent to ' .$count.' students.');
    }


  
}
