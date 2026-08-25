<?php

namespace App\Http\Controllers\Admin;

use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ScholarshipRichTextUploadController
{
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:5120', // 5MB
        ]);

        $path = ImageOptimizer::store($request->file('image'), 'scholarships/quill-images', 1400);

        $url = \Storage::disk('public')->url($path);

        // Quill expects { url: "..." }
        return response()->json(['url' => $url], Response::HTTP_OK);
    }
}

