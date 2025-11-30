<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AddStudent;
use App\Models\Course;
use App\Models\Fee;
use App\Services\ActivityLogger;
use App\Jobs\SendStudentAddedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Mail\StudentAddedMail;
use Illuminate\Support\Facades\Mail;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Log;


class AddStudentController extends Controller
{

public function store(Request $request)
{
    $request->validate([
        'full_name' => 'required|string|max:255',
        'email' => 'required|email|unique:addstudents,email',
        'dob' => 'required|date',
        'gender' => 'required|in:male,female,other',
        'address' => 'required|string',
        'phoneno' => 'required|string',
        'remaining_fee' => 'nullable|numeric',
        'photo_pp' => 'nullable|image|max:2048',
        'form_front' => 'nullable|image|max:2048',
        'back_front' => 'nullable|image|max:2048',
        'course' => 'required|string',
        'totalfee' => 'required|numeric',
        'uploaded_by' => 'required|string|max:34',
        'edited_by' => 'nullable|string|max:34',
    ]);

    // 🔢 Generate Unique ID
    $year = now()->year;
    $lastStudent = AddStudent::whereYear('created_at', $year)->orderBy('id', 'desc')->first();
    $serial = $lastStudent ? ((int) substr($lastStudent->unique_id, 5, 4)) + 1 : 1;
    $lastLetter = $lastStudent ? substr($lastStudent->unique_id, -1) : 'A';
    $nextLetter = $lastLetter === 'Z' ? 'A' : chr(ord($lastLetter) + 1);
    $unique_id = $year . '-' . str_pad($serial, 4, '0', STR_PAD_LEFT) . $nextLetter;

    // 🖼️ Compress and store images
    $manager = new ImageManager(new Driver());

    $compressAndStore = function ($file, $pathPrefix) use ($manager) {
        if (!$file) return null;
        $image = $manager->read($file->getPathname());
        if ($image->width() > 800) {
            $image->resize(800, null); // maintain aspect ratio
        }
        $compressed = $image->toJpeg(75);
        $filename = uniqid($pathPrefix . '_') . '.jpg';
        $path = 'uploads/' . $pathPrefix . '/' . $filename;
        \Storage::disk('public')->put($path, (string) $compressed);
        return $path;
    };

    $photo_pp = $compressAndStore($request->file('photo_pp'), 'photos');
    $form_front = $compressAndStore($request->file('form_front'), 'forms');
    $back_front = $compressAndStore($request->file('back_front'), 'forms');

    // 📝 Create student
    $student = AddStudent::create([
        'unique_id' => $unique_id,
        'full_name' => $request->full_name,
        'email' => $request->email,
        'dob' => $request->dob,
        'gender' => $request->gender,
        'address' => $request->address,
        'phoneno' => $request->phoneno,
        'status' => $request->status ?? 'active',
        'photo_pp' => $photo_pp,
        'form_front' => $form_front,
        'back_front' => $back_front,
        'course' => $request->course,
        'totalfee' => $request->totalfee,
        'remaining_fee' => $request->totalfee,
        'uploaded_by' => $request->uploaded_by,
        'edited_by' => $request->edited_by,
    ]);

    // 🗒️ Log activity
    Activity::create([
        'action' => 'add student',
        'description' => 'Student ' . $student->full_name . ' was added',
        'performed_by' => $student->uploaded_by,
    ]);



return back()->with('success', 'Student added successfully with ID: ' . $student->unique_id);

}

    public function edit($unique_id)
    {
        $courses = Course::all();
        $student = AddStudent::where('unique_id', $unique_id)->first();
        $students = AddStudent::where('delete_status', 0)->latest()->paginate(10);
        ActivityLogger::log(
            'edit student',
            'Student ' . $student->full_name . ' was edited.'
        );
        return view('add_student', compact('student', 'students', 'courses'));
    }
    public function index(Request $request)
    {
        $query = AddStudent::where('delete_status', 0);

        // Apply search filter if provided
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('dob', 'like', "%{$search}%")
                    ->orWhere('unique_id', 'like', "%{$search}%")
                    ->orWhere('gender', 'like', "%{$search}%")
                    ->orWhere('phoneno', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");



            });
        }

        // Filter by year if provided
        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }

        // Get paginated results, latest first, with query params appended
        $students = $query->latest()->paginate(30)->appends($request->except('page'));

        $courses = Course::all();

        return view('add_student', [
            'students' => $students,
            'student' => null,
            'courses' => $courses,
        ]);
    }

    public function update(Request $request, $unique_id)
    {
        $request->validate([
            'photo_pp' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'form_front' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'back_front' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'totalfee' => 'nullable|numeric|min:0',
        ]);

        $student = AddStudent::where('unique_id', $unique_id)->firstOrFail();
        $data = $request->except(['photo_pp', 'form_front', 'back_front']);

        // 1. Get total paid amount
        $totalPaid = Fee::where('studentid', $unique_id)->sum('paid_amount');

        // 2. If totalfee is being updated, recalculate remaining_fee
        if ($request->has('totalfee')) {
            if ($totalPaid > 0) {
                $newTotalFee = floatval($request->input('totalfee'));
                $data['remaining_fee'] = max($newTotalFee - $totalPaid, 0);
            } else {
                $newTotalFee = floatval($request->input('totalfee'));

                $data['remaining_fee'] = $newTotalFee;
            }
        }


        // 3. Handle file uploads with try-catch
        try {
            if ($request->hasFile('photo_pp')) {
                if ($student->photo_pp) {
                    Storage::delete($student->photo_pp);
                }
                $data['photo_pp'] = $request->file('photo_pp')->store('student_photos', 'public');
            }

            if ($request->hasFile('form_front')) {
                if ($student->form_front) {
                    Storage::delete($student->form_front);
                }
                $data['form_front'] = $request->file('form_front')->store('id_proofs', 'public');
            }

            if ($request->hasFile('back_front')) {
                if ($student->back_front) {
                    Storage::delete($student->back_front);
                }
                $data['back_front'] = $request->file('back_front')->store('additional_docs', 'public');
            }

            $student->update($data);
        } catch (\Exception $e) {
            return back()->with('error', 'File upload failed: ' . $e->getMessage());
        }

        return redirect()->route('students.index')->with('success', 'Student updated successfully');
    }


    public function softDelete($id, Request $request)
    {
        $student = AddStudent::findOrFail($id);
        $student->delete_status = 1;  // mark as deleted
        $student->edited_by = $request->edited_by ?? auth()->user()->name; // use provided name or fallback
        $student->save();
        ActivityLogger::log(
            'delete student',
            'Student ' . $student->full_name . ' was deleted.'
        );
        return redirect()->back()->with('success', 'Student deleted successfully.');
    }









}
