<?php
// Dahiinn P1.S1 ID-0038 LOCKED R1

namespace App\Support;

/** Money is always an integer in the smallest currency unit plus a currency code. Never a float. */
class Money
{
    private const ZERO = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];
    private const THREE = ['BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'];

    public static function exponent(string $currency): int
    {
        $c = strtoupper($currency);
        if (in_array($c, self::ZERO, true)) {
            return 0;
        }
        if (in_array($c, self::THREE, true)) {
            return 3;
        }
        return 2;
    }

    /** 2500 USD cents -> "USD 25.00" */
    public static function format(int $minor, string $currency): string
    {
        $cur = strtoupper($currency);
        return $cur . ' ' . self::fromMinor($minor, $cur, true);
    }

    /** 2500 -> "25.00" (no currency code). With $thousands the whole part gets separators. */
    public static function fromMinor(int $minor, string $currency, bool $thousands = false): string
    {
        $exp = self::exponent($currency);
        $neg = $minor < 0;
        $abs = abs($minor);
        $base = 10 ** $exp;
        $whole = intdiv($abs, $base);
        $frac = $abs % $base;
        $text = $thousands ? number_format($whole) : (string) $whole;
        if ($exp > 0) {
            $text .= '.' . str_pad((string) $frac, $exp, '0', STR_PAD_LEFT);
        }
        return ($neg ? '-' : '') . $text;
    }

    /** "25.50" -> 2550 (rounded half up) without floats. */
    public static function toMinor(string $amount, string $currency): int
    {
        $amount = trim($amount);
        if (preg_match('/^-?\d+(\.\d+)?$/', $amount) !== 1) {
            throw new \InvalidArgumentException('Not a valid amount: ' . $amount);
        }
        $neg = $amount[0] === '-';
        $amount = ltrim($amount, '-');
        $base = (string) (10 ** self::exponent($currency));
        $value = (int) bcadd(bcmul($amount, $base, 8), '0.5', 0);
        return $neg ? -$value : $value;
    }
}
