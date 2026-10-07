<?php

namespace App\Http\Controllers;

use App\Models\DocumentShippingDestination;
use App\Models\OfficialDocument;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfficialDocumentRequestController extends Controller
{
    public function show()
    {
        $serviceEnabled = Setting::get('document_service_enabled', true);
        $documents = OfficialDocument::active()->ordered()->get();
        $destinations = DocumentShippingDestination::where('is_active', true)->orderBy('country')->get();
        $whatsappConfigured = filled(Setting::get('document_whatsapp_number'));

        return view('dashboard.document-requests', compact('serviceEnabled', 'documents', 'destinations', 'whatsappConfigured'));
    }

    public function confirm(Request $request)
    {
        abort_unless(Setting::get('document_service_enabled', true), 404);
        $data = $request->validate([
            'documents' => 'required|array|min:1|max:30',
            'documents.*' => ['required', 'integer', 'distinct', Rule::exists('official_documents', 'id')->where('is_active', true)],
            'destination_id' => ['nullable', 'integer', Rule::exists('document_shipping_destinations', 'id')->where('is_active', true)],
            'notes' => 'nullable|string|max:1000',
        ]);
        $number = preg_replace('/\D/', '', (string) Setting::get('document_whatsapp_number'));
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $number)) {
            return back()->withErrors(['documents' => __('رقم التواصل لم يتم إعداده بعد. يرجى المحاولة لاحقاً.')])->withInput();
        }
        $documents = OfficialDocument::whereIn('id', $data['documents'])->get();
        $destination = isset($data['destination_id']) ? DocumentShippingDestination::findOrFail($data['destination_id']) : null;
        $user = $request->user();
        $lines = [__('طلب أوراق رسمية — Orbit'), 'Student ID: '.$user->id, 'Email: '.$user->email, __('الاسم').': '.$user->name];
        $total = 0;
        foreach ($documents as $document) {
            $lines[] = $document->title.' — '.number_format((float) $document->price, 2).' ILS';
            $total += (float) $document->price;
        }
        if ($destination) {
            $total += (float) $destination->price;
            $lines[] = __('الشحن').': '.$destination->country.' — '.$destination->price.' ILS';
        } else {
            $lines[] = __('بدون شحن');
        }
        $lines[] = __('المجموع').': '.number_format($total, 2).' ILS';
        if (filled($data['notes'] ?? null)) {
            $lines[] = __('ملاحظات').': '.$data['notes'];
        }
        $message = implode("\n", $lines);
        $whatsappUrl = 'https://wa.me/'.$number.'?text='.rawurlencode($message);

        // A prepared link only. The student sends the message in WhatsApp.
        // Official document requests do not create technical-support tickets.
        return view('dashboard.document-confirm', compact('message', 'whatsappUrl'));
    }
}
