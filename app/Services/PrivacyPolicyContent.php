<?php

namespace App\Services;

use App\Models\PrivacyPolicy;
use Illuminate\Support\Facades\Schema;

class PrivacyPolicyContent
{
    public function policy(): ?PrivacyPolicy
    {
        return Schema::hasTable('privacy_policies') ? PrivacyPolicy::find(1) : null;
    }

    public function content(string $locale): string
    {
        $field = $locale === 'en' ? 'content_en' : 'content_ar';
        return $this->policy()?->$field ?? view('guest.partials.privacy-policy-default', ['policyLocale' => $locale])->render();
    }

    public function sanitize(string $html): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="policy-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->getElementById('policy-root');
        $allowed = ['p', 'br', 'h1', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'ul', 'ol', 'li', 'a', 'blockquote', 'section', 'div'];
        $clean = function ($parent) use (&$clean, $allowed) {
            foreach (iterator_to_array($parent->childNodes) as $node) {
                if ($node instanceof \DOMComment) { $parent->removeChild($node); continue; }
                if (!$node instanceof \DOMElement) continue;
                if (!in_array(strtolower($node->tagName), $allowed, true)) {
                    $parent->removeChild($node);
                    continue;
                }
                foreach (iterator_to_array($node->attributes) as $attribute) {
                    $name = $attribute->name;
                    $value = $attribute->value;
                    $valid = false;
                    if ($name === 'class') {
                        $value = implode(' ', array_filter(explode(' ', $value), fn ($class) => preg_match('/^(policy-title|ql-(align-(left|right|center|justify)|direction-(rtl|ltr)|indent-[1-8]|size-(small|large|huge)))$/', $class)));
                        $valid = $value !== '';
                    } elseif ($name === 'style') {
                        $styles = [];
                        foreach (explode(';', $value) as $style) {
                            if (preg_match('/^\s*(color|background-color|text-align|font-size)\s*:\s*([a-z0-9#.,%()\s-]+)\s*$/i', $style, $match)
                                && !preg_match('/url|expression|var\s*\(/i', $match[2])) {
                                $styles[] = $match[1].':'.$match[2];
                            }
                        }
                        $value = implode(';', $styles);
                        $valid = $value !== '';
                    } elseif ($name === 'href' && $node->tagName === 'a') {
                        $valid = (bool) preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $value);
                    } elseif ($name === 'dir') {
                        $valid = in_array($value, ['rtl', 'ltr'], true);
                    }
                    if ($valid) $node->setAttribute($name, $value);
                    else $node->removeAttribute($name);
                }
                if ($node->tagName === 'a') {
                    $node->setAttribute('rel', 'noopener noreferrer');
                    if ($node->hasAttribute('href') && !str_starts_with($node->getAttribute('href'), '#')) {
                        $node->setAttribute('target', '_blank');
                    }
                }
                $clean($node);
            }
        };
        $clean($root);
        $result = '';
        foreach ($root->childNodes as $node) $result .= $dom->saveHTML($node);
        return $result;
    }
}
