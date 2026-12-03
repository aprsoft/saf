<?php

namespace App\Support;

use Freshwork\ChileanBundle\Exceptions\InvalidFormatException;
use Freshwork\ChileanBundle\Rut;

final class RutInput
{
    public static function normalize(string $value): ?string
    {
        $value = strtoupper(trim($value));

        // Preserve the meaning of an explicitly entered separator.
        if (! preg_match('/^(?:[0-9]{1,8}-[0-9K]|[0-9]{1,2}(?:\.[0-9]{3}){2}-[0-9K]|[0-9]{1,3}\.[0-9]{3}-[0-9K]|[0-9]{1,8}[0-9K])$/D', $value)) {
            return null;
        }

        $raw = str_replace(['.', '-'], '', $value);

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

    public static function isPartial(string $value): bool
    {
        return preg_match('/^[0-9]{0,8}$/D', $value) === 1
            || preg_match('/^(?:[0-9]{1,8}|[0-9]{1,3}(?:\.[0-9]{3}){1,2})-$/D', $value) === 1;
    }

    public static function display(string $value): string
    {
        $parts = explode('-', $value);

        return number_format((int) $parts[0], 0, ',', '.').'-'.$parts[1];
    }
}
