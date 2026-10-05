<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrivacyPolicy;
use App\Services\PrivacyPolicyContent;
use Illuminate\Http\Request;

class AdminPrivacyPolicyController extends Controller
{
    public function edit(PrivacyPolicyContent $content)
    {
        return view('admin.privacy-policy', [
            'contentAr' => $content->content('ar'), 'contentEn' => $content->content('en'),
        ]);
    }

    public function update(Request $request, PrivacyPolicyContent $content)
    {
        $data = $request->validate([
            'content_ar' => 'required|string|max:100000',
            'content_en' => 'required|string|max:100000',
        ]);
        foreach ($data as $field => $html) {
            $data[$field] = $content->sanitize($html);
            if (!preg_match('/[^\s\p{Z}]/u', html_entity_decode(strip_tags($data[$field]), ENT_QUOTES, 'UTF-8'))) {
                throw \Illuminate\Validation\ValidationException::withMessages([$field => __('أدخل نص السياسات قبل الحفظ.')]);
            }
        }
        PrivacyPolicy::updateOrCreate(['id' => 1], $data);
        return redirect()->route('admin.privacy-policy.edit')->with('success', __('تم تحديث سياسات الخصوصية بنجاح.'));
    }
}
