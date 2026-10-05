<?php

namespace App\Http\Controllers\Staff;

use App\Events\StaffTeamMessageDeleted;
use App\Http\Controllers\Controller;
use App\Models\StaffDirectMessage;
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
        $member = Auth::guard('staff')->user();

        // زيارة شات الفريق تلقائياً تعتبر "قراءة" لأي إشعارات منشن معلّقة،
        // حتى يختفي رقم الشارة بالسايدبار بمجرد ما الموظف يشوف الشات فعلياً.
        StaffNotification::where('staff_member_id', $member->id)
            ->where('type', 'team_mention')
            ->unread()
            ->update(['read_at' => now()]);

        $members = StaffMember::with('linkedAdmin')
            ->where('id', '!=', $member->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn (StaffMember $m) => ['id' => $m->id, 'name' => $m->name, 'avatar' => $m->avatar]);

        return view('staff.team-chat', compact('members'));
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

    // إجراء أمني: تفريغ كل الملفات المرسلة سابقاً (شات الفريق + الرسائل
    // الخاصة كلها) دفعة وحدة، بدون حذف نص الرسائل - تحسباً لأي تسريب
    // بيانات. متاح للمدير فقط.
    public function purgeAllFiles()
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->isManager(), 403);

        $deleted = 0;

        foreach ([StaffTeamMessage::class, StaffDirectMessage::class] as $model) {
            $model::whereNotNull('file_path')->each(function ($row) use (&$deleted) {
                Storage::disk('public')->delete($row->file_path);
                $row->update(['file_path' => null]);
                $deleted++;
            });
        }

        return redirect()->back()->with('success', "تم تفريغ {$deleted} ملف من كل المحادثات نهائياً.");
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
            return response()->json(['success' => false, 'error' => __('لا يمكن إرسال رسالة فارغة')], 422);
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

        // نطابق الاسم الكامل، مش أول كلمة بس - أسماء كتير هون بتبدأ بلقب
        // "م." (مهندس) مشترك، فمطابقة أول كلمة كانت رح تنبّه كل الموظفين
        // اللي أسماؤهم تبدأ بنفس اللقب بدل الشخص المقصود فعلاً.
        $members = StaffMember::where('id', '!=', $sender->id)->where('status', 'active')->get();
        foreach ($members as $member) {
            $fullName = trim($member->name);
            if ($fullName && str_contains($text, '@' . $fullName)) {
                StaffNotification::notify(
                    $member->id,
                    'team_mention',
                    $sender->name . ' ذكرك في شات الفريق',
                    $text,
                    null,
                    route('staff.team-chat.index')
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
