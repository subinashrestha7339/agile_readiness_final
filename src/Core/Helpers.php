<?php
// src/Core/Helpers.php
declare(strict_types=1);

namespace Core;

class Helpers {
    public static function loadEnv(string $path): void {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) continue;
            [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
            $k = trim($k); $v = trim($v);
            if ($k === '') continue;
            $_ENV[$k] = $v;
            putenv("$k=$v");
        }
    }

    public static function appUrl(): string {
        return $_ENV['APP_URL'] ?? 'http://localhost';
    }

    public static function isPost(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
    public static function redirect(string $url): void { header("Location: $url"); exit; }

    public static function ensureSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $name = $_ENV['SESSION_NAME'] ?? 'agile_sess';
            session_name($name);
            session_start();
        }
    }

    public static function csrfToken(): string {
        self::ensureSession();
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }

    public static function csrfField(): string {
        $t = self::csrfToken();
        return '<input type="hidden" class="csrf" name="_csrf" value="'.htmlentities($t).'">';
    }

    public static function verifyCsrf(): void {
        if (self::isPost()) {
            $ok = isset($_POST['_csrf']) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], strval($_POST['_csrf']));
            if (!$ok) { http_response_code(419); echo "CSRF token mismatch"; exit; }
        }
    }

    public static function isLoggedIn(): bool {
        self::ensureSession(); return !empty($_SESSION['user']);
    }

    public static function user() {
        self::ensureSession(); return $_SESSION['user'] ?? null;
    }

    public static function requireLogin(): void {
        if (!self::isLoggedIn()) self::redirect('?route=login');
    }

    public static function isAdmin(): bool {
        $u = self::user(); return $u && ($u['role'] ?? '') === 'admin';
    }

    public static function requireAdmin(): void {
        if (!self::isAdmin()) { http_response_code(403); echo "Forbidden"; exit; }
    }

    public static function sanitizeHtml(string $html): string {
        // allowlist tags
        $allowed = '<p><ul><ol><li><a><b><i><strong><em><code><pre><h1><h2><h3><h4><br>';
        $clean = strip_tags($html, $allowed);
        // remove javascript: hrefs
        $clean = preg_replace('#href=["\']\s*javascript:[^"\']*["\']#i', 'href="#"', $clean);
        return $clean;
    }

    public static function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
}
