<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\XpRedemptionRequest;
use App\Services\PrivateSupportStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class XpAttachmentController extends Controller
{
    public function __invoke(Request $request, Message $message)
    {
        abort_unless($message->messageable_type === XpRedemptionRequest::class && ! $message->is_removed && $message->file_path, 404);
        $user = $request->user();
        $redemption = $message->messageable;
        abort_unless($user->status === 'active' && $redemption && ((int) $redemption->user_id === (int) $user->id || ($user->isAdmin() && ($user->isSuperAdmin() || in_array('xp-requests', $user->permissions ?? [], true)))), 403);
        $disk = $message->storage_disk === 'support_private' ? PrivateSupportStorage::disk() : Storage::disk('public');
        abort_unless($disk->exists($message->file_path), 404);

        return $disk->download($message->file_path, basename($message->file_path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Type' => 'application/octet-stream']);
    }
}
