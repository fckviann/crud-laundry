<?php
declare(strict_types=1);

/**
 * Kalkulasi exact decimal tanpa floating-point arithmetic.
 * Mengonversi nilai desimal skala 2 menjadi integer, mengalikan,
 * lalu melakukan pembulatan half-up kembali ke skala 2.
 */
function decimal_to_scaled_int(string $decimalStr): int
{
    $clean = trim(str_replace(',', '.', $decimalStr));
    $parts = explode('.', $clean, 2);
    $intPart = (int)($parts[0] === '' ? '0' : $parts[0]);
    $decPart = isset($parts[1]) ? (int)str_pad(substr($parts[1], 0, 2), 2, '0', STR_PAD_RIGHT) : 0;
    return ($intPart * 100) + $decPart;
}

function scaled_int_to_decimal(int $scaled): string
{
    $negative = $scaled < 0;
    $abs = abs($scaled);
    $intPart = intdiv($abs, 100);
    $decPart = $abs % 100;
    return ($negative ? '-' : '') . $intPart . '.' . str_pad((string)$decPart, 2, '0', STR_PAD_LEFT);
}

function calculate_transaction_total(string $beratDecimal, string $hargaPerKgDecimal): string
{
    $beratScaled = decimal_to_scaled_int($beratDecimal);     // scale 2
    $hargaScaled = decimal_to_scaled_int($hargaPerKgDecimal); // scale 2

    $productScale4 = $beratScaled * $hargaScaled;             // scale 4
    $roundedScale2 = intdiv($productScale4 + 50, 100);        // half-up rounding to scale 2

    return scaled_int_to_decimal($roundedScale2);
}

/**
 * Alur status laundry yang sah: Proses -> Selesai -> Sudah Diambil
 */
function allowed_next_status(string $currentStatus): ?string
{
    return match ($currentStatus) {
        'Proses'  => 'Selesai',
        'Selesai' => 'Sudah Diambil',
        default   => null,
    };
}

function can_transition_status(string $fromStatus, string $toStatus): bool
{
    $expectedNext = allowed_next_status($fromStatus);
    return $expectedNext !== null && $expectedNext === $toStatus;
}

/**
 * Menghasilkan kode nota unik per tanggal masuk: LC-YYYYMMDD-0001
 * Dipanggil di dalam database transaction.
 */
function generate_kode_nota(PDO $pdo, string $tanggalMasuk): string
{
    $dateCode = str_replace('-', '', $tanggalMasuk);
    $prefix = 'LC-' . $dateCode . '-';

    $stmt = $pdo->prepare(
        'SELECT kode_nota FROM transaksi WHERE kode_nota LIKE :prefix ORDER BY kode_nota DESC LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastKode = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($lastKode) && str_starts_with($lastKode, $prefix)) {
        $seqStr = substr($lastKode, strlen($prefix));
        if (ctype_digit($seqStr)) {
            $nextSeq = (int)$seqStr + 1;
        }
    }

    return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
}

/**
 * Menghitung rentang tanggal kalender untuk laporan (harian, mingguan Senin-Minggu, bulanan).
 */
function resolve_report_period(string $periode, string $tanggal, string $bulan): array
{
    $today = date('Y-m-d');

    if ($periode === 'mingguan') {
        $refDate = is_valid_date($tanggal) ? $tanggal : $today;
        $dt = new DateTime($refDate);
        $dayOfWeek = (int)$dt->format('N'); // 1 (Senin) - 7 (Minggu)
        $start = (clone $dt)->modify('-' . ($dayOfWeek - 1) . ' days');
        $end = (clone $start)->modify('+6 days');

        return [
            'periode' => 'mingguan',
            'start'   => $start->format('Y-m-d'),
            'end'     => $end->format('Y-m-d'),
            'label'   => format_hari_tanggal($start->format('Y-m-d')) . ' – ' . format_hari_tanggal($end->format('Y-m-d')),
        ];
    }

    if ($periode === 'bulanan') {
        $refMonth = is_valid_month($bulan) ? $bulan : date('Y-m');
        $start = new DateTime($refMonth . '-01');
        $end = (clone $start)->modify('last day of this month');

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthLabel = ($months[(int)$start->format('n')] ?? $start->format('F')) . ' ' . $start->format('Y');

        return [
            'periode' => 'bulanan',
            'start'   => $start->format('Y-m-d'),
            'end'     => $end->format('Y-m-d'),
            'label'   => $monthLabel,
        ];
    }

    // Default: harian
    $refDate = is_valid_date($tanggal) ? $tanggal : $today;
    return [
        'periode' => 'harian',
        'start'   => $refDate,
        'end'     => $refDate,
        'label'   => format_hari_tanggal($refDate),
    ];
}
