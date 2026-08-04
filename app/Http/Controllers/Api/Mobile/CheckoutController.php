<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Scholarship;
use Illuminate\Http\Request;

/**
 * JSON equivalent of StudentScholarshipCheckoutController - same manual
 * bank-transfer proof-of-payment flow (no gateway), same FREE_MODE bypass.
 */
class CheckoutController extends Controller
{
    public function status(Request $request, Scholarship $scholarship)
    {
        if ($scholarship->status !== 'active') {
            abort(404);
        }

        $order = Order::forUserAndScholarship($request->user()->id, $scholarship->id)
            ->whereIn('status', ['pending', 'paid'])
            ->latest()
            ->first();

        return response()->json([
            'has_paid' => $order?->status === 'paid',
            'order' => $order,
            'free_mode' => (bool) config('app.free_mode'),
        ]);
    }

    public function store(Request $request, Scholarship $scholarship)
    {
        $user = $request->user();

        if (config('app.free_mode')) {
            $existing = Order::forUserAndScholarship($user->id, $scholarship->id)
                ->whereIn('status', ['paid', 'pending'])
                ->first();

            if ($existing && $existing->status === 'paid') {
                return response()->json(['message' => 'تم الدفع سابقاً — استمرار التقديم', 'order' => $existing]);
            }

            if ($existing && $existing->status === 'pending') {
                $existing->update([
                    'status' => 'paid',
                    'payment_method' => 'free_mode',
                    'transaction_id' => 'free_mode',
                    'bank_name' => null,
                    'transfer_from' => null,
                    'receipt_image' => null,
                    'admin_notes' => 'تم تفعيل الوصول المجاني تلقائياً بسبب FREE_MODE',
                ]);

                return response()->json(['message' => 'تم تفعيل المنحة مجاناً بنجاح', 'order' => $existing->fresh()]);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'scholarship_id' => $scholarship->id,
                'amount' => (float) ($scholarship->price ?? 0),
                'status' => 'paid',
                'payment_method' => 'free_mode',
                'transaction_id' => 'free_mode',
                'admin_notes' => 'تم تفعيل الوصول المجاني تلقائياً بسبب FREE_MODE',
            ]);

            return response()->json(['message' => 'تم تفعيل المنحة مجاناً بنجاح', 'order' => $order], 201);
        }

        if ($scholarship->status !== 'active') {
            abort(404);
        }

        $existing = Order::forUserAndScholarship($user->id, $scholarship->id)
            ->whereIn('status', ['pending', 'paid'])
            ->first();

        if ($existing && $existing->status === 'paid') {
            return response()->json(['message' => 'تم الدفع سابقاً — استمرار التقديم', 'order' => $existing]);
        }

        if ($existing && $existing->status === 'pending') {
            return response()->json(['message' => 'لديك طلب قيد المراجعة لهذه المنحة'], 409);
        }

        $validated = $request->validate([
            'payment_method' => 'required|string|max:50',
            'transaction_id' => 'required|string|max:120',
            'bank_name' => 'required|string|max:120',
            'transfer_from' => 'required|string|max:120',
            'receipt_image' => 'nullable|image|max:5120',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_image')) {
            $receiptPath = $request->file('receipt_image')->store('receipts', 'public');
        }

        $order = Order::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'amount' => (float) ($scholarship->price ?? 0),
            'status' => 'pending',
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'],
            'bank_name' => $validated['bank_name'],
            'transfer_from' => $validated['transfer_from'],
            'receipt_image' => $receiptPath,
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'تم إرسال بيانات الدفع بنجاح. سيتم مراجعة طلبك من الأدمن',
            'order' => $order,
        ], 201);
    }
}
