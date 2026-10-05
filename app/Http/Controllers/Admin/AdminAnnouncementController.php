<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;

class AdminAnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::ordered()->get();
        return view('admin.announcements', compact('announcements'));
    }

    private function imageValidationRules(): string
    {
        return 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif|max:8192';
    }

    private function imageValidationMessages(): array
    {
        return [
            'image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'icon' => 'nullable|string|max:10',
            'image' => $this->imageValidationRules(),
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:1000',
            'content' => 'nullable|string',
            'link_url' => 'nullable|url|max:2000',
            'link_label' => 'nullable|string|max:60',
            'registration_deadline' => 'nullable|date',
            'show_in_banner' => 'nullable|boolean',
            'type' => 'required|in:info,warning,urgent',
            'sort_order' => 'nullable|integer|min:0',
        ], $this->imageValidationMessages());

        $validated['icon'] = $validated['icon'] ?: '📢';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['show_in_banner'] = $request->boolean('show_in_banner');

        if ($request->hasFile('image')) {
            $validated['image'] = ImageOptimizer::store($request->file('image'), 'announcements', 1600);
        } else {
            unset($validated['image']);
        }

        Announcement::create($validated);

        return redirect()->route('admin.announcements.index')->with('success', __('تم إضافة الإعلان بنجاح'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'icon' => 'nullable|string|max:10',
            'image' => $this->imageValidationRules(),
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:1000',
            'content' => 'nullable|string',
            'link_url' => 'nullable|url|max:2000',
            'link_label' => 'nullable|string|max:60',
            'registration_deadline' => 'nullable|date',
            'show_in_banner' => 'nullable|boolean',
            'type' => 'required|in:info,warning,urgent',
            'sort_order' => 'nullable|integer|min:0',
            'remove_image' => 'nullable|boolean',
        ], $this->imageValidationMessages());

        $validated['icon'] = $validated['icon'] ?: '📢';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['show_in_banner'] = $request->boolean('show_in_banner');

        if ($request->hasFile('image')) {
            $validated['image'] = ImageOptimizer::store($request->file('image'), 'announcements', 1600);
        } elseif ($request->boolean('remove_image')) {
            $validated['image'] = null;
        } else {
            unset($validated['image']);
        }
        unset($validated['remove_image']);

        $announcement->update($validated);

        return redirect()->route('admin.announcements.index')->with('success', __('تم تحديث الإعلان بنجاح'));
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('success', __('تم حذف الإعلان بنجاح'));
    }

    public function toggleStatus(Announcement $announcement)
    {
        $announcement->update(['is_active' => !$announcement->is_active]);

        return redirect()->route('admin.announcements.index')->with('success', __('تم تغيير حالة الإعلان بنجاح'));
    }
}
