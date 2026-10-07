<?php

namespace App\Http\Controllers;

use App\Models\StudentDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentDocumentDownloadController extends Controller
{
    public function __invoke(Request $request, StudentDocument $document)
    {
        $user = $request->user();
        abort_unless((int) $document->user_id === (int) $user->id || ($user->isAdmin() && $user->status === 'active' && ($user->isSuperAdmin() || in_array('students-documents', $user->permissions ?? [], true))), 403);
        DB::table('student_access_events')->insert(['student_id' => $document->user_id, 'actor_id' => $user->id, 'actor_guard' => 'web', 'action' => 'document_downloaded', 'document_id' => $document->id, 'created_at' => now()]);

        return $document->disk()->download($document->file_path, 'document.'.pathinfo($document->file_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }
}
