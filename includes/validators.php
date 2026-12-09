<?php
declare(strict_types=1);

function normalize_phone(string $phone): string
{
    $cleaned = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
    if (str_starts_with($cleaned, '+62')) {
        $cleaned = '0' . substr($cleaned, 3);
    } elseif (str_starts_with($cleaned, '62') && strlen($cleaned) >= 10) {
        $cleaned = '0' . substr($cleaned, 2);
    }
    return $cleaned;
}

function is_valid_phone(string $phone): bool
{
    $normalized = normalize_phone($phone);
    return (bool)preg_match('/^0[0-9]{8,14}$/', $normalized);
}

/**
 * Validasi angka desimal positif (maksimal 2 angka di belakang koma).
 * Mengembalikan string desimal terstandarisasi (mis. "4.50") atau null jika tidak valid.
 */
function parse_positive_decimal(string $raw, int $maxIntDigits = 10): ?string
{
    $val = trim(str_replace(',', '.', $raw));
    if (!preg_match('/^[0-9]{1,' . $maxIntDigits . '}(\.[0-9]{1,2})?$/', $val)) {
        return null;
    }

    $parts = explode('.', $val, 2);
    $intPart = ltrim($parts[0], '0');
    if ($intPart === '') {
        $intPart = '0';
    }
    $decPart = isset($parts[1]) ? str_pad($parts[1], 2, '0', STR_PAD_RIGHT) : '00';

    if ($intPart === '0' && $decPart === '00') {
        return null;
    }

    return $intPart . '.' . $decPart;
}

function is_valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

function is_valid_month(string $month): bool
{
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m', $month);
    return $dt !== false && $dt->format('Y-m') === $month;
}
