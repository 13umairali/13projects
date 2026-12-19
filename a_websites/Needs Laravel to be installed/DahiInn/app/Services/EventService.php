<?php
// Dahiinn P1.S1 ID-0031 LOCKED R1

namespace App\Services;

use App\Models\DomainEvent;

/** Stores domain events (property.added, hotel.suspended ...). Later phases attach ledger, notification and webhook handlers. */
class EventService
{
    public function record(string $name, array $payload = [], ?string $accountId = null, ?string $propertyId = null): DomainEvent
    {
        return DomainEvent::create([
            'event_name' => $name,
            'hotel_account_id' => $accountId,
            'property_id' => $propertyId,
            'payload' => $payload,
            'occurred_at' => now()->utc()->format('Y-m-d H:i:s'),
        ]);
    }
}
