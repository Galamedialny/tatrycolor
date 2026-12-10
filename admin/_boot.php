<?php
declare(strict_types=1);

require __DIR__ . '/../includes/db.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('tcadmin');
session_set_cookie_params(['path' => url('/admin'), 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
ob_start('tc_output_base_filter');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Neplatný formulár (CSRF). Obnovte stránku a skúste znova.');
    }
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_login(): void
{
    if (!db_installed()) {
        header('Location: ' . url('/admin/setup.php'));
        exit;
    }
    if (!is_logged_in()) {
        header('Location: ' . url('/admin/login.php'));
        exit;
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header('Location: ' . ($url !== '' && $url[0] === '/' ? url($url) : $url));
    exit;
}

function admin_header(string $title, string $active = ''): void
{
    $f = flash();
    $nav = [
        'products' => ['/admin/', 'Produkty'],
        'categories' => ['/admin/categories.php', 'Kategórie'],
        'stats' => ['/admin/stats.php', 'Štatistiky'],
        'import' => ['/admin/import.php', 'Import'],
        'account' => ['/admin/account.php', 'Účet'],
    ];
    ?><!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title><?= e($title) ?> | Admin Tatry Color</title>
<link rel="stylesheet" href="/admin/admin.css"><link rel="icon" href="/assets/images/favicon.svg?v=2" type="image/svg+xml"><link rel="icon" href="/ico/favicon.png?v=2" sizes="32x32"></head><body>
<?php if (is_logged_in()): ?>
<header class="top"><a class="brand" href="/admin/"><img src="/assets/images/logo-current.jpg" alt=""> Admin Tatry Color</a>
<nav><?php foreach ($nav as $k => [$href, $label]): ?><a href="<?= $href ?>"<?= $k === $active ? ' class="on"' : '' ?>><?= $label ?></a><?php endforeach; ?>
<a href="/katalog.php" target="_blank">Zobraziť web ↗</a><a href="/admin/logout.php">Odhlásiť</a></nav></header>
<?php endif; ?>
<main class="wrap">
<?php if ($f): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif;
}

function admin_footer(): void
{
    echo '</main><footer class="admin-foot">Tento redakčný systém vytvorila mediálna agentúra <a href="https://www.galamedia.sk/" target="_blank" rel="noopener">GALA MEDIA</a></footer></body></html>';
}
