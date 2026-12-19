{{-- Dahiinn P1.S2 ID-0031 LOCKED R1 --}}
@if (session('ok'))
    <div class="alert alert-ok">{{ session('ok') }}</div>
@endif
@if (session('warn'))
    <div class="alert alert-warn">{{ session('warn') }}</div>
@endif
@if (session('login_error'))
    <div class="alert alert-error">{{ session('login_error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-error">
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
