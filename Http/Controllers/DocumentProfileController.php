<?php

namespace App\Http\Controllers;

use App\Models\DocProfile;
use App\Models\Document;
use App\Models\AddStudent;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;



use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
class DocumentProfileController extends Controller
{


    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'dob' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'purpose' => 'required|string',
            'email' => 'required|email|unique:docprofiles,email',
            'phoneno' => 'required|string',
            'temp_address' => 'required|string',
            'permanent_address' => 'required|string',
            'interested_country' => 'required|string',
            'father_name' => 'required|string',
            'mother_name' => 'required|string',
            'grandfather_name' => 'nullable|string',
            'grandmother_name' => 'nullable|string',
            'photo' => 'nullable|image|max:1024', // up to 5MB for original upload
            'uploaded_by' => 'required|string',
            'edited_by' => 'nullable|string',
        ]);

        // 🔢 Generate Unique ID like 2025-DOC-0001
        $year = now()->year;
        $lastDoc = DocProfile::where('unique_id', 'like', $year . '-DOC-%')->orderBy('id', 'desc')->first();
        $nextSerial = $lastDoc ? (int) substr($lastDoc->unique_id, -4) + 1 : 1;
        $unique_id = $year . '-DOC-' . str_pad($nextSerial, 4, '0', STR_PAD_LEFT);

        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoFile = $request->file('photo');

            // Use GD instead of Imagick
            $manager = new ImageManager(new Driver());

            $image = $manager->read($photoFile->getPathname());

            // Resize only if larger than 800px width
            if ($image->width() > 800) {
                $image->resize(800, null); // maintain aspect ratio
            }

            // Compress and encode
            $compressed = $image->toJpeg(80); // 75% quality

            // Create a unique filename
            $filename = 'doc_' . uniqid() . '.jpg';
            $storagePath = 'uploads/docphotos/' . $filename;

            // Save the compressed image to storage/app/public/...
            Storage::disk('public')->put($storagePath, (string) $compressed);

            $photoPath = $storagePath;
        }


        // 📝 Save doc profile
        $doc = DocProfile::create([
            'unique_id' => $unique_id,
            'full_name' => $request->full_name,
            'dob' => $request->dob,
            'gender' => $request->gender,
            'purpose' => $request->purpose,
            'email' => $request->email,
            'phoneno' => $request->phoneno,
            'temp_address' => $request->temp_address,
            'permanent_address' => $request->permanent_address,
            'interested_country' => $request->interested_country,
            'father_name' => $request->father_name,
            'mother_name' => $request->mother_name,
            'grandfather_name' => $request->grandfather_name,
            'grandmother_name' => $request->grandmother_name,
            'photo' => $photoPath,
            'uploaded_by' => $request->uploaded_by,
            'edited_by' => $request->edited_by,
        ]);
        ActivityLogger::log(
            'doc profile created',
            'Docprofile with id ' . $doc->unique_id . 'was added',
            $doc->uploaded_by,
        );

        return back()->with('success', 'Document Profile added with ID: ' . $unique_id);
    }

    public function search(Request $request)
    {
        $request->validate([
            'student_id' => 'required|string'
        ]);

        // Try to find the student using unique student_id (not _id)
        $student = AddStudent::where('unique_id', $request->student_id)->first();

        if ($student) {
            // Redirect to the form route with student data
            return redirect()->route('document.profile.form')->with('student', $student);
        }

        // Redirect back with an error message
        return back()->withInput()->with('error', 'Student ID not found. Please create a new profile.');
    }

    public function showForm(Request $request)
    {
        $student = session('student'); // get from session if available
        return view('doc_profile_form', compact('student'));
    }
    public function send(Request $request)
    {

        $query = DocProfile::query();

        // Search 'search' in multiple fields (example: name, email, purpose)
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('full_name', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%")
                    ->orWhere('purpose', 'like', "%{$searchTerm}%")
                    ->orWhere('dob', 'like', "%{$searchTerm}%")
                    ->orWhere('unique_id', 'like', "%{$searchTerm}%")
                    ->orWhere('gender', 'like', "%{$searchTerm}%")
                    ->orWhere('phoneno', 'like', "%{$searchTerm}%")
                    ->orWhere('temp_address', 'like', "%{$searchTerm}%")
                    ->orWhere('permanent_address', 'like', "%{$searchTerm}%")
                    ->orWhere('interested_country', 'like', "%{$searchTerm}%")
                    ->orWhere('father_name', 'like', "%{$searchTerm}%")
                    ->orWhere('mother_name', 'like', "%{$searchTerm}%")
                    ->orWhere('grandfather_name', 'like', "%{$searchTerm}%")
                    ->orWhere('uploaded_by', 'like', "%{$searchTerm}%")
                    ->orWhere('edited_by', 'like', "%{$searchTerm}%")
                    ->orWhere('grandmother_name', 'like', "%{$searchTerm}%");


            });
        }

        // Filter by year if provided
        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('created_at', $year);
        }

        // Order by latest
        $doc = $query->orderBy('created_at', 'desc')->paginate(30)->appends($request->all());

        // Pass the paginated data to the view
        return view('document_view', compact('doc'));
    }


    public function show_docs($unique_id)
    {
        // Fetch the document profile (throws 404 if not found)
        $document = DocProfile::where('unique_id', $unique_id)->firstOrFail();

        // Fetch related document files with the same unique_id
        $docs = Document::where('unique_id', $unique_id)->get();

        // Pass both to the view
        return view('document_detail', compact('document', 'docs'));
    }


    public function destroy($id)
    {
        $doc = Document::findOrFail($id);

        // Assuming document_file stores something like 'documents/file.pdf'
        if (Storage::disk('public')->exists($doc->document_file)) {
            Storage::disk('public')->delete($doc->document_file);
        }

        $doc->delete();
        ActivityLogger::log(
            'Documents Deleted',
            'Document of student with docid ' . $doc->unique_id . 'was deleted',
            auth()->user()->name,
        );

        return redirect()->back()->with('success', 'Document deleted successfully!');
    }




    public function docprofile_edit($unique_id)
    {
        $document = DocProfile::where('unique_id', $unique_id)->firstOrFail();
        return view('docprofile_edit', compact('document'));
    }

    public function docprofile_update(Request $request, $unique_id)
    {
        // Find the DocProfile by unique_id
        $doc = DocProfile::where('unique_id', $unique_id)->firstOrFail();

        // Validation rules — email unique except current record
        $request->validate([
            'full_name' => 'required|string|max:255',
            'dob' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'purpose' => 'required|string',
            'email' => 'required|email|unique:docprofiles,email,' . $doc->id,
            'phoneno' => 'required|string',
            'temp_address' => 'required|string',
            'permanent_address' => 'required|string',
            'interested_country' => 'required|string',
            'father_name' => 'required|string',
            'mother_name' => 'required|string',
            'grandfather_name' => 'nullable|string',
            'grandmother_name' => 'nullable|string',
            'photo' => 'nullable|image|max:5120',
            'edited_by' => 'required|string|max:51',
        ]);

        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($doc->photo && \Storage::disk('public')->exists($doc->photo)) {
                \Storage::disk('public')->delete($doc->photo);
            }

            // Compress new photo using GD
            $manager = new ImageManager(new Driver());
            $image = $manager->read($request->file('photo')->getPathname());

            if ($image->width() > 800) {
                $image->resize(800, null); // Maintain aspect ratio
            }

            $compressed = $image->toJpeg(75); // 75% quality

            $filename = 'doc_' . uniqid() . '.jpg';
            $photoPath = 'uploads/docphotos/' . $filename;

            \Storage::disk('public')->put($photoPath, (string) $compressed);


            // Save to model
            $doc->photo = $photoPath;
        }

        // Update other fields
        $doc->full_name = $request->full_name;
        $doc->dob = $request->dob;
        $doc->gender = $request->gender;
        $doc->purpose = $request->purpose;
        $doc->email = $request->email;
        $doc->phoneno = $request->phoneno;
        $doc->temp_address = $request->temp_address;
        $doc->permanent_address = $request->permanent_address;
        $doc->interested_country = $request->interested_country;
        $doc->father_name = $request->father_name;
        $doc->mother_name = $request->mother_name;
        $doc->grandfather_name = $request->grandfather_name;
        $doc->grandmother_name = $request->grandmother_name;
        $doc->edited_by = $request->edited_by;

        $doc->save();
        ActivityLogger::log(
            'doc profile edited',
            'Docprofile with id ' . $doc->unique_id . 'was edited',
            $doc->uploaded_by,
        );

        return redirect()->route('doc.send')->with('success', 'Document Profile updated successfully.');

    }









}
