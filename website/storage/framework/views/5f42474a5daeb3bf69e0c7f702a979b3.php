<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($broadcast->renderFor($recipient, $broadcast->title)); ?></title>
    <style>
        body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased; }
        table { border-spacing: 0; border-collapse: collapse; }
        td { padding: 0; }
        img { border: 0; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #f1f5f9; padding-bottom: 40px; }
        .main-card { background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05); }
        .accent-bar { height: 6px; width: 100%; background: <?php echo e($broadcast->accent ?: "#2563eb"); ?>; }
        .content-cell { padding: 36px 36px 28px 36px; }
        .logo-wrap { margin-bottom: 24px; }
        .category-badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: <?php echo e($broadcast->accent ?: "#2563eb"); ?>; background-color: #eff6ff; margin-bottom: 16px; }
        .title { font-size: 24px; font-weight: 700; line-height: 1.3; color: #0f172a; margin: 0 0 18px 0; }
        .body-text { font-size: 15px; line-height: 1.65; color: #334155; white-space: pre-wrap; margin: 0 0 24px 0; }
        .action-btn { display: inline-block; padding: 14px 28px; font-size: 14px; font-weight: 600; text-decoration: none; border-radius: 10px; color: #ffffff !important; background-color: <?php echo e($broadcast->accent ?: "#2563eb"); ?>; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); }
        .divider { height: 1px; background-color: #f1f5f9; margin: 32px 0 20px 0; }
        .footer-cell { padding: 0 36px 32px 36px; text-align: center; font-size: 12px; line-height: 1.5; color: #94a3b8; }
        .footer-cell a { color: #64748b; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="wrapper">
        <table role="presentation" width="100%">
            <tr>
                <td align="center" style="padding: 32px 16px 24px 16px;">
                    <table role="presentation" class="main-card">
                        <tr>
                            <td class="accent-bar"></td>
                        </tr>
                        <tr>
                            <td class="content-cell">
                                <div class="logo-wrap">
                                    <img src="<?php echo e(\App\Support\BrandLogo::url('email')); ?>" alt="<?php echo e(config('app.name')); ?>" height="44" style="max-height: 44px; width: auto; object-fit: contain; border-radius: 8px;">
                                </div>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($broadcast->category): ?>
                                <div>
                                    <span class="category-badge"><?php echo e(ucfirst($broadcast->category)); ?></span>
                                </div>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <h1 class="title"><?php echo e($broadcast->renderFor($recipient, $broadcast->title)); ?></h1>
                                <div class="body-text"><?php echo e($broadcast->renderFor($recipient, $broadcast->body)); ?></div>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($broadcast->action_url && $broadcast->button_label): ?>
                                <div style="margin-top: 30px; margin-bottom: 10px;">
                                    <a href="<?php echo e($broadcast->action_url); ?>" class="action-btn" target="_blank"><?php echo e($broadcast->button_label); ?></a>
                                </div>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="footer-cell">
                                <div class="divider"></div>
                                <p style="margin: 0 0 8px 0; font-weight: 500;"><?php echo e(config('app.name')); ?> &bull; <?php echo e(__('All rights reserved.')); ?></p>
                                <p style="margin: 0;">
                                    <a href="<?php echo e(url('/settings/notifications')); ?>"><?php echo e(__('Notification Preferences')); ?></a>
                                    &nbsp;&middot;&nbsp;
                                    <a href="<?php echo e(url('/')); ?>"><?php echo e(__('Visit Website')); ?></a>
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
<?php /**PATH /home/dahimail.com/public_html/resources/views/emails/admin-broadcast.blade.php ENDPATH**/ ?>