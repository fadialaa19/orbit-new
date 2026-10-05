<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;

class DeferredTranslations
{
    public function shouldDefer(): bool
    {
        return app()->bound('request') && request()->isMethod('GET')
            && !request()->expectsJson() && request()->route() !== null;
    }

    public function add(string $text): void
    {
        $pending = request()->attributes->get('orbit.translation.pending', []);
        // Keep batches small enough for one bounded provider request.
        $chunk = '';
        foreach (preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if ($chunk !== '' && mb_strlen($chunk.$part) > 2500) {
                $pending[trim($chunk)] = trim($chunk);
                $chunk = '';
            }
            $chunk .= $part;
        }
        if (trim($chunk) !== '') {
            $pending[trim($chunk)] = trim($chunk);
        }
        request()->attributes->set('orbit.translation.pending', $pending);
    }

    public function batches(): array
    {
        $batches = [];
        $chunk = [];
        $length = 0;
        foreach (request()->attributes->get('orbit.translation.pending', []) as $text) {
            if ($chunk && (count($chunk) >= 20 || $length + mb_strlen($text) > 5000)) {
                $batches[] = $this->batch($chunk);
                $chunk = [];
                $length = 0;
            }
            $chunk[] = $text;
            $length += mb_strlen($text);
        }
        if ($chunk) {
            $batches[] = $this->batch($chunk);
        }
        return $batches;
    }

    private function batch(array $texts): array
    {
        return ['token' => Crypt::encryptString(json_encode([
            'texts' => $texts, 'expires' => time() + 1800,
        ], JSON_UNESCAPED_UNICODE))];
    }
}
