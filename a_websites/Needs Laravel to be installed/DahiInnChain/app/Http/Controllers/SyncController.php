<?php
// Dahiinn P2.S1 ID-0011 LOCKED R2

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\FeatureService;
use App\Services\PermissionService;
use App\Services\RecordService;
use App\Support\Registers;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single sync endpoint. The browser keeps changes made while offline in an outbox and posts them here when the connection is back.
 * Every operation carries an id made on the device: an operation that arrives twice (a retry after a dropped connection) is answered
 * from the receipt and never applied twice. Each operation goes through the same permission and validation code as the normal forms.
 */
class SyncController extends Controller
{
    public const MAX_OPS = 50;

    public function __construct(private RecordService $svc)
    {
    }

    /** A fresh CSRF token: the offline script calls this after a 419 (expired page) and retries once. */
    public function token()
    {
        return response()->json(['token' => csrf_token()]);
    }

    public function push(Request $request)
    {
        $ops = $request->input('ops');
        if (!is_array($ops) || count($ops) > self::MAX_OPS) {
            return response()->json(['error' => 'Send between 1 and ' . self::MAX_OPS . ' operations.'], 422);
        }
        $results = [];
        foreach ($ops as $op) {
            $results[] = $this->one(is_array($op) ? $op : []);
        }
        return response()->json(['results' => $results]);
    }

    /** @return array{id:string,status:string,message:string} */
    public function one(array $op): array
    {
        $id = (string) ($op['id'] ?? '');
        $user = Auth::user();
        if (preg_match('/^[0-9a-fA-F\-]{36}$/', $id) !== 1) {
            return ['id' => $id, 'status' => 'error', 'message' => 'The operation has no valid id.'];
        }
        $ctx = app(TenantContext::class);

        $old = DB::table('sync_receipts')->where('id', $id)->first();
        if ($old) {
            if ((string) $old->user_id !== (string) $user->id) {
                return ['id' => $id, 'status' => 'error', 'message' => 'This id is already used.'];
            }
            return ['id' => $id, 'status' => 'duplicate', 'message' => (string) $old->message];
        }

        try {
            $message = DB::transaction(function () use ($op, $id, $user, $ctx) {
                $message = $this->apply($op, $user);
                DB::table('sync_receipts')->insert([
                    'id' => $id, 'hotel_account_id' => $ctx->accountId(), 'user_id' => (string) $user->id,
                    'op' => mb_substr((string) ($op['type'] ?? ''), 0, 40), 'status' => 'ok', 'message' => mb_substr($message, 0, 250),
                    'created_at' => now()->utc()->format('Y-m-d H:i:s'),
                ]);
                return $message;
            });
            return ['id' => $id, 'status' => 'ok', 'message' => $message];
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'The data is not valid.';
            return $this->failed($id, $op, (string) $msg);
        } catch (AuthorizationException $e) {
            return $this->failed($id, $op, 'You are not allowed to do this.');
        } catch (\Throwable $e) {
            return $this->failed($id, $op, 'Could not be applied: ' . $e->getMessage());
        }
    }

    /** A refused operation is remembered too, so a retry gets the same answer and the device can show the reason once. */
    private function failed(string $id, array $op, string $message): array
    {
        try {
            DB::table('sync_receipts')->insertOrIgnore([
                'id' => $id, 'hotel_account_id' => app(TenantContext::class)->accountId(), 'user_id' => (string) Auth::id(),
                'op' => mb_substr((string) ($op['type'] ?? ''), 0, 40), 'status' => 'error', 'message' => mb_substr($message, 0, 250),
                'created_at' => now()->utc()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // the answer below is still correct
        }
        return ['id' => $id, 'status' => 'error', 'message' => $message];
    }

    private function apply(array $op, $user): string
    {
        $type = (string) ($op['type'] ?? '');
        $key = (string) ($op['register'] ?? '');
        if (!Registers::has($key)) {
            throw new \InvalidArgumentException('Unknown register.');
        }
        $reg = Registers::get($key);
        if (empty($reg['offline'])) {
            throw new AuthorizationException('This register cannot be changed offline.');
        }
        if (app(FeatureService::class)->denial($user, $reg['module'], $reg['module'] . '.' . $reg['feature']) !== null) {
            throw new AuthorizationException('Switched off.');
        }
        $perm = app(PermissionService::class);
        $fields = is_array($op['fields'] ?? null) ? $op['fields'] : [];

        if ($type === 'record.create') {
            if (!$perm->can($user, $reg['screen'], 'add')) {
                throw new AuthorizationException('No permission to add.');
            }
            $rec = $this->svc->save($reg, null, $this->svc->validate($reg, $fields, true), $user);
            return 'Created ' . $rec->title;
        }
        if ($type === 'record.update' || $type === 'record.delete') {
            $rec = Record::query()->where('register', $key)->find((string) ($op['record_id'] ?? ''));
            if (!$rec) {
                throw new \InvalidArgumentException('The record no longer exists.');
            }
            if ($type === 'record.update') {
                if (!$perm->can($user, $reg['screen'], 'edit')) {
                    throw new AuthorizationException('No permission to edit.');
                }
                $this->svc->save($reg, $rec, $this->svc->validate($reg, $fields, false, $rec), $user);
                return 'Updated ' . $rec->title;
            }
            if (!$perm->can($user, $reg['screen'], 'delete')) {
                throw new AuthorizationException('No permission to delete.');
            }
            $this->svc->delete($reg, $rec);
            return 'Deleted ' . $rec->title;
        }
        throw new \InvalidArgumentException('Unknown operation type.');
    }
}
