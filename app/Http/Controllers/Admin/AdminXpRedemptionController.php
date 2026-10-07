<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\XpRedemptionRequest;
use App\Models\XpRedemptionService;
use App\Services\PrivateSupportStorage;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminXpRedemptionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $requests = XpRedemptionRequest::with(['user:id,name,email', 'handler:id,name', 'messages.sender:id,name'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $services = XpRedemptionService::orderBy('sort_order')->get();

        $counts = [
            'pending' => XpRedemptionRequest::where('status', 'pending')->count(),
            'in_progress' => XpRedemptionRequest::where('status', 'in_progress')->count(),
            'completed' => XpRedemptionRequest::where('status', 'completed')->count(),
            'rejected' => XpRedemptionRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.xp-redemptions', compact('requests', 'services', 'status', 'counts'));
    }

    public function show(XpRedemptionRequest $redemptionRequest)
    {
        $redemptionRequest->load(['user:id,name,email', 'handler:id,name', 'messages.sender:id,name']);

        return view('admin.xp-redemptions.show', compact('redemptionRequest'));
    }

    public function updateStatus(Request $request, XpRedemptionRequest $redemptionRequest, XpService $xpService)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        // رفض الطلب يرجّع النقاط المخصومة تلقائياً للطالب - وما بترجعش مرتين
        // لو الأدمن رفض طلب مرفوض أصلاً (نفس الشرط بيحمي من الاسترجاع المكرر).
        if ($validated['status'] === 'rejected' && $redemptionRequest->status !== 'rejected') {
            $xpService->award(
                $redemptionRequest->user,
                $redemptionRequest->xp_cost_snapshot,
                'استرجاع نقاط: تم رفض طلب "'.$redemptionRequest->service_name_snapshot.'"'
            );
        }

        $redemptionRequest->status = $validated['status'];
        $redemptionRequest->admin_notes = $validated['admin_notes'] ?? $redemptionRequest->admin_notes;
        $redemptionRequest->handled_by = Auth::id();
        $redemptionRequest->save();

        if ($validated['status'] === 'completed') {
            $this->purgeAttachedFiles($redemptionRequest);
        }

        return back()->with('success', __('تم تحديث حالة الطلب بنجاح'));
    }

    private function purgeAttachedFiles(XpRedemptionRequest $redemptionRequest): void
    {
        Message::query()
            ->where('messageable_type', XpRedemptionRequest::class)
            ->where('messageable_id', $redemptionRequest->id)
            ->whereNotNull('file_path')
            ->each(function (Message $message) {
                Storage::disk('public')->delete($message->file_path);
                $message->update(['file_path' => null]);
            });
    }

    public function storeService(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:100|unique:xp_redemption_services,key',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'xp_cost' => 'required|integer|min:1|max:1000000',
            'icon' => 'nullable|string|max:10',
            'icon_image_url' => 'nullable|url|max:2000',
            'icon_image_file' => 'nullable|image',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        XpRedemptionService::create([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'xp_cost' => $validated['xp_cost'],
            'icon' => $validated['icon'] ?? '🎁',
            'icon_image' => $this->resolveIconImage($request),
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', __('تمت إضافة الخدمة بنجاح'));
    }

    public function updateService(Request $request, XpRedemptionService $service)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'xp_cost' => 'required|integer|min:1|max:1000000',
            'icon' => 'nullable|string|max:10',
            'icon_image_url' => 'nullable|url|max:2000',
            'icon_image_file' => 'nullable|image',
            'remove_icon_image' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $newIconImage = $this->resolveIconImage($request);
        $iconImage = match (true) {
            $newIconImage !== null => $newIconImage,
            $request->boolean('remove_icon_image') => null,
            default => $service->getRawOriginal('icon_image'),
        };

        $service->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'xp_cost' => $validated['xp_cost'],
            'icon' => $validated['icon'] ?? $service->icon,
            'icon_image' => $iconImage,
            'sort_order' => $validated['sort_order'] ?? $service->sort_order,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', __('تم تحديث الخدمة بنجاح'));
    }

    /**
     * أيقونة الخدمة صارت تقبل رابط صورة خارجي أو رفع صورة مباشرة، بدل ما
     * تنحصر بإيموجي بس - الملف المرفوع له أولوية لو الأدمن حط الاثنين
     * بنفس الوقت بالغلط. بترجع null لو ما انحط أي منهم (يعني "بلا تغيير").
     */
    private function resolveIconImage(Request $request): ?string
    {
        if ($request->hasFile('icon_image_file')) {
            return $request->file('icon_image_file')->store('xp-services', 'public');
        }

        if ($request->filled('icon_image_url')) {
            return $request->string('icon_image_url')->toString();
        }

        return null;
    }

    public function updateTitle(Request $request, XpRedemptionRequest $redemptionRequest)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
        ]);

        $redemptionRequest->update(['title' => $validated['title'] ?? null]);

        return back()->with('success', __('تم تحديث اسم الطلب'));
    }

    public function storeMessage(Request $request, XpRedemptionRequest $redemptionRequest)
    {
        if ($redemptionRequest->status === 'completed') {
            return back()->with('error', __('لا يمكن إضافة مرفقات أو رسائل إلى طلب مكتمل.'));
        }

        $validated = $request->validate([
            'message_text' => 'nullable|string|max:2000',
            'file' => 'nullable|file',
        ]);

        if (empty($validated['message_text']) && ! $request->hasFile('file')) {
            return back()->with('error', __('اكتب رسالة أو أرفق ملف على الأقل.'));
        }

        $redemptionRequest->messages()->create([
            'sender_id' => Auth::id(),
            'sender_type' => 'admin',
            'message_text' => $validated['message_text'] ?? '',
            'file_path' => $request->hasFile('file') ? PrivateSupportStorage::disk()->putFile('private/xp-redemptions', $request->file('file')) : null,
            'storage_disk' => 'support_private',
        ]);

        return back()->with('success', __('تم إرسال الرسالة'));
    }

    /**
     * حذف رسالة/ملف من محادثة طلب الاستبدال - soft-delete بنفس منطق
     * CommunityController::deleteMessage (is_removed بدل حذف حقيقي)، ومسح
     * الملف الفعلي من التخزين لو موجود.
     */
    public function destroyMessage(Message $message)
    {
        abort_unless($message->messageable_type === XpRedemptionRequest::class, 404);

        if ($message->file_path) {
            $disk = $message->storage_disk === 'support_private' ? PrivateSupportStorage::disk() : Storage::disk('public');
            if ($disk->exists($message->file_path) && ! $disk->delete($message->file_path)) {
                throw new \RuntimeException('Attachment removal failed');
            }
        }
        if ($message->legacy_public_path && Storage::disk('public')->exists($message->legacy_public_path) && ! Storage::disk('public')->delete($message->legacy_public_path)) {
            throw new \RuntimeException('Legacy attachment removal failed');
        }

        $message->update([
            'is_removed' => true,
            'removed_by' => Auth::id(),
            'removed_at' => now(),
            'file_path' => null,
            'legacy_public_path' => null,
        ]);

        return back()->with('success', __('تم حذف الرسالة'));
    }
}
