{{-- Inbox navigation for the Friends pages. Same design as the inbox sidebar and the workspace sidebar
     (.nav-item / .nav-item-active / .menu-title, brand logo, pinned footer). Items are plain links to the
     matching /inbox section (the inbox sidebar itself lives inside the Alpine inbox page).
     Usage: @include('inbox._nav-rail', ['active' => 'friends']) --}}
@php
    $__active = $active ?? 'friends';
    $__onPeople = request()->is('people', 'people/*');
    $__friendsUnread = \App\Support\LandingPage::friendsUnread(auth()->user());
    $__site = \App\Models\SystemSetting::get('site_name', config('app.name', 'Dahimail'));
    $__item = 'nav-item w-full';
    $__on = ' nav-item-active';
    $__folders = [['inbox','Inbox','inbox'],['sent','Sent','send'],['starred','Starred','star'],['snoozed','Snoozed','clock']];
    $__channels = [['email','Email','mail'],['whatsapp','WhatsApp','message-circle'],['sms','SMS','phone'],['telegram','Telegram','send'],['slack','Slack','hash']];
    $__mIdle = 'text-gray-400 hover:bg-white/5 hover:text-gray-200';
    $__mOn = 'bg-[#3b82f6]/10 text-[#3b82f6]';
    $__chatsOn = $__active === 'friends' && ! $__onPeople;
    $__peopleOn = $__active === 'friends' && $__onPeople;
@endphp

{{-- Small screens: compact bar (the full sidebar is desktop-only, like the inbox) --}}
<nav class="lg:hidden flex items-center gap-1 px-2 py-1.5 border-b border-[#2d3039] bg-[#0c0d12] text-[13px] shrink-0 w-full" aria-label="{{ __('Inbox navigation') }}">
    <a href="{{ url('/inbox') }}" class="px-3 py-1.5 rounded-lg {{ $__mIdle }}">{{ __('Inbox') }}</a>
    <a href="{{ route('friends') }}" class="px-3 py-1.5 rounded-lg {{ $__chatsOn ? $__mOn : $__mIdle }}">{{ __('Chats') }}@if($__friendsUnread > 0) <span class="ml-1 text-[11px] bg-[#3b82f6] text-white px-1.5 py-0.5 rounded-full">{{ $__friendsUnread > 99 ? '99+' : $__friendsUnread }}</span>@endif</a>
    <a href="{{ url('/people') }}" class="px-3 py-1.5 rounded-lg {{ $__peopleOn ? $__mOn : $__mIdle }}">{{ __('Friends') }}</a>
    <a href="{{ route('dashboard') }}" class="ml-auto px-3 py-1.5 rounded-lg {{ $__mIdle }}">{{ __('Workspace') }}</a>
</nav>

<div class="flex-shrink-0 inbox-sidebar flex-col hidden lg:flex h-full"
     x-data="{ c: { folders: {}, channels: {} } }"
     x-init="fetch('{{ url('/inbox/api/sidebar') }}', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(r => r.ok ? r.json() : null).then(j => { if (j && j.folders) c = j; }).catch(() => {})">
    {{-- Brand: same logo block as the workspace sidebar --}}
    <div class="px-3 pt-4 pb-2 shrink-0">
        <a href="{{ url('/inbox') }}" class="flex items-center min-w-0"><x-brand-logo :name="$__site" /></a>
    </div>
    <div class="px-3 pt-1 pb-3 shrink-0">
        <a href="{{ url('/inbox') }}" class="w-full flex items-center gap-2 inbox-account-btn transition mb-3">
            <div class="w-7 h-7 rounded-full bg-gradient-to-br from-pink-500 to-violet-600 flex items-center justify-center text-[10px] font-bold text-white shrink-0">M</div>
            <span class="text-[13px] font-semibold text-gray-200 truncate flex-1">{{ __('All Accounts') }}</span>
        </a>
        <a href="{{ route('inbox.compose') }}" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-[#3b82f6] text-white text-[13px] font-semibold rounded-lg hover:bg-[#2563eb] transition">
            <x-icon name="plus" class="w-4 h-4" /> {{ __('Compose') }}
        </a>
    </div>
    <div class="flex-1 min-h-0 sidebar-scroll">
        <div class="px-3 space-y-0.5">
            <div class="menu-title">{{ __('Mailbox') }}</div>
            @foreach($__folders as [$fk,$fl,$fi])
                <a href="{{ url('/inbox?folder='.$fk) }}" class="{{ $__item }}"><x-icon name="{{ $fi }}" class="w-[18px] h-[18px] shrink-0" /> {{ __($fl) }} <span x-show="c.folders && c.folders['{{ $fk }}']" x-text="c.folders['{{ $fk }}']" class="ml-auto rounded-full px-1.5 py-0.5 text-[11px] font-semibold inbox-count"></span></a>
            @endforeach
        </div>
        <div class="px-3 space-y-0.5">
            <div class="menu-title mt-2.5">{{ __('Friends') }}</div>
            <a href="{{ route('friends') }}" class="{{ $__item.($__chatsOn ? $__on : '') }}"><x-icon name="message-circle" class="w-[18px] h-[18px] shrink-0" /> {{ __('Chats') }}@if($__friendsUnread > 0)<span class="ml-auto text-[11px] bg-[#3b82f6] text-white px-1.5 py-0.5 rounded-full">{{ $__friendsUnread > 99 ? '99+' : $__friendsUnread }}</span>@endif</a>
            <a href="{{ url('/people') }}" class="{{ $__item.($__peopleOn ? $__on : '') }}"><x-icon name="users" class="w-[18px] h-[18px] shrink-0" /> {{ __('Friends') }}</a>
        </div>
        <div class="px-3 space-y-0.5">
            <div class="menu-title mt-2.5">{{ __('Channels') }}</div>
            @foreach($__channels as [$ck,$cl,$ci])
                <a href="{{ url('/inbox?channel='.$ck) }}" class="{{ $__item }}"><x-icon name="{{ $ci }}" class="w-[18px] h-[18px] shrink-0" /> {{ $cl }} <span x-show="c.channels && c.channels['{{ $ck }}']" x-text="c.channels['{{ $ck }}']" class="ml-auto text-[11px] text-muted"></span></a>
            @endforeach
        </div>
        <div class="px-3 space-y-0.5">
            <div class="menu-title mt-2.5">{{ __('Support') }}</div>
            <a href="{{ url('/inbox?channel=chat') }}" class="{{ $__item }}"><x-icon name="message-square" class="w-[18px] h-[18px] shrink-0" /> {{ __('Live Chat') }} <span x-show="c.channels && c.channels.chat" x-text="c.channels.chat" class="ml-auto text-[11px] text-muted"></span></a>
        </div>
        <div class="px-3 space-y-0.5">
            <div class="menu-title mt-2.5">{{ __('Manage') }}</div>
            <a href="{{ url('/inbox?folder=archive') }}" class="{{ $__item }}"><x-icon name="archive" class="w-[18px] h-[18px] shrink-0" /> {{ __('Archive') }}</a>
            <a href="{{ url('/inbox?folder=trash') }}" class="{{ $__item }}"><x-icon name="trash" class="w-[18px] h-[18px] shrink-0" /> {{ __('Bin') }}</a>
            <a href="{{ route('inbox.canned-responses') }}" class="{{ $__item }}"><x-icon name="zap" class="w-[18px] h-[18px] shrink-0" /> {{ __('Quick Replies') }}</a>
            <a href="{{ route('settings.email') }}" class="{{ $__item }}"><x-icon name="settings" class="w-[18px] h-[18px] shrink-0" /> {{ __('Settings') }}</a>
        </div>
    </div>
    {{-- Pinned: always visible (mirrors the workspace footer) --}}
    <div class="shrink-0 px-3 py-2 inbox-sidebar-foot">
        <a href="{{ route('dashboard') }}" class="sidebar-switch-btn" aria-label="{{ __('Workspace') }}"><x-icon name="layout-dashboard" class="w-[18px] h-[18px]" /> <span>{{ __('Workspace') }}</span></a>
        <div class="mt-2 flex items-center gap-2 text-[10px] text-muted">
            <span>&copy; {{ date('Y') }} {{ $__site }}</span>
            <span>&middot;</span>
            <a href="{{ route('legal.terms') }}" class="hover:text-ink" target="_blank">{{ __('Terms') }}</a>
            <span>&middot;</span>
            <a href="{{ route('legal.privacy') }}" class="hover:text-ink" target="_blank">{{ __('Privacy') }}</a>
        </div>
    </div>
</div>
