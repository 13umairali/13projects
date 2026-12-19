<?php
// Dahiinn P1.S4 ID-0014 LOCKED R2

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\Record;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The approval engine. A person who may ask but may not decide SENDS a request; an approver decides it.
 * Rules: nobody decides his own request; a request is decided once; the decision, the person and the note go to the audit log;
 * the requester gets a notification. Approving runs the action (today: record.delete); rejecting changes nothing.
 */
class ApprovalService
{
    public function __construct(private AuditService $audit, private NotificationService $notes)
    {
    }

    public function request(string $kind, string $title, ?Model $subject, array $payload, User $by, ?string $propertyId = null): ApprovalRequest
    {
        $ctx = app(TenantContext::class);
        return DB::transaction(function () use ($kind, $title, $subject, $payload, $by, $propertyId, $ctx) {
            $req = ApprovalRequest::query()->create([
                'kind' => $kind,
                'title' => mb_substr($title, 0, 190),
                'subject_type' => $subject ? $subject->getTable() : null,
                'subject_id' => $subject ? (string) $subject->getKey() : null,
                'payload' => $payload,
                'status' => 'pending',
                'requested_by' => (string) $by->id,
                'property_id' => $propertyId,
            ]);
            $this->audit->log('approval.requested', $req, ['kind' => $kind, 'title' => $title], $ctx->accountId(), $propertyId);
            if ($ctx->accountId() !== null) {
                $this->notes->send($this->notes->approvers($ctx->accountId(), (string) $by->id), 'Approval needed: ' . $title,
                    $by->name . ' is waiting for a decision.', route('approvals.index'), 'action', $ctx->accountId());
            }
            return $req;
        });
    }

    public function decide(ApprovalRequest $req, User $by, bool $approve, ?string $note = null): ApprovalRequest
    {
        if ($req->status !== 'pending') {
            throw new \LogicException('This request was already decided.');
        }
        if ((string) $req->requested_by === (string) $by->id) {
            throw new AuthorizationException('You cannot decide your own request.');
        }
        $ctx = app(TenantContext::class);

        return DB::transaction(function () use ($req, $by, $approve, $note, $ctx) {
            if ($approve) {
                $this->execute($req, $by);
            }
            $req->status = $approve ? 'approved' : 'rejected';
            $req->decided_by = (string) $by->id;
            $req->decided_at = now()->utc();
            $req->decision_note = $note !== null ? mb_substr($note, 0, 250) : null;
            $req->save();

            $this->audit->log('approval.' . $req->status, $req, ['kind' => $req->kind, 'title' => $req->title, 'note' => $req->decision_note], $ctx->accountId(), $req->property_id);
            if ($req->requested_by) {
                $this->notes->send([(string) $req->requested_by], 'Your request was ' . $req->status . ': ' . $req->title,
                    $req->decision_note, route('approvals.index'), $approve ? 'info' : 'warn', $ctx->accountId());
            }
            return $req;
        });
    }

    /** What an approved request does. */
    private function execute(ApprovalRequest $req, User $by): void
    {
        if ($req->kind === 'record.delete' && $req->subject_id) {
            $rec = Record::query()->find($req->subject_id);
            if ($rec) {
                $rec->delete();
                $this->audit->log('record.deleted', $rec, ['register' => $rec->register, 'via' => 'approval ' . $req->id], $rec->hotel_account_id, $rec->property_id);
            }
        }
    }
}
