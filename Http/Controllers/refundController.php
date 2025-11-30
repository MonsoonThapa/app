<?php

namespace App\Http\Controllers;

use App\Models\AddStudent;
use App\Models\Refund;
use App\Models\Course;
use App\Models\Fee;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class refundController extends Controller
{
    // Search student by unique ID for refund
    public function search(Request $request)
    {
        $query = $request->input('query');

        $student = AddStudent::where('unique_id', $query)
            ->where('delete_status',0)
          
            ->first();

        if ($student) {
            return redirect()->route('refund.show', $student->unique_id);
        }

        return redirect()->back()->with('error', 'No refund record found for "' . $query . '"');
    }

    // Show refund form for a student
    public function show($unique_id)
    {
        $student = AddStudent::where('unique_id', $unique_id)->firstOrFail();
        $courses = Course::all();

        $totalPaid = Fee::where('studentid', $unique_id)->sum('paid_amount');
        $totalRefunded = Refund::where('studentid', $unique_id)->sum('paid_amount');
        $feePayments = Fee::where('studentid', $unique_id)->orderBy('created_at', 'desc')->get();

        $remainingFee = $student->totalfee - $totalPaid;

        return view('refund-form', compact(
            'student',
            'courses',
            'totalPaid',
            'totalRefunded',
            'feePayments',
            'remainingFee'
        ));
    }

    // Store refund and update related records
    public function store(Request $request)
    {
        // Validate the request
        $request->validate([
            'studentid' => 'required|string',
            'paid_amount' => 'required|numeric',
            'inword' => 'required|string',
            'remark' => 'nullable|string',
            'modes' => 'required|string',
            'upload_user' => 'required|string',
        ]);

        // Generate a unique transaction ID
        $transactionId = strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6));

        // Store the refund record
        $refund =Refund::create([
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

        $studentid = $request->input('studentid');
      

    

 
        // Update student's remaining_fee to 0
        $student = AddStudent::where('unique_id', $studentid)->first();
        if ($student) {
            $student->remaining_fee = 0;
            $student->save();
        }

                ActivityLogger::log(
        'fee refunded',
        'Rs.' . $refund->paid_amount . ' was refunded of ' . $refund->studentid .'',
                $refund->upload_user,
    );


        return redirect()->back()->with('success', 'Refund record added with ID: ' . $transactionId);
    }
}
