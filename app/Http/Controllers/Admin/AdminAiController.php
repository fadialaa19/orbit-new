<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiConfiguration;
use App\Models\AiKnowledgeEntry;
use App\Models\Setting;
use App\Services\GroqChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAiController extends Controller
{
    public function index()
    {
        $configuration = AiConfiguration::first() ?? new AiConfiguration(['system_prompt' => GroqChatService::defaultPrompt(), 'temperature' => 0.4, 'max_tokens' => 2048]);
        $entries = AiKnowledgeEntry::latest()->paginate(20);
        $revisions = DB::table('ai_configuration_revisions')->latest()->limit(10)->get();
        $providerReady = filled(config('services.groq.key')) || filled(Setting::get('ai_api_key')) || filled(config('services.gemini.key'));

        return view('admin.ai', compact('configuration', 'entries', 'revisions', 'providerReady'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'system_prompt' => 'required|string|max:30000', 'instructions' => 'nullable|string|max:20000',
            'temperature' => 'required|numeric|min:0|max:1', 'max_tokens' => 'required|integer|min:256|max:4096',
        ]);
        DB::transaction(function () use ($data) {
            AiConfiguration::updateOrCreate(['id' => 1], $data);
            DB::table('ai_configuration_revisions')->insert(['user_id' => auth()->id(), 'configuration' => json_encode($data), 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', __('تم حفظ تعليمات المساعد الذكي'));
    }

    public function storeKnowledge(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'content' => 'nullable|string|max:30000', 'file' => 'nullable|file|mimes:txt,md|max:1024']);
        $content = $data['content'] ?? '';
        if ($request->hasFile('file')) {
            $content .= "\n".file_get_contents($request->file('file')->getRealPath());
        }
        if (! mb_check_encoding($content, 'UTF-8') || mb_strlen($content) > 30000 || blank($content)) {
            return back()->withErrors(['content' => __('أدخل نصاً صالحاً لا يزيد عن 30000 حرف.')]);
        }
        AiKnowledgeEntry::create(['title' => $data['title'], 'content' => $content, 'is_active' => $request->boolean('is_active'), 'created_by' => auth()->id()]);

        return back()->with('success', __('تم إضافة معلومات المساعد'));
    }

    public function updateKnowledge(Request $request, AiKnowledgeEntry $entry)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'content' => 'required|string|max:30000']);
        $entry->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', __('تم تحديث معلومات المساعد'));
    }

    public function destroyKnowledge(AiKnowledgeEntry $entry)
    {
        $entry->delete();

        return back()->with('success', __('تم حذف معلومات المساعد'));
    }
}
