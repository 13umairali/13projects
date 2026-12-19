<?php
// Dahiinn P1.S2 ID-0008 LOCKED R1

namespace App\Support;

/**
 * Password rules for every sign-in: at least N characters (default 10), upper and lower case letters and a digit,
 * not the User ID, not a very common password. generate() makes temporary passwords that satisfy these rules.
 */
class PasswordPolicy
{
    private const COMMON = [
        'password', 'password1', 'password123', 'qwerty', 'qwertyuiop', 'letmein', 'welcome', 'welcome1', 'admin', 'administrator',
        'iloveyou', 'abc123', 'monkey', 'dragon', 'hotel', 'hotel123', 'dahiinn', 'changeme', 'passw0rd', 'p@ssw0rd',
    ];

    public static function minLength(): int
    {
        $n = function_exists('config') ? (int) config('dahiinn.security.password_min_length', 10) : 10;
        return max(8, $n);
    }

    public static function hint(): string
    {
        return 'At least ' . self::minLength() . ' characters, with an upper case letter, a lower case letter and a digit. '
            . 'It must not contain your User ID.';
    }

    /** Returns a list of plain-language problems; an empty list means the password is acceptable. */
    public static function errors(string $password, ?string $userCode = null): array
    {
        $e = [];
        if (mb_strlen($password) < self::minLength()) {
            $e[] = 'The password must have at least ' . self::minLength() . ' characters.';
        }
        if (mb_strlen($password) > 100) {
            $e[] = 'The password must have at most 100 characters.';
        }
        if (!preg_match('/\p{Ll}/u', $password)) {
            $e[] = 'The password needs at least one lower case letter.';
        }
        if (!preg_match('/\p{Lu}/u', $password)) {
            $e[] = 'The password needs at least one upper case letter.';
        }
        if (!preg_match('/\d/', $password)) {
            $e[] = 'The password needs at least one digit.';
        }
        $code = $userCode !== null ? mb_strtolower(trim($userCode)) : '';
        if ($code !== '' && mb_strlen($code) >= 3 && mb_strpos(mb_strtolower($password), $code) !== false) {
            $e[] = 'The password must not contain your User ID.';
        }
        if (in_array(mb_strtolower($password), self::COMMON, true)) {
            $e[] = 'This password is too common. Choose another one.';
        }
        return $e;
    }

    /** A random temporary password that passes errors(). Letters that look alike (I, l, O, 0) are left out. */
    public static function generate(int $length = 14): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digit = '23456789';
        $all = $upper . $lower . $digit;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digit[random_int(0, strlen($digit) - 1)],
        ];
        $length = max($length, self::minLength() + 2);
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }
}
