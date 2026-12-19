<?php
// Dahiinn P11.S5 ID-0035 LOCKED R1

namespace App\Services;

use App\Models\Property;

/**
 * Adds a hotel to the chain of a DahiInnChain copy (sub-phase 11.2). The caller runs it inside TenantContext::runUnrestricted().
 * The new hotel takes country, currency, time zone, language, tax country, phone and e-mail from the first hotel; the owner can change all of it
 * afterwards in Chain & Properties > Properties > Edit.
 */
class ChainHotelService
{
    /** P01, P02 ... : the next free code, counting hotels that were removed too. */
    public static function nextCode(array $codes): string
    {
        $max = 0;
        foreach ($codes as $c) {
            if (preg_match('/^P(\d+)$/i', (string) $c, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return sprintf('P%02d', $max + 1);
    }

    public static function monogram(string $name): string
    {
        $m = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 2));
        return $m !== '' ? $m : 'H';
    }

    /**
     * @param array{name:string,city:string,address:string,rooms?:int,phone?:string} $d
     * @throws \RuntimeException when the plan does not allow another hotel
     */
    public function add(string $accountId, array $d): Property
    {
        app(PlanLimitService::class)->assertCanAddProperty($accountId);

        $base = Property::withTrashed()->where('hotel_account_id', $accountId)->orderBy('created_at')->first();
        if (!$base) {
            throw new \RuntimeException('The chain has no first hotel to copy the settings from.');
        }
        $codes = Property::withTrashed()->where('hotel_account_id', $accountId)->pluck('code')->all();

        $p = Property::create([
            'hotel_account_id' => $accountId,
            'code' => self::nextCode($codes),
            'name' => $d['name'],
            'status' => 'active',
            'country_code' => $base->country_code,
            'city' => $d['city'],
            'address_line1' => $d['address'],
            'phone' => ($d['phone'] ?? '') !== '' ? $d['phone'] : $base->phone,
            'email' => $base->email,
            'currency_code' => $base->currency_code,
            'timezone' => $base->timezone,
            'language' => $base->language,
            'tax_country' => $base->tax_country,
            'declared_rooms' => (int) ($d['rooms'] ?? 0),
            'monogram' => self::monogram($d['name']),
            'activated_at' => now()->utc(),
        ]);

        try {
            app(AuditService::class)->log('property.added', $p, ['name' => $p->name], $accountId, (string) $p->id);
            app(EventService::class)->record('property.added', ['id' => (string) $p->id, 'name' => $p->name], $accountId, (string) $p->id);
        } catch (\Throwable $e) {
            // the hotel exists; a missing note must not undo it
        }
        return $p;
    }
}
