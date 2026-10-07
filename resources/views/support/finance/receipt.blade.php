@extends('layouts.app')
@section('title', __('التحقق من الإيصال'))
@section('content')
<main class="max-w-3xl mx-auto px-4 py-12 space-y-5" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <article class="orbit-receipt-sheet bg-white border rounded-2xl p-8 space-y-5">
        <img src="{{ asset('assets/images/logo.png') }}" class="w-40" alt="Orbit">
        <h1 class="font-black text-2xl">Orbit · {{ __('التحقق من الإيصال') }}</h1>
        <p><bdi dir="ltr">{{ $receipt->reference }}</bdi> · {{ __('النسخة') }} {{ $receipt->version }}</p>
        <p class="font-bold {{ $receipt->status === 'valid' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $receipt->status === 'valid' ? __('إيصال صالح') : __('إيصال مبطل') }}</p>
        <p>{{ __('الحملة') }}: {{ $snapshot['campaign'] ?? '—' }}</p>
        <p>{{ __('الداعم') }}: {{ $private ? ($snapshot['donor_name'] ?? __('داعم مجهول')) : ($snapshot['public_donor_name'] ?? __('داعم مجهول')) }}</p>
        <p>{{ __('المبلغ') }}: {{ \App\Services\FundMoney::display((int) ($snapshot['amount_minor'] ?? 0)) }} {{ $snapshot['currency'] ?? '' }}</p>
        <p>{{ __('تاريخ الموافقة') }}: <bdi dir="ltr">{{ !empty($snapshot['approved_at']) ? \Carbon\Carbon::parse($snapshot['approved_at'])->format('Y-m-d H:i') : '—' }}</bdi></p>
        @if($private)<p>{{ __('طريقة الدفع') }}: {{ $snapshot['payment_method'] ?? '' }}</p><p>{{ __('رقم مرجع التحويل') }}: {{ $snapshot['transaction_reference'] ?? '' }}</p>@endif
        @if($private)<p>{{ __('Donation ID') }}: {{ $snapshot['donation_reference'] ?? '' }}</p>@endif
        @foreach($impactReferences as $impactReference)<p>{{ __('Impact ID') }}: <bdi>{{ $impactReference }}</bdi></p>@endforeach
        <div id="receipt-qr" class="flex justify-center" aria-label="{{ __('Receipt verification QR') }}"></div>
        <a href="{{ route('support.funds.receipt', $receipt->reference) }}" class="break-all text-orange-600">{{ route('support.funds.receipt', $receipt->reference) }}</a>
        <button type="button" onclick="window.print()" class="block print:hidden border p-3 rounded-xl">{{ __('طباعة أو حفظ PDF') }}</button>
        <button type="button" onclick="downloadOrbitReceipt()" class="block print:hidden border p-3 rounded-xl">{{ __('Download receipt image') }}</button>
    </article>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
if (window.QRCode) new QRCode(document.getElementById('receipt-qr'), { text: @json(route('support.funds.receipt', $receipt->reference)), width: 160, height: 160, correctLevel: QRCode.CorrectLevel.M });
async function downloadOrbitReceipt() {
    await document.fonts.ready;
    const canvas = document.createElement('canvas'); canvas.width = 1200; canvas.height = 1576 + @json($impactReferences->count()) * 76;
    const ctx = canvas.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.fillStyle = '#f97316'; ctx.fillRect(0,0,canvas.width,16);
    ctx.font = 'bold 36px Cairo, sans-serif'; ctx.textAlign = 'center'; ctx.fillStyle = '#0f172a';
    @php
    $receiptLines = ['Orbit', __('التحقق من الإيصال'), $receipt->reference, __('النسخة').' '.$receipt->version, $receipt->status === 'valid' ? __('إيصال صالح') : __('إيصال مبطل'), __('الداعم').': '.($private ? ($snapshot['donor_name'] ?? __('داعم مجهول')) : ($snapshot['public_donor_name'] ?? __('داعم مجهول'))), __('الحملة').': '.($snapshot['campaign'] ?? ''), \App\Services\FundMoney::display((int) ($snapshot['amount_minor'] ?? 0)).' '.($snapshot['currency'] ?? ''), __('تاريخ الموافقة'), !empty($snapshot['approved_at']) ? \Carbon\Carbon::parse($snapshot['approved_at'])->format('Y-m-d H:i') : '—'];
    if ($private) { $receiptLines[] = __('طريقة الدفع').': '.($snapshot['payment_method'] ?? ''); $receiptLines[] = __('رقم مرجع التحويل').': '.($snapshot['transaction_reference'] ?? ''); $receiptLines[] = __('Donation ID').': '.($snapshot['donation_reference'] ?? ''); }
    foreach ($impactReferences as $impactReference) $receiptLines[] = __('Impact ID').': '.$impactReference;
    @endphp
    const lines = @json($receiptLines);
    const logo = new Image(); logo.src = @json(asset('assets/images/logo.png'));
    try { await logo.decode(); const scale = Math.min(240 / logo.naturalWidth, 90 / logo.naturalHeight); const width = logo.naturalWidth * scale; const height = logo.naturalHeight * scale; ctx.drawImage(logo, (1200 - width) / 2, 38 + (90 - height) / 2, width, height); } catch (error) {}
    let y = 190;
    for (const line of lines) { ctx.fillText(String(line), 600, y, 1060); y += 76; }
    ctx.font = '20px Cairo, sans-serif'; ctx.fillText(@json(route('support.funds.receipt', $receipt->reference)),600,y+45,1080);
    const qr = document.querySelector('#receipt-qr canvas'); if (qr) ctx.drawImage(qr, 500, y+85, 200, 200);
    canvas.toBlob(blob => {
        if (!blob) return;
        const link = document.createElement('a'); link.download = @json($receipt->reference.'.png'); link.href = URL.createObjectURL(blob);
        document.body.appendChild(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    }, 'image/png');
}
</script>
<style>
@media print {
    body * { visibility: hidden; }
    header, footer, nav, .print\:hidden { display: none !important; }
    .orbit-receipt-sheet, .orbit-receipt-sheet * { visibility: visible; }
    .orbit-receipt-sheet { position: absolute; top: 0; left: 0; width: 100%; border: 0; box-shadow: none; }
    .orbit-receipt-sheet .print\:hidden { display: none !important; }
}
</style>
@endsection
