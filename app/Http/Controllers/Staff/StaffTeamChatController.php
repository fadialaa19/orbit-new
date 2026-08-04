<?php

namespace App\Http\Controllers\Staff;

use App\Events\StaffTeamMessageDeleted;
use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Models\StaffNotification;
use App\Models\StaffTeamMessage;
use App\Services\StaffCallService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StaffTeamChatController extends Controller
{
    private const CALL_SCOPE = 'team';

    public function index()
    {
        return view('staff.team-chat');
    }

    public function callStatus(StaffCallService $calls)
    {
        return response()->json($calls->status(self::CALL_SCOPE));
    }

    public function callStart(Request $request, StaffCallService $calls)
    {
        $validated = $request->validate([
            'meet_url' => 'required|url|starts_with:https://meet.google.com/',
        ]);

        $member = Auth::guard('staff')->user();

        return response()->json($calls->start(self::CALL_SCOPE, $member, $validated['meet_url'], StaffCallService::channelsFor(self::CALL_SCOPE)));
    }

    public function callEnd(StaffCallService $calls)
    {
        return response()->json($calls->end(self::CALL_SCOPE, StaffCallService::channelsFor(self::CALL_SCOPE)));
    }

    public function messages()
    {
        $messages = StaffTeamMessage::with('sender:id,name,avatar')
            ->orderBy('created_at')
            ->limit(200)
            ->get()
            ->map(fn ($m) => $this->format($m));

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request)
    {
        if (!$request->filled('message') && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'error' => 'لا يمكن إرسال رسالة فارغة'], 422);
        }

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'file' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('staff_team_chat', 'public');
        }

        $member = Auth::guard('staff')->user();

        $message = StaffTeamMessage::create([
            'sender_id' => $member->id,
            'message_text' => $validated['message'] ?? null,
            'file_path' => $filePath,
        ]);

        $this->notifyMentions($validated['message'] ?? '', $member);

        try {
            broadcast(new \App\Events\StaffTeamMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Staff team chat broadcast failed: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => $this->format($message)]);
    }

    // السماح بالحذف لصاحب الرسالة نفسه، أو للمدير كصلاحية إشراف على الشات.
    public function destroy(StaffTeamMessage $message)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($message->sender_id === $member->id || $member->isManager(), 403);

        if ($message->file_path) {
            Storage::disk('public')->delete($message->file_path);
        }

        $messageId = $message->id;
        $message->delete();

        try {
            broadcast(new StaffTeamMessageDeleted($messageId))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Staff team chat delete broadcast failed: ' . $e->getMessage());
        }

        return response()->json(['success' => true]);
    }

    /**
     * @mention بالاسم (أول كلمة من اسم الموظف) بيبعث إشعار فوري للشخص
     * المذكور، بدل ما يضيع بزحمة رسائل القروب.
     */
    private function notifyMentions(string $text, StaffMember $sender): void
    {
        if (!str_contains($text, '@')) {
            return;
        }

        $members = StaffMember::where('id', '!=', $sender->id)->where('status', 'active')->get();
        foreach ($members as $member) {
            $firstName = explode(' ', trim($member->name))[0] ?? $member->name;
            if ($firstName && str_contains($text, '@' . $firstName)) {
                StaffNotification::notify(
                    $member->id,
                    'team_mention',
                    $sender->name . ' ذكرك في شات الفريق',
                    $text,
                );
            }
        }
    }

    private function format(StaffTeamMessage $m): array
    {
        return [
            'id' => $m->id,
            'sender' => $m->sender,
            'message_text' => $m->message_text,
            'file_url' => $m->file_url,
            'created_at' => $m->created_at->toISOString(),
        ];
    }
}
