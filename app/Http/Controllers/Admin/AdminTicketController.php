<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class AdminTicketController extends Controller
{
    // نفس بادئة العنوان المستخدمة في StudentDashboardController لتذاكر طلب
    // استخراج المستندات، تسمح بفصلها عن تذاكر الدعم الفني العادية بدون عمود جديد.
    private const DOCUMENT_PREFIX = '📄 طلب استخراج مستند:';

    private function scopeDocuments($query)
    {
        return $query->where('subject', 'like', self::DOCUMENT_PREFIX . '%');
    }

    private function scopeSupport($query)
    {
        return $query->where(function ($q) {
            $q->where('subject', 'not like', self::DOCUMENT_PREFIX . '%')->orWhereNull('subject');
        });
    }

    private function isDocumentTicket(SupportTicket $ticket): bool
    {
        return str_starts_with($ticket->subject ?? '', self::DOCUMENT_PREFIX);
    }

    private function hasPermission(string $permission): bool
    {
        $user = auth()->user();
        return $user->role === 'super_admin' || in_array($permission, $user->permissions ?? []);
    }

    /**
     * فصل صلاحية الوصول فعلياً حسب نوع التذكرة: صلاحية "support" تفتح تذاكر
     * الدعم الفني بس، وصلاحية "official-documents" تفتح تذاكر الأوراق بس -
     * حتى لو الاثنتين مسجّلتين بنفس الجدول والراوت.
     */
    private function abortUnlessAllowed(SupportTicket $ticket): void
    {
        $requiredPermission = $this->isDocumentTicket($ticket) ? 'official-documents' : 'support';

        if (!$this->hasPermission($requiredPermission)) {
            abort(403, 'عذراً، لا تمتلك صلاحية للوصول إلى هذا النوع من التذاكر.');
        }
    }

    /**
     * صفحة تذاكر الدعم الفني - منفصلة تماماً (رابط، صلاحية، وعرض) عن صفحة
     * طلبات الأوراق الرسمية أدناه.
     */
    public function index(Request $request)
    {
        return $this->renderList($request, 'support');
    }

    /**
     * صفحة طلبات الأوراق الرسمية - صفحة مستقلة بذاتها (مش تبويب داخل صفحة
     * الدعم الفني)، حتى يقدر أدمن الأوراق يشتغل من غير ما يشوف أو يوصل
     * لتذاكر الدعم الفني إطلاقاً، والعكس صحيح.
     */
    public function documentRequestsIndex(Request $request)
    {
        return $this->renderList($request, 'documents');
    }

    private function renderList(Request $request, string $activeTab)
    {
        $requiredPermission = $activeTab === 'documents' ? 'official-documents' : 'support';
        if (!$this->hasPermission($requiredPermission)) {
            abort(403, 'عذراً، لا تمتلك صلاحية للوصول إلى ' . ($activeTab === 'documents' ? 'تذاكر الأوراق الرسمية' : 'تذاكر الدعم الفني') . '.');
        }

        $activeScope = $activeTab === 'documents' ? 'scopeDocuments' : 'scopeSupport';

        $stats = [
            'pending'   => $this->{$activeScope}(SupportTicket::query())->where('status', 'pending')->count(),
            'resolved'  => $this->{$activeScope}(SupportTicket::query())->where('status', 'resolved')->count(),
            'closed'    => $this->{$activeScope}(SupportTicket::query())->where('status', 'closed')->count(),
            'emergency' => $this->{$activeScope}(SupportTicket::query())->where('priority', 'urgent')->where('status', '!=', 'resolved')->count(),
        ];

        // اسم الراوت الأساسي لهاي الصفحة تحديداً - تستخدمه الـ JS للـ polling
        // ورابط "فتح المحادثة" وباقي الأزرار، حتى ما يصير أي تداخل بين الصفحتين.
        $listRouteName = $activeTab === 'documents' ? 'admin.document-requests.index' : 'admin.tickets.index';
        $pageTitle = $activeTab === 'documents' ? 'طلبات الأوراق الرسمية' : 'الدعم الفني';

        // Check if this is an AJAX request for polling (explicit check for fetch/axios)
        $isAjax = $request->header('X-Requested-With') === 'XMLHttpRequest' ||
                 $request->hasHeader('X-Polling-Request') ||
                 $request->query('api') === 'true';

        if ($isAjax) {
            $tickets = $this->{$activeScope}(SupportTicket::with('user')->withUnreadForAdmin())
                ->latest()
                ->paginate(15);

            return response()->json([
                'tickets' => $tickets->map(function ($ticket) {
                    return [
                        'id' => $ticket->id,
                        'subject' => $ticket->subject,
                        'status' => $ticket->status,
                        'priority' => $ticket->priority,
                        'has_unread_for_admin' => (bool) $ticket->has_unread_for_admin,
                        'user_name' => $ticket->user->name ?? 'مستخدم',
                        'created_at' => $ticket->created_at->format('Y-m-d H:i'),
                    ];
                }),
                'stats' => $stats
            ]);
        }

        // Default: return HTML view
        $tickets = $this->{$activeScope}(SupportTicket::with('user')->withUnreadForAdmin())
            ->latest()
            ->paginate(15);

        return view('admin.tickets', compact('tickets', 'stats', 'activeTab', 'listRouteName', 'pageTitle'));
    }

    public function show(Request $request, $id)
{
    // خارج try/catch عمداً: abort(403) بترمي HttpException اللي بترث من Exception،
    // فلو صارت جوا try/catch العام تحت كانت هتنبلع وترجع 500 بدل 403 الصحيح.
    $ticket = SupportTicket::with(['user', 'messages'])->findOrFail($id);
    $this->abortUnlessAllowed($ticket);

    try {
        // تصفح مباشر بالمتصفح (فتح بتاب جديد) بيرجع صفحة كاملة، أما نداءات
        // الـ JS الداخلية (openChat, pollMessages) بترسل Accept: application/json
        // وبترجعلها نفس الـ JSON زي ما كان.
        if (!$request->wantsJson()) {
            // فتح المحادثة فعلياً بالمتصفح = قراءتها، فنحدّث آخر وقت اطّلاع
            // الأدمن حتى تختفي علامة "غير مقروءة" من قائمة التذاكر.
            $ticket->update(['admin_last_viewed_at' => now()]);
            return view('admin.ticket-chat', compact('ticket'));
        }

        $messages = $ticket->messages()->orderBy('created_at', 'asc')->get()->map(function ($msg) {
            return [
                'id' => $msg->id,
                'sender_type' => $msg->sender_type,
                'message_text' => $msg->message_text,
                'file_path' => $msg->file_path,
                'created_at' => $msg->created_at->format('Y-m-d H:i'),
                // هنا نضع اسم افتراضي إذا كان المستخدم غير موجود (مثل رسائل AI)
                'sender_name' => $msg->sender_type === 'ai' ? 'الأستاذة نور' : ($msg->sender_id ? $msg->sender->name : 'نظام'),
            ];
        });

        return response()->json([
            'id' => $ticket->id,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'priority' => $ticket->priority,
            'ai_summary' => $ticket->ai_summary,
            'messages' => $messages,
        ]);
    } catch (\Exception $e) {
        \Log::error("خطأ في فتح محادثة الأدمن: " . $e->getMessage());
        return response()->json(['error' => __('حدث خطأ في السيرفر')], 500);
    }
}

    public function destroy(SupportTicket $ticket)
    {
        $this->abortUnlessAllowed($ticket);
        $wasDocumentTicket = $this->isDocumentTicket($ticket);

        $ticket->messages()->delete();
        $ticket->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        $redirectRoute = $wasDocumentTicket ? 'admin.document-requests.index' : 'admin.tickets.index';
        return redirect()->route($redirectRoute)->with('success', __('تم حذف التذكرة.'));
    }

    public function rename(Request $request, $id)
    {
        $request->validate(['subject' => 'required|string|max:150']);
        $ticket = SupportTicket::findOrFail($id);
        $this->abortUnlessAllowed($ticket);
        $ticket->update(['subject' => $request->subject]);

        return response()->json(['success' => true, 'subject' => $ticket->subject]);
    }

    public function updatePriority(Request $request, $id)
    {
        $request->validate(['priority' => 'required|in:low,medium,high,urgent']);
        $ticket = SupportTicket::findOrFail($id);
        $this->abortUnlessAllowed($ticket);
        $ticket->update(['priority' => $request->priority]);

        return response()->json(['success' => true, 'priority' => $ticket->priority]);
    }

    public function deleteMessage($id, $messageId)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->abortUnlessAllowed($ticket);
        $message = $ticket->messages()->where('id', $messageId)->firstOrFail();
        $message->delete();

        return response()->json(['success' => true]);
    }

    public function reply(Request $request, $id)
{
    // خارج try/catch لنفس سبب show() أعلاه
    $ticket = \App\Models\SupportTicket::findOrFail($id);
    $this->abortUnlessAllowed($ticket);

    try {

        // 2. التحقق من البيانات (نقبل النص أو الملف)
        if (!$request->message && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'error' => __('لا يمكن إرسال رسالة فارغة')], 422);
        }

        // 3. معالجة الملف (إن وجد) مع التأكد من وجود المجلد
        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('chat_files', 'public');
        }

        // 4. إنشاء الرسالة (تأكد من مطابقة أسماء الأعمدة في الجدول)
        $message = \App\Models\Message::create([
            'messageable_id'   => $ticket->id,
            'messageable_type' => get_class($ticket), // ستكون App\Models\SupportTicket
            'sender_id'        => auth()->id(),
            'sender_type'      => 'admin',
            'message_text'     => $request->message ?? '',
            'file_path'        => $filePath,
        ]);

        // 5. البث المباشر (تأكد من تشغيل php artisan reverb:start)
        try {
            broadcast(new \App\Events\ChatMessageSent($message->load('sender')))->toOthers();
        } catch (\Exception $e) {
            // لا تعطل العملية لو فشل البث، فقط سجل الخطأ
            \Log::warning("Broadcast failed: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => [
                'id'           => $message->id,
                'sender_type'  => 'admin',
                'message_text' => $message->message_text,
                'created_at'   => $message->created_at->format('H:i'),
                'file_path'    => $message->file_path,
            ]
        ]);

    } catch (\Exception $e) {
        // أهم سطر: سيطبع لك الخطأ الحقيقي في ملف storage/logs/laravel.log
        \Log::error("Critical Admin Chat Error: " . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'error'   => __('حدث خطأ داخلي: ') . $e->getMessage()
        ], 500);
    }
}
}

