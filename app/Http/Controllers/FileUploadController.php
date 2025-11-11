<?php

namespace App\Http\Controllers;

use App\Http\Resources\FileUploadResource;
use App\Jobs\ProcessCsvUpload;
use App\Models\FileUpload;
use Illuminate\Http\Request;

class FileUploadController extends Controller
{
    public function index()
    {
        // api
        return FileUploadResource::collection(FileUpload::all());
    }

    public function store(Request $request)
    {
        $request->validate(['file' => 'required|mimes:csv,txt']);

        $file = $request->file('file');
        $path = $file->store('uploads', 'local');

        $fileUpload = FileUpload::create([
            'file_name' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'status' => 'pending',
        ]);

        ProcessCsvUpload::dispatch($fileUpload);

        return response()->json(new FileUploadResource($fileUpload), 202);
    }

    public function status()
    {
        // Get the 20 most recent uploads
        $uploads = FileUpload::latest()->take(20)->get();

        // Return as a JSON collection using our Resource
        return FileUploadResource::collection($uploads);
    }
}
