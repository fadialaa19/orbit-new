<?php

namespace App\Http\Controllers\Admin;

use App\Events\AdminChatMessageSent;
use App\Http\Controllers\Controller;
use App\Models\AdminChatMessage;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminTeamChatController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(Setting::get('admin_chat_enabled', true), 404, 'شات المدراء الداخلي متوقف حالياً.');
    }

    public function index()
    {
        $this->ensureEnabled();

        return view('admin.team-chat');
    }

    public function messages()
    {
        $this->ensureEnabled();

        $messages = AdminChatMessage::with('sender:id,name,avatar')
            ->orderBy('created_at')
            ->limit(200)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'sender' => $m->sender,
                'message_text' => $m->message_text,
                'file_url' => $m->file_url,
                'created_at' => $m->created_at->toISOString(),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request)
    {
        $this->ensureEnabled();

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'error' => __('لا يمكن إرسال رسالة فارغة')], 422);
        }

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'file' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('admin_chat', 'public');
        }

        $message = AdminChatMessage::create([
            'sender_id' => auth()->id(),
            'message_text' => $validated['message'] ?? null,
            'file_path' => $filePath,
        ]);

        try {
            broadcast(new AdminChatMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Admin chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender' => $message->sender()->select('id', 'name', 'avatar')->first(),
                'message_text' => $message->message_text,
                'file_url' => $message->file_url,
                'created_at' => $message->created_at->toISOString(),
            ],
        ]);
    }
}
