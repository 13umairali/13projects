{{-- Dahiinn P3.S6 ID-0011 LOCKED R1 --}}
@php
    $st = $rec->data['status'] ?? 'new';
    $booking = !empty($rec->data['booking']) ? \App\Models\Record::query()->where('register', 'event_bookings')->find($rec->data['booking']) : null;
    $halls = \App\Models\Record::query()->where('register', 'halls')->orderBy('title')->get()->filter(fn ($h) => ($h->data['active'] ?? true) !== false);
    $pkgs = \App\Models\Record::query()->where('register', 'event_packages')->orderBy('title')->get()->filter(fn ($p) => ($p->data['active'] ?? true) !== false);
@endphp
<div class="card" style="margin-top:14px">
    <h3>Turn this enquiry into a booking</h3>
    @if ($booking)
        <p>Booked as <a href="{{ route('records.show', ['register' => 'event_bookings', 'id' => $booking->id]) }}">{{ $booking->title }}</a>.</p>
    @elseif (in_array($st, ['won', 'lost'], true))
        <p class="muted">This enquiry is closed ({{ $st === 'won' ? 'won' : 'lost' }}).</p>
    @elseif ($can['add'] ?? false)
        <form method="POST" action="{{ route('banquets.enquiry.convert', ['id' => $rec->id]) }}" class="inline">
            @csrf
            <select name="hall" required aria-label="Hall"><option value="">Hall</option>@foreach ($halls as $h)<option value="{{ $h->id }}">{{ $h->title }} ({{ $h->data['capacity'] ?? '' }} guests)</option>@endforeach</select>
            <input type="text" name="start" placeholder="Start 18:00" size="8" maxlength="5" required aria-label="Start">
            <input type="text" name="end" placeholder="End 23:00" size="8" maxlength="5" required aria-label="End">
            <select name="package" aria-label="Package"><option value="">No package</option>@foreach ($pkgs as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select>
            <button class="btn btn-primary" type="submit">Make the booking</button>
        </form>
        <p class="muted">Uses the wanted date and the number of guests written above. The booking starts as tentative; the hall must be free at that time.</p>
    @endif
</div>
