<?php
declare(strict_types=1);

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return APP_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32)); }
function verify_csrf(?string $token): bool { return is_string($token) && hash_equals($_SESSION['_csrf'] ?? '', $token); }
function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) { $_SESSION['_flash'][$key] = $value; return null; }
    $message = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $message;
}
function admin_user(): ?array {
    if (!isset($_SESSION['admin_user'])) return null;
    if (($_SESSION['admin_last_activity'] ?? 0) + SESSION_IDLE_TIMEOUT < time()) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['admin_last_activity'] = time();
    return $_SESSION['admin_user'];
}
function require_admin(): void { if (!admin_user()) redirect('login'); }
function render(string $view, array $data = []): void { extract($data); require BASE_PATH . '/views/' . $view . '.php'; }
function list_limit(mixed $value, int $default = 20): int { $value = (int) $value; return in_array($value, [10, 20, 30, 50], true) ? $value : $default; }
