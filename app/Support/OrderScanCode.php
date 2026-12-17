<?php

namespace App\Support;

class OrderScanCode
{
    public const BARCODE_SEPARATOR = '|';

    public static function serial($order): string
    {
        $serial = trim((string) self::value($order, 'serial', ''));
        if ($serial !== '') {
            return $serial;
        }

        return trim((string) self::value($order, 'id', ''));
    }

    public static function region($order): string
    {
        return trim((string) self::value($order, 'region_area_num', ''));
    }

    protected static function value($order, string $key, $default = null)
    {
        if (is_array($order)) {
            return $order[$key] ?? $default;
        }

        if (is_object($order)) {
            return $order->{$key} ?? $default;
        }

        return $default;
    }

    /**
     * QR and barcode share one payload: serial|region_area_num
     */
    public static function qrPayload($order, $identifier = null): string
    {
        return self::barcodePayload($order, $identifier);
    }

    public static function barcodePayload($order, $identifier = null): string
    {
        $value = $identifier !== null ? trim((string) $identifier) : self::serial($order);
        $region = self::region($order);

        return $region === '' ? $value : $value.self::BARCODE_SEPARATOR.$region;
    }

    /**
     * Keep only the serial / id from a scanned or pasted payload.
     */
    public static function identifier($raw): string
    {
        if ($raw === null || is_array($raw)) {
            return '';
        }

        $value = trim((string) $raw);
        if ($value === '') {
            return '';
        }

        $parts = preg_split('/(?:\r\n|\n|\r|\t|\|)+/', $value) ?: [];
        $first = trim((string) ($parts[0] ?? $value));

        // USB scanners often flatten a QR newline into a space.
        if (preg_match('/^((?:mx-)?\d+)\s+\S.*$/iu', $first, $matches)) {
            return $matches[1];
        }

        return $first;
    }

    public static function identifiers($values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_map([self::class, 'identifier'], $values));
    }
}
