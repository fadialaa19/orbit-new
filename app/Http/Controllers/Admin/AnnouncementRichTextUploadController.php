<?php

namespace App\Http\Controllers\Admin;

use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AnnouncementRichTextUploadController
{
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif|max:8192',
        ], [
            'image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        ]);

        $path = ImageOptimizer::store($request->file('image'), 'announcements/quill-images', 1400);

        // Quill expects { url: "..." }
        return response()->json(['url' => \Storage::disk('public')->url($path)], Response::HTTP_OK);
    }
}
