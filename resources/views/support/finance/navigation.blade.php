@php
    $financeLinks = [
        ['Dashboard','admin.funds.index',[],null],
        ['Orbit campaigns','admin.funds.index',['tab'=>'campaigns','type'=>'orbit'],null],
        ['Student campaigns','admin.funds.index',['tab'=>'campaigns','type'=>'student'],null],
        ['Donations','admin.funds.index',['tab'=>'donations'],null],
        ['Donors','admin.funds.governance',[],'finance-donors'],
        ['Payment methods','admin.funds.index',['tab'=>'payments'],null],
        ['Receiving accounts','admin.funds.index',['tab'=>'payments'],null],
        ['Pledges','admin.funds.operations',['tab'=>'commitments'],null],
        ['Matching programs','admin.funds.operations',['tab'=>'commitments'],null],
        ['Allocations','admin.funds.operations',['tab'=>'allocations'],null],
        ['Impact','admin.funds.operations',['tab'=>'impact'],null],
        ['Receipts','admin.funds.index',['tab'=>'donations'],null],
        ['Refunds','admin.funds.index',['tab'=>'donations'],null],
        ['Financial ledger','admin.funds.index',['tab'=>'ledger'],null],
        ['Financial holds','admin.funds.index',['tab'=>'ledger'],null],
        ['Reconciliation','admin.funds.operations',['tab'=>'reconciliation'],null],
        ['Corporate sponsors','admin.funds.governance',[],'finance-donors'],
        ['Partners','admin.funds.governance',[],'finance-donors'],
        ['Reports','admin.funds.operations',['tab'=>'reports'],'finance-reports'],
        ['Audit log','admin.funds.governance',[],'finance-audit'],
        ['System alerts','admin.funds.operations',[],null],
        ['Permissions','admin.admins.index',[],'admins'],
        ['Settings','admin.funds.index',['tab'=>'settings'],'finance-settings'],
    ];
@endphp
<details class="bg-white border rounded-2xl p-5 mb-6">
    <summary class="font-bold">{{ __('Financial support navigation') }}</summary>
    <nav class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-4" aria-label="{{ __('Financial support navigation') }}">
        @foreach($financeLinks as [$label, $target, $query, $permission])
            @if(!$permission || auth()->user()->isSuperAdmin() || in_array($permission, auth()->user()->permissions ?? [], true))<a class="border rounded-xl p-3" href="{{ route($target, $query) }}">{{ __($label) }}</a>@endif
        @endforeach
    </nav>
</details>
