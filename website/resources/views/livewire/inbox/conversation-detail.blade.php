@php
    $pastelAvatarClasses = [
        'avatar-pastel-sky',
        'avatar-pastel-amber',
        'avatar-pastel-emerald',
        'avatar-pastel-indigo',
        'avatar-pastel-teal',
        'avatar-pastel-rose',
        'avatar-pastel-orange',
        'avatar-pastel-violet',
        'avatar-pastel-cyan',
        'avatar-pastel-purple',
    ];
    $avatarColorFor = function($str) use ($pastelAvatarClasses) {
        $hash = abs(crc32((string) $str));
        return $pastelAvatarClasses[$hash % count($pastelAvatarClasses)];
    };
    $undoSendEnabled = \App\Models\SystemSetting::get('undo_send_enabled', 'true') === 'true';
    $undoSendDelay = (int) \App\Models\SystemSetting::get('undo_send_delay', 4);
@endphp
<div class="flex-1 flex min-w-0 min-h-0 h-full bg-[#07090e] overflow-hidden" wire:poll.5s.visible="pollMessages"
     x-data="{ 
         actionsDrop: false, 
         snoozeOpen: false, 
         rightPanel: false,
         sortOrder: 'newest',
         allExpanded: false,
         expandedMsgIds: {},
         toMeOpen: {},
         quotedOpen: {},
         composerOpen: false,
         toggleCard(id) {
             this.expandedMsgIds[id] = !this.expandedMsgIds[id];
         },
         isCardExpanded(id, isLast) {
             if (this.allExpanded) return true;
             if (this.expandedMsgIds[id] !== undefined) return this.expandedMsgIds[id];
             return isLast;
         },
         undoSendEnabled: {{ $undoSendEnabled ? 'true' : 'false' }},
         undoSendDelay: parseInt(localStorage.getItem('dahimail_undo_delay') || '{{ (int) $undoSendDelay }}', 10) || 4,
         undoToast: { show: false, message: '', counting: false, timer: null, secondsLeft: 0, pendingCallback: null },
         triggerSendWithUndo(sendCallback) {
             const rawStored = localStorage.getItem('dahimail_undo_delay');
             const delay = rawStored !== null ? (parseInt(rawStored, 10) || 0) : parseInt(this.undoSendDelay, 10);
             if (!this.undoSendEnabled || delay <= 0 || isNaN(delay)) {
                 if (typeof sendCallback === 'function') sendCallback();
                 return;
             }
             if (this.undoToast.timer) clearInterval(this.undoToast.timer);
             this.undoToast.secondsLeft = delay;
             this.undoToast.counting = true;
             this.undoToast.message = 'Email sending in ' + this.undoToast.secondsLeft + ' seconds...';
             this.undoToast.show = true;
             this.undoToast.pendingCallback = sendCallback;
             this.undoToast.timer = setInterval(() => {
                 this.undoToast.secondsLeft--;
                 if (this.undoToast.secondsLeft > 0) {
                     this.undoToast.message = 'Email sending in ' + this.undoToast.secondsLeft + ' seconds...';
                 } else {
                     clearInterval(this.undoToast.timer);
                     this.undoToast.counting = false;
                     this.undoToast.message = 'Email sent.';
                     if (this.undoToast.pendingCallback) {
                         this.undoToast.pendingCallback();
                         this.undoToast.pendingCallback = null;
                     }
                     setTimeout(() => { this.undoToast.show = false; }, 4000);
                 }
             }, 1000);
         },
         cancelUndoSend() {
             if (this.undoToast.timer) clearInterval(this.undoToast.timer);
             this.undoToast.counting = false;
             this.undoToast.pendingCallback = null;
             this.undoToast.message = 'Sending undone. Draft restored.';
             this.composerOpen = true;
             setTimeout(() => { this.undoToast.show = false; }, 3500);
         }
     }">

    @if(!$conversation)
    {{-- Empty state: select a conversation --}}
    <div class="flex-1 flex items-center justify-center">
        <div class="text-center max-w-sm px-6">
            <div class="w-20 h-20 rounded-2xl bg-white/[0.03] border border-white/[0.05] flex items-center justify-center mx-auto mb-5">
                <x-icon name="mail" class="w-9 h-9 text-gray-600" />
            </div>
            <h3 class="text-xl font-bold text-gray-200 mb-2">{{ __('Select a conversation') }}</h3>
            <p class="text-[13px] text-gray-500 leading-relaxed">
                {{ __('Choose a conversation from the list to view its messages and collaborate with your team.') }}
            </p>
        </div>
    </div>
    @else
    <div class="flex-1 flex flex-col relative min-w-0 min-h-0 h-full">

        {{-- AI Setup Warning Banner --}}
        @if(!$this->isAiConfigured)
        <div x-data="{ show: !localStorage.getItem('ai_setup_dismissed') }" x-show="show" x-transition class="mx-4 mt-3 mb-1">
            <div class="bg-cyan-500/5 border border-cyan-500/20 rounded-xl p-3 flex items-center gap-3">
                <x-icon name="zap" class="w-5 h-5 text-cyan-400 shrink-0" />
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-200 font-medium">{{ __('AI replies not configured') }}</p>
                    <p class="text-xs text-gray-500">{{ __('Set up AI to get smart reply suggestions for your conversations.') }}</p>
                </div>
                <a href="{{ url('/settings/ai') }}" wire:navigate class="shrink-0 px-3 py-1.5 bg-[#3b82f6] text-white text-xs font-medium rounded-lg hover:bg-[#2563eb] transition-colors">{{ __('Set Up AI') }}</a>
                <button type="button" @click="localStorage.setItem('ai_setup_dismissed', 'true'); show = false" class="shrink-0 p-1 text-gray-500 hover:text-gray-300 transition-colors" aria-label="Dismiss">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
        </div>
        @endif

        {{-- Gmail-Style Action Toolbar (Sticky Top) --}}
        <div class="h-12 border-b border-[#232736] bg-[#0c0e14]/95 backdrop-blur-md flex items-center px-4 justify-between z-10 w-full shrink-0">
            <div class="flex items-center gap-1 sm:gap-2">
                {{-- Back button (Gmail style) --}}
                <button wire:click="$dispatch('close-conversation')" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('Back to inbox') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </button>

                <div class="h-4 w-px bg-white/10 mx-1 hidden sm:block"></div>

                {{-- Archive --}}
                <button wire:click="closeConversation" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('Archive') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </button>

                {{-- Report Spam --}}
                <button wire:click="moveToSpam" class="p-2 text-gray-400 hover:text-amber-400 hover:bg-white/5 rounded-full transition" title="{{ __('Report spam') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </button>

                {{-- Delete / Move to Trash --}}
                <button wire:click="moveToTrash" wire:confirm="Move this conversation to trash?" class="p-2 text-gray-400 hover:text-red-400 hover:bg-white/5 rounded-full transition" title="{{ __('Delete') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>

                <div class="h-4 w-px bg-white/10 mx-1 hidden sm:block"></div>

                {{-- Mark as unread --}}
                <button wire:click="markAsUnread" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('Mark as unread') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </button>

                {{-- Snooze --}}
                <div class="relative" @mouseenter="snoozeOpen = true" @mouseleave="snoozeOpen = false">
                    <button class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('Snooze') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </button>
                    <div x-show="snoozeOpen" x-transition
                         class="absolute left-0 top-full mt-1 w-48 bg-[#1a1d27]/95 backdrop-blur-xl border border-white/10 rounded-xl shadow-[0_10px_30px_rgba(0,0,0,0.5)] py-1.5 z-50"
                         style="display: none;">
                        <button wire:click="snoozeConversation('1h')" @click="snoozeOpen = false" class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition">{{ __('1 hour') }}</button>
                        <button wire:click="snoozeConversation('3h')" @click="snoozeOpen = false" class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition">{{ __('3 hours') }}</button>
                        <button wire:click="snoozeConversation('tomorrow')" @click="snoozeOpen = false" class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition">{{ __('Tomorrow 9 AM') }}</button>
                        <button wire:click="snoozeConversation('next_week')" @click="snoozeOpen = false" class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition">{{ __('Next Monday') }}</button>
                    </div>
                </div>

                <div class="h-4 w-px bg-white/10 mx-1 hidden sm:block"></div>

                {{-- Star toggle --}}
                <button wire:click="toggleStar" class="p-2 text-gray-400 hover:text-yellow-400 hover:bg-white/5 rounded-full transition" title="{{ $conversation->is_starred ? __('Unstar') : __('Star') }}">
                    <svg class="w-4 h-4 {{ $conversation->is_starred ? 'text-yellow-400 fill-yellow-400' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                </button>

                {{-- More options dropdown --}}
                <div class="relative" @click.away="actionsDrop = false">
                    <button @click="actionsDrop = !actionsDrop" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('More actions') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                    </button>
                    <div x-show="actionsDrop" x-transition
                         class="absolute left-0 top-full mt-1 z-50 w-52 bg-[#1a1d27]/95 backdrop-blur-xl border border-white/10 rounded-xl shadow-[0_15px_40px_rgba(0,0,0,0.6)] py-1.5"
                         style="display: none;">
                        @if($conversation->status !== 'closed')
                        <button wire:click="closeConversation" @click="actionsDrop = false" class="w-full text-left px-3 py-2 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition flex items-center gap-2">
                            <x-icon name="check" class="w-3.5 h-3.5 text-green-400 shrink-0" /> {{ __('Close conversation') }}
                        </button>
                        @else
                        <button wire:click="reopenConversation" @click="actionsDrop = false" class="w-full text-left px-3 py-2 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition flex items-center gap-2">
                            <x-icon name="refresh-cw" class="w-3.5 h-3.5 text-blue-400 shrink-0" /> {{ __('Reopen conversation') }}
                        </button>
                        @endif
                        <button wire:click="moveToSpam" @click="actionsDrop = false" class="w-full text-left px-3 py-2 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition flex items-center gap-2">
                            <x-icon name="alert-triangle" class="w-3.5 h-3.5 text-orange-400 shrink-0" /> {{ __('Move to spam') }}
                        </button>
                        <button wire:click="moveToTrash" wire:confirm="Move this conversation to trash?" @click="actionsDrop = false" class="w-full text-left px-3 py-2 text-[12px] text-red-400 hover:bg-red-500/10 transition flex items-center gap-2">
                            <x-icon name="trash" class="w-3.5 h-3.5 shrink-0" /> {{ __('Move to trash') }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- Right: Gmail Thread Controls: Sorting, Expand All, Pagination, Details Panel --}}
            <div class="flex items-center gap-1.5 sm:gap-2">
                {{-- Thread Sorting Toggle (Gmail-style) --}}
                <button type="button" @click="sortOrder = (sortOrder === 'newest' ? 'oldest' : 'newest')"
                        class="px-2.5 py-1 text-xs rounded-lg bg-white/5 hover:bg-white/10 text-gray-300 hover:text-white border border-white/10 transition flex items-center gap-1.5"
                        :title="sortOrder === 'newest' ? '{{ __('Currently showing newest first. Click to sort oldest first.') }}' : '{{ __('Currently showing oldest first. Click to sort newest first.') }}'">
                    <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                    <span class="text-[11px] font-medium" x-text="sortOrder === 'newest' ? '{{ __('Newest first') }}' : '{{ __('Oldest first') }}'"></span>
                </button>

                {{-- Expand / Collapse All Toggle --}}
                <button type="button" @click="allExpanded = !allExpanded"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-100 hover:bg-white/5 transition"
                        :title="allExpanded ? '{{ __('Collapse earlier messages') }}' : '{{ __('Expand all messages') }}'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                </button>

                <div class="h-4 w-px bg-white/10 mx-1 hidden sm:block"></div>

                <span class="text-xs text-gray-400 font-medium hidden sm:inline">{{ $messages->count() }} {{ __('messages') }}</span>
                <button @click="rightPanel = !rightPanel" class="p-1.5 rounded-lg transition" :class="rightPanel ? 'text-blue-400 bg-blue-500/10' : 'text-gray-400 hover:text-gray-200 hover:bg-white/5'" title="{{ __('Toggle Details') }}">
                    <x-icon name="panel-right" class="w-[18px] h-[18px]" />
                </button>
            </div>
        </div>

        {{-- Content Area Scrollable (Gmail Layout) --}}
        <div class="flex-1 min-h-0 overflow-y-auto" id="messages-container" aria-live="polite" aria-relevant="additions">
            <div class="max-w-5xl mx-auto px-6 pt-5 pb-8 text-gray-200 antialiased font-sans space-y-6">

                {{-- TOP MAIN HEADER: Email Heading (Subject Line) --}}
                <div class="pb-4 border-b border-[#232736]">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2.5 mb-2">
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-medium bg-white/10 text-gray-300 border border-white/10 uppercase tracking-wider">
                                    {{ ucfirst($conversation->channel ?? 'Inbox') }}
                                </span>
                                @if($conversation->tagModels->isNotEmpty())
                                    @foreach($conversation->tagModels as $tag)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium border"
                                          style="background-color: {{ $tag->color ?? '#6B7280' }}15; color: {{ $tag->color ?? '#6B7280' }}; border-color: {{ $tag->color ?? '#6B7280' }}30;">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $tag->color ?? '#6B7280' }}"></span>
                                        {{ $tag->name }}
                                    </span>
                                    @endforeach
                                @endif
                            </div>
                            <h1 class="text-2xl sm:text-[26px] font-normal text-gray-100 tracking-tight leading-snug">
                                {{ $conversation->subject ?: __('(no subject)') }}
                            </h1>
                        </div>

                        {{-- Header Utility Icons (Print, In New Window, AI Recap) --}}
                        <div class="flex items-center gap-2 shrink-0">
                            <button onclick="window.print()" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('Print all') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            </button>
                            <a href="{{ url('/inbox?cid='.$conversation->id) }}" target="_blank" class="p-2 text-gray-400 hover:text-gray-100 hover:bg-white/5 rounded-full transition" title="{{ __('In new window') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            @if($this->isAiConfigured)
                            <button wire:click="summarizeThread"
                                    wire:loading.attr="disabled"
                                    wire:target="summarizeThread"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-brand bg-brand/10 border border-brand/20 hover:bg-brand/20 transition disabled:opacity-60"
                                    title="{{ __('Get a 2-line AI summary of this thread') }}">
                                <x-icon name="sparkles" class="w-3.5 h-3.5" />
                                <span wire:loading.remove wire:target="summarizeThread">{{ __('AI Recap') }}</span>
                                <span wire:loading wire:target="summarizeThread">{{ __('Summarizing…') }}</span>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>


                {{-- AI Recap result panel --}}
                @if($aiSummary)
                <div class="mb-6 p-4 rounded-xl bg-[var(--color-control)] border border-[var(--color-border)]"
                     role="region" aria-label="{{ __('AI thread summary') }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-1.5">
                                <svg class="w-3.5 h-3.5 text-brand" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z"/>
                                </svg>
                                <span class="text-[10px] font-bold uppercase tracking-[0.15em] text-brand">{{ __('AI Recap') }}</span>
                            </div>
                            <div class="text-[13px] text-gray-200 leading-relaxed whitespace-pre-line">{{ $aiSummary }}</div>
                        </div>
                        <button wire:click="dismissAiSummary"
                                type="button"
                                class="shrink-0 text-gray-500 hover:text-gray-300 transition"
                                aria-label="{{ __('Dismiss summary') }}"
                                title="{{ __('Dismiss') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
                @endif

                {{-- Tags inline --}}
                @if($conversation->tagModels->isNotEmpty())
                <div class="flex flex-wrap gap-1.5 mb-6">
                    @foreach($conversation->tagModels as $tag)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border"
                          style="background-color: {{ $tag->color ?? '#6B7280' }}15; color: {{ $tag->color ?? '#6B7280' }}; border-color: {{ $tag->color ?? '#6B7280' }}30;">
                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $tag->color ?? '#6B7280' }}"></span>
                        {{ $tag->name }}
                        <button wire:click="removeTag({{ $tag->id }})" class="ml-0.5 hover:opacity-70" aria-label="Remove tag">&times;</button>
                    </span>
                    @endforeach
                </div>
                @endif

                {{-- Assigned to --}}
                @if($conversation->assignedTo)
                <p class="text-xs text-gray-500 mb-4">{{ __('Assigned to') }} <span class="font-medium text-gray-400">{{ $conversation->assignedTo->name }}</span></p>
                @endif

                {{-- Messages --}}
                <div class="space-y-5">
                    @foreach($messages as $index => $message)
                    {{-- Date divider --}}
                    @if($index === 0 || !$message->created_at->isSameDay($messages[$index - 1]->created_at ?? now()))
                    <div class="flex items-center gap-3 py-2" role="separator">
                        <div class="flex-1 h-px bg-[#2d3039]"></div>
                        <span class="text-[11px] text-gray-500 font-medium px-2">{{ $message->created_at->format('M j, Y') }}</span>
                        <div class="flex-1 h-px bg-[#2d3039]"></div>
                    </div>
                    @endif

                    <div wire:key="msg-{{ $message->id }}">
                        @if($message->type === 'note')
                        {{-- Internal Note --}}
                        <div class="mx-auto w-full max-w-[92%]">
                            <div class="rounded-xl border border-yellow-500/20 bg-yellow-500/5 px-4 py-3">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-yellow-500/10 text-yellow-400 uppercase tracking-wider">
                                        <x-icon name="sticky-note" class="w-[10px] h-[10px]" />
                                        {{ __('Internal Note') }}
                                    </span>
                                    <span class="text-xs font-medium text-gray-300">{{ $message->sender?->name ?? __('Unknown') }}</span>
                                    <span class="text-[11px] text-gray-500" title="{{ $message->created_at->format('M j, Y g:i A') }}">{{ $message->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-sm leading-relaxed whitespace-pre-wrap text-gray-300">
                                    {!! $message->safe_body_html !!}
                                </div>
                                <p class="mt-2 text-[11px] text-gray-600 italic">{{ __('(This note is only visible to your team)') }}</p>
                            </div>
                        </div>

                        @elseif($message->type === 'ai_draft' && $message->ai_status === 'draft')
                        {{-- AI Draft Pending Approval --}}
                        <div class="mx-auto w-full max-w-[92%]">
                            <div class="rounded-xl border-2 border-dashed border-cyan-500/20 bg-cyan-500/5 px-4 py-4">
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 text-[11px] font-bold rounded-md bg-cyan-500/10 text-cyan-400 uppercase tracking-wider">
                                        <x-icon name="bot" class="w-3 h-3" />
                                        {{ __('AI Draft -- Pending Your Approval') }}
                                    </span>
                                </div>
                                <div class="rounded-lg bg-[#1a1d27] border border-[#2d3039] px-4 py-3 text-sm leading-relaxed whitespace-pre-wrap mb-3 text-gray-300">
                                    {!! $message->safe_body_html !!}
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500 mb-3">
                                    @if($message->ai_confidence)
                                    <span>{{ __('Confidence:') }} {{ $message->ai_confidence }}%</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button wire:click="approveAiDraft"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-500 hover:bg-green-600 text-white text-xs font-medium rounded-lg transition-colors">
                                        <x-icon name="check" class="w-3.5 h-3.5" />
                                        {{ __('Approve & Send') }}
                                    </button>
                                    <button wire:click="editAiDraft"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-[#3b82f6]/30 text-[#3b82f6] hover:bg-[#3b82f6]/10 text-xs font-medium rounded-lg transition-colors">
                                        <x-icon name="message-square" class="w-3.5 h-3.5" />
                                        {{ __('Edit') }}
                                    </button>
                                    <button wire:click="regenerateAiDraft"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-[#2d3039] text-gray-400 hover:bg-white/5 text-xs font-medium rounded-lg transition-colors">
                                        <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                                        {{ __('Regenerate') }}
                                    </button>
                                    <button wire:click="rejectAiDraft"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-red-500/20 text-red-400 hover:bg-red-500/10 text-xs font-medium rounded-lg transition-colors">
                                        <x-icon name="x" class="w-3.5 h-3.5" />
                                        {{ __('Reject') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        @elseif($message->sender_type === 'ai')
                        {{-- AI Message --}}
                        <div class="flex gap-3 max-w-[85%] ml-auto flex-row-reverse">
                            <div class="w-8 h-8 rounded-full bg-cyan-500/10 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                                <x-icon name="bot" class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-1 justify-end">
                                    <span class="text-[11px] text-gray-500" title="{{ $message->created_at->format('M j, Y g:i A') }}">{{ $message->created_at->diffForHumans() }}</span>
                                    <span class="text-[11px] text-gray-600">{{ __('via') }} {{ ucfirst($conversation->channel ?? __('email')) }}</span>
                                    <span class="text-sm font-semibold text-gray-200">{{ __('AI Assistant') }}</span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-medium rounded bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                                        <x-icon name="bot" class="w-[10px] h-[10px]" />
                                        {{ __('AI') }}
                                    </span>
                                </div>
                                <div class="rounded-xl rounded-tr-sm bg-cyan-500/5 border border-cyan-500/15 px-4 py-3 text-sm leading-relaxed whitespace-pre-wrap text-gray-300">
                                    {!! $message->safe_body_html !!}
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500">
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="bot" class="w-[11px] h-[11px]" />
                                        {{ __('AI Generated') }}
                                    </span>
                                    @if($message->ai_confidence)
                                    <span>{{ __('Confidence:') }} {{ $message->ai_confidence }}%</span>
                                    @endif
                                </div>
                                <div class="mt-2 flex items-center gap-1">
                                    <button class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] text-gray-500 hover:bg-white/5 hover:text-gray-300 transition-colors" aria-label="Helpful">
                                        <x-icon name="thumbs-up" class="w-3 h-3" />
                                    </button>
                                    <button class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] text-gray-500 hover:bg-white/5 hover:text-gray-300 transition-colors" aria-label="Unhelpful">
                                        <x-icon name="thumbs-down" class="w-3 h-3" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        @else
                        {{-- Authentic Gmail Conversation Card (Inbound & Outbound) --}}
                        <div class="space-y-2">
                            {{-- Collapsed Card Preview (Earlier / Read Messages) --}}
                            <div x-show="!isCardExpanded('{{ $message->id }}', {{ $index === ($messages->count() - 1) ? 'true' : 'false' }})"
                                 @click="toggleCard('{{ $message->id }}')"
                                 class="gmail-thread-collapsed px-4 py-3 rounded-xl border border-white/5 hover:border-white/15 bg-white/[0.02] hover:bg-white/[0.05] flex items-center justify-between gap-4 cursor-pointer transition select-none">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-full {{ $avatarColorFor($message->from_email ?? $message->sender?->name ?? 'User') }} flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ $message->direction === 'outbound' ? 'Me' : ($conversation->contact?->initials ?? '??') }}
                                    </div>
                                    <span class="font-bold text-gray-200 text-[13px] shrink-0">
                                        {{ $message->direction === 'outbound' ? ($message->sender?->name ?? __('You')) : ($message->from_name ?: $conversation->contact?->full_name ?: $message->from_email) }}
                                    </span>
                                    <p class="text-[13px] text-gray-400 truncate font-normal flex-1">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($message->body_text ?: $message->body_html ?: ''), 110) }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0 text-xs text-gray-400">
                                    @if($message->attachments && $message->attachments->isNotEmpty())
                                    <x-icon name="paperclip" class="w-3.5 h-3.5 text-gray-500" />
                                    @endif
                                    <span class="text-[11px] text-gray-400">{{ $message->created_at->format('g:i A') }}</span>
                                </div>
                            </div>

                            {{-- Expanded Card (Full Gmail Header & 14px Body) --}}
                            <div x-show="isCardExpanded('{{ $message->id }}', {{ $index === ($messages->count() - 1) ? 'true' : 'false' }})"
                                 class="gmail-card rounded-2xl border border-white/10 bg-[#0d1017] shadow-lg transition overflow-hidden">
                                {{-- Card Header --}}
                                <div class="p-4 sm:p-5 pb-3 flex items-start justify-between gap-4 border-b border-white/5 cursor-pointer select-none"
                                     @click="toggleCard('{{ $message->id }}')">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-full {{ $avatarColorFor($message->from_email ?? $message->sender?->name ?? 'User') }} flex items-center justify-center font-bold text-sm shrink-0 shadow-sm">
                                            {{ $message->direction === 'outbound' ? 'Me' : ($conversation->contact?->initials ?? '??') }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-baseline gap-2">
                                                <span class="font-bold text-gray-100 text-[14px]">
                                                    {{ $message->direction === 'outbound' ? ($message->sender?->name ?? __('You')) : ($message->from_name ?: $conversation->contact?->full_name ?: $message->from_email) }}
                                                </span>
                                                <span class="text-[12px] text-gray-400 font-mono">
                                                    &lt;{{ $message->from_email ?: ($message->sender?->email ?? '') }}&gt;
                                                </span>
                                                @if($index === ($messages->count() - 1) && $messages->count() > 1)
                                                <span class="px-2 py-0.5 rounded text-[10px] bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-medium">
                                                    {{ __('Latest') }}
                                                </span>
                                                @endif
                                            </div>

                                            {{-- 'to me' dropdown trigger with Gmail security info --}}
                                            <div class="relative mt-1" @click.stop>
                                                <button type="button" @click="toMeOpen['{{ $message->id }}'] = !toMeOpen['{{ $message->id }}']"
                                                        class="text-[12px] text-gray-400 hover:text-gray-200 px-1.5 py-0.5 rounded hover:bg-white/5 inline-flex items-center gap-1 transition">
                                                    <span>{{ __('to me') }}</span>
                                                    <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </button>

                                                <div x-show="toMeOpen['{{ $message->id }}']" @click.away="toMeOpen['{{ $message->id }}'] = false" x-transition
                                                     class="absolute left-0 top-full mt-1.5 z-30 w-80 sm:w-96 p-4 rounded-xl bg-[#161922] border border-white/10 shadow-2xl text-[12px] space-y-2 text-gray-300"
                                                     style="display:none">
                                                    <div class="grid grid-cols-[70px_1fr] gap-1.5">
                                                        <span class="text-gray-500 font-medium">{{ __('from:') }}</span>
                                                        <span class="font-mono text-gray-200">{{ $message->from_name ? $message->from_name . ' <' . $message->from_email . '>' : ($message->from_email ?: ($message->sender?->email ?? '')) }}</span>
                                                        <span class="text-gray-500 font-medium">{{ __('to:') }}</span>
                                                        <span class="font-mono text-gray-200">{{ is_array($message->to_emails) ? implode(', ', $message->to_emails) : ($message->to_emails ?: 'me') }}</span>
                                                        <span class="text-gray-500 font-medium">{{ __('date:') }}</span>
                                                        <span>{{ $message->created_at->format('M j, Y, g:i A') }} ({{ $message->created_at->diffForHumans() }})</span>
                                                        <span class="text-gray-500 font-medium">{{ __('subject:') }}</span>
                                                        <span class="text-gray-200">{{ $conversation->subject }}</span>
                                                        <span class="text-gray-500 font-medium">{{ __('security:') }}</span>
                                                        <span class="flex items-center gap-1 text-emerald-400 font-medium">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                            {{ __('Standard encryption (TLS)') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 text-[12px] text-gray-400 shrink-0" @click.stop>
                                        <span>{{ $message->created_at->format('M j, g:i A') }}</span>
                                        <button wire:click="toggleStar" class="p-1.5 hover:bg-white/5 rounded-full text-gray-400 hover:text-amber-400 transition">
                                            <x-icon name="star" class="w-3.5 h-3.5" />
                                        </button>
                                        <button type="button" @click="composerOpen = true" class="p-1.5 hover:bg-white/5 rounded-full text-gray-400 hover:text-gray-200 transition" title="{{ __('Reply') }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                        </button>
                                        <button type="button" @click="toggleCard('{{ $message->id }}')" class="p-1.5 hover:bg-white/5 rounded-lg text-gray-400 hover:text-white transition" title="{{ __('Collapse message') }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Email Body in Standard Gmail 14px Typography --}}
                                <div class="p-5 sm:p-6 text-[14px] leading-relaxed text-[#202124] dark:text-[#e8eaed] font-['Roboto',Arial,sans-serif]">
                                    @if($message->body_html)
                                    <div class="rounded-xl overflow-hidden bg-white text-gray-900 border border-gray-200 dark:border-white/10 p-4" wire:ignore>
                                        <iframe src="{{ route('message.html', $message->id) }}" class="w-full border-0 min-h-[180px] max-h-[700px]" title="Email content"></iframe>
                                    </div>
                                    @else
                                    <div class="whitespace-pre-wrap font-normal text-gray-200">
                                        {!! $message->safe_body_html !!}
                                    </div>
                                    @endif

                                    {{-- Attachments --}}
                                    @php $realAttachments = $message->attachments?->filter(fn ($a) => empty($a->content_id)) ?? collect(); @endphp
                                    @if($realAttachments->isNotEmpty())
                                    <div class="mt-4 pt-4 border-t border-white/10 flex flex-wrap gap-2.5">
                                        @foreach($realAttachments as $attachment)
                                        <div class="inline-flex items-center gap-2.5 px-3 py-2 rounded-xl border border-white/10 bg-white/[0.03] hover:bg-white/[0.06] text-xs transition group">
                                            <x-icon name="file" class="w-4 h-4 text-blue-400 shrink-0" />
                                            <div class="min-w-0">
                                                <p class="font-medium text-gray-200 truncate max-w-[180px]">{{ $attachment->original_filename }}</p>
                                                <p class="text-[11px] text-gray-500">{{ $attachment->size_for_humans }}</p>
                                            </div>
                                            <a href="{{ asset('storage/' . $attachment->storage_path) }}" target="_blank" class="p-1 rounded hover:bg-white/10 text-[#3b82f6] transition ml-1" title="{{ __('Download') }}">
                                                <x-icon name="download" class="w-3.5 h-3.5" />
                                            </a>
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endforeach

                    @if($messages->isEmpty())
                    <div class="text-center py-8">
                        <p class="text-sm text-gray-500">{{ __('No messages in this conversation yet.') }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- AI loading indicator --}}
        @if($aiLoading ?? false)
        <div class="px-6 py-3 bg-cyan-500/5 border-t border-cyan-500/20 flex-shrink-0">
            <div class="flex items-center gap-2 text-sm text-cyan-400">
                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                {{ __('Generating AI reply...') }}
            </div>
        </div>
        @endif

        {{-- Reply Composer with toggle and Gmail Template Cards --}}
        <div wire:key="composer-toggle-{{ $conversationId }}" class="shrink-0 p-4 border-t border-[#232736] bg-[#0c0e14]/95 backdrop-blur-md space-y-3">
            {{-- Gmail Quick Template Cards / Smart Replies (Horizontal Card Strip) --}}
            <div class="flex flex-wrap items-center gap-2" x-show="!composerOpen">
                <span class="text-[11px] font-semibold text-gray-400 flex items-center gap-1.5 mr-1">
                    <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    {{ __('Templates:') }}
                </span>
                @foreach([
                    __('Thanks for the update, will review shortly.'),
                    __('Sounds good, approved to proceed.'),
                    __('Received with thanks. Confirming Thursday at 10 AM.'),
                    __('Could you provide additional specifications?')
                ] as $tpl)
                <button type="button" 
                        @click="composerOpen = true; $dispatch('reply-composer-set-mode', {mode: 'reply', template: '{{ addslashes($tpl) }}'})"
                        class="gmail-template-card inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium text-gray-300 bg-white/[0.04] hover:bg-white/[0.08] border border-white/10 hover:border-blue-500/40 hover:text-white transition shadow-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-400/60"></span>
                    <span>{{ $tpl }}</span>
                </button>
                @endforeach
            </div>

            {{-- Authentic Gmail Rounded Pill Action Buttons --}}
            <div class="flex flex-wrap items-center justify-between gap-3" x-show="!composerOpen">
                <div class="flex items-center gap-3">
                    <button type="button" @click="composerOpen = true; $dispatch('reply-composer-set-mode', {mode: 'reply'})"
                            class="gmail-pill-btn inline-flex items-center gap-2 px-6 py-2.5 rounded-full text-sm font-medium shadow-sm transition">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                        <span>{{ __('Reply') }}</span>
                    </button>
                    @if($conversation->channel === 'email')
                    <button type="button" @click="composerOpen = true; $dispatch('reply-composer-set-mode', {mode: 'forward'})"
                            class="gmail-pill-btn inline-flex items-center gap-2 px-6 py-2.5 rounded-full text-sm font-medium shadow-sm transition">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10H11a8 8 0 00-8 8v2m18-10l-6-6m6 6l-6 6"/></svg>
                        <span>{{ __('Forward') }}</span>
                    </button>
                    @endif
                    <button type="button" @click="composerOpen = true; $dispatch('reply-composer-set-mode', {mode: 'note'})"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-amber-500/10 border border-amber-500/20 hover:bg-amber-500/20 text-amber-300 font-medium text-xs transition">
                        <x-icon name="sticky-note" class="w-3.5 h-3.5 text-amber-400" />
                        <span>{{ __('Add Note') }}</span>
                    </button>
                </div>
                <div class="text-[11px] text-gray-400 flex items-center gap-2">
                    <span class="font-medium text-gray-200">{{ $messages->count() }}</span> {{ __('messages in thread') }}
                    <span class="text-gray-600">•</span>
                    <span class="font-mono text-[11px] text-blue-400/90" x-text="'Sorted: ' + (sortOrder === 'newest' ? 'Newest first' : 'Oldest first')"></span>
                </div>
            </div>
            <div x-show="composerOpen" x-cloak x-collapse>
                <div class="mb-3 flex items-center justify-between pb-2 border-b border-[#232736]">
                    <span class="text-xs font-semibold text-gray-200 flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                        {{ __('Reply to') }} <strong class="text-white">{{ $conversation->contact?->full_name ?? __('Sender') }}</strong>
                    </span>
                    {{-- High-contrast Hide reply button (crisp white text on dark background) --}}
                    <button type="button" @click="composerOpen = false" class="text-xs font-semibold text-gray-100 hover:text-white transition flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-700 hover:bg-slate-600 border border-slate-600">
                        <x-icon name="x" class="w-3.5 h-3.5 text-gray-200" />
                        <span>{{ __('Hide reply') }}</span>
                    </button>
                </div>
                <livewire:inbox.reply-composer :conversationId="$conversationId" :key="'reply-'.$conversationId" />
            </div>
        </div>

        {{-- Gmail-Style Undo Send Snackbar Toast --}}
        <div x-show="undoToast.show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-6"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-6"
             class="fixed bottom-6 left-6 z-50 flex items-center gap-4 px-4 py-3 rounded-lg bg-[#202124] text-white text-xs font-medium shadow-[0_4px_20px_rgba(0,0,0,0.6)] border border-white/10"
             style="display:none">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-400 animate-spin" x-show="undoToast.counting" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="undoToast.message"></span>
            </div>
            <template x-if="undoToast.counting">
                <button type="button" @click="cancelUndoSend()" class="text-amber-400 hover:text-amber-300 font-bold uppercase tracking-wider underline transition">
                    {{ __('Undo') }}
                </button>
            </template>
            <button type="button" @click="undoToast.show = false" class="text-gray-400 hover:text-gray-200 ml-2" aria-label="Dismiss">
                <x-icon name="x" class="w-3.5 h-3.5" />
            </button>
        </div>
    </div>

    {{-- Right Panel: Conversation Details --}}
    <div x-show="rightPanel" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0"
         class="w-[280px] bg-[#11131a]/95 border-l border-[#2d3039] flex flex-col shrink-0 font-sans backdrop-blur-xl overflow-y-auto hide-scroll"
         style="display:none">
        <div class="h-6"></div>
        <div class="p-4 space-y-[6px]">

            {{-- Tags --}}
            <div class="bg-white/[0.02] border border-white/[0.05] rounded-xl p-3">
                <div class="flex items-center gap-2 text-[12px] font-semibold text-gray-400 mb-3">
                    <x-icon name="tag" class="w-[14px] h-[14px]" />
                    {{ __('Tags') }}
                    @if($conversation->tagModels->count() > 0)
                    <span class="bg-white/10 text-gray-300 text-[10px] px-1.5 py-0.5 rounded-full font-medium">{{ $conversation->tagModels->count() }}</span>
                    @endif
                </div>
                <div class="space-y-2 pl-[22px]">
                    @foreach($conversation->tagModels as $tag)
                    <div class="flex items-center justify-between text-[11px] font-medium text-gray-300 group">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $tag->color ?? '#6B7280' }}"></span>
                            {{ $tag->name }}
                        </div>
                        <button wire:click="removeTag({{ $tag->id }})" class="text-gray-600 hover:text-red-400 opacity-0 group-hover:opacity-100 transition">
                            <x-icon name="x" class="w-3 h-3" />
                        </button>
                    </div>
                    @endforeach
                    <details class="relative">
                        <summary class="text-[11px] text-[#3b82f6] hover:text-blue-300 font-medium flex items-center gap-1 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                            <x-icon name="plus" class="w-3 h-3" /> {{ __('Add tag') }}
                        </summary>
                        <div class="absolute left-0 top-full mt-1 w-44 bg-[#1a1d27] border border-white/10 rounded-xl shadow-[0_10px_30px_rgba(0,0,0,0.5)] py-1.5 z-50 max-h-48 overflow-y-auto">
                            @foreach($tags as $tag)
                            @if(!$conversation->tagModels->contains('id', $tag->id))
                            <button wire:click="addTag({{ $tag->id }})" onclick="this.closest('details').removeAttribute('open')"
                                    class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $tag->color ?? '#6B7280' }}"></span>
                                {{ $tag->name }}
                            </button>
                            @endif
                            @endforeach
                        </div>
                    </details>
                </div>
            </div>

            {{-- Assignment --}}
            <div class="bg-white/[0.02] border border-white/[0.05] rounded-xl p-3">
                <div class="flex items-center gap-2 text-[12px] font-semibold text-gray-400 mb-3">
                    <x-icon name="user-plus" class="w-[14px] h-[14px]" />
                    {{ __('Assignment') }}
                </div>
                <div class="pl-[22px]">
                    @if($conversation->assignedTo)
                    <div class="flex items-center gap-2 text-[11px] font-medium text-gray-300 mb-2">
                        <span class="w-5 h-5 rounded-full bg-[#3b82f6]/10 text-[#3b82f6] flex items-center justify-center text-[8px] font-bold">{{ $conversation->assignedTo->initials }}</span>
                        {{ $conversation->assignedTo->name }}
                    </div>
                    @else
                    <p class="text-[11px] text-gray-600 mb-2">{{ __('Unassigned') }}</p>
                    @endif
                    <details class="relative">
                        <summary class="text-[11px] text-[#3b82f6] hover:text-blue-300 font-medium flex items-center gap-1 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                            <x-icon name="user-plus" class="w-3 h-3" /> {{ $conversation->assignedTo ? __('Reassign') : __('Assign') }}
                        </summary>
                        <div class="absolute left-0 top-full mt-1 w-48 bg-[#1a1d27] border border-white/10 rounded-xl shadow-[0_10px_30px_rgba(0,0,0,0.5)] py-1.5 z-50 max-h-48 overflow-y-auto">
                            <button wire:click="assignTo(null)" onclick="this.closest('details').removeAttribute('open')"
                                    class="w-full text-left px-3 py-1.5 text-[12px] text-gray-400 hover:bg-white/5 hover:text-white transition">{{ __('Unassigned') }}</button>
                            @foreach($teamMembers as $member)
                            <button wire:click="assignTo({{ $member->id }})" onclick="this.closest('details').removeAttribute('open')"
                                    class="w-full text-left px-3 py-1.5 text-[12px] text-gray-300 hover:bg-white/5 hover:text-white transition flex items-center gap-2 {{ $conversation->assigned_to === $member->id ? 'bg-white/5' : '' }}">
                                <span class="w-4 h-4 rounded-full bg-[#3b82f6]/10 text-[#3b82f6] flex items-center justify-center text-[8px] font-bold shrink-0">{{ $member->initials }}</span>
                                {{ $member->name }}
                            </button>
                            @endforeach
                        </div>
                    </details>
                </div>
            </div>

            {{-- Priority --}}
            <div class="bg-white/[0.02] border border-white/[0.05] rounded-xl p-3">
                <div class="flex items-center gap-2 text-[12px] font-semibold text-gray-400 mb-3">
                    <x-icon name="flag" class="w-[14px] h-[14px]" />
                    {{ __('Priority') }}
                    @php $priorityColors = ['low' => 'text-gray-500', 'normal' => 'text-blue-400', 'high' => 'text-yellow-400', 'urgent' => 'text-red-400']; @endphp
                    <span class="text-[10px] font-medium {{ $priorityColors[$conversation->priority] ?? 'text-blue-400' }}">{{ ucfirst($conversation->priority) }}</span>
                </div>
                <div class="pl-[22px] space-y-1">
                    @foreach([['value' => 'low', 'label' => __('Low'), 'dot' => 'bg-gray-400'], ['value' => 'normal', 'label' => __('Normal'), 'dot' => 'bg-blue-400'], ['value' => 'high', 'label' => __('High'), 'dot' => 'bg-yellow-400'], ['value' => 'urgent', 'label' => __('Urgent'), 'dot' => 'bg-red-400']] as $opt)
                    <button wire:click="setPriority('{{ $opt['value'] }}')"
                            class="w-full text-left flex items-center gap-2 px-2 py-1 rounded-md text-[11px] font-medium transition-colors {{ $conversation->priority === $opt['value'] ? 'bg-white/5 text-gray-200' : 'text-gray-500 hover:bg-white/5 hover:text-gray-300' }}">
                        <span class="w-2 h-2 rounded-full {{ $opt['dot'] }}"></span>
                        {{ $opt['label'] }}
                        @if($conversation->priority === $opt['value'])
                        <x-icon name="check" class="w-3 h-3 ml-auto text-[#3b82f6]" />
                        @endif
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- Stripe --}}
            @if($stripeCustomer)
            <div class="bg-white/[0.02] border border-white/[0.05] rounded-xl p-3">
                <div class="flex items-center gap-2 text-[12px] font-semibold text-gray-400 mb-3">
                    <svg class="w-[14px] h-[14px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    {{ __('Stripe') }}
                    @if($stripeCustomer['has_active_subscription'])
                    <span class="bg-green-500/10 text-green-400 text-[10px] px-1.5 py-0.5 rounded-full font-medium border border-green-500/20">{{ __('Active') }}</span>
                    @endif
                </div>
                <div class="pl-[22px] space-y-2">
                    <div class="flex justify-between text-[11px]">
                        <span class="text-gray-500">{{ __('ID') }}</span>
                        <span class="text-gray-300 font-mono text-[10px]">{{ $stripeCustomer['customer']['id'] }}</span>
                    </div>
                    <div class="flex justify-between text-[11px]">
                        <span class="text-gray-500">{{ __('Spent') }}</span>
                        <span class="text-gray-200 font-semibold">${{ number_format($stripeCustomer['total_spent'], 2) }}</span>
                    </div>
                    @if($stripeCustomer['customer']['delinquent'] ?? false)
                    <div class="p-2 bg-red-500/10 border border-red-500/20 rounded-lg">
                        <p class="text-[11px] text-red-400 font-medium">{{ __('Payment delinquent') }}</p>
                    </div>
                    @endif
                    @if(!empty($stripeCustomer['subscriptions']))
                    <div class="pt-1">
                        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">{{ __('Subscriptions') }}</p>
                        @foreach($stripeCustomer['subscriptions'] as $sub)
                        <div class="flex items-center justify-between py-1.5 border-b border-[#2d3039] last:border-0">
                            <div>
                                <p class="text-[11px] font-medium text-gray-300">{{ implode(', ', $sub['plan_names']) }}</p>
                                <p class="text-[10px] text-gray-500">@currency($sub['amount_total'])/{{ $sub['interval'] }}</p>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-medium rounded-full
                                {{ $sub['status'] === 'active' ? 'bg-green-500/10 text-green-400' : '' }}
                                {{ $sub['status'] === 'past_due' ? 'bg-red-500/10 text-red-400' : '' }}
                                {{ $sub['status'] === 'trialing' ? 'bg-blue-500/10 text-blue-400' : '' }}
                                {{ !in_array($sub['status'], ['active', 'past_due', 'trialing']) ? 'bg-white/5 text-gray-500' : '' }}">
                                {{ ucfirst($sub['status']) }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    @if(!empty($stripeCustomer['payments']))
                    <div class="pt-1">
                        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mb-1.5">{{ __('Recent Payments') }}</p>
                        @foreach(array_slice($stripeCustomer['payments'], 0, 5) as $payment)
                        <div class="flex items-center justify-between py-1.5 border-b border-[#2d3039] last:border-0">
                            <div>
                                <p class="text-[11px] text-gray-300">@currency($payment['amount'])</p>
                                <p class="text-[10px] text-gray-500">{{ $payment['created_human'] }}</p>
                            </div>
                            @if($payment['refunded'] ?? false)
                            <span class="px-1.5 py-0.5 text-[10px] font-medium bg-yellow-500/10 text-yellow-400 rounded-full">{{ __('Refunded') }}</span>
                            @elseif($payment['paid'] ?? false)
                            <span class="px-1.5 py-0.5 text-[10px] font-medium bg-green-500/10 text-green-400 rounded-full">{{ __('Paid') }}</span>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Details --}}
            <div class="pt-4 pb-10">
                <div class="flex items-center gap-2 mb-4 text-[12px] font-semibold text-gray-400 px-3">
                    <svg class="w-[14px] h-[14px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ __('Details') }}
                </div>
                <div class="space-y-4 px-3">
                    <div class="space-y-2">
                        <span class="text-[11px] text-gray-500 font-medium">{{ __('Channel') }}</span>
                        <div class="bg-blue-500/10 border border-blue-500/20 text-blue-300 rounded-lg p-2.5 flex items-center gap-2 text-[11px] font-medium">
                            <div class="w-4 h-4 rounded bg-[#3b82f6] shrink-0 flex items-center justify-center">
                                <x-icon name="mail" class="w-2.5 h-2.5 text-white" />
                            </div>
                            <span class="truncate">{{ ucfirst($conversation->channel ?? 'email') }}{{ $conversation->emailAccount ? ' — ' . $conversation->emailAccount->email : '' }}</span>
                        </div>
                    </div>
                    @if($conversation->contact?->email)
                    <div class="space-y-2">
                        <span class="text-[11px] text-gray-500 font-medium">{{ __('Contact') }}</span>
                        <div class="text-[11px] text-gray-300">{{ $conversation->contact->email }}</div>
                    </div>
                    @endif
                    <div class="space-y-3 pt-2">
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="text-gray-500 font-medium">{{ __('Last message:') }}</span>
                            <span class="text-gray-300">{{ $conversation->last_message_at?->format('M j Y, g:i A') ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="text-gray-500 font-medium">{{ __('Created:') }}</span>
                            <span class="text-gray-300">{{ $conversation->created_at?->format('M j Y, g:i A') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @endif
</div>
