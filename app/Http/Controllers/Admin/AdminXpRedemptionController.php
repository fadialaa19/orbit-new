<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\XpRedemptionRequest;
use App\Models\XpRedemptionService;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminXpRedemptionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $requests = XpRedemptionRequest::with(['user:id,name,email', 'handler:id,name'])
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
                'استرجاع نقاط: تم رفض طلب "' . $redemptionRequest->service_name_snapshot . '"'
            );
        }

        $redemptionRequest->status = $validated['status'];
        $redemptionRequest->admin_notes = $validated['admin_notes'] ?? $redemptionRequest->admin_notes;
        $redemptionRequest->handled_by = Auth::id();
        $redemptionRequest->save();

        return back()->with('success', 'تم تحديث حالة الطلب بنجاح');
    }

    public function storeService(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:100|unique:xp_redemption_services,key',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'xp_cost' => 'required|integer|min:1|max:1000000',
            'icon' => 'nullable|string|max:10',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        XpRedemptionService::create([
            'key' => $validated['key'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'xp_cost' => $validated['xp_cost'],
            'icon' => $validated['icon'] ?? '🎁',
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة الخدمة بنجاح');
    }

    public function updateService(Request $request, XpRedemptionService $service)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'xp_cost' => 'required|integer|min:1|max:1000000',
            'icon' => 'nullable|string|max:10',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $service->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'xp_cost' => $validated['xp_cost'],
            'icon' => $validated['icon'] ?? $service->icon,
            'sort_order' => $validated['sort_order'] ?? $service->sort_order,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'تم تحديث الخدمة بنجاح');
    }
}
