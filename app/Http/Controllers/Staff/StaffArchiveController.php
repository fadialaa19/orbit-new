<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ArchiveCategory;
use App\Models\ArchiveDocument;
use App\Models\ArchiveFolderPermission;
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

        $allFolders = ArchiveCategory::with(['permissions', 'creator:id,name'])->withCount('documents')->orderBy('name')->get();
        $folders = $member->canManageArchive() || $member->can_access_archive
            ? $allFolders
            : $allFolders->filter(fn ($folder) => $member->canViewFolder($folder))->values();

        $accessibleFolderIds = $folders->pluck('id');

        $query = ArchiveDocument::with(['category', 'staffMember', 'archivedBy'])
            ->whereIn('category_id', $accessibleFolderIds)
            ->latest('worked_at');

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
        $members = StaffMember::where('status', 'active')->orderBy('name')->get();

        return view('staff.archive.index', compact('documents', 'folders', 'members', 'member'));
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

        $folder = ArchiveCategory::findOrFail($validated['category_id']);
        abort_unless($member->canAddToFolder($folder), 403);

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

        return redirect()->route('staff.archive.index')->with('success', __('تم حفظ المستند بالأرشيف.'));
    }

    public function update(Request $request, ArchiveDocument $document)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canEditInFolder($document->category), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:archive_categories,id',
            'rating' => 'nullable|integer|min:1|max:5',
            'rating_note' => 'nullable|string|max:1000',
        ]);

        $document->update($validated);

        return redirect()->route('staff.archive.index')->with('success', __('تم تحديث المستند.'));
    }

    public function destroy(ArchiveDocument $document)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canDeleteInFolder($document->category), 403);

        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('staff.archive.index')->with('success', __('تم حذف المستند من الأرشيف.'));
    }

    /**
     * إنشاء فولدر جديد (زي فولدر Drive: اسم + وصف + صورة غلاف اختيارية) -
     * محصور بالمدير أو الأدمن صاحب صلاحية "archive-manage".
     */
    public function storeCategory(Request $request)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:archive_categories,name',
            'description' => 'nullable|string|max:1000',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,avif|max:4096',
        ]);

        $coverPath = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('archive_folder_covers', 'public')
            : null;

        ArchiveCategory::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverPath,
            'created_by' => $member->id,
        ]);

        return redirect()->route('staff.archive.index')->with('success', __('تم إنشاء الفولدر.'));
    }

    public function updateCategory(Request $request, ArchiveCategory $category)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:archive_categories,name,' . $category->id,
            'description' => 'nullable|string|max:1000',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,avif|max:4096',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($category->cover_image) {
                Storage::disk('public')->delete($category->cover_image);
            }
            $validated['cover_image'] = $request->file('cover_image')->store('archive_folder_covers', 'public');
        }

        $category->update($validated);

        return redirect()->route('staff.archive.index')->with('success', __('تم تحديث الفولدر.'));
    }

    /**
     * حذف فولدر بالكامل مع كل مستنداته - المستندات والصلاحيات المشتركة
     * بتنحذف تلقائياً من قاعدة البيانات (cascadeOnDelete على category_id)،
     * بس هيك ما بيلمس الملفات الفعلية المرفوعة بالتخزين، فلازم نمسحها
     * صراحة هون قبل حذف الفولدر حتى ما تضل ملفات يتيمة.
     */
    public function destroyCategory(ArchiveCategory $category)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        if ($category->cover_image) {
            Storage::disk('public')->delete($category->cover_image);
        }

        foreach ($category->documents as $document) {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
        }

        $category->delete();

        return redirect()->route('staff.archive.index')->with('success', __('تم حذف الفولدر وكل مستنداته نهائياً.'));
    }

    /**
     * مشاركة فولدر مع موظفين محددين بصلاحيات مستقلة لكل واحد (عرض/تعديل/
     * إضافة/حذف) - نفس فكرة "Share" بگوگل درايف بالضبط.
     */
    public function shareFolder(Request $request, ArchiveCategory $category)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canManageArchive(), 403);

        $validated = $request->validate([
            'grants' => 'nullable|array',
            'grants.*.staff_member_id' => 'required_with:grants|exists:staff_members,id',
            'grants.*.can_view' => 'nullable|boolean',
            'grants.*.can_edit' => 'nullable|boolean',
            'grants.*.can_add' => 'nullable|boolean',
            'grants.*.can_delete' => 'nullable|boolean',
        ]);

        // إعادة بناء كامل قائمة المشاركة لهذا الفولدر من الصفر بكل مرة -
        // أبسط وأضمن من مطابقة الفروقات يدوياً، والفولدر الواحد ما بتوقع
        // يكون إله عشرات الموظفين المشاركين فيتصير عملية مكلفة.
        $category->permissions()->delete();

        foreach ($request->input('grants', []) as $grant) {
            if (empty($grant['staff_member_id'])) {
                continue;
            }
            $hasAny = ($grant['can_view'] ?? false) || ($grant['can_edit'] ?? false) || ($grant['can_add'] ?? false) || ($grant['can_delete'] ?? false);
            if (!$hasAny) {
                continue;
            }
            ArchiveFolderPermission::create([
                'archive_category_id' => $category->id,
                'staff_member_id' => $grant['staff_member_id'],
                'can_view' => (bool) ($grant['can_view'] ?? false),
                'can_edit' => (bool) ($grant['can_edit'] ?? false),
                'can_add' => (bool) ($grant['can_add'] ?? false),
                'can_delete' => (bool) ($grant['can_delete'] ?? false),
            ]);
        }

        return redirect()->route('staff.archive.index')->with('success', __('تم تحديث صلاحيات مشاركة الفولدر.'));
    }
}
