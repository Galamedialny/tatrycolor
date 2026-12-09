<?php
declare(strict_types=1);
require __DIR__ . '/includes/db.php';
header('Content-Type: application/xml; charset=utf-8');
$host = 'https://www.tatrycolor.com' . base_url();
$urls = ['/', '/katalog'];
foreach (array_keys(require __DIR__ . '/includes/pages.php') as $p) {
    $urls[] = '/' . $p;
}
try {
    foreach (db()->query('SELECT slug FROM tc_categories') as $r) {
        $urls[] = '/katalog/' . $r['slug'];
    }
    foreach (db()->query('SELECT slug FROM tc_products WHERE active = 1') as $r) {
        $urls[] = '/produkt/' . $r['slug'];
    }
} catch (Throwable $e) {
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . htmlspecialchars($host . $u, ENT_XML1) . "</loc></url>\n";
}
echo "</urlset>\n";
