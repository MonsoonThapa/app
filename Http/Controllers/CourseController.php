<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use App\Models\Course;
class CourseController extends Controller
{


   public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:courses,name',
        'fee' => 'required|numeric|min:0',
        'duration' => 'required|string|max:100',
        'description' => 'required|string|max:1000',
    ]);

    // Get the latest course code and increment
    $lastCourse = Course::orderBy('course_code', 'desc')->first();

    if ($lastCourse && is_numeric($lastCourse->course_code)) {
        $nextCode = str_pad((int) $lastCourse->course_code + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $nextCode = '0001'; // Default starting code
    }

    $course=Course::create([
        'course_code' => $nextCode,
        'name' => $request->name,
        'fee' => $request->fee,
        'course_duration' => $request->duration,
        'course_description' => $request->description,
    ]);
       ActivityLogger::log(
            'add course',
            'Course ' . $course->name . ' was added.'
        );

    return redirect()->route('courses.create')
        ->with('success', 'Course added successfully with Unique_Id ' . $nextCode);
}

  public function getcourse()
{
    $courses = Course::paginate(30); // Paginate with 10 per page (adjust as needed)
    return view('course_add', [
        'courses' => $courses,
        'firstItem' => $courses->firstItem(),
    ]);
}


    public function destroy($id)
    {
        $course = Course::findOrFail($id);
        $course->delete();
          ActivityLogger::log(
            'delete course',
            'Course ' . $course->name . ' was deleted.'
        );

        return redirect()->back()->with('success', 'Course deleted successfully.');
    }

    public function edit($id){

    $course = Course::findOrFail($id);
    $courses = Course::paginate(30); // for the table listing
    
    return view('course_add', compact('course', 'courses'));
    }

public function update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'fee' => 'required|numeric',
        'duration' => 'required|string|max:100',
        'description' => 'required|string|max:1000',
    ]);

    $course = Course::findOrFail($id);
    $course->name = $request->name;
    $course->fee = $request->fee;
    $course->course_duration = $request->duration;
    $course->course_description = $request->description;
    $course->save();
      ActivityLogger::log(
            'edit course',
            'Course ' . $course->name . ' was edited.'
        );

    return redirect()->route('courses.create')->with('success', 'Course updated successfully.');
}


    


}
