<?php
// Dahiinn P2.S2 ID-0004 LOCKED R1

namespace App\Support;

use DateTimeZone;
use Illuminate\Validation\Rule;

/**
 * The form engine. A form is a list of one-line field specs:
 *
 *      name | Label | type | flags | options
 *
 *  type   : text textarea number money percent date time datetime select phone email checkbox country currency
 *           language timezone location id_number iban file signature_name
 *  flags  : r = required, l = shown as a column in the list, e = sensitive (encrypted, masked in lists), d = checkbox that starts ticked,
 *           h = hidden: never on the form and never read from input (the program sets it; lists, print, export and the record page show it)
 *  options: for "select", the choices separated by commas (value=Label or just value);
 *           for "lookup", the key of the register whose records are offered (for example room_types)
 *
 * One spec gives the form, the validation, the list columns, the print and export columns and the import template.
 */
class FormSpec
{
    public const TYPES = ['text', 'textarea', 'number', 'money', 'percent', 'date', 'time', 'datetime', 'select', 'phone', 'email',
        'checkbox', 'country', 'currency', 'language', 'timezone', 'location', 'id_number', 'iban', 'file', 'signature_name', 'lookup'];

    /** @return array<int,array{name:string,label:string,type:string,required:bool,list:bool,sensitive:bool,options:array<string,string>}> */
    public static function parse(array $lines): array
    {
        $fields = [];
        foreach ($lines as $line) {
            $p = array_map('trim', explode('|', (string) $line));
            if (count($p) < 3 || $p[0] === '') {
                throw new \InvalidArgumentException('Bad field spec: ' . $line);
            }
            $type = $p[2];
            if (!in_array($type, self::TYPES, true)) {
                throw new \InvalidArgumentException('Unknown field type "' . $type . '" in: ' . $line);
            }
            $flags = $p[3] ?? '';
            $opts = [];
            if ($type === 'select') {
                foreach (explode(',', (string) ($p[4] ?? '')) as $o) {
                    $o = trim($o);
                    if ($o === '') {
                        continue;
                    }
                    [$v, $l] = array_pad(explode('=', $o, 2), 2, null);
                    $opts[trim($v)] = trim($l ?? $v);
                }
            }
            $lookup = null;
            if ($type === 'lookup') {
                $lookup = trim((string) ($p[4] ?? ''));
                if ($lookup === '') {
                    throw new \InvalidArgumentException('A lookup field needs the register key as its option: ' . $line);
                }
            }
            $fields[] = [
                'lookup' => $lookup,
                'default' => str_contains($flags, 'd'),
                'hidden' => str_contains($flags, 'h'),
                'name' => $p[0],
                'label' => $p[1] !== '' ? $p[1] : ucfirst(str_replace('_', ' ', $p[0])),
                'type' => $type,
                'required' => str_contains($flags, 'r'),
                'list' => str_contains($flags, 'l'),
                'sensitive' => str_contains($flags, 'e'),
                'options' => $opts,
            ];
        }
        return $fields;
    }

    /** Laravel validation rules, one entry per field name. */
    public static function rules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $f) {
            if (!empty($f['hidden'])) {
                continue;                                   // set by the program, never by a form
            }
            $r = [$f['required'] && $f['type'] !== 'checkbox' ? 'required' : 'nullable'];
            switch ($f['type']) {
                case 'text': case 'location': case 'signature_name':
                    $r[] = 'string'; $r[] = 'max:190'; break;
                case 'textarea':
                    $r[] = 'string'; $r[] = 'max:5000'; break;
                case 'number':
                    $r[] = 'numeric'; break;
                case 'money':
                    $r[] = 'regex:/^-?\d{1,13}(\.\d{1,3})?$/'; break;
                case 'percent':
                    $r[] = 'numeric'; $r[] = 'between:0,100'; break;
                case 'date':
                    $r[] = 'date_format:Y-m-d'; break;
                case 'time':
                    $r[] = 'date_format:H:i'; break;
                case 'datetime':
                    $r[] = 'date_format:Y-m-d\TH:i'; break;
                case 'select':
                    $r[] = Rule::in(array_keys($f['options'])); break;
                case 'phone':
                    $r[] = 'regex:/^[0-9+()\-\s]{5,25}$/'; break;
                case 'email':
                    $r[] = 'email'; $r[] = 'max:190'; break;
                case 'checkbox':
                    $r[] = 'boolean'; break;
                case 'country':
                    $r[] = 'regex:/^[A-Z]{2}$/'; break;
                case 'currency':
                    $r[] = 'regex:/^[A-Z]{3}$/'; break;
                case 'language':
                    $r[] = 'regex:/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/'; break;
                case 'timezone':
                    $r[] = Rule::in(DateTimeZone::listIdentifiers()); break;
                case 'id_number':
                    $r[] = 'regex:/^[A-Za-z0-9\-\/ ]{3,40}$/'; break;
                case 'iban':
                    $r[] = function ($attr, $value, $fail) {
                        if (!self::ibanValid((string) $value)) {
                            $fail('This is not a valid IBAN.');
                        }
                    };
                    break;
                case 'file':
                    $r[] = 'file'; $r[] = 'max:5120'; break;   // 5 MB
                case 'lookup':
                    $reg = (string) $f['lookup'];
                    $r[] = 'string';
                    $r[] = function ($attr, $value, $fail) use ($reg) {
                        // The record must exist, in this hotel and register (the tenant and property scopes apply here too).
                        if (!\App\Models\Record::query()->where('register', $reg)->whereKey((string) $value)->exists()) {
                            $fail('Choose one of the existing entries.');
                        }
                    };
                    break;
            }
            $rules[$f['name']] = $r;
        }
        return $rules;
    }

    /** IBAN check: country letters, length 15 to 34 and the mod-97 test. Spaces are ignored. */
    public static function ibanValid(string $iban): bool
    {
        $s = strtoupper(preg_replace('/\s+/', '', $iban));
        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $s) !== 1) {
            return false;
        }
        $moved = substr($s, 4) . substr($s, 0, 4);
        $num = '';
        foreach (str_split($moved) as $ch) {
            $num .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
        }
        $rem = 0;
        foreach (str_split($num, 7) as $chunk) {
            $rem = (int) (($rem . $chunk) % 97);
        }
        return $rem === 1;
    }

    /**
     * Turns validated input into stored values: money into integer minor units, checkboxes into true/false.
     * Returns [plain values, sensitive values]. A field that is absent from $input is left out (so an update can keep it).
     */
    public static function clean(array $fields, array $input, string $currency): array
    {
        $plain = [];
        $secure = [];
        foreach ($fields as $f) {
            $n = $f['name'];
            if ($f['type'] === 'file' || !empty($f['hidden'])) {
                continue;                                   // files are handled by the controller; hidden fields are set by the program
            }
            if ($f['type'] === 'checkbox') {
                $v = !empty($input[$n]) && $input[$n] !== '0' && $input[$n] !== 'false';
            } elseif (!array_key_exists($n, $input) || $input[$n] === null || trim((string) $input[$n]) === '') {
                continue;
            } else {
                $v = trim((string) $input[$n]);
                if ($f['type'] === 'money') {
                    $v = Money::toMinor($v, $currency);
                } elseif ($f['type'] === 'number' || $f['type'] === 'percent') {
                    $v = $v + 0;
                } elseif ($f['type'] === 'iban') {
                    $v = strtoupper(preg_replace('/\s+/', '', $v));
                }
            }
            if ($f['sensitive']) {
                $secure[$n] = $v;
            } else {
                $plain[$n] = $v;
            }
        }
        return [$plain, $secure];
    }

    /** What a stored value looks like on a page, in a list, in print and in exports. */
    public static function display(array $f, $value, string $currency): string
    {
        if ($value === null || $value === '') {
            return $f['type'] === 'checkbox' ? 'No' : '';
        }
        return match ($f['type']) {
            'checkbox' => $value ? 'Yes' : 'No',
            'money' => Money::fromMinor((int) $value, $currency, true) . ' ' . $currency,
            'percent' => rtrim(rtrim((string) $value, '0'), '.') . ' %',
            'select' => $f['options'][(string) $value] ?? (string) $value,
            'datetime' => str_replace('T', ' ', (string) $value),
            default => (string) $value,
        };
    }

    /** "1234567890" becomes "******7890": the last four characters stay, the rest is hidden. */
    public static function mask(string $v): string
    {
        $v = trim($v);
        $n = mb_strlen($v);
        if ($n <= 4) {
            return str_repeat('*', max($n, 4));
        }
        return str_repeat('*', $n - 4) . mb_substr($v, -4);
    }

    /** Header row of the import template and of exports: the labels. */
    public static function labels(array $fields): array
    {
        return array_map(fn ($f) => $f['label'], array_values(array_filter($fields, fn ($f) => $f['type'] !== 'file' && empty($f['hidden']))));
    }
}
