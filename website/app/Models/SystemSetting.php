<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = ['key', 'value', 'group'];

    /**
     * Keys whose values are stored encrypted at rest.
     */
    public const ENCRYPTED_KEYS = [
        'openai_api_key', 'anthropic_api_key', 'gemini_api_key', 'mistral_api_key',
        'pinecone_api_key', 'smtp_password',
        'google_client_secret', 'slack_client_secret', 'slack_signing_secret',
        'stripe_secret', 'stripe_webhook_secret',
        'twilio_auth_token', 'whatsapp_access_token', 'whatsapp_verify_token',
        'salesforce_client_secret', 'hubspot_client_secret',
        'microsoft_client_secret', 'github_client_secret',
        'pusher_secret', 'telegram_bot_token',
        'hcaptcha_secret_key',
    ];

    /**
     * Per-request copy of the settings table. The service provider and every layout read dozens of
     * settings on EVERY request (including the 1-second call / chat polls); before, each read was a cache
     * lookup (a database query with the database cache driver) plus unserializing the whole table and
     * decrypting again. Kept on the container, so it also resets for every request and every test.
     */
    private static function memo(): \ArrayObject
    {
        $app = app();
        if (! $app->bound('dahi.settings.memo')) {
            $app->instance('dahi.settings.memo', new \ArrayObject(['all' => null, 'plain' => []]));
        }

        return $app->make('dahi.settings.memo');
    }

    private static function allSettings(): array
    {
        $memo = static::memo();
        if ($memo['all'] === null) {
            $memo['all'] = Cache::remember('system_settings_all', 60, function () {
                try {
                    return DB::table('system_settings')->pluck('value', 'key')->toArray();
                } catch (\Exception) {
                    return [];
                }
            });
        }

        return $memo['all'];
    }

    /**
     * Retrieve a setting value with optional default.
     * Cached for 60 seconds (shared) and kept in memory for the rest of the request.
     */
    public static function get(string $key, mixed $default = ''): string
    {
        $value = static::allSettings()[$key] ?? $default;

        // Decrypt encrypted values (once per request)
        if (in_array($key, static::ENCRYPTED_KEYS) && !empty($value) && $value !== $default) {
            $memo = static::memo();
            $plain = $memo['plain'];
            $raw = (string) $value;
            if (! isset($plain[$key]) || $plain[$key][0] !== $raw) {
                try {
                    $plain[$key] = [$raw, decrypt($raw)];
                } catch (\Exception) {
                    // Value may not be encrypted yet (legacy), return as-is
                    $plain[$key] = [$raw, $raw];
                }
                $memo['plain'] = $plain;
            }
            $value = $plain[$key][1];
        }

        return (string) $value;
    }

    /**
     * Persist a setting. Sensitive values are encrypted automatically.
     */
    public static function set(string $key, ?string $value, string $group = 'general'): void
    {
        $storeValue = $value ?? '';

        if (in_array($key, static::ENCRYPTED_KEYS) && $storeValue !== '') {
            $storeValue = encrypt($storeValue);
        }

        DB::table('system_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $storeValue, 'group' => $group, 'updated_at' => now()]
        );

        Cache::forget('system_settings_all');
        static::forgetMemo();
    }

    /**
     * Check if a boolean-style setting is truthy.
     */
    public static function enabled(string $key, bool $default = false): bool
    {
        $val = static::get($key, $default ? 'true' : 'false');
        return in_array(strtolower($val), ['true', '1', 'yes', 'on'], true);
    }

    /**
     * Flush the settings cache (call after bulk updates).
     */
    public static function clearCache(): void
    {
        Cache::forget('system_settings_all');
        static::forgetMemo();
    }

    private static function forgetMemo(): void
    {
        $memo = static::memo();
        $memo['all'] = null;
        $memo['plain'] = [];
    }
}
