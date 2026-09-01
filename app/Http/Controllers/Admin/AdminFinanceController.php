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
        $revenueByCurrency = $this->sumByCurrency(FinancialTransaction::revenue());
        $expenseByCurrency = $this->sumByCurrency(FinancialTransaction::expense());
        $campaignBudgetByCurrency = $this->sumByCurrency(FinancialTransaction::expense()->where('category', 'ad_campaigns'));
        $balanceByCurrency = $this->netByCurrency($revenueByCurrency, $expenseByCurrency);

        $recent = FinancialTransaction::with('creator')->latest('occurred_at')->latest('id')->take(10)->get();

        return view('admin.finance.index', [
            'revenueByCurrency' => $revenueByCurrency,
            'expenseByCurrency' => $expenseByCurrency,
            'balanceByCurrency' => $balanceByCurrency,
            'campaignBudgetByCurrency' => $campaignBudgetByCurrency,
            'recent' => $recent,
            'revenueCategories' => FinancialTransaction::REVENUE_CATEGORIES,
            'expenseCategories' => FinancialTransaction::EXPENSE_CATEGORIES,
            'currencies' => FinancialTransaction::CURRENCIES,
        ]);
    }

    /**
     * لازم نجمع كل عملة لحالها - المبالغ بعملات مختلفة (دولار/شيكل/يورو...)
     * ما بينجمعوا مع بعض كأرقام عادية، هاد بالضبط السبب إنه الأرقام
     * الإجمالية كانت غلط قبل هيك (كانت بتجمع كل شي كأنه نفس العملة).
     *
     * @return \Illuminate\Support\Collection<string, float>
     */
    private function sumByCurrency($query)
    {
        return $query->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total) => (float) $total);
    }

    /**
     * صافي كل عملة لحالها (إيراد - مصروف)، بعد دمج كل عملات الطرفين حتى لو
     * وُجدت بجانب واحد بس (مثلاً مصروف بعملة ما انسجل فيها أي إيراد بعد).
     *
     * @param  \Illuminate\Support\Collection<string, float>  $revenueByCurrency
     * @param  \Illuminate\Support\Collection<string, float>  $expenseByCurrency
     * @return \Illuminate\Support\Collection<string, float>
     */
    private function netByCurrency($revenueByCurrency, $expenseByCurrency)
    {
        return $revenueByCurrency->keys()
            ->merge($expenseByCurrency->keys())
            ->unique()
            ->mapWithKeys(fn ($currency) => [
                $currency => (float) ($revenueByCurrency[$currency] ?? 0) - (float) ($expenseByCurrency[$currency] ?? 0),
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

        $revenueByCurrency = $this->sumByCurrency((clone $query)->where('type', 'revenue'));
        $expenseByCurrency = $this->sumByCurrency((clone $query)->where('type', 'expense'));

        $splitPercent = (float) $request->input('split_percent', 50);
        $splitPercent = max(0, min(100, $splitPercent));
        $netProfitByCurrency = $this->netByCurrency($revenueByCurrency, $expenseByCurrency);

        $developerShareByCurrency = $netProfitByCurrency->map(fn ($profit) => $profit > 0 ? $profit * ($splitPercent / 100) : 0);
        $partnerShareByCurrency = $netProfitByCurrency->map(fn ($profit) => $profit > 0 ? $profit * ((100 - $splitPercent) / 100) : 0);

        return view('admin.finance.reports', [
            'transactions' => $transactions,
            'revenueByCurrency' => $revenueByCurrency,
            'expenseByCurrency' => $expenseByCurrency,
            'netProfitByCurrency' => $netProfitByCurrency,
            'splitPercent' => $splitPercent,
            'developerShareByCurrency' => $developerShareByCurrency,
            'partnerShareByCurrency' => $partnerShareByCurrency,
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

            // مبالغ بعملات مختلفة ما بتنجمع مع بعض كرقم واحد - كل عملة إلها
            // إجمالي منفصل بالملخص تحت.
            $totalsByCurrency = [];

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

                $totalsByCurrency[$tx->currency] ??= ['revenue' => 0, 'expense' => 0];
                $totalsByCurrency[$tx->currency][$tx->type] += (float) $tx->amount;
            }

            fputcsv($handle, []);
            foreach ($totalsByCurrency as $currency => $totals) {
                fputcsv($handle, ["إجمالي الإيرادات ({$currency})", number_format($totals['revenue'], 2)]);
                fputcsv($handle, ["إجمالي المصاريف ({$currency})", number_format($totals['expense'], 2)]);
                fputcsv($handle, ["صافي الربح ({$currency})", number_format($totals['revenue'] - $totals['expense'], 2)]);
                fputcsv($handle, []);
            }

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
