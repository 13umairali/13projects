{{-- Dahiinn P5.S2 ID-0012 LOCKED R1 --}}
@php
    $run = \App\Models\Record::query()->where('register', 'payroll_runs')->find($rec->data['run'] ?? '');
    $open = $run && ($run->data['status'] ?? '') === 'calculated';
    $cur = app(\App\Services\RecordService::class)->currency();
@endphp
<div class="card" style="margin-top:14px">
    <h3>Payslip {{ $rec->data['number'] ?? '' }}</h3>
    <p><a class="btn" href="{{ route('hr.payslip.print', ['id' => $rec->id]) }}" target="_blank" rel="noopener">Print the payslip</a>
    @if ($run) <a class="btn" href="{{ route('records.show', ['register' => 'payroll_runs', 'id' => $run->id]) }}">Open the payroll</a>@endif</p>
    <div>Basic {{ \App\Support\Money::format((int) ($rec->data['basic'] ?? 0), $cur) }}; unpaid leave {{ $rec->data['unpaid_days'] ?? 0 }} day(s): -{{ \App\Support\Money::format((int) ($rec->data['deduction_unpaid'] ?? 0), $cur) }}; absent {{ $rec->data['absent_days'] ?? 0 }} day(s): -{{ \App\Support\Money::format((int) ($rec->data['deduction_absent'] ?? 0), $cur) }}</div>
    <div>Bonus {{ \App\Support\Money::format((int) ($rec->data['bonus'] ?? 0), $cur) }}; other deduction -{{ \App\Support\Money::format((int) ($rec->data['other_deduction'] ?? 0), $cur) }}</div>
    @if ($open && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.payslip.adjust', ['id' => $rec->id]) }}" style="margin-top:10px">@csrf
            <input type="text" name="bonus" placeholder="Bonus, like 25.00" size="14">
            <input type="text" name="other" placeholder="Other deduction" size="14">
            <input type="text" name="note" placeholder="Note" size="24" maxlength="190">
            <button class="btn" type="submit">Save the amounts</button></form>
        <p class="muted">The amounts replace the ones above. They can be changed until the payroll is approved.</p>
    @endif
</div>
