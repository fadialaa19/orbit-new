<?php

namespace App\Http\Controllers;

use App\Services\TranslationService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class UiTranslationController extends Controller
{
    public function __invoke(Request $request, TranslationService $translator)
    {
        $data = $request->validate(['token' => 'required|string|max:100000']);
        abort_unless(app()->getLocale() === 'en', 422);
        try {
            $payload = json_decode(Crypt::decryptString($data['token']), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException | \JsonException $e) {
            abort(422);
        }
        abort_unless(($payload['expires'] ?? 0) >= time() && is_array($payload['texts'] ?? null), 422);
        $texts = $payload['texts'];
        abort_if(count($texts) > 20 || array_filter($texts, fn ($text) => !is_string($text)), 422);
        abort_if(array_sum(array_map('mb_strlen', $texts)) > 10000, 422);
        $translated = $translator->translateList($texts);
        $result = [];
        foreach ($texts as $index => $text) {
            $value = $translated[$index] ?? $text;
            if ($value !== $text && !preg_match('/\p{Arabic}/u', $value)) {
                $result[$text] = $value;
            }
        }
        return response()->json(['translations' => $result]);
    }
}
