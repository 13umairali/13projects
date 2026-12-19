{{-- Dahiinn P2.S3 ID-0011 LOCKED R1 --}}
@php
    $p = app(\App\Services\GuestService::class)->profile((string) $rec->id);
    $cur = app(\App\Services\RecordService::class)->currency();
    $status = $rec->data['guest_status'] ?? 'normal';
    $canBook = app(\App\Services\PermissionService::class)->can(auth()->user(), 'mod_reservations', 'add');
    $kinds = ['marketing_email' => 'Marketing e-mail', 'marketing_sms' => 'Marketing SMS', 'data_processing' => 'Keeping my data', 'photo' => 'Photos', 'third_party' => 'Sharing with partners'];
@endphp
<div class="card" style="margin-top:14px">
    <h3>Status: {{ ucfirst($status) }}@if ($status !== 'normal') <span class="muted">({{ $rec->data['flag_reason'] ?? 'no reason written' }}, {{ $rec->data['flagged_on'] ?? '' }})</span>@endif</h3>
    <dl class="facts">
        <dt>Bookings (not cancelled)</dt><dd>{{ $p['active'] }}</dd>
        <dt>Nights booked</dt><dd>{{ $p['nights'] }}</dd>
        <dt>Value of bookings</dt><dd>{{ \App\Support\Money::format($p['spend'], $cur) }}</dd>
        <dt>Cancelled or no-show</dt><dd>{{ $p['cancelled'] }}</dd>
        <dt>Loyalty</dt><dd>{{ number_format($p['points']) }} points{{ $p['tier'] !== 'none' ? ' - ' . ucfirst($p['tier']) : '' }}</dd>
    </dl>
    @if ($canBook && $status !== 'blacklisted')
        <a class="btn btn-primary" href="{{ route('records.create', ['register' => 'reservations', 'f' => array_filter(['guest' => (string) $rec->id, 'guest_name' => $rec->title, 'phone' => $rec->data['phone'] ?? null, 'email' => $rec->data['email'] ?? null, 'corporate' => $rec->data['company'] ?? null])]) }}">New reservation for this guest</a>
    @endif
</div>
<div class="card" style="margin-top:14px">
    <h3>Preferences</h3>
    @forelse ($p['prefs'] as $x)<div>{{ ucfirst($x['category']) }}: {{ $x['text'] }}</div>@empty<p class="muted" style="margin:0">None recorded. Add them under Guests &amp; CRM &gt; Preferences.</p>@endforelse
</div>
<div class="card" style="margin-top:14px">
    <h3>Consents (current decision)</h3>
    @forelse ($p['consents'] as $k => $c)<div>{{ $kinds[$k] ?? $k }}: <strong>{{ $c['status'] === 'given' ? 'Given' : 'Withdrawn' }}</strong> <span class="muted">{{ $c['date'] }}</span></div>@empty<p class="muted" style="margin:0">No consent recorded.</p>@endforelse
</div>
<div class="card" style="margin-top:14px">
    <h3>Latest bookings</h3>
    <div class="table-wrap"><table class="list">
        <thead><tr><th>Reservation</th><th>Stay</th><th>Status</th><th class="right">Total</th></tr></thead>
        <tbody>
        @forelse ($p['bookings'] as $b)
            <tr><td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $b['id']]) }}">{{ $b['title'] }}</a></td><td>{{ $b['in'] }} to {{ $b['out'] }}</td><td>{{ ucfirst(str_replace('_', '-', $b['status'])) }}</td><td class="right">{{ \App\Support\Money::format($b['total'], $cur) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No bookings linked to this guest.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
