<?php

namespace App\Services;

use App\Events\StaffCallEnded;
use App\Events\StaffCallStarted;
use App\Models\StaffCall;
use App\Models\StaffMember;
use Illuminate\Broadcasting\PrivateChannel;

class StaffCallService
{
    public function status(string $scope): array
    {
        $call = StaffCall::where('scope', $scope)->first();

        return $this->format($call);
    }

    // لو في مكالمة نشطة أصلاً على نفس الـ scope، منرجع نفس الرابط بالضبط
    // عشان الكل يدخل لنفس الغرفة بدل ما كل واحد يعمل مكالمة جديدة.
    public function start(string $scope, StaffMember $member, array $channels): array
    {
        $call = StaffCall::firstOrCreate(['scope' => $scope]);

        if (!$call->isActive()) {
            $call->started_by = $member->id;
            $call->started_at = now();
            if (!$call->meet_code) {
                $call->meet_code = $this->generateCode();
            }
            $call->save();

            broadcast(new StaffCallStarted($scope, $call->fresh('starter'), $channels))->toOthers();
        }

        return $this->format($call->fresh('starter'));
    }

    public function end(string $scope, array $channels): array
    {
        $call = StaffCall::where('scope', $scope)->first();

        if ($call && $call->isActive()) {
            $call->started_at = null;
            $call->started_by = null;
            $call->save();

            broadcast(new StaffCallEnded($scope, $channels))->toOthers();
        }

        return $this->format($call);
    }

    public static function dmScope(int $idA, int $idB): string
    {
        $pair = [$idA, $idB];
        sort($pair);

        return 'dm:' . $pair[0] . '-' . $pair[1];
    }

    public static function channelsFor(string $scope): array
    {
        if ($scope === 'team') {
            return [new PrivateChannel('staff.team-chat')];
        }

        $ids = explode('-', substr($scope, 3));

        return [
            new PrivateChannel('staff.member.' . $ids[0]),
            new PrivateChannel('staff.member.' . $ids[1]),
        ];
    }

    private function format(?StaffCall $call): array
    {
        if (!$call || !$call->isActive()) {
            return ['active' => false];
        }

        return [
            'active' => true,
            'meet_url' => 'https://meet.google.com/' . $call->meet_code,
            'started_by' => $call->starter?->name,
        ];
    }

    private function generateCode(): string
    {
        $part = fn (int $len) => collect(range(1, $len))->map(fn () => chr(random_int(97, 122)))->implode('');

        return $part(3) . '-' . $part(4) . '-' . $part(3);
    }
}
