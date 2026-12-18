<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Support;

use BackedEnum;
use DateTimeInterface;
use InvalidArgumentException;
use JsonSerializable;

/**
 * The JSON Canonicalization Scheme (RFC 8785, criterion 3): one byte string
 * for one value, whatever order its keys were built in, so the approval's
 * binding is stable. Object members are sorted by their UTF-16 code units,
 * strings escape only what RFC 8785 requires, and numbers are written as
 * ECMAScript writes them. A PHP list is an array, any other array an
 * object; enums give their value, dates ISO 8601, and JsonSerializable
 * objects what they serialize to.
 *
 * Money and other exact numbers belong in strings or integer minor units:
 * floats are canonicalised, but they are floats.
 */
final class CanonicalJson
{
    /**
     * @throws InvalidArgumentException for a value JSON cannot hold (a resource, NaN, INF, an object)
     */
    public static function encode(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value) => (string) $value,
            is_float($value) => self::number($value),
            is_string($value) => self::string($value),
            is_array($value) => array_is_list($value) ? self::list($value) : self::object($value),
            $value instanceof BackedEnum => self::encode($value->value),
            $value instanceof DateTimeInterface => self::string($value->format(DateTimeInterface::ATOM)),
            $value instanceof JsonSerializable => self::encode($value->jsonSerialize()),
            default => throw new InvalidArgumentException('Only JSON values can be canonicalised, not '.get_debug_type($value).'.'),
        };
    }

    /**
     * @param  list<mixed>  $values
     */
    private static function list(array $values): string
    {
        return '['.implode(',', array_map(self::encode(...), $values)).']';
    }

    /**
     * @param  array<int|string, mixed>  $members
     */
    private static function object(array $members): string
    {
        $keys = array_map(strval(...), array_keys($members));

        usort($keys, fn (string $a, string $b): int => strcmp(self::utf16($a), self::utf16($b)));

        $encoded = [];

        foreach ($keys as $key) {
            $encoded[] = self::string($key).':'.self::encode($members[$key]);
        }

        return '{'.implode(',', $encoded).'}';
    }

    private static function utf16(string $value): string
    {
        return (string) mb_convert_encoding($value, 'UTF-16BE', 'UTF-8');
    }

    private static function string(string $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR);
    }

    /**
     * A number as ECMAScript's Number.prototype.toString writes it, from
     * PHP's shortest round-trip digits.
     */
    private static function number(float $value): string
    {
        if (is_nan($value) || is_infinite($value)) {
            throw new InvalidArgumentException('NaN and infinity have no JSON form.');
        }

        if ($value == 0.0) {
            return '0';
        }

        $sign = $value < 0 ? '-' : '';
        [$digits, $point] = self::digits(abs($value));
        $count = strlen($digits);

        if ($count <= $point && $point <= 21) {
            return $sign.$digits.str_repeat('0', $point - $count);
        }

        if ($point > 0 && $point <= 21) {
            return $sign.substr($digits, 0, $point).'.'.substr($digits, $point);
        }

        if ($point > -6 && $point <= 0) {
            return $sign.'0.'.str_repeat('0', -$point).$digits;
        }

        $exponent = $point - 1;
        $mantissa = $count === 1 ? $digits : $digits[0].'.'.substr($digits, 1);

        return $sign.$mantissa.'e'.($exponent < 0 ? '-' : '+').abs($exponent);
    }

    /**
     * The shortest significant digits of a positive number, and where the
     * decimal point falls: value = 0.{digits} × 10^point.
     *
     * @return array{0: string, 1: int}
     */
    private static function digits(float $value): array
    {
        $repr = strtolower((string) json_encode($value, JSON_PRESERVE_ZERO_FRACTION));
        $exponent = 0;

        if (str_contains($repr, 'e')) {
            [$repr, $power] = explode('e', $repr, 2);
            $exponent = (int) $power;
        }

        [$whole, $fraction] = str_contains($repr, '.') ? explode('.', $repr, 2) : [$repr, ''];
        $digits = $whole.$fraction;
        $point = strlen($whole) + $exponent;

        while (str_starts_with($digits, '0') && strlen($digits) > 1) {
            $digits = substr($digits, 1);
            $point--;
        }

        $digits = rtrim($digits, '0');

        return [$digits === '' ? '0' : $digits, $point];
    }
}
