<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : app_url($path);
    header('Location: ' . $target);
    exit;
}

function set_flash(string $type, string $message): void
{
    if (function_exists('start_secure_session')) {
        start_secure_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['_flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    if (function_exists('start_secure_session')) {
        start_secure_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Format angka desimal menjadi format mata uang Indonesia: Rp31.500
 * Jika ada nilai sen non-nol, tampilkan 2 desimal dengan koma (Rp31.500,50).
 */
function format_rupiah(string|int|float $amount): string
{
    $str = trim((string)$amount);
    $negative = str_starts_with($str, '-');
    if ($negative) {
        $str = substr($str, 1);
    }

    $parts = explode('.', $str, 2);
    $intPart = preg_replace('/[^0-9]/', '', $parts[0]) ?: '0';
    $decPart = isset($parts[1]) ? substr(preg_replace('/[^0-9]/', '', $parts[1]) . '00', 0, 2) : '00';

    $formattedInt = number_format((float)$intPart, 0, ',', '.');
    $prefix = $negative ? '-Rp' : 'Rp';

    if ($decPart !== '00') {
        return $prefix . $formattedInt . ',' . $decPart;
    }
    return $prefix . $formattedInt;
}

function format_berat(string|int|float $berat): string
{
    $val = number_format((float)$berat, 2, ',', '.');
    $val = rtrim(rtrim($val, '0'), ',');
    return $val . ' kg';
}

function format_tanggal(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $day = date('j', $ts);
    $month = $months[(int)date('n', $ts)] ?? date('M', $ts);
    $year = date('Y', $ts);

    $formatted = "{$day} {$month} {$year}";
    if ($withTime) {
        $formatted .= ', ' . date('H:i', $ts);
    }
    return $formatted;
}

function format_hari_tanggal(string $dateStr): string
{
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $days = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
    ];
    $dayName = $days[date('l', $ts)] ?? '';
    return $dayName . ', ' . format_tanggal($dateStr);
}

function status_badge_html(string $status): string
{
    return match ($status) {
        'Proses'        => '<span class="lc-badge lc-badge-proses"><span class="lc-dot"></span>Proses</span>',
        'Selesai'       => '<span class="lc-badge lc-badge-selesai"><span class="lc-dot"></span>Selesai</span>',
        'Sudah Diambil' => '<span class="lc-badge lc-badge-diambil"><span class="lc-dot"></span>Sudah Diambil</span>',
        default         => '<span class="lc-badge lc-badge-neutral">' . e($status) . '</span>',
    };
}

function build_query_url(string $basePath, array $params): string
{
    $filtered = array_filter($params, static fn($v) => $v !== null && $v !== '');
    $query = http_build_query($filtered);
    return app_url($basePath) . ($query !== '' ? '?' . $query : '');
}

function render_pagination(int $currentPage, int $totalPages, string $basePath, array $queryParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav class="lc-pagination" aria-label="Navigasi halaman">';
    $prevDisabled = $currentPage <= 1;
    $prevParams = array_merge($queryParams, ['page' => max(1, $currentPage - 1)]);
    $html .= $prevDisabled
        ? '<span class="lc-page-link is-disabled">Sebelumnya</span>'
        : '<a class="lc-page-link" href="' . e(build_query_url($basePath, $prevParams)) . '">Sebelumnya</a>';

    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<a class="lc-page-link" href="' . e(build_query_url($basePath, array_merge($queryParams, ['page' => 1]))) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="lc-page-ellipsis">&hellip;</span>';
        }
    }

    for ($p = $start; $p <= $end; $p++) {
        $activeClass = $p === $currentPage ? ' is-active' : '';
        $html .= '<a class="lc-page-link' . $activeClass . '" href="' . e(build_query_url($basePath, array_merge($queryParams, ['page' => $p]))) . '">' . $p . '</a>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<span class="lc-page-ellipsis">&hellip;</span>';
        }
        $html .= '<a class="lc-page-link" href="' . e(build_query_url($basePath, array_merge($queryParams, ['page' => $totalPages]))) . '">' . $totalPages . '</a>';
    }

    $nextDisabled = $currentPage >= $totalPages;
    $nextParams = array_merge($queryParams, ['page' => min($totalPages, $currentPage + 1)]);
    $html .= $nextDisabled
        ? '<span class="lc-page-link is-disabled">Berikutnya</span>'
        : '<a class="lc-page-link" href="' . e(build_query_url($basePath, $nextParams)) . '">Berikutnya</a>';

    $html .= '</nav>';
    return $html;
}
