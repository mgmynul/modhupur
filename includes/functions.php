<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function bn_digits(string|int|float $value): string
{
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    return str_replace($en, $bn, (string)$value);
}

function format_taka(float|int|string $amount): string
{
    $formatted = number_format((float)$amount, 0, '.', ',');
    return bn_digits($formatted) . ' ৳';
}

function format_bn_date(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return bn_digits($date);
    }
    $months = [
        1 => 'জানুয়ারি',
        2 => 'ফেব্রুয়ারি',
        3 => 'মার্চ',
        4 => 'এপ্রিল',
        5 => 'মে',
        6 => 'জুন',
        7 => 'জুলাই',
        8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর',
        10 => 'অক্টোবর',
        11 => 'নভেম্বর',
        12 => 'ডিসেম্বর',
    ];
    $day = bn_digits(date('d', $ts));
    $month = $months[(int)date('n', $ts)] ?? '';
    $year = bn_digits(date('Y', $ts));
    return trim("{$day} {$month} {$year}");
}

function base_url(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (str_ends_with($scriptDir, '/admin')) {
        $scriptDir = substr($scriptDir, 0, -6);
    }
    $base = rtrim($scriptDir, '/');
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : ($base . '/' . $cleanPath);
}

function absolute_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (stripos($host, 'modhupur.mgmynul.com') !== false);
    $scheme = $isHttps ? 'https' : 'http';
    return $scheme . '://' . $host . base_url($path);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('নিরাপত্তা যাচাই ব্যর্থ হয়েছে (Invalid CSRF token)। দয়া করে পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function get_site_settings(PDO $pdo): array
{
    $defaults = [
        'area_name' => 'মধুপুর দক্ষিণপাড়া, পাবনা',
        'site_title' => 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল',
        'site_subtitle' => 'এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডে স্বচ্ছ তহবিল ব্যবস্থাপনা',
    ];
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback to defaults if table is not seeded yet
    }
    return $defaults;
}

function redirect(string $url): never
{
    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: ' . $url);
        exit;
    }
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta http-equiv="refresh" content="0;url=' . $safeUrl . '"></head><body><script>window.location.replace(' . json_encode($url) . ');</script></body></html>';
    exit;
}
