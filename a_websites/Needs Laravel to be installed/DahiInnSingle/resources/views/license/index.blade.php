{{-- Dahiinn P11.S5 ID-0060 LOCKED R1 --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Licence - {{ $edition }}</title>
    <style>
        :root { --bg:#f3f6fa; --card:#fff; --ink:#14202e; --muted:#5b6b7c; --line:#d8e0ea; --accent:#2a72a1; --bad:#b3261e; --good:#1b7a3d; }
        @media (prefers-color-scheme: dark) { :root { --bg:#0e1a2b; --card:#14243a; --ink:#e8eef6; --muted:#9db0c6; --line:#27405f; --accent:#5aa9dc; --bad:#ff8a80; --good:#7bd88f; } }
        body { margin:0; background:var(--bg); color:var(--ink); font:16px/1.5 system-ui, Segoe UI, sans-serif; }
        .wrap { max-width:640px; margin:6vh auto; padding:0 16px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:22px; }
        h1 { margin:0 0 6px; font-size:1.4rem; }
        .muted { color:var(--muted); }
        .big { font-size:1.6rem; font-weight:700; }
        .ok { color:var(--good); } .bad { color:var(--bad); }
        code { background:var(--bg); border:1px solid var(--line); padding:2px 6px; border-radius:6px; word-break:break-all; }
        textarea { width:100%; min-height:110px; box-sizing:border-box; border:1px solid var(--line); border-radius:8px; background:var(--bg); color:var(--ink); padding:8px; font:13px monospace; }
        button, .btn { background:var(--accent); color:#fff; border:0; border-radius:8px; padding:9px 16px; font:inherit; cursor:pointer; text-decoration:none; display:inline-block; }
        .flash { padding:10px 12px; border-radius:8px; margin:12px 0; border:1px solid var(--line); }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>{{ $edition }} - licence</h1>
        @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
        @if (session('err'))<div class="flash bad">{{ session('err') }}</div>@endif
        @if ($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif

        @if ($st['state'] === 'ok')
            @if ($st['trial'])
                <p class="big ok">Trial: {{ $st['days_left'] }} days left</p>
                <p class="muted">This is the trial copy. It works until {{ substr($st['valid_until'], 0, 10) }}. To keep using it for 365 days, ask for a registration code (see below).</p>
            @else
                <p class="big ok">{{ $st['days_left'] }} days left</p>
                <p class="muted">Registered. This copy runs until {{ substr($st['valid_until'], 0, 10) }}.</p>
            @endif
        @elseif ($st['state'] === 'expired')
            <p class="big bad">{{ $st['trial'] ? 'The trial has ended' : 'The licence has ended' }}</p>
            <p class="muted">It ended on {{ substr($st['valid_until'], 0, 10) }}. Your data is safe and untouched. To continue, ask for a registration code: send the install code below and your hotel name to the contact shown here, then paste the code you receive.</p>
        @elseif ($st['state'] === 'clock')
            <p class="big bad">The computer clock was turned back</p>
            <p class="muted">Set the correct date and time of this computer, then open this page again.</p>
        @else
            <p class="big bad">The licence record is damaged</p>
            <p class="muted">Send the install code (if shown) to the vendor.</p>
        @endif

        @if ($st['install_id'] !== '')
            <p>Install code: <code>{{ $st['install_id'] }}</code></p>
        @endif

        <div class="flash">
            <strong>To get a registered copy (365 days) or if you have any difficulty or problem, please contact:</strong><br>
            Phone / WhatsApp: <a href="tel:{{ config('edition.support_phone') }}">{{ config('edition.support_phone') }}</a><br>
            E-mail: <a href="mailto:{{ config('edition.support_email') }}">{{ config('edition.support_email') }}</a><br>
            <span class="muted">Send your hotel name and the install code above. You will receive one registration code; paste it in the box below.</span>
        </div>

        @if (!$sodium)
            <div class="flash bad">The PHP extension "sodium" is off. Renewal needs it: open php.ini, remove the ; before <code>extension=sodium</code>, restart the server.</div>
        @elseif (!$hasKey)
            <div class="flash bad">This copy has no licence key. Renewal is not possible until the vendor sets it up.</div>
        @endif

        <form method="POST" action="{{ route('license.apply') }}">
            @csrf
            <label for="licence" class="muted">Registration code from the vendor</label>
            <textarea id="licence" name="licence" placeholder="DAHIINN-LIC1...." required></textarea>
            <p><button type="submit">Register</button>
            @if ($st['state'] === 'ok') <a class="btn" href="{{ route('home') }}">Back to the program</a>@endif</p>
        </form>
    </div>
</div>
</body>
</html>
