<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class BrandLogo
{
    /**
     * All 11 supported website logo and graphic asset types.
     */
    public const TYPES = [
        'logo_light' => [
            'label' => 'Primary Logo (Light Background)',
            'desc' => 'Primary horizontal logo used on light landing pages, public headers, and white surfaces.',
            'recommended' => 'PNG, SVG, or WebP with transparent background. 240×60px or similar.',
            'accept' => 'image/png,image/svg+xml,image/webp,image/jpeg',
            'fallback' => 'images/dahimail-logo.png',
        ],
        'logo_dark' => [
            'label' => 'Logo (Dark Background)',
            'desc' => 'White or light-colored logo used on dark sidebars, superadmin panel, and dark mode.',
            'recommended' => 'PNG or SVG with light/white typography and graphics. 240×60px.',
            'accept' => 'image/png,image/svg+xml,image/webp,image/jpeg',
            'fallback' => 'logo_light',
        ],
        'logo_icon' => [
            'label' => 'Square Brand Mark / Icon',
            'desc' => 'Compact square emblem for collapsed sidebars, mobile headers, and workspace avatars.',
            'recommended' => 'Square PNG or SVG. 128×128px or 256×256px.',
            'accept' => 'image/png,image/svg+xml,image/webp',
            'fallback' => 'images/dahimail-logo.png',
        ],
        'favicon' => [
            'label' => 'Browser Favicon',
            'desc' => 'Displayed in browser tabs, bookmarks, and search result previews.',
            'recommended' => 'ICO, PNG, or SVG. 32×32px or 64×64px.',
            'accept' => 'image/x-icon,image/png,image/svg+xml,.ico',
            'fallback' => 'favicon.ico',
        ],
        'apple_touch_icon' => [
            'label' => 'Apple Touch / Mobile Bookmark Icon',
            'desc' => 'Used when iOS or Android users save your website to their mobile home screen.',
            'recommended' => 'Square PNG with solid/opaque background. Exactly 180×180px.',
            'accept' => 'image/png',
            'fallback' => 'apple-touch-icon.png',
        ],
        'auth_logo' => [
            'label' => 'Authentication Screens Logo',
            'desc' => 'Centered prominently above Login, Register, Two-Factor Authentication, and Reset Password cards.',
            'recommended' => 'PNG or SVG with transparent background. 240×60px or 120×120px.',
            'accept' => 'image/png,image/svg+xml,image/webp',
            'fallback' => 'logo_dark',
        ],
        'email_logo' => [
            'label' => 'System Emails & Broadcasts Logo',
            'desc' => 'Rendered at the top of verification emails, security alerts, and campaign broadcasts.',
            'recommended' => 'High-DPI PNG or JPG. 200×60px or 100×100px square.',
            'accept' => 'image/png,image/jpeg',
            'fallback' => 'logo_light',
        ],
        'invoice_logo' => [
            'label' => 'PDF Invoice & Billing Logo',
            'desc' => 'Rendered on customer receipts, plan change notices, and PDF invoice downloads.',
            'recommended' => 'High-resolution PNG or JPG. Max width 240px.',
            'accept' => 'image/png,image/jpeg',
            'fallback' => 'logo_light',
        ],
        'pwa_icon' => [
            'label' => 'PWA Installable App Icon',
            'desc' => 'Progressive Web App desktop and mobile install icon shown in the web manifest.',
            'recommended' => 'Square PNG. 512×512px (maskable safe area centered).',
            'accept' => 'image/png',
            'fallback' => 'apple-touch-icon.png',
        ],
        'pwa_splash' => [
            'label' => 'PWA Splash Screen Image',
            'desc' => 'Startup launch graphic displayed when the web app boots from mobile home screen.',
            'recommended' => 'PNG. Centered 300×300px mark or full portrait banner.',
            'accept' => 'image/png,image/jpeg',
            'fallback' => 'logo_light',
        ],
        'chat_widget_logo' => [
            'label' => 'Live Chat Widget & Avatar',
            'desc' => 'Displayed in the header and bot/agent avatar of the embedded website live chat.',
            'recommended' => 'Square PNG or SVG. 64×64px or 128×128px.',
            'accept' => 'image/png,image/svg+xml,image/webp',
            'fallback' => 'logo_icon',
        ],
    ];

    /**
     * Resolves the public URL for a given logo type with cascading fallbacks.
     */
    public static function url(string $type = 'light', ?string $explicitFallback = null): string
    {
        $normalized = match ($type) {
            'light' => 'logo_light',
            'dark' => 'logo_dark',
            'icon' => 'logo_icon',
            'auth' => 'auth_logo',
            'email' => 'email_logo',
            'invoice' => 'invoice_logo',
            'chat_widget' => 'chat_widget_logo',
            default => $type,
        };

        $stored = SystemSetting::get($normalized);
        if (!empty($stored) && Storage::disk('public')->exists($stored)) {
            return asset('storage/' . $stored);
        }

        // Secondary fallbacks
        if ($normalized === 'logo_dark') {
            $lightStored = SystemSetting::get('logo_light');
            if (!empty($lightStored) && Storage::disk('public')->exists($lightStored)) {
                return asset('storage/' . $lightStored);
            }
        } elseif ($normalized === 'auth_logo') {
            // Auth screens have a dark background panel on the left, so prefer dark/white logo
            $darkStored = SystemSetting::get('logo_dark');
            if (!empty($darkStored) && Storage::disk('public')->exists($darkStored)) {
                return asset('storage/' . $darkStored);
            }
            $lightStored = SystemSetting::get('logo_light');
            if (!empty($lightStored) && Storage::disk('public')->exists($lightStored)) {
                return asset('storage/' . $lightStored);
            }
        } elseif ($normalized === 'email_logo' || $normalized === 'invoice_logo' || $normalized === 'pwa_splash') {
            $lightStored = SystemSetting::get('logo_light');
            if (!empty($lightStored) && Storage::disk('public')->exists($lightStored)) {
                return asset('storage/' . $lightStored);
            }
        } elseif ($normalized === 'chat_widget_logo') {
            $iconStored = SystemSetting::get('logo_icon');
            if (!empty($iconStored) && Storage::disk('public')->exists($iconStored)) {
                return asset('storage/' . $iconStored);
            }
            $lightStored = SystemSetting::get('logo_light');
            if (!empty($lightStored) && Storage::disk('public')->exists($lightStored)) {
                return asset('storage/' . $lightStored);
            }
        } elseif ($normalized === 'pwa_icon') {
            $appleStored = SystemSetting::get('apple_touch_icon');
            if (!empty($appleStored) && Storage::disk('public')->exists($appleStored)) {
                return asset('storage/' . $appleStored);
            }
        } elseif ($normalized === 'apple_touch_icon') {
            $pwaStored = SystemSetting::get('pwa_icon');
            if (!empty($pwaStored) && Storage::disk('public')->exists($pwaStored)) {
                return asset('storage/' . $pwaStored);
            }
        }

        if ($explicitFallback !== null) {
            return asset($explicitFallback);
        }

        // Default system asset fallback
        $def = self::TYPES[$normalized]['fallback'] ?? 'images/dahimail-logo.png';
        if (str_starts_with($def, 'logo_')) {
            $parent = SystemSetting::get($def);
            if (!empty($parent) && Storage::disk('public')->exists($parent)) {
                return asset('storage/' . $parent);
            }
            return asset('images/dahimail-logo.png');
        }

        return asset($def);
    }

    /**
     * Checks if a custom logo has been uploaded for the given key.
     */
    public static function hasCustom(string $key): bool
    {
        $normalized = match ($key) {
            'light' => 'logo_light',
            'dark' => 'logo_dark',
            'icon' => 'logo_icon',
            'auth' => 'auth_logo',
            'email' => 'email_logo',
            'invoice' => 'invoice_logo',
            'chat_widget' => 'chat_widget_logo',
            default => $key,
        };

        $stored = SystemSetting::get($normalized);
        return !empty($stored) && Storage::disk('public')->exists($stored);
    }

    /**
     * Delete an uploaded logo file and clear its setting.
     */
    public static function remove(string $key): bool
    {
        $existing = DB::table('system_settings')->where('key', $key)->value('value');
        if ($existing && Storage::disk('public')->exists($existing)) {
            Storage::disk('public')->delete($existing);
        }
        DB::table('system_settings')->where('key', $key)->delete();
        SystemSetting::clearCache();
        return true;
    }

    /**
     * Return full catalogue of logos with status and URLs for the admin settings UI.
     */
    public static function catalogue(): array
    {
        $items = [];
        foreach (self::TYPES as $key => $meta) {
            $hasCustom = self::hasCustom($key);
            $items[$key] = array_merge($meta, [
                'key' => $key,
                'has_custom' => $hasCustom,
                'url' => self::url($key),
                'stored_path' => SystemSetting::get($key, ''),
            ]);
        }
        return $items;
    }
}
