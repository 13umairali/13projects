{{-- Dahiinn P5.S2 ID-0011 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrPeopleService::class);
    $st = $rec->data['status'] ?? 'draft';
    $slips = $svc->payslipsOf($rec);
    $cur = app(\App\Services\RecordService::class)->currency();
    $banks = \App\Models\Record::query()->where('register', 'accounts')->get()->filter(fn ($a) => !empty($a->data['bank']) && ($a->data['active'] ?? true) !== false)->sortBy(fn ($a) => (string) ($a->data['code'] ?? ''))->values();
@endphp
<div class="card" style="margin-top:14px">
    <h3>Payroll {{ $rec->data['month'] ?? '' }} is {{ $st }}</h3>
    <p>{{ count($slips) }} payslip(s), total net pay <strong>{{ \App\Support\Money::format((int) ($rec->data['total'] ?? 0), $cur) }}</strong>.</p>
    @if (in_array($st, ['draft', 'calculated'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.payroll.do', ['id' => $rec->id, 'do' => 'calculate']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">{{ $st === 'draft' ? 'Make the payslips' : 'Calculate again' }}</button></form>
    @endif
    @if ($st === 'calculated' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.payroll.do', ['id' => $rec->id, 'do' => 'approve']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit" data-confirm="Approve this payroll and post the cost to the books?">Approve and post the cost</button></form>
    @endif
    @if ($st === 'approved' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.payroll.do', ['id' => $rec->id, 'do' => 'pay']) }}" class="inline">@csrf
            <select name="account" aria-label="Pay from">@foreach ($banks as $b)<option value="{{ $b->id }}">{{ $b->title }}</option>@endforeach</select>
            <input type="date" name="date" aria-label="Payment date">
            <button class="btn btn-primary" type="submit" data-confirm="Pay this payroll and post it to the books?">Pay the salaries</button></form>
        <p class="muted">Leave the date empty to pay today.</p>
    @endif
    <div class="table-wrap"><table class="list">
        <thead><tr><th>Payslip</th><th>Name</th><th class="right">Basic</th><th class="right">Deductions</th><th class="right">Bonus</th><th class="right">Net</th></tr></thead>
        <tbody>
        @forelse ($slips as $p)
            <tr><td><a href="{{ route('records.show', ['register' => 'payslips', 'id' => $p->id]) }}">{{ $p->data['number'] ?? '' }}</a></td><td>{{ $p->data['name'] ?? '' }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($p->data['basic'] ?? 0), $cur) }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($p->data['deduction_unpaid'] ?? 0) + (int) ($p->data['deduction_absent'] ?? 0) + (int) ($p->data['other_deduction'] ?? 0), $cur) }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($p->data['bonus'] ?? 0), $cur) }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($p->data['net'] ?? 0), $cur) }}</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No payslips yet. Press "Make the payslips".</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <p class="muted">The salary comes from the staff register. Unpaid leave and absent days are taken off at one thirtieth of the salary per day; a person who joined during the month is paid from the joining day. Approving posts Dr 5100 Salaries &amp; Wages, Cr 2300 Accrued Expenses; paying posts Dr 2300, Cr cash or bank.</p>
</div>
