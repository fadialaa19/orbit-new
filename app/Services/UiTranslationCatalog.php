<?php

namespace App\Services;

class UiTranslationCatalog
{
    public function all(): array
    {
        $catalog = json_decode(file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);
        $normalized = [];
        foreach ($catalog as $key => $value) {
            $normalized[preg_replace('/\s+/u', ' ', trim($key))] = $value;
        }

        return $normalized;
    }
}
