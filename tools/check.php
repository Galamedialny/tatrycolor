<?php
// Kontrola servera pred nasadením (nahráva sa iba v režime "check" do priečinka _tc_check). Nevypisuje žiadne heslá.
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
$out = [];
$out[] = 'PHP: ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.0', '>=') ? ' OK' : ' PRÍLIŠ STARÉ (treba 8.0+)');
foreach (['pdo_mysql', 'gd', 'curl', 'dom', 'mbstring'] as $ext) {
    $out[] = "rozšírenie $ext: " . (extension_loaded($ext) ? 'OK' : 'CHÝBA');
}
$out[] = 'WebP: ' . (function_exists('imagewebp') ? 'OK' : 'nie (použije sa JPEG)');
$out[] = 'Zápis na disk: ' . (is_writable(__DIR__) ? 'OK' : 'NIE');
$out[] = 'docroot: ' . ($_SERVER['DOCUMENT_ROOT'] ?? '?') . ' | tento priečinok: ' . __DIR__;
try {
    $c = require __DIR__ . '/includes/config.php';
    $pdo = new PDO($c['db_dsn'], $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
    $out[] = 'Databáza: OK (' . $pdo->query('SELECT VERSION()')->fetchColumn() . ')';
} catch (Throwable $e) {
    $out[] = 'Databáza: CHYBA – ' . preg_replace('~password[^ ]*~i', '***', $e->getMessage());
}
$ch = curl_init('https://produkty.tatrycolor.com/?rest_route=/wp/v2/upcp_product&per_page=1&_fields=id');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HEADER => true]);
$r = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$out[] = 'Starý katalóg dostupný zo servera: ' . ($code === 200 ? 'OK' : "CHYBA ($code " . curl_error($ch) . ')') . (preg_match('~x-wp-total:\s*(\d+)~i', (string)$r, $m) ? " – {$m[1]} produktov" : '');
echo implode("\n", $out), "\n";
