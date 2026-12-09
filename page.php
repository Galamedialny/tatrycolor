<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';

$pages = require __DIR__ . '/includes/pages.php';
$key = preg_replace('~[^a-z_]~', '', (string)($_GET['p'] ?? ''));

// Staré stránky sortimentu presmerujeme do zodpovedajúcej kategórie katalógu.
$toCatalog = [
    'interierove_farby' => 'interierove-farby',
    'fasadne_farby' => 'fasadne-farby-omietky-a-mozaikove-omietky',
    'laky' => 'autolaky-a-doplnky',
    'lazury' => 'natery-na-ochranu-dreva',
    'emaily' => 'natery-na-kov',
    'riedidla' => 'riedidla-a-rozpustadla',
    'pomocky' => 'naradie-brusiva-a-doplnkovy-sortiment',
    'produkty' => '',
    'otazky' => null,
];
if (array_key_exists($key, $toCatalog)) {
    if ($key === 'otazky') {
        header('Location: ' . url('/faq'), true, 301);
        exit;
    }
    $slug = $toCatalog[$key];
    if ($slug !== '') {
        try {
            $st = db()->prepare('SELECT 1 FROM tc_categories WHERE slug = ?');
            $st->execute([$slug]);
            if (!$st->fetchColumn()) {
                $slug = '';
            }
        } catch (Throwable $e) {
            $slug = '';
        }
    }
    header('Location: ' . url('/katalog' . ($slug !== '' ? '/' . $slug : '')), true, 301);
    exit;
}

if (!isset($pages[$key])) {
    http_response_code(404);
    site_head('Stránka sa nenašla');
    page_banner('Stránka sa nenašla', ['404' => '']);
    echo '<section class="sec"><div class="container empty"><p>Hľadaná stránka neexistuje.</p><a class="btn btn-amber" href="/">Na úvodnú stránku</a> <a class="btn btn-line" href="/katalog">Do katalógu</a></div></section>';
    site_foot();
    exit;
}

$pg = $pages[$key];

function gallery_images(array $spec): array
{
    $out = [];
    foreach ($spec as $dir => $pattern) {
        $abs = __DIR__ . '/assets/images/' . $dir;
        if (!is_dir($abs)) {
            continue;
        }
        $files = array_values(array_filter(scandir($abs) ?: [], function ($f) use ($pattern, $abs) {
            return is_file("$abs/$f") && preg_match('~\.(jpe?g|png|webp)$~i', $f) && ($pattern === null || preg_match($pattern, $f));
        }));
        natsort($files);
        foreach ($files as $f) {
            $out[] = '/assets/images/' . $dir . '/' . rawurlencode($f);
        }
    }
    return array_values(array_unique($out));
}

$images = isset($pg['gallery']) ? gallery_images($pg['gallery']) : [];

site_head($pg['title'], $pg['sub'] ?? '', '/' . $key);
page_banner($pg['title'], [$pg['title'] => ''], $pg['image'], $pg['sub'] ?? '');
?>
<section class="sec"><div class="container">
<?php if (!empty($pg['faq'])): ?>
  <div class="faq">
    <?php foreach ($pg['faq'] as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
  </div>
<?php elseif (!empty($pg['wide'])): ?>
  <div class="prose"><?= $pg['body'] ?></div>
<?php else: ?>
  <div class="content">
    <div class="prose"><?= $pg['body'] ?>
      <?php if (!empty($pg['catalog'])): ?><p><a class="btn btn-navy" href="/katalog/<?= e($pg['catalog']) ?>">Súvisiace produkty v katalógu →</a></p><?php endif; ?>
    </div>
    <aside class="side-card">
      <h3>Kontaktujte nás</h3>
      <p><?= icon('phone') ?> <a href="tel:<?= SITE_PHONE_TEL ?>"><?= SITE_PHONE ?></a></p>
      <p><?= icon('mail') ?> <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a></p>
      <p><?= icon('pin') ?> <?= SITE_ADDRESS ?></p>
      <?php foreach (SITE_HOURS as $h): ?><p><?= icon('clock') ?> <span><b><?= e($h[0]) ?></b><br><?= e($h[1]) ?><br><?= e($h[2]) ?></span></p><?php endforeach; ?>
      <a class="btn btn-amber" href="tel:<?= SITE_PHONE_TEL ?>">Zavolať</a>
      <a class="btn btn-line" href="https://wa.me/<?= SITE_WHATSAPP ?>" target="_blank" rel="noopener">Napísať na WhatsApp</a>
    </aside>
  </div>
<?php endif; ?>
<?php if ($images): ?>
  <div class="sec-head" style="margin-top:50px"><h2>Fotogaléria</h2></div>
  <div class="gallery"><?php foreach ($images as $src): ?><a href="<?= e($src) ?>"><img src="<?= e($src) ?>" alt="<?= e($pg['title']) ?>" loading="lazy"></a><?php endforeach; ?></div>
<?php endif; ?>
</div></section>
<?php site_foot();
