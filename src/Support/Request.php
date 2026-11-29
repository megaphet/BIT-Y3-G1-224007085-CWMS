<?php
declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

final class Request
{
    public static function searchTerm(
        array $source,
        string $key = 'search',
        int $minimum = 1,
        int $maximum = 254
    ): string {
        $value = trim(\input_string($source, $key) ?? '');

        return $value === '' || \valid_text_length($value, $minimum, $maximum) ? $value : '';
    }

    public static function choice(array $source, string $key, array $allowed, string $default): string
    {
        $value = \input_string($source, $key);

        return $value !== null && \in_array($value, $allowed, true) ? $value : $default;
    }

    public static function positiveInt(array $source, string $key): int|false
    {
        $value = \filter_var(\input_string($source, $key) ?? '', FILTER_VALIDATE_INT);

        return $value !== false && $value > 0 ? $value : false;
    }

    public static function localDateTime(array $source, string $key): ?DateTimeImmutable
    {
        $value = trim(\input_string($source, $key) ?? '');
        if ($value === '') {
            return null;
        }

        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        if (!$dateTime || $dateTime->format('Y-m-d\TH:i') !== $value) {
            return null;
        }

        return $dateTime;
    }
}
