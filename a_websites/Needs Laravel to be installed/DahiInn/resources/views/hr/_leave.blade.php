{{-- Dahiinn P5.S2 ID-0010 LOCKED R1 --}}
@php
    $svc = app(\App\Services\HrPeopleService::class);
    $st = $rec->data['status'] ?? 'pending';
    $staff = \App\Models\Record::query()->where('register', 'staff_members')->find($rec->data['staff'] ?? '');
    $year = substr((string) ($rec->data['from_date'] ?? date('Y-m-d')), 0, 4);
    $bal = $staff ? $svc->leaveBalance($staff, $year) : [];
@endphp
<div class="card" style="margin-top:14px">
    <h3>This leave is {{ $st }}</h3>
    @if (!empty($rec->data['decision']))<p>Note: {{ $rec->data['decision'] }}</p>@endif
    @if ($st === 'pending' && ($can['approve'] ?? false))
        <form method="POST" action="{{ route('hr.leave.do', ['id' => $rec->id, 'do' => 'approve']) }}" class="inline">@csrf<button class="btn btn-primary" type="submit">Approve</button></form>
        <form method="POST" action="{{ route('hr.leave.do', ['id' => $rec->id, 'do' => 'reject']) }}" class="inline">@csrf<input type="text" name="note" placeholder="Reason (needed to reject)" size="28" maxlength="500"><button class="btn btn-danger" type="submit">Reject</button></form>
    @endif
    @if (in_array($st, ['pending', 'approved'], true) && ($can['edit'] ?? false))
        <form method="POST" action="{{ route('hr.leave.do', ['id' => $rec->id, 'do' => 'cancel']) }}" class="inline">@csrf<button class="btn" type="submit" data-confirm="Cancel this leave?">Cancel the leave</button></form>
    @endif
</div>
@if ($staff)
<div class="card" style="margin-top:14px">
    <h3>Leave of {{ $staff->data['name'] ?? '' }} in {{ $year }}</h3>
    <div class="table-wrap"><table class="list">
        <thead><tr><th>Kind</th><th class="right">Yearly limit</th><th class="right">Approved</th><th class="right">Waiting</th><th class="right">Left</th></tr></thead>
        <tbody>
        @foreach ($bal as $k => $b)
            <tr><td>{{ ucfirst($k) }}</td><td class="right">{{ $b['entitled'] }}</td><td class="right">{{ $b['used'] }}</td><td class="right">{{ $b['pending'] }}</td><td class="right">{{ $b['left'] }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    <p class="muted">Days are counted from the first to the last day, weekends included. Unpaid leave has no limit and is taken off the salary in the payroll.</p>
</div>
@endif
