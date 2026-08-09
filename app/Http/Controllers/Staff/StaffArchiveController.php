<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ArchiveCategory;
use App\Models\ArchiveDocument;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StaffArchiveController extends Controller
{
    public function index(Request $request)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canAccessArchive(), 403);

        $query = ArchiveDocument::with(['category', 'staffMember', 'archivedBy'])->latest('worked_at');

        // موظف بصلاحية عرض فقط (بدون كونه مدير) يشوف مستنداته هو بس
        if (!$member->canManageArchive()) {
            $query->where('staff_member_id', $member->id);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('employee')) {
            $query->where('staff_member_id', $request->employee);
        }
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('from')) {
            $query->whereDate('worked_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('worked_at', '<=', $request->to);
        }

        $documents = $query->paginate(20)->withQueryString();
        $categories = ArchiveCategory::orderBy('name')->get();
        $members = StaffMember::where('status', 'active')->orderBy('name')->get();

        return view('staff.archive.index', compact('documents', 'categories', 'members', 'member'));
    }

    public function store(Request $request)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canAccessArchive(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:archive_categories,id',
            'staff_member_id' => 'required|exists:staff_members,id',
            'file' => 'nullable|file|max:10240',
            'external_link' => 'nullable|url|max:1000',
            'worked_at' => 'nullable|date',
            'rating' => 'nullable|integer|min:1|max:5',
            'rating_note' => 'nullable|string|max:1000',
        ]);

        // موظف بصلاحية عرض بس يقدر يرفع مستنداته هو، مش نيابة عن غيره
        if (!$member->canManageArchive() && (int) $validated['staff_member_id'] !== (int) $member->id) {
            abort(403);
        }

        if (!$request->hasFile('file') && !$request->filled('external_link')) {
            return back()->withErrors(['file' => 'لازم ترفق ملف أو رابط.'])->withInput();
        }

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('archive_documents', 'public')
            : null;

        ArchiveDocument::create([
            'title' => $validated['title'],
            'category_id' => $validated['category_id'],
            'staff_member_id' => $validated['staff_member_id'],
            'archived_by' => $member->id,
            'file_path' => $filePath,
            'external_link' => $validated['external_link'] ?? null,
            'worked_at' => $validated['worked_at'] ?? now()->toDateString(),
            // التقييم عند الرفع متاح للمدير بس - موظف عادي رافع مستنده هو
            // ما بيقيّم شغل نفسه
            'rating' => $member->canManageArchive() ? ($validated['rating'] ?? null) : null,
            'rating_note' => $member->canManageArchive() ? ($validated['rating_note'] ?? null) : null,
        ]);

        return redirect()->route('staff.archive.index')->with('success', 'تم حفظ المستند بالأرشيف.');
    }

    public function update(Request $request, ArchiveDocument $document)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:archive_categories,id',
            'rating' => 'nullable|integer|min:1|max:5',
            'rating_note' => 'nullable|string|max:1000',
        ]);

        $document->update($validated);

        return redirect()->route('staff.archive.index')->with('success', 'تم تحديث المستند.');
    }

    public function destroy(ArchiveDocument $document)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('staff.archive.index')->with('success', 'تم حذف المستند من الأرشيف.');
    }

    public function storeCategory(Request $request)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:archive_categories,name',
        ]);

        ArchiveCategory::create($validated);

        return redirect()->route('staff.archive.index')->with('success', 'تمت إضافة القسم.');
    }
}
