<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AudioController extends Controller
{
    /**
     * Accept a recorded audio blob upload and store temporarily.
     * Expects multipart/form-data with field 'audio'.
     * Returns JSON: { path, original_name, mime, size_bytes }
     */
    public function upload(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimetypes:audio/webm,audio/ogg,audio/mpeg,audio/wav,video/webm|max:10240', // ~10MB
        ]);

        $file = $request->file('audio');
        $original = $file->getClientOriginalName();
        $ext = $file->getClientOriginalExtension() ?: 'webm';
        $filename = 'recordings/' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;

        $path = $file->storeAs('public/' . dirname($filename), basename($filename));
        // public path will be storage/app/public/...; for serving ensure 'php artisan storage:link'

        return response()->json([
            'path' => $path,
            'public_url' => Storage::url($filename),
            'original_name' => $original,
            'mime' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
    }

    /**
     * (Optional) Delete an uploaded temporary audio file.
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'path' => 'required|string'
        ]);
        $path = $request->input('path');
        if (Storage::exists($path)) {
            Storage::delete($path);
            return response()->json(['deleted' => true]);
        }
        return response()->json(['deleted' => false, 'message' => 'File not found'], Response::HTTP_NOT_FOUND);
    }
}
