<?php

declare(strict_types=1);

namespace App\Support;

final class VerificationCode
{
    // Crockford Base32: no I, L, O or U, because the code is typed from paper.
    private const string ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const int LENGTH = 12;

    public static function generate(): string
    {
        $code = '';

        for ($position = 0; $position < self::LENGTH; $position++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }

        return $code;
    }
}
