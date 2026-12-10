<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''), '/');
$p = false;
try {
    $st = db()->prepare('SELECT * FROM tc_products WHERE slug = ? AND active = 1');
    $st->execute([$slug]);
    $p = $st->fetch();
} catch (Throwable $e) {
    $p = false;
}
if (!$p) {
    http_response_code(404);
    site_head('Produkt sa nenašiel');
    page_banner('Produkt sa nenašiel', ['Katalóg' => '/katalog', 'Produkt sa nenašiel' => '']);
    echo '<section class="sec"><div class="container empty"><p>Tento produkt už v ponuke nie je.</p><a class="btn btn-amber" href="/katalog">Späť na katalóg</a></div></section>';
    site_foot();
    exit;
}
$images = product_images((int)$p['id']);
$st = db()->prepare('SELECT c.* FROM tc_categories c JOIN tc_product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ? ORDER BY c.parent_id IS NOT NULL, c.name');
$st->execute([$p['id']]);
$cats = $st->fetchAll();
$mainCat = null;
$subCat = null;
foreach ($cats as $c) {
    if (!$c['parent_id'] && !$mainCat) { $mainCat = $c; }
    if ($c['parent_id'] && !$subCat) { $subCat = $c; }
}
if (!$mainCat && $subCat) {
    $st = db()->prepare('SELECT * FROM tc_categories WHERE id = ?');
    $st->execute([$subCat['parent_id']]);
    $mainCat = $st->fetch() ?: null;
}

$related = [];
$relCat = $subCat ?: $mainCat;
if ($relCat) {
    $st = db()->prepare('SELECT p.* FROM tc_products p JOIN tc_product_categories pc ON pc.product_id = p.id WHERE pc.category_id = ? AND p.active = 1 AND p.id <> ? AND EXISTS (SELECT 1 FROM tc_product_images i WHERE i.product_id = p.id) ORDER BY p.sort_order, p.id DESC LIMIT 4');
    $st->execute([$relCat['id'], $p['id']]);
    $related = $st->fetchAll();
}

$plain = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags((string)$p['description']), ENT_QUOTES, 'UTF-8')) ?? '');
$isSale = $p['sale_price'] !== null && $p['price'] !== null && (float)$p['sale_price'] < (float)$p['price'];
$finalPrice = $isSale ? $p['sale_price'] : ($p['price'] ?? $p['sale_price']);
$crumbs = ['Katalóg' => '/katalog'];
if ($mainCat) { $crumbs[$mainCat['name']] = '/katalog/' . $mainCat['slug']; }
if ($subCat) { $crumbs[$subCat['name']] = '/katalog/' . $subCat['slug']; }

site_head($p['name'], mb_substr($plain !== '' ? $plain : $p['name'] . ' – Tatry Color Poprad', 0, 155), '/produkt/' . $p['slug'], 'product-page');
// Google vyžaduje pri Product aspoň jedno z offers / review / aggregateRating.
// Recenzie ani hodnotenia nemáme, preto Product schému vypisujeme iba pri produktoch s cenou.
$schema = null;
if ($finalPrice !== null && (float)$finalPrice > 0) {
    $schema = [
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'],
        'description' => mb_substr($plain, 0, 500),
        'image' => array_map(function ($i) { return 'https://www.tatrycolor.com' . TC_MEDIA_URL . '/' . $i['path']; }, $images),
        'offers' => ['@type' => 'Offer', 'url' => 'https://www.tatrycolor.com/produkt/' . $p['slug'], 'price' => number_format((float)$finalPrice, 2, '.', ''), 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStoreOnly', 'seller' => ['@type' => 'Organization', 'name' => 'Tatry Color']],
    ];
}
?>
<?= tracking_view_item($p, $subCat ?: $mainCat, $finalPrice) ?>
<?php if ($schema): ?><script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?>
<div class="container"><nav class="crumbs" style="color:var(--muted);padding:22px 0 0"><a href="/">Domov</a><?php foreach ($crumbs as $l => $h): ?> <span>/</span> <a href="<?= e($h) ?>"><?= e($l) ?></a><?php endforeach; ?></nav></div>
<section class="sec" style="padding-top:26px"><div class="container">
  <div class="pd">
    <div>
      <div class="pd-main"><?php if ($images): ?><img id="pdMain" src="<?= e(TC_MEDIA_URL . '/' . $images[0]['path']) ?>" alt="<?= e($p['name']) ?>"><?php else: ?><span class="noimg"><?= icon('drop') ?></span><?php endif; ?></div>
      <?php if (count($images) > 1): ?><div class="pd-thumbs">
        <?php foreach ($images as $n => $i): ?><button type="button" class="<?= $n === 0 ? 'on' : '' ?>" data-src="<?= e(TC_MEDIA_URL . '/' . $i['path']) ?>" aria-label="Fotka <?= $n + 1 ?>"><img src="<?= e(TC_MEDIA_URL . '/' . $i['path']) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
      </div><?php endif; ?>
    </div>
    <div>
      <?php if ($relCat): ?><a class="pd-cat" href="/katalog/<?= e($relCat['slug']) ?>"><?= e($relCat['name']) ?></a><?php endif; ?>
      <h1><?= e($p['name']) ?></h1>
      <div class="pd-price"><?= price_html($p) ?><?php if ($p['price_note']): ?> <small><?= e($p['price_note']) ?></small><?php endif; ?></div>
      <p class="pd-vat"><?= $finalPrice !== null ? 'Cena s DPH. ' : '' ?>Dostupnosť a odtiene overíte telefonicky alebo v predajni.</p>
      <div class="pd-buy">
        <p><?= icon('pin') ?> <span>Produkt kúpite v našej predajni na adrese <b><?= SITE_ADDRESS ?></b>. Radi vám ho odložíme.</span></p>
        <div class="btns">
          <a class="btn btn-amber" href="tel:<?= SITE_PHONE_TEL ?>"><?= icon('phone') ?> Zavolajte nám</a>
          <a class="btn btn-line" href="mailto:<?= SITE_EMAIL ?>?subject=<?= rawurlencode('Dopyt: ' . $p['name']) ?>"><?= icon('mail') ?> E-mail</a>
        </div>
      </div>
      <?php if ($plain !== ''): ?>
        <div class="pd-desc prose"><h2>Popis produktu</h2><?= $p['description'] ?></div>
      <?php endif; ?>
    </div>
  </div>
</div></section>
<?php if ($related): ?>
<section class="sec soft"><div class="container">
  <div class="sec-head"><h2>Podobné produkty</h2><?php if ($relCat): ?><a class="btn btn-line" href="/katalog/<?= e($relCat['slug']) ?>">Celá kategória</a><?php endif; ?></div>
  <div class="pgrid"><?php foreach ($related as $r) { echo product_card($r); } ?></div>
</div></section>
<?php endif; ?>
<?php site_foot();
