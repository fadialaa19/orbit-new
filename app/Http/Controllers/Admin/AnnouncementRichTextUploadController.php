<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class AnnouncementRichTextUploadController
{
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif|max:8192',
        ], [
            'image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        ]);

        $file = $request->file('image');
        $filename = Str::random(20) . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('announcements/quill-images', $filename, 'public');

        // Quill expects { url: "..." }
        return response()->json(['url' => \Storage::disk('public')->url($path)], Response::HTTP_OK);
    }
}
