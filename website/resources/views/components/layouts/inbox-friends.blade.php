@props(['title' => 'Friends', 'bleed' => false])
{{-- Friends pages inside the inbox shell: the inbox sidebar on the left, the friends page on the right.
     bleed=true  -> full-height messenger (chat list + conversation) with no page padding
     bleed=false -> normal scrolling page (friends list, call history, profile) --}}
<x-layouts.inbox :title="$title">
    <style>
        .inbox-friends-main .messenger { height: 100%; min-height: 0; border: 0; border-radius: 0; }
        @media (max-width: 800px) {
            .inbox-friends-main .messenger,
            .inbox-friends-main .messenger:has(.messenger-profile) { height: 100%; min-height: 0; }
        }
    </style>
    <div class="flex flex-col lg:flex-row h-full w-full overflow-hidden">
        @include('inbox._nav-rail', ['active' => 'friends'])
        <main class="inbox-friends-main flex-1 min-w-0 min-h-0 {{ $bleed ? 'overflow-hidden' : 'overflow-y-auto p-4 md:p-6' }}">
            {{ $slot }}
        </main>
    </div>
</x-layouts.inbox>
