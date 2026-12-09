<?php

namespace App\Http\Controllers;

use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class FilesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|max:2048',
        ]);

        if ($request->file('file')->isValid()) {
            $fileName = $this->storeUpload($request->file('file'));
            return response()->json(['message' => 'File uploaded successfully', 'file' => "/uploads/".$fileName]);
        } else {
            return response()->json(['error' => 'Invalid file uploaded'], 400);
        }

        
    }

    public function upload(Request $request)
    {
        $request->validate([
            'files.*' => 'required|mimes:jpg,png,pdf|max:2048',
        ]);

        $uploadedFiles = [];

        // Handle file upload
        foreach ($request->file('files') as $file) {
            if ($file->isValid()) {
                $uploadedFiles[] = "/uploads/" . $this->storeUpload($file);
            }
        }

        return response()->json(['message' => 'Files uploaded successfully', 'files' => $uploadedFiles]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        // Only files in uploads/ can be removed, by name: never a path into the rest of the server.
        $name = basename((string) $request->uuid);
        $files = app(FileUploadService::class);

        if ($name !== '' && $files->exists('uploads/' . $name)) {
            $files->delete('uploads/' . $name);

            return response()->json(['message' => 'File deleted successfully']);
        }

        return response()->json(['error' => 'File not found']);
    }

    /**
     * An uploaded file, by the /uploads/<name> link the forms keep. Files are in S3; the link sends the signed-in
     * user to a short-lived signed address. (Files from before S3 are still served straight from public/uploads.)
     */
    public function download(string $file)
    {
        $url = app(FileUploadService::class)->exists('uploads/' . $file)
            ? app(FileUploadService::class)->displayUrl('uploads/' . $file)
            : null;

        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** Saves an upload with the other permanent files (S3) and returns the name the /uploads/<name> link uses. */
    private function storeUpload(\Illuminate\Http\UploadedFile $file): string
    {
        $name = time() . '_' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $file->getClientOriginalName());
        app(FileUploadService::class)->put('uploads/' . $name, file_get_contents($file->getRealPath()));

        return $name;
    }
}
