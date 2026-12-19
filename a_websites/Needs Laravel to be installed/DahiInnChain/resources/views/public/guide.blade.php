{{-- Dahiinn P8.S12 ID-0007 LOCKED R1 --}}
@extends('layouts.public')

@section('title', 'Operating guide')

@section('content')
<style>
    .guide-wrap { max-width: 920px; margin: 0 auto; padding: 24px 16px 48px; }
    .guide h2 { margin-top: 32px; padding-top: 8px; border-top: 1px solid var(--line, #d9dde3); }
    .guide h3 { margin: 16px 0 6px; }
    .guide ol, .guide ul { padding-left: 22px; }
    .guide li { margin: 4px 0; line-height: 1.5; }
    .guide-toc { background: var(--card, #f6f7f9); border: 1px solid var(--line, #d9dde3); border-radius: 8px; padding: 12px 18px; }
    .guide-toc ol { columns: 2; column-gap: 28px; margin: 6px 0 0; }
    .guide-map { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
    .guide-mod { border: 1px solid var(--line, #d9dde3); border-radius: 8px; padding: 8px 12px; }
    .guide-mod h3 { margin: 0 0 4px; font-size: 1rem; }
    .guide-mod p { margin: 0; font-size: .9rem; opacity: .85; }
    .guide-actions { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0 20px; }
    @media (max-width: 640px) { .guide-toc ol { columns: 1; } }
    @media print { .pub-header, .pub-footer, .guide-actions { display: none; } .guide-wrap { max-width: none; } }
</style>
<div class="guide-wrap">
    <h1>Dahiinn operating guide</h1>
    <p class="muted">Step by step, in plain English, for owners, managers and every department.</p>
    <div class="guide-actions">
        <a class="btn btn-primary" href="{{ route('public.guide.file') }}">Download the guide (file)</a>
        <button type="button" class="btn" onclick="window.print()">Print</button>
        @if ($demoReady)
            <a class="btn" href="{{ route('public.demo.people') }}">Download demo people (CSV)</a>
            <a class="btn" href="{{ route('public.demo.staff') }}">Download demo staff (CSV)</a>
            <a class="btn" href="{{ route('demo') }}">Try the demo hotel</a>
        @endif
    </div>
    @include('public._guide_body')
</div>
@endsection
