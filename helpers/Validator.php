<?php
declare(strict_types=1);

/**
 * Input Validation & XSS Sanitization Helper
 */
class Validator
{
    /**
     * Strips control characters and HTML tags from plain-text user input.
     */
    public static function sanitizeText(mixed $input, int $maxLength = 500): string
    {
        if (!is_scalar($input)) {
            return '';
        }
        $clean = strip_tags(trim((string) $input));
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
        if (mb_strlen($clean, 'UTF-8') > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength, 'UTF-8');
        }
        return $clean;
    }

    /**
     * Escapes text for safe HTML output (prevents Reflected/Stored XSS in views).
     */
    public static function escapeHtml(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function validateIntRange(mixed $value, int $min, int $max): ?int
    {
        if ($value === null || $value === '' || filter_var($value, FILTER_VALIDATE_INT) === false) {
            return null;
        }
        $intVal = (int) $value;
        if ($intVal < $min || $intVal > $max) {
            return null;
        }
        return $intVal;
    }

    public static function validateCoordinate(mixed $value, float $min, float $max): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $floatVal = (float) $value;
        if ($floatVal < $min || $floatVal > $max) {
            return null;
        }
        return round($floatVal, 7);
    }

    public static function validateDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }
        $trimmed = trim($date);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
            return null;
        }
        return $trimmed;
    }
}
