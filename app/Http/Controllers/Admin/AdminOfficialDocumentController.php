<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficialDocument;
use Illuminate\Http\Request;

class AdminOfficialDocumentController extends Controller
{
    public function index()
    {
        $documents = OfficialDocument::ordered()->get();
        $destinations = \App\Models\DocumentShippingDestination::orderBy('country')->get();
        return view('admin.official-documents', compact('documents', 'destinations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'icon' => 'nullable|string|max:10',
            'title' => 'required|string|max:255',
            'source' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['icon'] = $validated['icon'] ?: '📄';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['show_price'] = $request->boolean('show_price');

        OfficialDocument::create($validated);

        return redirect()->route('admin.official-documents.index')->with('success', __('تم إضافة المستند بنجاح'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['document_whatsapp_number' => ['required', 'regex:/^\+?[1-9][0-9]{7,14}$/']]);
        \App\Models\Setting::set('document_whatsapp_number', $data['document_whatsapp_number']);
        return back()->with('success', __('تم تحديث رقم واتساب'));
    }

    public function storeDestination(Request $request)
    {
        $data = $request->validate(['country' => 'required|string|max:100', 'price' => 'required|numeric|min:0|max:99999999']);
        \App\Models\DocumentShippingDestination::create($data + ['is_active' => $request->boolean('is_active')]);
        return back()->with('success', __('تم حفظ دولة الشحن'));
    }

    public function updateDestination(Request $request, \App\Models\DocumentShippingDestination $destination)
    {
        $data = $request->validate(['country' => 'required|string|max:100', 'price' => 'required|numeric|min:0|max:99999999']);
        $destination->update($data + ['is_active' => $request->boolean('is_active')]);
        return back()->with('success', __('تم حفظ دولة الشحن'));
    }

    public function destroyDestination(\App\Models\DocumentShippingDestination $destination)
    {
        $destination->delete();
        return back()->with('success', __('تم حذف دولة الشحن'));
    }

    public function update(Request $request, OfficialDocument $officialDocument)
    {
        $validated = $request->validate([
            'icon' => 'nullable|string|max:10',
            'title' => 'required|string|max:255',
            'source' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['icon'] = $validated['icon'] ?: '📄';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['show_price'] = $request->boolean('show_price');

        $officialDocument->update($validated);

        return redirect()->route('admin.official-documents.index')->with('success', __('تم تحديث المستند بنجاح'));
    }

    public function destroy(OfficialDocument $officialDocument)
    {
        $officialDocument->delete();

        return redirect()->route('admin.official-documents.index')->with('success', __('تم حذف المستند بنجاح'));
    }

    public function toggleStatus(OfficialDocument $officialDocument)
    {
        $officialDocument->update(['is_active' => !$officialDocument->is_active]);

        return redirect()->route('admin.official-documents.index')->with('success', __('تم تغيير حالة المستند بنجاح'));
    }
}
