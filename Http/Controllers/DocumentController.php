<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class DocumentController extends Controller
{


    public function store(Request $request)
    {
        $request->validate([
            'unique_id' => 'required|string',
            'document_name' => 'required|string|max:255',
            'document_file' => 'required|mimes:jpg,jpeg,png,pdf|max:6120',
            'description' => 'nullable|string',
           
        ]);
        $unique_id = $request->input('unique_id');


        $file = $request->file('document_file');
        $extension = $file->getClientOriginalExtension();
        $filename = uniqid('doc_') . '.pdf';

        if ($file->getClientMimeType() === 'application/pdf') {
            // Store directly
            $path = $file->storeAs('uploads/documents', $filename, 'public');
        } else {
            // Convert image to PDF
            $imagePath = $file->store('temp', 'public');
            $imageFullPath = public_path('storage/' . $imagePath);

            $html = '<img src="' . $imageFullPath . '" style="width:100%; ">';
            $pdf = Pdf::loadHTML($html)->setPaper('a4');

            Storage::disk('public')->put('uploads/documents/' . $filename, $pdf->output());

            Storage::disk('public')->delete($imagePath);

            $path = 'uploads/documents/' . $filename;
        }

       $doc= Document::create([
            'unique_id' => $request->input('unique_id'),
            'document_name' => $request->input('document_name'),
            'document_file' => $path,
            'description' => $request->input('document_desc'),
        
        ]);

                   ActivityLogger::log(
        'Document added',
        'Document of student with Docid  ' .$doc->unique_id.  ' was added',
                 auth()->user()->name,
    );

        return redirect()->back()->with([
            'success' => 'Document uploaded successfully.' . $unique_id,
            'open_view_modal' => true,
        ]);

    }


    


}
