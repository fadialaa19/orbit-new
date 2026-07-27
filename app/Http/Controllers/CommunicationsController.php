<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\Message;
use App\Models\Room;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\GroqChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;

class CommunicationsController extends Controller
{
    public function index()
    {
        $documentServiceEnabled = \App\Models\Setting::get('document_service_enabled', true);

        return view('dashboard.communications', compact('documentServiceEnabled'));
    }

    public function chats()
    {
        $user = Auth::user();
        $ai_chats = $user->rooms()->where('type', 'ai')->latest()->get();
        $support_chats = $user->rooms()->where('type', 'support')->latest()->get();

        // تذاكر طلب الأوراق الرسمية بتستخدم نفس جدول SupportTicket، ومميّزة عن
        // تذاكر الدعم الفني العادية ببادئة ثابتة بالعنوان (نفس البادئة المستخدمة
        // في StudentDashboardController::submitDocumentRequest/documentRequests).
        $allTickets = $user->supportTickets()->latest()->get();
        $documentTickets = $allTickets->filter(fn ($t) => str_starts_with($t->subject ?? '', '📄 طلب استخراج مستند:'))->values();
        $supportTickets = $allTickets->reject(fn ($t) => str_starts_with($t->subject ?? '', '📄 طلب استخراج مستند:'))->values();

        return response()->json([
            'ai_chats' => $ai_chats->map(fn($chat) => $this->formatChat($chat)),
            'support_chats' => $support_chats->map(fn($chat) => $this->formatChat($chat)),
            'tickets' => $supportTickets->map(fn($ticket) => $this->formatTicket($ticket)),
            'document_tickets' => $documentTickets->map(fn($ticket) => $this->formatTicket($ticket)),
        ]);
    }



    public function getMessages($id, $type)
    {
        $user = Auth::user();
        $messageable = $this->resolveMessageable($id, $type, $user);

        $messages = $messageable->messages()
            ->with('sender:id,name')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'messages' => $messages->reverse()->values(),
        ]);
    }

    public function sendMessage(Request $request, $id, $type)
{
    $request->validate(['message' => 'required|string|max:2000']);
    $user = Auth::user();
    $messageable = $this->resolveMessageable($id, $type, $user);
    $isFirstMessage = $messageable->messages()->count() === 0;

    // 1. تخزين رسالة المستخدم وبثها
    $userMessage = Message::create([
        'messageable_id' => $messageable->id,
        'messageable_type' => get_class($messageable),
        'sender_id' => $user->id,
        'sender_type' => 'user',
        'message_text' => $request->message,
    ]);
    // فشل البث (مثلاً مشكلة اتصال بـ Reverb) لا يجب أن يُسقط الطلب بالكامل،
    // لأن الرسالة محفوظة أصلاً في قاعدة البيانات.
    try {
        broadcast(new \App\Events\ChatMessageSent($userMessage->load('sender:id,name')))->toOthers();
    } catch (\Exception $e) {
        \Log::warning("ChatMessageSent broadcast failed (sendMessage/user): " . $e->getMessage());
    }

    // تسمية المحادثة تلقائياً بعنوان مفهوم من محتوى أول رسالة، بدل اسم عشوائي أو تاريخ مجرد
    if ($isFirstMessage) {
        $autoName = \Illuminate\Support\Str::limit(trim($request->message), 40);
        if ($messageable instanceof SupportTicket) {
            $messageable->update(['subject' => $autoName]);
        } else {
            $messageable->update(['name' => $autoName]);
        }
    }
    $chatName = $messageable instanceof SupportTicket ? $messageable->subject : $messageable->name;

    if ($type === 'ai' || (isset($messageable->type) && $messageable->type === 'ai')) {
        $groq = new \App\Services\GroqChatService();
        
        // جلب سياق المحادثة
        $history = $messageable->messages()->latest()->take(10)->get()
            ->map(fn($m) => [
                'role' => $m->sender_type === 'user' ? 'user' : 'assistant',
                'content' => $m->message_text
            ])->reverse()->values()->toArray();

        $result = $groq->chat($history);

        // 2. إذا تم تفعيل طلب الدعم الفني تلقائياً
        if ($result['trigger_support']) {
            // إنشاء تذكرة دعم فني جديدة لهذا المستخدم
            $ticket = \App\Models\SupportTicket::create([
                'user_id' => $user->id,
                'subject' => 'تذكرة محولة تلقائياً: ' . \Illuminate\Support\Str::limit($request->message, 50),
                'priority' => 'high',
                'status' => 'pending',
                'ai_summary' => 'هذه التذكرة تم إنشاؤها تلقائياً بواسطة الأستاذة نور بناءً على طلب المستخدم.',
            ]);

            // نقل رسالة المستخدم الأخيرة لتكون أول رسالة في التذكرة
            Message::create([
                'messageable_id' => $ticket->id,
                'messageable_type' => get_class($ticket),
                'sender_id' => $user->id,
                'sender_type' => 'user',
                'message_text' => $request->message,
            ]);

            // إرسال إشعار للمشرفين
            \App\Models\User::admins()->get()->each->notify(new \App\Notifications\NewTicketNotification($ticket));
        }

        // 3. تخزين رد الذكاء الاصطناعي (الذي يخبر المستخدم بأنه تم تحويله)
        $responseMessage = Message::create([
            'messageable_id' => $messageable->id,
            'messageable_type' => get_class($messageable),
            'sender_id' => null,
            'sender_type' => 'ai',
            'message_text' => $result['content'],
        ]);

        try {
            broadcast(new \App\Events\ChatMessageSent($responseMessage->load('sender:id,name')));
        } catch (\Exception $e) {
            \Log::warning("ChatMessageSent broadcast failed (sendMessage/ai): " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'messages' => [$userMessage, $responseMessage],
            'chat_name' => $chatName,
            'redirect_to_support' => $result['trigger_support'] // نرسل إشارة للفرونت إند
        ]);
    }

    return response()->json(['success' => true, 'messages' => [$userMessage], 'chat_name' => $chatName]);
}



    protected function formatChat($room)
    {
        $lastMsg = $room->messages()->latest()->first();
        return [
            'id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'last_message' => $lastMsg?->message_text ?? 'لا توجد رسائل بعد',
            'status' => $room->status ?? 'open',
            'avatar' => $room->avatar ?? '💬',
            'updated_at' => $room->updated_at?->format('H:i') ?? '',
        ];
    }

    protected function formatTicket($ticket)
    {
        $lastMsg = $ticket->messages()->latest()->first();
        $isDocumentRequest = str_starts_with($ticket->subject ?? '', '📄 طلب استخراج مستند:');
        return [
            'id' => $ticket->id,
            'type' => 'ticket',
            'name' => $ticket->subject ?? 'تذكرة دعم',
            'last_message' => $lastMsg?->message_text ?? 'لا توجد رسائل بعد',
            'status' => $ticket->status ?? 'open',
            'avatar' => $isDocumentRequest ? '📄' : '🛠️',
            'updated_at' => $ticket->updated_at?->format('H:i') ?? '',
        ];
    }

    protected function resolveMessageable($id, $type, $user)
    {
        if ($type === 'ticket') {
            $item = SupportTicket::findOrFail($id);
            if ($item->user_id !== $user->id) abort(403);
        } else { // 'room' or 'ai' or 'support'
            $item = Room::findOrFail($id);
            if ($item->user_id !== $user->id) abort(403);
        }
        return $item;
    }
    public function createNewAiChat(Request $request) {
        $request->validate(['name' => 'nullable|string|max:100']);
        $user = Auth::user();
        $chat = $user->rooms()->create([
            'name' => $request->filled('name') ? $request->name : 'محادثة ' . now()->format('Y-m-d H:i'),
            'type' => 'ai',
            'avatar' => '🤖',
            'status' => 'open'
        ]);
        return response()->json(['chat' => $this->formatChat($chat)]);
    }

public function createNewTicket(Request $request) {
        $request->validate(['name' => 'nullable|string|max:100']);
        $user = Auth::user();
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => $request->filled('name') ? $request->name : 'تذكرة دعم ' . now()->format('Y-m-d H:i'),
            'priority' => 'medium',
            'status' => 'pending',
        ]);
        // Notify admins via database notification
        \App\Models\User::admins()->get()->each->notify(new \App\Notifications\NewTicketNotification($ticket));

        // ✅ Real-time: بث حدث إنشاء تذكرة جديدة للأدمن
        try {
            broadcast(new \App\Events\NewTicketCreatedEvent($ticket))->toOthers();
        } catch (\Exception $e) {
            \Log::warning("NewTicketCreatedEvent broadcast failed: " . $e->getMessage());
        }

        return response()->json(['chat' => $this->formatTicket($ticket)]);
    }

    /**
     * Rename an AI chat room or a support ticket's subject.
     */
    public function renameChat(Request $request, $id, $type)
    {
        $request->validate(['name' => 'required|string|max:100']);
        $user = Auth::user();
        $messageable = $this->resolveMessageable($id, $type, $user);

        if ($messageable instanceof SupportTicket) {
            $messageable->update(['subject' => $request->name]);
            return response()->json(['success' => true, 'chat' => $this->formatTicket($messageable)]);
        }

        $messageable->update(['name' => $request->name]);
        return response()->json(['success' => true, 'chat' => $this->formatChat($messageable)]);
    }

    /**
     * Delete an entire AI chat room or support ticket, along with its messages.
     */
    public function deleteChat($id, $type)
    {
        $user = Auth::user();
        $messageable = $this->resolveMessageable($id, $type, $user);

        $messageable->messages()->delete();
        $messageable->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Delete a single message from an AI chat (support ticket messages stay put).
     */
    public function deleteMessage($id, $type, $messageId)
    {
        $user = Auth::user();
        $messageable = $this->resolveMessageable($id, $type, $user);

        if (!($messageable instanceof Room) || $messageable->type !== 'ai') {
            abort(403, 'لا يمكن حذف رسائل هذه المحادثة');
        }

        $message = $messageable->messages()->where('id', $messageId)->firstOrFail();
        $message->delete();

        return response()->json(['success' => true]);
    }
}


