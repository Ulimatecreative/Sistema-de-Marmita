<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
if (is_file(BASE_PATH . '/.env')) {
    foreach (file(BASE_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key); $value = trim($value);
        if (($value[0] ?? '') === '"' && str_ends_with($value, '"')) $value = substr($value, 1, -1);
        if (($value[0] ?? '') === "'" && str_ends_with($value, "'")) $value = substr($value, 1, -1);
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}
define('APP_NAME', getenv('APP_NAME') ?: 'Sistema Marmita');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
$configuredAppUrl = trim((string) (getenv('APP_URL') ?: ''));
if ($configuredAppUrl === '') {
    if (APP_ENV === 'production') {
        throw new RuntimeException('APP_URL deve ser configurada no ambiente de produção.');
    }
    $requestHost = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8000'));
    $configuredAppUrl = 'http://' . ($requestHost ?: '127.0.0.1:8000');
}
$parsedAppUrl = filter_var($configuredAppUrl, FILTER_VALIDATE_URL) ? parse_url($configuredAppUrl) : false;
if (!$parsedAppUrl || !in_array(strtolower((string) ($parsedAppUrl['scheme'] ?? '')), ['http', 'https'], true) || isset($parsedAppUrl['user'], $parsedAppUrl['pass'])) {
    throw new RuntimeException('APP_URL inválida.');
}
if (APP_ENV === 'production' && strtolower((string) $parsedAppUrl['scheme']) !== 'https') {
    throw new RuntimeException('APP_URL de produção deve usar HTTPS.');
}
define('APP_URL', rtrim($configuredAppUrl, '/'));
define('SESSION_IDLE_TIMEOUT', (int) (getenv('SESSION_IDLE_TIMEOUT') ?: 1800));

define('MAIL_HOST', getenv('MAIL_HOST') ?: '');
define('MAIL_PORT', (int) (getenv('MAIL_PORT') ?: 587));
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: '');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: APP_NAME);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo');

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionPath = BASE_PATH . '/storage/sessions';
    if (!is_dir($sessionPath)) mkdir($sessionPath, 0700, true);
    session_save_path($sessionPath);
    session_name('sistema_marmita_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    session_start();
}

ob_start(static function (string $html): string {
    if (stripos($html, '</head>') === false) return $html;
    $assets = '<link rel="stylesheet" href="' . htmlspecialchars(APP_URL . '/assets/css/app.css', ENT_QUOTES, 'UTF-8') . '"><link rel="stylesheet" href="' . htmlspecialchars(APP_URL . '/assets/css/sidebar.css', ENT_QUOTES, 'UTF-8') . '"><link rel="stylesheet" href="' . htmlspecialchars(APP_URL . '/assets/css/theme-fix.css', ENT_QUOTES, 'UTF-8') . '"><script>window.APP_CONFIG=' . json_encode(['appUrl' => APP_URL, 'appName' => APP_NAME], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>';
    $html = stripos($html, 'assets/css/app.css') === false ? str_ireplace('</head>', $assets . '</head>', $html) : $html;
    if (stripos($html, 'assets/js/app.js') === false) $html = str_ireplace('</body>', '<script src="' . htmlspecialchars(APP_URL . '/assets/js/app.js', ENT_QUOTES, 'UTF-8') . '"></script><script src="' . htmlspecialchars(APP_URL . '/assets/js/masks.js', ENT_QUOTES, 'UTF-8') . '"></script><script src="' . htmlspecialchars(APP_URL . '/assets/js/order-payment.js', ENT_QUOTES, 'UTF-8') . '"></script><script src="' . htmlspecialchars(APP_URL . '/assets/js/company-settings-link.js', ENT_QUOTES, 'UTF-8') . '"></script></body>', $html);
    return $html;
});
