{{-- Dahiinn P1.S3 ID-0040 LOCKED R8 --}}
<div class="assistant" id="assistant" data-url="{{ route('assistant.ask') }}">
    <button type="button" class="assistant-toggle" id="assistant-toggle" aria-expanded="false" aria-controls="assistant-panel" title="{{ \App\Support\T::get('help') }}">
        <span aria-hidden="true">?</span><span class="sr-only">{{ \App\Support\T::get('help') }}</span>
    </button>
    <div class="assistant-panel" id="assistant-panel" hidden>
        <div class="assistant-head"><strong>{{ \App\Support\T::get('help') }}</strong></div>
        <div class="assistant-log" id="assistant-log" aria-live="polite"></div>
        <form id="assistant-form" autocomplete="off">
            <input type="text" id="assistant-q" name="question" maxlength="300" required aria-label="{{ \App\Support\T::get('ask') }}">
            <button class="btn btn-primary btn-sm" type="submit">{{ \App\Support\T::get('ask') }}</button>
        </form>
        <div class="muted small">Please do not type guest names, payment details or staff details here.</div>
    </div>
</div>
