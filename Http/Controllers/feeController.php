<?php

namespace App\Http\Controllers;

use App\Mail\Feepayment;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\AddStudent;
use App\Models\Refund;
use App\Models\Fee;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

use App\Mail\UserNotificationMail;
use Log;

class feeController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'studentid' => 'required|string',
            'paid_amount' => 'required|numeric',
            'inword' => 'required|string',
            'remark' => 'nullable|string',
            'modes' => 'required|string',
            'upload_user' => 'required|string',
            'email' => 'required|email', // ensure email is present
        ]);

        $transactionId = strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6));

        // Store new fee record
        $feedetails = Fee::create([
            'transaction_id' => $transactionId,
            'studentid' => $request->studentid,
            'paid_amount' => $request->paid_amount,
            'inword' => Str::title($request->inword),
            'remark' => $request->remark,
            'modes' => $request->modes,
            'upload_user' => $request->upload_user,
            'delete_user' => null,
            'delete_status' => false,
        ]);

        // Get student record
        $student = AddStudent::where('unique_id', $request->studentid)->first();

        if ($student) {
            // Sum all paid amounts for this student
            $totalPaid = Fee::where('studentid', $request->studentid)
                ->where('delete_status', 0)
                ->sum('paid_amount');

            // Calculate remaining fee
            $remainingFee = (float) $student->totalfee - (float) $totalPaid;

            // Update student remaining fee
            $student->remaining_fee = $remainingFee;
            $student->save();
        }
            ActivityLogger::log(
        'fee paid',
        'Rs.' . $feedetails->paid_amount . ' was paid by ' . $feedetails->studentid .'',
                $feedetails->upload_user,
    );


        return back()->with('success', 'Student added successfully with ID: ' . $transactionId);


    }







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
                    ->orWhere('remaining_fee', 'like', '%' . $search . '%')
                    ->orWhere('course', 'like', '%' . $search . '%')
                    ->orWhere('totalfee', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }

        // Add condition for remaining fee greater than zero
        $query->where('remaining_fee', '>', 0);

        $students = $query->latest()->paginate(30);


        // Get total paid per student in a single query
        $paidSums = Fee::select('studentid', \DB::raw('SUM(paid_amount) as total_paid'))
            ->groupBy('studentid')
            ->pluck('total_paid', 'studentid');

        return view('feelist', compact('students', 'courses', 'paidSums'));
    }
    public function show($unique_id)
    {
        $student = AddStudent::where('unique_id', $unique_id)->firstOrFail();
        $courses = Course::all();

        // Sum of all paid_amount where unique_id matches
        $totalPaid = Fee::where('studentid', $unique_id)->sum('paid_amount');
        $feePayments = Fee::where('studentid', $unique_id)->orderBy('created_at', 'desc')->get();
        $remainingFee = $student->totalfee - $totalPaid;
        $totalRefunded = Refund::where('studentid', $unique_id)->sum('paid_amount');

        return view('feeprofile', compact(
            'student',
            'courses',
            'totalPaid',
            'feePayments',
            'remainingFee',
            'totalRefunded'
        ));
    }


    public function getTransactionCount()
    {
        // Get all transactions with delete_status = 0
        $transactions = Fee::where('delete_status', 0)->get();

        // Count them
        $count = $transactions->count();

        return response()->json([
            'success' => true,
            'count' => $count,
            'transactions' => $transactions
        ]);
    }




}
