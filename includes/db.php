<?php
declare(strict_types=1);

const TC_ROOT = __DIR__ . '/..';
// Fotky produktov sú vždy v koreni webu (/media/produkty), aj keď web beží v podpriečinku – zdieľa ich skúšobná aj ostrá verzia.
define('TC_MEDIA_DIR', (!empty($_SERVER['DOCUMENT_ROOT']) && is_dir($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') : TC_ROOT) . '/media/produkty');
const TC_MEDIA_URL = '/media/produkty';

/** Základná cesta webu (napr. '/novy' pri skúšobnej verzii v podpriečinku, inak ''). */
function base_url(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim((string)(tc_config()['base_url'] ?? ''), '/');
    }
    return $b;
}

function url(string $path = '/'): string
{
    return base_url() . $path;
}

/** Pri behu v podpriečinku doplní základnú cestu do všetkých absolútnych odkazov vo výstupe. */
function tc_output_base_filter(string $html): string
{
    $b = base_url();
    if ($b === '') {
        return $html;
    }
    $html = preg_replace('~\b(href|src|action|data-src|poster)=(["\'])/(?!/|media/produkty/)~', '$1=$2' . $b . '/', $html) ?? $html;
    return preg_replace('~url\((["\']?)/(?!/)~', 'url($1' . $b . '/', $html) ?? $html;
}

function tc_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Chýba includes/config.php (prístupy k databáze).');
        }
        $cfg = require $file;
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = tc_config();
        $pdo = new PDO($c['db_dsn'], $c['db_user'] ?? null, $c['db_pass'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if (db_driver($pdo) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

function db_driver(?PDO $pdo = null): string
{
    return ($pdo ?? db())->getAttribute(PDO::ATTR_DRIVER_NAME);
}

function db_installed(): bool
{
    try {
        db()->query('SELECT 1 FROM tc_admin_users LIMIT 1');
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function db_install(): void
{
    $sqlite = db_driver() === 'sqlite';
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    $txt = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
    $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovak_ci';
    $now = $sqlite ? "DEFAULT CURRENT_TIMESTAMP" : "DEFAULT CURRENT_TIMESTAMP";

    $stmts = [
        "CREATE TABLE IF NOT EXISTS tc_admin_users (
            id $pk,
            username VARCHAR(80) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME $now
        )$engine",
        "CREATE TABLE IF NOT EXISTS tc_categories (
            id $pk,
            parent_id $int NULL,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            wp_id $int NULL UNIQUE,
            FOREIGN KEY (parent_id) REFERENCES tc_categories(id) ON DELETE SET NULL
        )$engine",
        "CREATE TABLE IF NOT EXISTS tc_products (
            id $pk,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            price DECIMAL(10,2) NULL,
            sale_price DECIMAL(10,2) NULL,
            price_note VARCHAR(100) NULL,
            description $txt NULL,
            active TINYINT NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            wp_id $int NULL UNIQUE,
            created_at DATETIME $now,
            updated_at DATETIME $now
        )$engine",
        "CREATE TABLE IF NOT EXISTS tc_product_categories (
            product_id $int NOT NULL,
            category_id $int NOT NULL,
            PRIMARY KEY (product_id, category_id),
            FOREIGN KEY (product_id) REFERENCES tc_products(id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES tc_categories(id) ON DELETE CASCADE
        )$engine",
        "CREATE TABLE IF NOT EXISTS tc_product_images (
            id $pk,
            product_id $int NOT NULL,
            path VARCHAR(255) NOT NULL,
            source_url VARCHAR(500) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES tc_products(id) ON DELETE CASCADE
        )$engine",
        "CREATE TABLE IF NOT EXISTS tc_settings (
            name VARCHAR(100) NOT NULL PRIMARY KEY,
            value TEXT NULL
        )$engine",
    ];
    foreach ($stmts as $s) {
        db()->exec($s);
    }
}

function setting_get(string $name, ?string $default = null): ?string
{
    $st = db()->prepare('SELECT value FROM tc_settings WHERE name = ?');
    $st->execute([$name]);
    $v = $st->fetchColumn();
    return $v === false ? $default : $v;
}

function setting_set(string $name, ?string $value): void
{
    db()->prepare('DELETE FROM tc_settings WHERE name = ?')->execute([$name]);
    db()->prepare('INSERT INTO tc_settings (name, value) VALUES (?, ?)')->execute([$name, $value]);
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $s): string
{
    $map = ['á'=>'a','ä'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ĺ'=>'l','ľ'=>'l','ň'=>'n','ó'=>'o','ô'=>'o','ö'=>'o','ŕ'=>'r','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ü'=>'u','ý'=>'y','ž'=>'z'];
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, $map);
    $s = preg_replace('~[^a-z0-9]+~', '-', $s) ?? '';
    $s = trim($s, '-');
    return $s !== '' ? substr($s, 0, 180) : 'polozka';
}

function unique_slug(string $table, string $base, ?int $exceptId = null): string
{
    $slug = slugify($base);
    $try = $slug;
    $i = 2;
    while (true) {
        $sql = "SELECT id FROM $table WHERE slug = ?" . ($exceptId ? ' AND id <> ?' : '');
        $st = db()->prepare($sql);
        $st->execute($exceptId ? [$try, $exceptId] : [$try]);
        if (!$st->fetchColumn()) {
            return $try;
        }
        $try = $slug . '-' . $i++;
    }
}

/** HTML s cenou (pri akcii prečiarknutá pôvodná). */
function price_html(array $p): string
{
    if ($p['price'] === null && ($p['sale_price'] ?? null) === null) {
        return 'Cena na dopyt';
    }
    if (($p['sale_price'] ?? null) !== null && $p['price'] !== null && (float)$p['sale_price'] < (float)$p['price']) {
        return '<del>' . e(format_price($p['price'])) . '</del> <span class="sale">' . e(format_price($p['sale_price'])) . '</span>';
    }
    return e(format_price($p['price'] ?? $p['sale_price']));
}

function format_price($price): string
{
    if ($price === null || $price === '') {
        return '';
    }
    return number_format((float)$price, 2, ',', ' ') . ' €';
}

function parse_price(string $s): ?float
{
    $s = str_replace(["\xc2\xa0", ' ', '€'], '', $s);
    if ($s === '') {
        return null;
    }
    if (preg_match('~(\d+(?:[.,]\d+)?)~', $s, $m)) {
        return (float)str_replace(',', '.', $m[1]);
    }
    return null;
}

/** Povolené HTML v popise produktu. */
function clean_description(string $html): string
{
    $html = preg_replace(['~<!--.*?-->~s', '~<(script|style|iframe|object)\b.*?</\1>~is'], '', $html) ?? '';
    $html = strip_tags($html, '<p><br><ul><ol><li><strong><b><em><i><h3><h4><table><thead><tbody><tr><td><th><a>');
    // odstráň atribúty okrem href na odkazoch
    $html = preg_replace_callback('~<(\w+)(\s[^>]*)?>~', function ($m) {
        $tag = strtolower($m[1]);
        if ($tag === 'a' && isset($m[2]) && preg_match('~href\s*=\s*["\']([^"\']+)["\']~i', $m[2], $h)
            && preg_match('~^(https?:|/|mailto:|tel:)~i', $h[1])) {
            return '<a href="' . e($h[1]) . '" target="_blank" rel="noopener">';
        }
        return '<' . $tag . '>';
    }, $html) ?? '';
    $html = preg_replace('~<p>\s*</p>~', '', $html) ?? '';
    $html = preg_replace("~\n{2,}~", "\n", $html) ?? '';
    return trim($html);
}

function category_tree(): array
{
    $rows = db()->query('SELECT c.*, (SELECT COUNT(*) FROM tc_product_categories pc JOIN tc_products p ON p.id = pc.product_id AND p.active = 1 WHERE pc.category_id = c.id) AS product_count FROM tc_categories c ORDER BY c.sort_order, c.name')->fetchAll();
    $byParent = [];
    foreach ($rows as $r) {
        $byParent[(int)($r['parent_id'] ?? 0)][] = $r;
    }
    $totals = [];
    foreach (db()->query('SELECT COALESCE(c.parent_id, c.id) AS top_id, COUNT(DISTINCT pc.product_id) AS n FROM tc_product_categories pc JOIN tc_categories c ON c.id = pc.category_id JOIN tc_products p ON p.id = pc.product_id AND p.active = 1 GROUP BY COALESCE(c.parent_id, c.id)')->fetchAll() as $r) {
        $totals[(int)$r['top_id']] = (int)$r['n'];
    }
    $tree = [];
    foreach ($byParent[0] ?? [] as $top) {
        $top['children'] = $byParent[(int)$top['id']] ?? [];
        $top['total'] = $totals[(int)$top['id']] ?? 0;
        $tree[] = $top;
    }
    // Poradie podľa klienta: najprv farby, laky, omietky a nátery, potom ostatný sortiment
    // (riedidlá, náradie, chémia…) a nakoniec pracovné odevy. V rámci skupiny platí poradie z adminu.
    $rank = [];
    foreach ($tree as $i => $t) {
        $rank[$i] = category_group((string)$t['name']) * 100000 + $i;
    }
    array_multisort($rank, $tree);
    return $tree;
}

function category_group(string $name): int
{
    $n = mb_strtolower($name, 'UTF-8');
    if (preg_match('~pracovn|odev|obuv|rukavic|čiap|bund|nohavic|trič|reflexn|mikin|montér|vest|ochrann~u', $n)) {
        return 2;
    }
    if (preg_match('~farb|lak|omietk|náter|lazúr|email|penetr|tmel|stierk|mozaik|dekorat~u', $n)) {
        return 0;
    }
    return 1;
}

function product_images(int $productId): array
{
    $st = db()->prepare('SELECT * FROM tc_product_images WHERE product_id = ? ORDER BY sort_order, id');
    $st->execute([$productId]);
    return $st->fetchAll();
}

function product_main_image(array $product): ?string
{
    $st = db()->prepare('SELECT path FROM tc_product_images WHERE product_id = ? ORDER BY sort_order, id LIMIT 1');
    $st->execute([(int)$product['id']]);
    $p = $st->fetchColumn();
    return $p ? TC_MEDIA_URL . '/' . $p : null;
}

/**
 * Uloží obrázok (z dočasného súboru) zmenšený na max 1400 px ako WebP (alebo JPEG, ak server WebP nevie).
 * Vráti relatívnu cestu voči TC_MEDIA_DIR alebo null.
 */
function store_image(string $tmpFile, int $productId): ?string
{
    $info = @getimagesize($tmpFile);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        return null;
    }
    if (!is_file(TC_MEDIA_DIR . '/../.htaccess')) {
        @mkdir(TC_MEDIA_DIR, 0755, true);
        @file_put_contents(dirname(TC_MEDIA_DIR) . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php\\d|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
    }
    $dir = TC_MEDIA_DIR . '/' . $productId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }
    $name = bin2hex(random_bytes(6));
    $canGd = function_exists('imagecreatefromstring');
    $src = $canGd ? @imagecreatefromstring((string)file_get_contents($tmpFile)) : false;
    if (!$src) {
        // bez GD uložíme originál
        $ext = image_type_to_extension($info[2], false);
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $rel = $productId . '/' . $name . '.' . $ext;
        return copy($tmpFile, TC_MEDIA_DIR . '/' . $rel) ? $rel : null;
    }
    [$w, $h] = [imagesx($src), imagesy($src)];
    $max = 1400;
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (function_exists('imagewebp')) {
        $rel = $productId . '/' . $name . '.webp';
        $ok = imagewebp($dst, TC_MEDIA_DIR . '/' . $rel, 82);
    } else {
        $rel = $productId . '/' . $name . '.jpg';
        $ok = imagejpeg($dst, TC_MEDIA_DIR . '/' . $rel, 84);
    }
    imagedestroy($src);
    imagedestroy($dst);
    return $ok ? $rel : null;
}

function delete_image_file(string $rel): void
{
    $path = realpath(TC_MEDIA_DIR . '/' . $rel);
    $base = realpath(TC_MEDIA_DIR);
    if ($path && $base && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
        @unlink($path);
    }
}
