<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

use App\Domain\Core\Exceptions\InvalidParty;

/**
 * Cleaning and checking of the text fields shared by parties and contacts.
 * An optional field that is empty becomes null.
 */
final class PartyFields
{
    private function __construct() {}

    public static function name(string $field, ?string $raw, int $max = 150): string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            throw InvalidParty::field($field, 'empty');
        }

        if (mb_strlen($value) > $max) {
            throw InvalidParty::field($field, 'too_long');
        }

        return $value;
    }

    public static function text(string $field, ?string $raw, int $max): ?string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $max) {
            throw InvalidParty::field($field, 'too_long');
        }

        return $value;
    }

    public static function phone(string $field, ?string $raw): ?string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\+?[0-9 ().-]{6,30}$/', $value) !== 1) {
            throw InvalidParty::field($field, 'bad_format');
        }

        return $value;
    }

    public static function email(string $field, ?string $raw): ?string
    {
        $value = strtolower(trim((string) $raw));

        if ($value === '') {
            return null;
        }

        if (strlen($value) > 150 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidParty::field($field, 'bad_format');
        }

        return $value;
    }

    public static function country(string $field, ?string $raw): ?string
    {
        $value = strtoupper(trim((string) $raw));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^[A-Z]{2}$/', $value) !== 1) {
            throw InvalidParty::field($field, 'bad_format');
        }

        return $value;
    }

    /** Tax identifier: capitals, digits, slash, dot and dash; spaces are removed. */
    public static function taxId(string $field, ?string $raw): ?string
    {
        $value = strtoupper(str_replace(' ', '', trim((string) $raw)));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^[A-Z0-9\/.\-]{3,30}$/', $value) !== 1) {
            throw InvalidParty::field($field, 'bad_format');
        }

        return $value;
    }
}
