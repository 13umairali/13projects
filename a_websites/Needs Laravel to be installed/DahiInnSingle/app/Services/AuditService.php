<?php
// Dahiinn P1.S1 ID-0030 LOCKED R1

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes the append-only audit log. Every row stores the hash of the row before it (tamper-evident chain). */
class AuditService
{
    public function log(string $action, ?Model $subject = null, array $details = [], ?string $accountId = null, ?string $propertyId = null): AuditLog
    {
        return DB::transaction(function () use ($action, $subject, $details, $accountId, $propertyId) {
            $prev = AuditLog::query()->orderByDesc('id')->lockForUpdate()->first();
            // The chain is read back in id order, so every new id must sort after the previous one,
            // even when two rows are written inside the same millisecond.
            $id = (string) Str::uuid7();
            $guard = 0;
            while ($prev && strcmp($id, (string) $prev->id) <= 0 && $guard++ < 500) {
                usleep(200);
                $id = (string) Str::uuid7();
            }
            $createdAt = now()->utc()->format('Y-m-d H:i:s');

            $row = [
                'id' => $id,
                'hotel_account_id' => $accountId,
                'property_id' => $propertyId,
                'user_id' => Auth::id(),
                'action' => $action,
                'subject_type' => $subject ? $subject->getTable() : null,
                'subject_id' => $subject ? (string) $subject->getKey() : null,
                'details' => $details,
                'ip_address' => request()?->ip(),
                'user_agent' => $this->clip((string) request()?->userAgent(), 250),
                'prev_hash' => $prev?->hash,
                'created_at' => $createdAt,
            ];
            $row['hash'] = $this->hashRow($row);

            return AuditLog::create($row);
        });
    }

    public function hashRow(array $r): string
    {
        $parts = [
            $r['prev_hash'] ?? '',
            $r['id'],
            $r['hotel_account_id'] ?? '',
            $r['property_id'] ?? '',
            $r['user_id'] ?? '',
            $r['action'],
            $r['subject_type'] ?? '',
            $r['subject_id'] ?? '',
            $this->canonical($r['details'] ?? []),
            $r['created_at'],
        ];
        return hash('sha256', implode('|', $parts));
    }

    /** Same JSON text no matter how MySQL re-orders keys. */
    private function canonical($v): string
    {
        return json_encode($this->sortKeys($v ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function sortKeys($v)
    {
        if (!is_array($v)) {
            return $v;
        }
        foreach ($v as $k => $x) {
            $v[$k] = $this->sortKeys($x);
        }
        if (array_keys($v) !== range(0, count($v) - 1)) {
            ksort($v);
        }
        return $v;
    }

    private function clip(string $s, int $n): string
    {
        return mb_substr($s, 0, $n);
    }

    /** Re-computes the whole chain. Returns [ok, rows checked, id of the first broken row or null]. */
    public function verifyChain(): array
    {
        $prevHash = null;
        $n = 0;
        foreach (AuditLog::query()->orderBy('id')->cursor() as $r) {
            $n++;
            $data = [
                'prev_hash' => $r->prev_hash,
                'id' => $r->id,
                'hotel_account_id' => $r->hotel_account_id,
                'property_id' => $r->property_id,
                'user_id' => $r->user_id,
                'action' => $r->action,
                'subject_type' => $r->subject_type,
                'subject_id' => $r->subject_id,
                'details' => $r->details,
                'created_at' => $r->getRawOriginal('created_at'),
            ];
            if ($r->prev_hash !== $prevHash || $this->hashRow($data) !== $r->hash) {
                return [false, $n, $r->id];
            }
            $prevHash = $r->hash;
        }
        return [true, $n, null];
    }
}
