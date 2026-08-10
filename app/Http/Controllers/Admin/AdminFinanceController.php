<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminFinanceController extends Controller
{
    public function index()
    {
        $totalRevenue = (float) FinancialTransaction::revenue()->sum('amount');
        $totalExpense = (float) FinancialTransaction::expense()->sum('amount');
        $campaignBudget = (float) FinancialTransaction::expense()->where('category', 'ad_campaigns')->sum('amount');

        $recent = FinancialTransaction::with('creator')->latest('occurred_at')->latest('id')->take(10)->get();

        return view('admin.finance.index', [
            'totalRevenue' => $totalRevenue,
            'totalExpense' => $totalExpense,
            'balance' => $totalRevenue - $totalExpense,
            'campaignBudget' => $campaignBudget,
            'recent' => $recent,
            'revenueCategories' => FinancialTransaction::REVENUE_CATEGORIES,
            'expenseCategories' => FinancialTransaction::EXPENSE_CATEGORIES,
            'currencies' => FinancialTransaction::CURRENCIES,
        ]);
    }

    public function transactions(Request $request)
    {
        $query = FinancialTransaction::with('creator')->latest('occurred_at')->latest('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }
        if ($request->filled('from')) {
            $query->whereDate('occurred_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('occurred_at', '<=', $request->to);
        }

        $transactions = $query->paginate(20)->withQueryString();

        return view('admin.finance.transactions', [
            'transactions' => $transactions,
            'revenueCategories' => FinancialTransaction::REVENUE_CATEGORIES,
            'expenseCategories' => FinancialTransaction::EXPENSE_CATEGORIES,
            'currencies' => FinancialTransaction::CURRENCIES,
        ]);
    }

    public function store(Request $request)
    {
        $isRevenue = $request->type === 'revenue';
        $validCategories = array_keys($isRevenue ? FinancialTransaction::REVENUE_CATEGORIES : FinancialTransaction::EXPENSE_CATEGORIES);

        $validated = $request->validate([
            'type' => 'required|in:revenue,expense',
            'amount' => 'required|numeric|min:0.01|max:999999999.99',
            'currency' => 'required|in:' . implode(',', FinancialTransaction::CURRENCIES),
            'category' => 'required|in:' . implode(',', $validCategories),
            'recipient' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'occurred_at' => 'required|date',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('financial_attachments', 'public');
        }

        $transaction = FinancialTransaction::create([
            ...$validated,
            'attachment_path' => $attachmentPath,
            'created_by' => Auth::guard('web')->id(),
        ]);

        // رقم الفاتورة/المعاملة لا يُدخله الأدمن يدوياً (تفادياً للتكرار أو
        // الخطأ) - يُولَّد تلقائياً من رقم القيد نفسه، نفس فكرة رقم الطالب
        // الفريد #ORB-{id}.
        if ($isRevenue) {
            $transaction->update(['reference_number' => '#ORB-fees-' . $transaction->id]);
        }

        $label = $isRevenue ? 'الإيراد' : 'المصروف';

        return redirect()->back()->with('success', "تم تسجيل {$label} بنجاح" . ($isRevenue ? " (رقم الفاتورة: {$transaction->reference_number})" : ''));
    }

    public function update(Request $request, FinancialTransaction $transaction)
    {
        $isRevenue = $transaction->type === 'revenue';
        $validCategories = array_keys($isRevenue ? FinancialTransaction::REVENUE_CATEGORIES : FinancialTransaction::EXPENSE_CATEGORIES);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:999999999.99',
            'currency' => 'required|in:' . implode(',', FinancialTransaction::CURRENCIES),
            'category' => 'required|in:' . implode(',', $validCategories),
            'recipient' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'occurred_at' => 'required|date',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        if ($request->hasFile('attachment')) {
            if ($transaction->attachment_path) {
                \Storage::disk('public')->delete($transaction->attachment_path);
            }
            $validated['attachment_path'] = $request->file('attachment')->store('financial_attachments', 'public');
        }
        unset($validated['attachment']);

        $transaction->update($validated);

        return redirect()->back()->with('success', 'تم تعديل القيد بنجاح');
    }

    public function destroy(FinancialTransaction $transaction)
    {
        if ($transaction->attachment_path) {
            \Storage::disk('public')->delete($transaction->attachment_path);
        }
        $transaction->delete();

        return redirect()->back()->with('success', 'تم حذف القيد بنجاح');
    }

    public function reports(Request $request)
    {
        [$from, $to] = $this->resolveDateRange($request);

        $query = FinancialTransaction::query()->whereDate('occurred_at', '>=', $from)->whereDate('occurred_at', '<=', $to);

        if ($request->filled('report_type') && $request->report_type !== 'full') {
            $query->where('type', $request->report_type);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $transactions = (clone $query)->orderBy('occurred_at')->get();

        $totalRevenue = (float) (clone $query)->where('type', 'revenue')->sum('amount');
        $totalExpense = (float) (clone $query)->where('type', 'expense')->sum('amount');

        $splitPercent = (float) $request->input('split_percent', 50);
        $splitPercent = max(0, min(100, $splitPercent));
        $netProfit = $totalRevenue - $totalExpense;

        return view('admin.finance.reports', [
            'transactions' => $transactions,
            'totalRevenue' => $totalRevenue,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'splitPercent' => $splitPercent,
            'developerShare' => $netProfit > 0 ? $netProfit * ($splitPercent / 100) : 0,
            'partnerShare' => $netProfit > 0 ? $netProfit * ((100 - $splitPercent) / 100) : 0,
            'from' => $from,
            'to' => $to,
            'revenueCategories' => FinancialTransaction::REVENUE_CATEGORIES,
            'expenseCategories' => FinancialTransaction::EXPENSE_CATEGORIES,
        ]);
    }

    public function exportReport(Request $request)
    {
        [$from, $to] = $this->resolveDateRange($request);

        $query = FinancialTransaction::query()->whereDate('occurred_at', '>=', $from)->whereDate('occurred_at', '<=', $to);

        if ($request->filled('report_type') && $request->report_type !== 'full') {
            $query->where('type', $request->report_type);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $transactions = $query->orderBy('occurred_at')->get();

        $filename = 'financial-report-' . $from . '-to-' . $to . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['التاريخ', 'النوع', 'التصنيف', 'المبلغ', 'العملة', 'رقم المرجع', 'الجهة/الشخص', 'ملاحظات']);

            $totalRevenue = 0;
            $totalExpense = 0;

            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $tx->occurred_at->format('Y-m-d'),
                    $tx->type === 'revenue' ? 'إيراد' : 'مصروف',
                    $tx->category_label,
                    number_format((float) $tx->amount, 2),
                    $tx->currency,
                    $tx->reference_number ?: '—',
                    $tx->recipient ?: '—',
                    $tx->notes ?: '—',
                ]);

                if ($tx->type === 'revenue') {
                    $totalRevenue += (float) $tx->amount;
                } else {
                    $totalExpense += (float) $tx->amount;
                }
            }

            fputcsv($handle, []);
            fputcsv($handle, ['إجمالي الإيرادات', number_format($totalRevenue, 2)]);
            fputcsv($handle, ['إجمالي المصاريف', number_format($totalExpense, 2)]);
            fputcsv($handle, ['صافي الربح', number_format($totalRevenue - $totalExpense, 2)]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * يحول اختيار الفترة (يومي/شهري/ربعي/سنوي/مخصص) لتاريخ بداية ونهاية فعلي.
     * الافتراضي "مخصص" بدون تواريخ = آخر 30 يوم، حتى ما تطلع صفحة فاضية أول مرة.
     */
    private function resolveDateRange(Request $request): array
    {
        $period = $request->input('period', 'monthly');

        if ($period === 'custom' && $request->filled('from') && $request->filled('to')) {
            return [$request->from, $request->to];
        }

        $to = now()->toDateString();

        $from = match ($period) {
            'daily' => now()->startOfDay()->toDateString(),
            'quarterly' => now()->subMonths(3)->toDateString(),
            'yearly' => now()->subYear()->toDateString(),
            default => now()->startOfMonth()->toDateString(),
        };

        return [$from, $to];
    }
}
