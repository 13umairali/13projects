{{-- Dahiinn P3.S4 ID-0009 LOCKED R3 --}}
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Order</th><th>For</th><th>Kind</th><th>Opened by</th><th class="right">Total</th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a href="{{ route('kitchen.order', ['id' => $o->id]) }}">{{ $o->data['number'] ?? '' }}</a></td>
                <td>{{ $o->title }}</td>
                <td>{{ ['dine_in' => 'Dine-in', 'room_service' => 'Room service', 'take_away' => 'Take-away', 'delivery' => 'Delivery'][$o->data['type'] ?? ''] ?? '' }}</td>
                <td>{{ $o->data['opened_by'] ?? '' }}</td>
                <td class="right">{{ \App\Support\Money::format((int) ($o->data['total'] ?? 0), $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No open orders.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
