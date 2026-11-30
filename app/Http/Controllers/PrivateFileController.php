<?php

namespace App\Http\Controllers;

use App\Models\BusinessFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function show(Request $request, BusinessFile $file)
    {
        abort_unless($file->business->user_id === $request->user()->id, 403);

        if (! Storage::disk($file->disk)->exists($file->path)) {
            abort(404);
        }

        return Storage::disk($file->disk)->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime ?: 'application/octet-stream',
        ]);
    }
}
