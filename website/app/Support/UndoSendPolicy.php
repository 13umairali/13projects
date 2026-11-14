<?php

namespace App\Support;

use App\Models\SystemSetting;

/**
 * The "Undo Send" grace period the Super Admin configures
 * (Admin -> Settings -> Email: "Enable Undo Send" + "Cancellation Window").
 * One source of truth for the website composers, the inbox page and the mobile app.
 */
class UndoSendPolicy
{
    public static function enabled(): bool
    {
        return SystemSetting::get('undo_send_enabled', 'true') === 'true';
    }

    /** Seconds the sender can still cancel. 0 = undo is off, e-mails are delivered immediately. */
    public static function seconds(): int
    {
        if (! self::enabled()) {
            return 0;
        }

        return max(0, min(3600, (int) SystemSetting::get('undo_send_delay', 4)));
    }
}
