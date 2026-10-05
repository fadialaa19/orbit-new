<?php

namespace App\Http\Controllers\Staff;

use App\Events\StaffDirectMessageDeleted;
use App\Events\StaffDirectMessageSent;
use App\Http\Controllers\Controller;
use App\Models\StaffDirectMessage;
use App\Models\StaffMember;
use App\Models\StaffNotification;
use App\Services\StaffCallService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StaffDirectMessageController extends Controller
{
    public function callStatus(StaffMember $staffMember, StaffCallService $calls)
    {
        $member = Auth::guard('staff')->user();
        $scope = StaffCallService::dmScope($member->id, $staffMember->id);

        return response()->json($calls->status($scope));
    }

    public function callStart(Request $request, StaffMember $staffMember, StaffCallService $calls)
    {
        $validated = $request->validate([
            'meet_url' => 'required|url|starts_with:https://meet.google.com/',
        ]);

        $member = Auth::guard('staff')->user();
        $scope = StaffCallService::dmScope($member->id, $staffMember->id);

        return response()->json($calls->start($scope, $member, $validated['meet_url'], StaffCallService::channelsFor($scope)));
    }

    public function callEnd(StaffMember $staffMember, StaffCallService $calls)
    {
        $member = Auth::guard('staff')->user();
        $scope = StaffCallService::dmScope($member->id, $staffMember->id);

        return response()->json($calls->end($scope, StaffCallService::channelsFor($scope)));
    }

    public function index()
    {
        $member = Auth::guard('staff')->user();

        $members = StaffMember::where('id', '!=', $member->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(function ($m) use ($member) {
                $unread = StaffDirectMessage::where('sender_id', $m->id)
                    ->where('recipient_id', $member->id)
                    ->whereNull('read_at')
                    ->count();

                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'avatar' => $m->avatar,
                    'job_title' => $m->job_title,
                    'custom_status' => $m->custom_status,
                    'is_online' => $m->is_online,
                    'unread_count' => $unread,
                ];
            });

        return view('staff.messages.index', compact('members'));
    }

    public function show(StaffMember $staffMember)
    {
        $member = Auth::guard('staff')->user();
        abort_if($staffMember->id === $member->id, 404);

        return view('staff.messages.show', ['otherMember' => $staffMember]);
    }

    public function messages(StaffMember $staffMember)
    {
        $member = Auth::guard('staff')->user();

        $messages = StaffDirectMessage::between($member->id, $staffMember->id)
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        StaffDirectMessage::where('sender_id', $staffMember->id)
            ->where('recipient_id', $member->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['messages' => $messages->map(fn ($m) => $this->format($m))]);
    }

    public function send(Request $request, StaffMember $staffMember)
    {
        $member = Auth::guard('staff')->user();
        abort_if($staffMember->id === $member->id, 422);

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'error' => __('لا يمكن إرسال رسالة فارغة')], 422);
        }

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'file' => 'nullable|file|max:10240',
            'is_urgent' => 'nullable|boolean',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('staff_dm', 'public');
        }

        $message = StaffDirectMessage::create([
            'sender_id' => $member->id,
            'recipient_id' => $staffMember->id,
            'message_text' => $validated['message'] ?? null,
            'file_path' => $filePath,
            'is_urgent' => $request->boolean('is_urgent'),
        ]);

        StaffNotification::notify(
            $staffMember->id,
            $request->boolean('is_urgent') ? 'dm_urgent' : 'dm',
            ($request->boolean('is_urgent') ? '🚨 رسالة مستعجلة من ' : 'رسالة جديدة من ') . $member->name,
            $validated['message'] ?? null,
            null,
            route('staff.messages.show', $member->id)
        );

        try {
            broadcast(new StaffDirectMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            \Log::warning('Staff DM broadcast failed: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => $this->format($message)]);
    }

    public function destroy(StaffDirectMessage $message)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($message->sender_id === $member->id, 403);

        if ($message->file_path) {
            Storage::disk('public')->delete($message->file_path);
        }

        $messageId = $message->id;
        $otherPartyId = $message->recipient_id;
        $message->delete();

        try {
            broadcast(new StaffDirectMessageDeleted($messageId, $otherPartyId));
        } catch (\Throwable $e) {
            \Log::warning('Staff DM delete broadcast failed: ' . $e->getMessage());
        }

        return response()->json(['success' => true]);
    }

    private function format(StaffDirectMessage $m): array
    {
        return [
            'id' => $m->id,
            'sender_id' => $m->sender_id,
            'message_text' => $m->message_text,
            'file_url' => $m->file_url,
            'is_urgent' => $m->is_urgent,
            'read_at' => $m->read_at?->toISOString(),
            'created_at' => $m->created_at->toISOString(),
        ];
    }
}
