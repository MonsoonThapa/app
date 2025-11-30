<?php

namespace App\Http\Controllers;

use App\Mail\VisitorAdded;
use App\Models\DocProfile;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Visitor;
use App\Models\AddStudent;
use Illuminate\Support\Facades\Mail;

use Illuminate\Support\Facades\Http;

class visitorController extends Controller
{

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'course' => 'nullable|string|max:255',
            'remark' => 'nullable|string',
            'mode' => 'required|in:online,offline',
            'uploaded_by' => 'required|string|max:40',
            'edited_by' => 'nullable|string|max:40',
        ]);

        $visitor = Visitor::create([
            'name' => $request->name,
            'address' => $request->address,
            'phone' => $request->phone,
            'purpose' => $request->purpose,
            'course' => $request->course,
            'remark' => $request->remark,
            'mode' => $request->mode,
            'uploaded_by' => $request->uploaded_by,
            'edited_by' => $request->edited_by,
        ]);

        ActivityLogger::log(
            'add visitor',
            'Visitor ' . $visitor->full_name . ' was added.'
        );
        return redirect()->back()->with('success', 'Visitor added successfully!');
    }


    public function send(Request $request)
    {
        $query = Visitor::query()->where('delete_status', 0);


        // Search filter: assuming you want to search visitor's name or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('course', 'like', "%{$search}%")
                    ->orWhere('remark', 'like', "%{$search}%")
                    ->orWhere('mode', 'like', "%{$search}%")
                    ->orWhere('uploaded_by', 'like', "%{$search}%")
                    ->orWhere('edited_by', 'like', "%{$search}%");
            });
        }

        // Filter by year of creation (created_at)
        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }

        // Get paginated results and append query params for pagination links
        $visitors = $query->latest()->paginate(30)->appends($request->except('page'));

        $courses = Course::all();


        return view('visitors', compact('courses', 'visitors'));
    }

    public function destroy(Request $request)
    {
        // Get visitor ID from form input
        $visitor = Visitor::findOrFail($request->visitor_id);

        // Update soft delete status and edited_by from form input or fallback
        $visitor->delete_status = 1;
        $visitor->edited_by = $request->edited_by ?? auth()->user()->name;

        $visitor->save();
           ActivityLogger::log(
            'delete visitor',
            'Visitor ' . $visitor->full_name . ' was deleted.'
        );

        return redirect()->back()->with('success', 'Visitor deleted  successfully.');
    }




    public function update(Request $request, $id)
    {
        // Validate the incoming request data
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'course' => 'nullable|string|max:255',
            'editaddress' => 'nullable|string|max:255',
            'editremarks' => 'nullable|string|max:500',
            'mode' => 'required|string|in:online,offline',
            'edited_by' => 'required|string|max:40',
            'uploaded_by' => 'required|string|max:40',
        ]);

        // Find the visitor by ID
        $visitor = Visitor::findOrFail($id);

        // Update the visitor
        $visitor->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'course' => $request->course,
            'address' => $request->editaddress,
            'remark' => $request->editremarks,
            'mode' => $request->mode,
            'uploaded_by' => $request->uploaded_by,
            'edited_by' => $request->edited_by,
        ]);
   ActivityLogger::log(
            'edit visitor',
            'Visitor ' . $visitor->full_name . ' was edited.'
        );
        return redirect()->back()->with('success', 'Visitor updated successfully!');
    }




}
