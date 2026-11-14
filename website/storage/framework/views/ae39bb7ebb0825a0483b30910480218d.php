<?php
    $__sn = \App\Models\SystemSetting::get('site_name', config('app.name'));
    $__fav = \App\Models\SystemSetting::get('favicon');
    $__logoD = \App\Models\SystemSetting::get('logo_dark');
    $__logoL = \App\Models\SystemSetting::get('logo_light');
?>
<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>"
      x-data="inboxLayout()"
      x-init="init()"
      :class="{ dark: theme === 'dark' }"
      :data-theme="theme"
      data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
    <meta name="dahi-realtime" content="<?php echo e(json_encode([
        'user' => auth()->id(), 'workspace' => auth()->user()->active_workspace_id,
        'key' => config('broadcasting.default') === 'pusher' ? config('broadcasting.connections.pusher.key') : null,
        'cluster' => config('broadcasting.connections.pusher.options.cluster', 'mt1'),
        'host' => config('services.realtime.ws_host'), 'port' => config('services.realtime.ws_port', 443),
        'tls' => config('services.realtime.ws_scheme', 'https') === 'https', 'auth' => url('/broadcasting/auth'),
    ])); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <title><?php echo e($title ?? 'Inbox'); ?> — <?php echo e($__sn); ?></title>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($__fav): ?>
        <link rel="icon" href="<?php echo e(asset('storage/' . $__fav)); ?>" type="image/png">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <?php if (isset($component)) { $__componentOriginal6328591391b02ca7d72027c0d6027f6b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6328591391b02ca7d72027c0d6027f6b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-theme','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-theme'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6328591391b02ca7d72027c0d6027f6b)): ?>
<?php $attributes = $__attributesOriginal6328591391b02ca7d72027c0d6027f6b; ?>
<?php unset($__attributesOriginal6328591391b02ca7d72027c0d6027f6b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6328591391b02ca7d72027c0d6027f6b)): ?>
<?php $component = $__componentOriginal6328591391b02ca7d72027c0d6027f6b; ?>
<?php unset($__componentOriginal6328591391b02ca7d72027c0d6027f6b); ?>
<?php endif; ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

    <script>
        (function() {
            localStorage.removeItem('inbox-theme-user-set');
            localStorage.removeItem('inbox-theme');
            const theme = localStorage.getItem('theme') || 'light';
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <style>
        body.inbox-page {
            font-family: 'Inter', sans-serif;
            background: #f8fafc !important;
            background-image: none !important;
            color: #1e293b;
        }
        .dark body.inbox-page,
        [data-theme="dark"] body.inbox-page {
            background-color: #0f1117 !important;
            background-image: none !important;
            background: #0f1117 !important;
            color: #d1d5db;
        }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }

        /* Quill editor theme overrides */
        .ql-toolbar.ql-snow { border: none !important; border-bottom: 1px solid #e2e8f0 !important; background: #ffffff; padding: 6px 8px !important; }
        .ql-container.ql-snow { border: none !important; font-family: 'Inter', sans-serif; font-size: 14px; }
        .ql-editor { color: #1e293b; min-height: 80px; padding: 12px 16px !important; }
        .ql-editor.ql-blank::before { color: #94a3b8 !important; font-style: normal !important; }
        .ql-snow .ql-stroke { stroke: #64748b !important; }
        .ql-snow .ql-fill { fill: #64748b !important; }
        .ql-snow .ql-picker { color: #475569 !important; }
        .ql-snow .ql-picker-label { border-color: #e2e8f0 !important; }
        .ql-snow .ql-picker-label:hover, .ql-snow button:hover .ql-stroke { stroke: #0f172a !important; }
        .ql-snow button:hover .ql-fill { fill: #0f172a !important; }
        .ql-snow .ql-picker-options { background: #ffffff !important; border-color: #e2e8f0 !important; }
        .ql-snow .ql-picker-item:hover { color: #0f172a !important; }
        .ql-snow .ql-active .ql-stroke { stroke: #3b82f6 !important; }
        .ql-snow .ql-active .ql-fill { fill: #3b82f6 !important; }
        .ql-snow .ql-active { color: #3b82f6 !important; }
        .ql-snow .ql-tooltip { background: #ffffff !important; border-color: #e2e8f0 !important; color: #1e293b !important; box-shadow: 0 16px 40px rgba(15,23,42,0.14) !important; }
        .ql-snow .ql-tooltip input[type=text] { background: #ffffff !important; border-color: #cbd5e1 !important; color: #1e293b !important; }
        .ql-snow .ql-tooltip a { color: #3b82f6 !important; }
        .ql-snow .ql-picker-label { padding-left: 6px !important; }
        .ql-font-roboto { font-family: 'Roboto', sans-serif; }
        .ql-font-serif { font-family: Georgia, serif; }
        .ql-font-monospace { font-family: 'Fira Code', monospace; }

        .dark .ql-toolbar.ql-snow, [data-theme="dark"] .ql-toolbar.ql-snow { border-bottom-color: #2d3039 !important; background: #11131a; }
        .dark .ql-editor, [data-theme="dark"] .ql-editor { color: #d1d5db; }
        .dark .ql-editor.ql-blank::before, [data-theme="dark"] .ql-editor.ql-blank::before { color: #4b5563 !important; }
        .dark .ql-snow .ql-stroke, [data-theme="dark"] .ql-snow .ql-stroke { stroke: #6b7280 !important; }
        .dark .ql-snow .ql-fill, [data-theme="dark"] .ql-snow .ql-fill { fill: #6b7280 !important; }
        .dark .ql-snow .ql-picker, [data-theme="dark"] .ql-snow .ql-picker { color: #9ca3af !important; }
        .dark .ql-snow .ql-picker-label, [data-theme="dark"] .ql-snow .ql-picker-label { border-color: #2d3039 !important; }
        .dark .ql-snow .ql-picker-label:hover, .dark .ql-snow button:hover .ql-stroke,
        [data-theme="dark"] .ql-snow .ql-picker-label:hover, [data-theme="dark"] .ql-snow button:hover .ql-stroke { stroke: #e5e7eb !important; }
        .dark .ql-snow button:hover .ql-fill, [data-theme="dark"] .ql-snow button:hover .ql-fill { fill: #e5e7eb !important; }
        .dark .ql-snow .ql-picker-options, [data-theme="dark"] .ql-snow .ql-picker-options { background: #1a1d27 !important; border-color: #2d3039 !important; }
        .dark .ql-snow .ql-picker-item:hover, [data-theme="dark"] .ql-snow .ql-picker-item:hover { color: #fff !important; }
        .dark .ql-snow .ql-tooltip, [data-theme="dark"] .ql-snow .ql-tooltip { background: #1a1d27 !important; border-color: #2d3039 !important; color: #d1d5db !important; box-shadow: 0 10px 30px rgba(0,0,0,0.5) !important; }
        .dark .ql-snow .ql-tooltip input[type=text], [data-theme="dark"] .ql-snow .ql-tooltip input[type=text] { background: #0f1117 !important; border-color: #2d3039 !important; color: #d1d5db !important; }

        html[data-theme="light"] .inbox-root { background: #f8fafc; color: #1e293b; }
        html[data-theme="light"] .inbox-root [class~="bg-[#0c0d12]"],
        html[data-theme="light"] .inbox-root [class~="bg-[#0c0d12]/80"],
        html[data-theme="light"] .inbox-root [class~="bg-[#07090e]"] { background-color: #f8fafc !important; }
        html[data-theme="light"] .inbox-root [class~="bg-[#0f1117]"],
        html[data-theme="light"] .inbox-root [class~="bg-[#11131a]"],
        html[data-theme="light"] .inbox-root [class~="bg-[#11131a]/95"],
        html[data-theme="light"] .inbox-root [class~="bg-[#15171e]"],
        html[data-theme="light"] .inbox-root [class~="bg-[#1a1d27]"],
        html[data-theme="light"] .inbox-root [class~="bg-[#1a1d27]/95"],
        html[data-theme="light"] .inbox-root .bg-white\/\[0\.02\],
        html[data-theme="light"] .inbox-root .bg-white\/\[0\.03\],
        html[data-theme="light"] .inbox-root .bg-white\/\[0\.05\],
        html[data-theme="light"] .inbox-root .bg-white\/5,
        html[data-theme="light"] .inbox-root .bg-white\/10 { background-color: #ffffff !important; }
        html[data-theme="light"] .inbox-root .bg-white\/20 { background-color: #e2e8f0 !important; }
        html[data-theme="light"] .inbox-root .bg-gray-700,
        html[data-theme="light"] .inbox-root .bg-gray-500\/10 { background-color: #e2e8f0 !important; }
        html[data-theme="light"] .inbox-root [class~="border-[#2d3039]"],
        html[data-theme="light"] .inbox-root [class~="border-[#2d3039]/60"],
        html[data-theme="light"] .inbox-root .border-white\/10,
        html[data-theme="light"] .inbox-root .border-white\/20,
        html[data-theme="light"] .inbox-root .border-white\/\[0\.05\] { border-color: #e2e8f0 !important; }
        html[data-theme="light"] .inbox-root .text-gray-100 { color: #0f172a !important; }
        html[data-theme="light"] .inbox-root .text-gray-200 { color: #1e293b !important; }
        html[data-theme="light"] .inbox-root .text-gray-300 { color: #334155 !important; }
        html[data-theme="light"] .inbox-root .text-gray-400 { color: #475569 !important; }
        html[data-theme="light"] .inbox-root .text-gray-500,
        html[data-theme="light"] .inbox-root .text-gray-500\/80 { color: #64748b !important; }
        html[data-theme="light"] .inbox-root .text-gray-600 { color: #94a3b8 !important; }
        html[data-theme="light"] .inbox-root .text-gray-700 { color: #cbd5e1 !important; }
        html[data-theme="light"] .inbox-root .text-white,
        html[data-theme="light"] .inbox-root .text-white\/90 { color: #0f172a !important; }
        html[data-theme="light"] .inbox-root .text-white\/80 { color: #334155 !important; }
        html[data-theme="light"] .inbox-root .text-white\/70 { color: #475569 !important; }
        html[data-theme="light"] .inbox-root [class~="bg-[#3b82f6]"],
        html[data-theme="light"] .inbox-root [class~="!bg-[#3b82f6]"] { background-color: #3b82f6 !important; color: #ffffff !important; }
        html[data-theme="light"] .inbox-root [class~="bg-[#3b82f6]"] [class*="text-white"],
        html[data-theme="light"] .inbox-root [class~="!bg-[#3b82f6]"] [class*="text-white"],
        html[data-theme="light"] .inbox-root [class~="bg-[#3b82f6]"][class*="text-white"],
        html[data-theme="light"] .inbox-root [class~="!bg-[#3b82f6]"][class*="text-white"],
        html[data-theme="light"] .inbox-root [class*="from-pink"][class*="text-white"] { color: #ffffff !important; }
        html[data-theme="light"] .inbox-root [class~="bg-[#3b82f6]"] .bg-white\/20,
        html[data-theme="light"] .inbox-root [class~="!bg-[#3b82f6]"] .bg-white\/20,
        html[data-theme="light"] .inbox-root [class~="bg-[#3b82f6]"] .bg-white\/10,
        html[data-theme="light"] .inbox-root [class~="!bg-[#3b82f6]"] .bg-white\/10 { background-color: rgba(255,255,255,0.2) !important; }
        html[data-theme="light"] .inbox-root .hover\:bg-white\/5:hover,
        html[data-theme="light"] .inbox-root .hover\:bg-white\/10:hover,
        html[data-theme="light"] .inbox-root .hover\:bg-white\/\[0\.02\]:hover,
        html[data-theme="light"] .inbox-root .hover\:bg-white\/\[0\.04\]:hover,
        html[data-theme="light"] .inbox-root .hover\:bg-white\/\[0\.05\]:hover { background-color: #f1f5f9 !important; }
        html[data-theme="light"] .inbox-root .hover\:text-gray-200:hover,
        html[data-theme="light"] .inbox-root .hover\:text-gray-300:hover,
        html[data-theme="light"] .inbox-root .hover\:text-white:hover { color: #0f172a !important; }
        html[data-theme="light"] .inbox-root [class*="shadow-[0_15px_40px"],
        html[data-theme="light"] .inbox-root [class*="shadow-[0_10px_30px"] { box-shadow: 0 18px 45px rgba(15,23,42,0.14) !important; }
        html[data-theme="light"] .inbox-root input,
        html[data-theme="light"] .inbox-root textarea,
        html[data-theme="light"] .inbox-root select { background-color: #ffffff; color: #1e293b; border-color: #cbd5e1; color-scheme: light; }
        html[data-theme="light"] .inbox-root input::placeholder,
        html[data-theme="light"] .inbox-root textarea::placeholder { color: #94a3b8; }
        /* Soft, light pastel avatar styles with high-contrast readable dark text */
        .avatar-pastel-sky    { background-color: #e0f2fe !important; color: #0369a1 !important; border: 1px solid #bae6fd !important; }
        .avatar-pastel-amber  { background-color: #fef3c7 !important; color: #b45309 !important; border: 1px solid #fde68a !important; }
        .avatar-pastel-emerald{ background-color: #d1fae5 !important; color: #047857 !important; border: 1px solid #a7f3d0 !important; }
        .avatar-pastel-indigo { background-color: #e0e7ff !important; color: #4338ca !important; border: 1px solid #c7d2fe !important; }
        .avatar-pastel-teal   { background-color: #ccfbf1 !important; color: #0f766e !important; border: 1px solid #99f6e4 !important; }
        .avatar-pastel-rose   { background-color: #ffe4e6 !important; color: #be123c !important; border: 1px solid #fecdd3 !important; }
        .avatar-pastel-orange { background-color: #ffedd5 !important; color: #c2410c !important; border: 1px solid #fed7aa !important; }
        .avatar-pastel-violet { background-color: #ede9fe !important; color: #6d28d9 !important; border: 1px solid #ddd6fe !important; }
        .avatar-pastel-cyan   { background-color: #cffafe !important; color: #0e7490 !important; border: 1px solid #a5f3fc !important; }
        .avatar-pastel-purple { background-color: #f3e8ff !important; color: #7e22ce !important; border: 1px solid #e9d5ff !important; }
        
        html.dark .avatar-pastel-sky    { background-color: rgba(14, 165, 233, 0.18) !important; color: #7dd3fc !important; border: 1px solid rgba(14, 165, 233, 0.35) !important; }
        html.dark .avatar-pastel-amber  { background-color: rgba(245, 158, 11, 0.18) !important; color: #fcd34d !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
        html.dark .avatar-pastel-emerald{ background-color: rgba(16, 185, 129, 0.18) !important; color: #6ee7b7 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
        html.dark .avatar-pastel-indigo { background-color: rgba(99, 102, 241, 0.18) !important; color: #a5b4fc !important; border: 1px solid rgba(99, 102, 241, 0.35) !important; }
        html.dark .avatar-pastel-teal   { background-color: rgba(20, 184, 166, 0.18) !important; color: #5eead4 !important; border: 1px solid rgba(20, 184, 166, 0.35) !important; }
        html.dark .avatar-pastel-rose   { background-color: rgba(244, 63, 94, 0.18) !important; color: #fda4af !important; border: 1px solid rgba(244, 63, 94, 0.35) !important; }
        html.dark .avatar-pastel-orange { background-color: rgba(249, 115, 22, 0.18) !important; color: #fdba74 !important; border: 1px solid rgba(249, 115, 22, 0.35) !important; }
        html.dark .avatar-pastel-violet { background-color: rgba(139, 92, 246, 0.18) !important; color: #c4b5fd !important; border: 1px solid rgba(139, 92, 246, 0.35) !important; }
        html.dark .avatar-pastel-cyan   { background-color: rgba(6, 182, 212, 0.18) !important; color: #67e8f9 !important; border: 1px solid rgba(6, 182, 212, 0.35) !important; }
        html.dark .avatar-pastel-purple { background-color: rgba(168, 85, 247, 0.18) !important; color: #d8b4fe !important; border: 1px solid rgba(168, 85, 247, 0.35) !important; }

        /* Button contrast guarantee: primary buttons must always have crisp white text */
        .btn-primary, [class*="bg-primary"], [class*="bg-blue-600"] { color: #ffffff !important; }
        .btn-primary svg, [class*="bg-primary"] svg, [class*="bg-blue-600"] svg { stroke: #ffffff !important; }
        /* Gmail-style pill buttons */
        .gmail-pill-btn { background-color: #ffffff; color: #374151; border: 1px solid #d1d5db; transition: all 0.15s ease-in-out; }
        .gmail-pill-btn:hover { background-color: #f3f4f6; color: #111827; }
        html.dark .gmail-pill-btn { background-color: #1e2230; color: #e5e7eb; border-color: #374151; }
        html.dark .gmail-pill-btn:hover { background-color: #282e42; color: #ffffff; }
    </style>
    <style>
        /* Inbox sidebar: scrolls as one list, with a slim visible scrollbar so people can tell there is more. */
        .sidebar-scroll { overflow-y: auto; scrollbar-width: thin; scrollbar-color: rgba(148,163,184,.4) transparent; }
        .sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148,163,184,.4); border-radius: 9999px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
    </style>
    <style>
        /* Sidebar look shared by the workspace and the inbox (same tokens as .app-sidebar / .nav-item). */
        .inbox-sidebar { width: 240px; min-width: 240px; background: #fff; border-right: 1px solid #f3f4f6; } /* = .app-sidebar (w-64 is 256; the workspace sets 240px inline) */
        .dark .inbox-sidebar, [data-theme="dark"] .inbox-sidebar { background: var(--color-surface-2); border-right-color: var(--color-border); }
        .inbox-sidebar-foot { border-top: 1px solid color-mix(in srgb, var(--color-border) 40%, transparent); }
        .inbox-account-btn { border: 1px solid var(--color-border); background: var(--color-surface-2); border-radius: .75rem; padding: .5rem .75rem; }
        .inbox-account-btn:hover { background: var(--color-control); }
        .inbox-count { background: var(--color-control); color: var(--color-muted); }
        .sidebar-switch-btn { display: flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; padding: .5rem .75rem;
            border: 1px solid var(--color-border); border-radius: .75rem; background: var(--color-surface-2); color: var(--color-ink);
            font-size: .875rem; font-weight: 600; line-height: 1.25rem; transition: background .15s; }
        .sidebar-switch-btn:hover { background: var(--color-control); }
    </style>
    <style>
        /* ===== Gmail-style reading pane (right side of the inbox) ===== */
        .gm-thread { background:#fff; color:#202124; }
        /* layout helpers (not Tailwind: some utility classes are missing from the compiled CSS) */
        .gm-pad { padding: 20px 32px 32px; }
        .gm-headmain { display:flex; align-items:flex-start; gap:16px; min-width:0; }
        .gm-nameline { display:flex; flex-wrap:wrap; align-items:baseline; column-gap:8px; row-gap:0; }
        .gm-tome:hover { opacity:.8; }
        .gm-from { width:170px; flex-shrink:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .gm-end { display:flex; align-items:center; gap:12px; padding:20px 0 8px 56px; }
        .gm-body { padding-top:0; }
        .gm-toolbar { background:#fff; border-bottom:1px solid #e8eaed; color:#5f6368; }
        .gm-iconbtn { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:9999px; color:#5f6368; background:transparent; transition:background .15s,color .15s; flex-shrink:0; }
        .gm-iconbtn:hover { background:rgba(60,64,67,.08); color:#202124; }
        .gm-iconbtn.gm-on { color:#f4b400; }
        .gm-textbtn { padding:6px 12px; border-radius:9999px; font-size:13px; font-weight:500; color:#5f6368; background:transparent; transition:background .15s,color .15s; }
        .gm-textbtn:hover { background:rgba(60,64,67,.08); color:#202124; }
        .gm-subject { font-size:22px; line-height:28px; font-weight:400; color:#202124; letter-spacing:0; }
        .gm-ai { border:1px solid #dadce0; background:#fff; color:#1a73e8; transition:background .15s; }
        .gm-ai:hover { background:#f6f8fc; }
        .gm-msg { border-bottom:1px solid #e8eaed; }
        .gm-msg:last-child { border-bottom:0; }
        .gm-row { display:flex; align-items:center; gap:14px; padding:10px 8px 10px 0; cursor:pointer; user-select:none; border-radius:8px; }
        .gm-row:hover { background:#f6f8fc; }
        .gm-name { font-size:14px; font-weight:600; color:#202124; }
        .gm-addr { font-size:12px; font-weight:400; color:#5f6368; }
        .gm-snip { font-size:14px; color:#5f6368; }
        .gm-date { font-size:12px; color:#5f6368; white-space:nowrap; }
        .gm-body { padding-left:56px; padding-right:8px; font-size:14px; line-height:1.55; color:#202124; overflow-wrap:anywhere; }
        .gm-pill { display:inline-flex; align-items:center; gap:8px; height:36px; padding:0 20px; border:1px solid #747775; border-radius:18px; background:#fff; color:#444746; font-size:14px; font-weight:500; transition:background .15s; }
        .gm-pill:hover { background:#f6f8fc; }
        .gm-pill svg { color:#5f6368; }
        .gm-att { display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border:1px solid #dadce0; border-radius:8px; font-size:12px; color:#202124; background:#fff; transition:background .15s; }
        .gm-att:hover { background:#f6f8fc; }
        html.dark .gm-thread, html[data-theme="dark"] .gm-thread { background:#0c0d13; color:#e8eaed; }
        html.dark .gm-toolbar, html[data-theme="dark"] .gm-toolbar { background:#0c0d13; border-bottom-color:#2d3039; color:#9aa0a6; }
        html.dark .gm-iconbtn, html[data-theme="dark"] .gm-iconbtn, html.dark .gm-textbtn, html[data-theme="dark"] .gm-textbtn { color:#9aa0a6; }
        html.dark .gm-iconbtn:hover, html[data-theme="dark"] .gm-iconbtn:hover, html.dark .gm-textbtn:hover, html[data-theme="dark"] .gm-textbtn:hover { background:rgba(255,255,255,.08); color:#e8eaed; }
        html.dark .gm-subject, html[data-theme="dark"] .gm-subject, html.dark .gm-name, html[data-theme="dark"] .gm-name, html.dark .gm-body, html[data-theme="dark"] .gm-body { color:#e8eaed; }
        html.dark .gm-addr, html[data-theme="dark"] .gm-addr, html.dark .gm-snip, html[data-theme="dark"] .gm-snip, html.dark .gm-date, html[data-theme="dark"] .gm-date { color:#9aa0a6; }
        html.dark .gm-ai, html[data-theme="dark"] .gm-ai { background:transparent; border-color:#3c4043; color:#8ab4f8; }
        html.dark .gm-ai:hover, html[data-theme="dark"] .gm-ai:hover { background:#151823; }
        html.dark .gm-msg, html[data-theme="dark"] .gm-msg { border-bottom-color:#2d3039; }
        html.dark .gm-row:hover, html[data-theme="dark"] .gm-row:hover { background:#151823; }
        html.dark .gm-pill, html[data-theme="dark"] .gm-pill { background:transparent; border-color:#5f6368; color:#e8eaed; }
        html.dark .gm-pill:hover, html[data-theme="dark"] .gm-pill:hover { background:#1e2230; }
        html.dark .gm-att, html[data-theme="dark"] .gm-att { background:transparent; border-color:#3c4043; color:#e8eaed; }
        html.dark .gm-att:hover, html[data-theme="dark"] .gm-att:hover { background:#151823; }
    </style>
</head>
<body class="inbox-page h-screen w-screen overflow-hidden flex flex-col bg-surface text-ink antialiased font-sans">

    
    <div class="h-screen flex inbox-root">
        <?php echo e($slot); ?>

    </div>

    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts(); ?>

    <?php echo \App\Models\SystemSetting::get('footer_code', ''); ?>

    <script>
        function inboxLayout() {
            return {
                theme: localStorage.getItem('theme') || 'light',

                init() {
                    this.applyTheme();
                },

                applyTheme() {
                    document.documentElement.classList.toggle('dark', this.theme === 'dark');
                    document.documentElement.setAttribute('data-theme', this.theme);
                },
            };
        }
    </script>
    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
        <?php ($__fcm = config('services.fcm')); ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($__fcm['web_vapid_key']) && !empty($__fcm['web_config']['apiKey'])): ?>
            <script>window.DAHI_PUSH = <?php echo json_encode(['vapid' => $__fcm['web_vapid_key'], 'config' => $__fcm['web_config']], 512) ?>;</script>
            <script src="<?php echo e(asset('js/dahi-push.js')); ?>?v=20261007" defer></script>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <script src="<?php echo e(asset('js/call-tones.js')); ?>?v=20261021-sounds" defer></script>
        <script src="<?php echo e(asset('js/friend-call.js')); ?>?v=20261021-saas" defer></script>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php echo $__env->make('partials.timezone-sync', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html>
<?php /**PATH /home/dahimail.com/public_html/resources/views/components/layouts/inbox.blade.php ENDPATH**/ ?>