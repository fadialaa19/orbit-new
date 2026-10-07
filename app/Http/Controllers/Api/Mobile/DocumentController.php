<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\StudentDocument;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * JSON equivalent of StudentDashboardController's document endpoints
 * (storeDocument/renameDocument/destroyDocument) - identical validation and
 * category-replace behavior.
 */
class DocumentController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'documents' => $request->user()->documents()->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:100',
            'category' => 'nullable|string|max:50',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:3072',
        ]);

        $user = $request->user();
        $path = \App\Services\PrivateSupportStorage::disk()->putFile('private/student-documents', $request->file('file'));

        if (!empty($validated['category'])) {
            $existing = StudentDocument::where('user_id', $user->id)
                ->where('category', $validated['category'])
                ->first();

            if ($existing) {
                try {
                    $existing->disk()->delete($existing->file_path);
                } catch (\Throwable $e) {
                }
                $existing->update([
                    'label' => $validated['label'],
                    'file_path' => $path,
                    'storage_disk' => 'support_private',
                    'status' => 'pending',
                    'admin_note' => null,
                ]);

                $this->refreshProfileCompletionAndReferral($user);

                return response()->json(['message' => 'تم تحديث المستند بنجاح', 'document' => $existing->fresh()]);
            }
        }

        $document = StudentDocument::create([
            'user_id' => $user->id,
            'category' => $validated['category'] ?? null,
            'label' => $validated['label'],
            'file_path' => $path,
                    'storage_disk' => 'support_private',
        ]);

        $this->refreshProfileCompletionAndReferral($user);

        return response()->json(['message' => 'تم رفع المستند بنجاح', 'document' => $document], 201);
    }

    public function update(Request $request, StudentDocument $document)
    {
        abort_unless($document->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'label' => 'required|string|max:100',
        ]);

        $document->update(['label' => $validated['label']]);

        return response()->json(['message' => 'تم إعادة تسمية المستند بنجاح', 'document' => $document]);
    }

    public function destroy(Request $request, StudentDocument $document)
    {
        abort_unless($document->user_id === $request->user()->id, 403);

        try {
            $document->disk()->delete($document->file_path);
        } catch (\Throwable $e) {
        }
        $document->delete();
        $this->refreshProfileCompletionAndReferral($request->user());

        return response()->json(['message' => 'تم حذف المستند بنجاح']);
    }

    private function refreshProfileCompletionAndReferral($user): void
    {
        $user->profile_completion = $user->calculateProfileCompletion();
        $user->save();

        app(XpService::class)->checkReferralReward($user);
    }
}
