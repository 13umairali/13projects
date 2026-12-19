<?php
// Dahiinn P8.S6 ID-0007 LOCKED R1

namespace App\Services;

use App\Models\DocTemplate;
use App\Models\HotelAccount;
use App\Models\Property;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Documents: the header every printed page, PDF and export carries (standing rule: hotel or chain name, logo or monogram,
 * property address, date issued with time zone) and the letter templates with merge fields.
 */
class DocumentService
{
    /** Merge fields a template may use, written {{ field }}. */
    public const FIELDS = [
        'guest_name' => 'Name of the guest or contact',
        'hotel_name' => 'Hotel or chain name',
        'property_name' => 'Property name',
        'property_address' => 'Property address',
        'date' => 'Date of issue',
        'check_in' => 'Check-in date',
        'check_out' => 'Check-out date',
        'room' => 'Room',
        'amount' => 'Amount',
        'user_name' => 'Name of the person who prints it',
    ];

    public const DEFAULTS = [
        'welcome_letter' => ['Welcome letter', 'Welcome to {{ hotel_name }}',
            "Dear {{ guest_name }},\n\nWelcome to {{ property_name }}. We are delighted to host you from {{ check_in }} to {{ check_out }}.\nIf there is anything we can do to make your stay better, please tell any member of our team.\n\nWarm regards,\n{{ user_name }}\n{{ property_name }}, {{ property_address }}"],
        'reservation_confirmation' => ['Reservation confirmation', 'Your reservation at {{ hotel_name }}',
            "Dear {{ guest_name }},\n\nThis confirms your reservation at {{ property_name }}.\nArrival: {{ check_in }}\nDeparture: {{ check_out }}\nRoom: {{ room }}\n\nWe look forward to welcoming you.\n\n{{ user_name }}\n{{ property_name }}"],
        'payment_reminder' => ['Payment reminder', 'Payment reminder from {{ hotel_name }}',
            "Dear {{ guest_name }},\n\nOur records show an open amount of {{ amount }}. Please arrange payment at your earliest convenience.\nIf you have already paid, please ignore this message.\n\nKind regards,\n{{ user_name }}\n{{ property_name }}"],
        'thank_you_note' => ['Thank-you note', 'Thank you for staying with us',
            "Dear {{ guest_name }},\n\nThank you for choosing {{ property_name }}. We hope to see you again soon.\n\n{{ user_name }}\n{{ hotel_name }}"],
    ];

    /** @return array{name:string,monogram:string,logo:?string,property:string,address:string,phone:string,issued:string} */
    public function header(?User $user): array
    {
        $ctx = app(TenantContext::class);
        $name = 'Dahiinn';
        $property = null;
        if ($ctx->accountId() !== null) {
            $acc = HotelAccount::query()->find($ctx->accountId());
            $name = $acc ? (string) $acc->name : $name;
            $property = $ctx->propertyId() !== null ? Property::query()->find($ctx->propertyId()) : null;
            if (!$property && $user && $user->home_property_id) {
                $property = Property::query()->find($user->home_property_id);
            }
            if (!$property) {
                $property = Property::query()->orderBy('name')->first();
            }
        } elseif ($user && $user->scope === 'platform') {
            $name = 'Dahiinn Platform';
        }

        $mono = $property && !empty($property->monogram) ? (string) $property->monogram : self::initials($name);
        return [
            'name' => $name,
            'monogram' => $mono,
            'logo' => $property && !empty($property->logo_path) ? (string) $property->logo_path : null,
            'property' => $property ? (string) $property->name : '',
            'address' => $property ? $property->fullAddress() : '',
            'phone' => $property ? $this->phoneOf($property) : '',
            'issued' => app(FormatService::class)->dateTime(now()->utc(), $user, true),
        ];
    }

    /** The hotel phone number from the property, or an empty text when none is stored. */
    private function phoneOf($property): string
    {
        $a = $property->getAttributes();
        foreach (['phone', 'contact_phone', 'telephone'] as $k) {
            if (!empty($a[$k])) {
                return (string) $a[$k];
            }
        }
        return '';
    }

    public static function initials(string $name): string
    {
        $out = '';
        foreach (preg_split('/\s+/', trim($name)) ?: [] as $w) {
            if ($w !== '' && mb_strlen($out) < 3 && preg_match('/\p{L}/u', $w) === 1) {
                $out .= mb_strtoupper(mb_substr($w, 0, 1));
            }
        }
        return $out !== '' ? $out : 'D';
    }

    /**
     * Fills {{ field }} marks. The values are used as plain text; the page escapes them when it prints them,
     * so a guest called "<script>" can never inject anything. A mark with no value becomes an empty text.
     */
    public static function merge(string $text, array $data): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function ($m) use ($data) {
            return (string) ($data[$m[1]] ?? '');
        }, $text);
    }

    /** Values for a preview or a print: the header facts plus whatever the caller knows about the guest. */
    public function data(?User $user, array $extra = []): array
    {
        $h = $this->header($user);
        return array_merge([
            'guest_name' => '',
            'hotel_name' => $h['name'],
            'property_name' => $h['property'],
            'property_address' => $h['address'],
            'date' => $h['issued'],
            'check_in' => '', 'check_out' => '', 'room' => '', 'amount' => '',
            'user_name' => $user ? (string) $user->name : '',
        ], $extra);
    }

    /** Inserts the standard templates the hotel does not have yet. Returns how many were added. */
    public function ensureDefaults(): int
    {
        $n = 0;
        $have = DocTemplate::query()->withTrashed()->pluck('tkey')->all();
        foreach (self::DEFAULTS as $key => [$name, $subject, $body]) {
            if (!in_array($key, $have, true)) {
                DocTemplate::query()->create(['tkey' => $key, 'name' => $name, 'subject' => $subject, 'body' => $body]);
                $n++;
            }
        }
        return $n;
    }
}
