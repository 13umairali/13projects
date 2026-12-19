<?php
// Dahiinn P1.S4 ID-0012 LOCKED R2

namespace App\Services;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sensitive-access log: one row for every time a sensitive value is shown, printed or exported.
 * Append-only (this class only inserts). The values themselves are never written here, only which field was opened.
 */
class SensitiveLog
{
    /** Rows are built by rows() and written together by flush(), so a list of 100 contacts is one insert, not a hundred. */
    public static function rows(?User $user, string $register, ?string $recordId, array $fields, string $action, ?string $propertyId = null): array
    {
        $ctx = app(TenantContext::class);
        $now = now()->utc()->format('Y-m-d H:i:s');
        $out = [];
        foreach ($fields as $f) {
            $out[] = [
                'id' => (string) Str::uuid7(),
                'hotel_account_id' => $ctx->accountId(),
                'property_id' => $propertyId,
                'user_id' => $user ? (string) $user->id : null,
                'register' => $register,
                'record_id' => $recordId,
                'field' => (string) $f,
                'action' => $action,
                'ip_address' => request()?->ip(),
                'created_at' => $now,
            ];
        }
        return $out;
    }

    public static function flush(array $rows): void
    {
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('sensitive_access_logs')->insert($chunk);
        }
    }

    public static function record(?User $user, string $register, ?string $recordId, array $fields, string $action, ?string $propertyId = null): void
    {
        self::flush(self::rows($user, $register, $recordId, $fields, $action, $propertyId));
    }
}
