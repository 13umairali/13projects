{{-- Dahiinn P3.S3 ID-0012 LOCKED R1 --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Orders for {{ $supplier->title }}</title>
<style>
:root { --bg:#f6f7f9; --fg:#1b1f24; --card:#fff; --line:#d9dde3; --accent:#1f5fbf; --muted:#5b6470; }
@media (prefers-color-scheme: dark) { :root { --bg:#14171b; --fg:#e8eaed; --card:#1d2227; --line:#343b43; --accent:#6aa3ff; --muted:#9aa3ad; } }
body { margin:0; background:var(--bg); color:var(--fg); font:16px/1.5 system-ui, sans-serif; }
main { max-width:900px; margin:0 auto; padding:16px; }
.card { background:var(--card); border:1px solid var(--line); border-radius:10px; padding:14px; margin:14px 0; }
table { width:100%; border-collapse:collapse; } th, td { text-align:left; padding:6px 8px; border-bottom:1px solid var(--line); } .right { text-align:right; }
.muted { color:var(--muted); } .ok { background:#e5f5e8; color:#14501f; padding:8px 12px; border-radius:8px; }
button { background:var(--accent); color:#fff; border:0; border-radius:8px; padding:8px 14px; font:inherit; cursor:pointer; }
input[type=text] { padding:7px; border:1px solid var(--line); border-radius:8px; background:var(--card); color:var(--fg); font:inherit; max-width:100%; }
.scroll { overflow-x:auto; }
</style>
</head>
<body>
<main>
    <h1>{{ $supplier->title }}</h1>
    <p class="muted">Your approved orders and bills with the hotel. This page is private: do not share the link.</p>
    @if (session('ok'))<p class="ok" role="status">{{ session('ok') }}</p>@endif
    <h2>Orders</h2>
    @forelse ($orders as $row)
        @php $o = $row['order']; $st = $o->data['status'] ?? ''; @endphp
        <div class="card">
            <strong>{{ $o->data['number'] ?? '' }}</strong> - {{ ['approved' => 'Approved, please deliver', 'partial' => 'Partly delivered', 'received' => 'Delivered'][$st] ?? $st }}
            <div class="muted">Order date {{ $o->data['order_date'] ?? '' }}@if (!empty($o->data['expected_date'])) - expected {{ $o->data['expected_date'] }}@endif</div>
            <div class="scroll"><table>
                <thead><tr><th>Item</th><th class="right">Ordered</th><th class="right">Delivered</th><th class="right">Unit price</th></tr></thead>
                <tbody>
                @foreach ($row['lines'] as $l)
                    <tr><td>{{ $items[$l->data['item']] ?? '-' }}</td><td class="right">{{ $l->data['quantity'] }}</td><td class="right">{{ $l->data['received'] ?? 0 }}</td>
                        <td class="right">{{ \App\Support\Money::format((int) $l->data['unit_price'], $currency) }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
            @if (!empty($o->data['ack_on']))
                <p class="muted">You confirmed this order on {{ $o->data['ack_on'] }}.</p>
            @elseif (in_array($st, ['approved', 'partial'], true))
                <form method="POST" action="{{ route('supplier.portal.confirm', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="order" value="{{ $o->id }}">
                    <input type="text" name="note" maxlength="190" placeholder="Note (for example the delivery date)" aria-label="Note">
                    <button type="submit">I confirm this order</button>
                </form>
            @endif
        </div>
    @empty
        <p class="muted">There are no approved orders for you now.</p>
    @endforelse
    <h2>Bills</h2>
    <div class="card scroll">
        <table>
            <thead><tr><th>Your bill number</th><th>Due</th><th class="right">Amount</th><th class="right">Paid</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($bills as $b)
                <tr><td>{{ $b->data['bill_number'] ?? '' }}</td><td>{{ $b->data['due_date'] ?? '' }}</td>
                    <td class="right">{{ \App\Support\Money::format((int) ($b->data['amount'] ?? 0), $currency) }}</td>
                    <td class="right">{{ \App\Support\Money::format((int) ($b->data['paid'] ?? 0), $currency) }}</td>
                    <td>{{ ['unpaid' => 'Unpaid', 'partial' => 'Part paid', 'paid' => 'Paid'][$b->data['status'] ?? 'unpaid'] ?? '' }}</td></tr>
            @empty
                <tr><td colspan="5" class="muted">No bills yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
