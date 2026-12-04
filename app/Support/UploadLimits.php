<?php

namespace App\Support;

/** Batas upload dari konfigurasi PHP server (berbeda di tiap hosting). */
class UploadLimits
{
    public static function bytes(?string $value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-1') {
            return PHP_INT_MAX;
        }
        $n = (float) $value;
        $unit = strtolower(substr($value, -1));

        return (int) match ($unit) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** Batas total satu kiriman formulir (MB). 0 dianggap tanpa batas. */
    public static function postMaxMb(): float
    {
        $b = self::bytes(ini_get('post_max_size'));

        return $b === 0 || $b === PHP_INT_MAX ? 1024.0 : round($b / 1048576, 2);
    }

    /** Batas per file (MB). */
    public static function uploadMaxMb(): float
    {
        $b = self::bytes(ini_get('upload_max_filesize'));

        return $b === 0 || $b === PHP_INT_MAX ? 1024.0 : round($b / 1048576, 2);
    }
}
