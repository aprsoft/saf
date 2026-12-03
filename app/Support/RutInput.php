<?php

namespace App\Support;

use Freshwork\ChileanBundle\Exceptions\InvalidFormatException;
use Freshwork\ChileanBundle\Rut;

final class RutInput
{
    public static function normalize(string $value): ?string
    {
        $raw = strtoupper(str_replace(['.', ' ', '-'], '', trim($value)));

        if (! preg_match('/^[0-9]{1,8}[0-9K]$/D', $raw)) {
            return null;
        }

        try {
            $rut = Rut::parse($raw);

            return $rut->validate() ? $rut->format(Rut::FORMAT_WITH_DASH) : null;
        } catch (InvalidFormatException) {
            return null;
        }
    }

    public static function display(string $value): string
    {
        $parts = explode('-', $value);

        return number_format((int) $parts[0], 0, ',', '.').'-'.$parts[1];
    }
}
