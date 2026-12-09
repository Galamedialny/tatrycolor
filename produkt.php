<?php
declare(strict_types=1);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''), '/');
$st = db()->prepare('SELECT * FROM tc_products WHERE slug = ? AND active = 1');
$st->execute([$slug]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    site_head('Produkt sa nenašiel');
    echo '<section class="section"><div class="container"><h1>Produkt sa nenašiel</h1><p><a class="btn primary" href="/katalog">Späť na katalóg</a></p></div></section>';
    site_foot();
    exit;
}
$images = product_images((int)$p['id']);
$st = db()->prepare('SELECT c.* FROM tc_categories c JOIN tc_product_categories pc ON pc.category_id = c.id WHERE pc.product_id = ? ORDER BY c.parent_id IS NOT NULL, c.name');
$st->execute([$p['id']]);
$cats = $st->fetchAll();
$mainCat = $cats[0] ?? null;
$subCat = null;
foreach ($cats as $c) {
    if ($c['parent_id']) { $subCat = $c; break; }
}
$plain = trim(preg_replace('~\s+~', ' ', strip_tags((string)$p['description'])) ?? '');
site_head($p['name'], mb_substr($plain, 0, 155), '/produkt/' . $p['slug']);
$schema = [
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'],
    'description' => mb_substr($plain, 0, 500),
    'image' => array_map(fn($i) => 'https://www.tatrycolor.com' . TC_MEDIA_URL . '/' . $i['path'], $images),
];
$finalPrice = ($p['sale_price'] !== null && ($p['price'] === null || (float)$p['sale_price'] < (float)$p['price'])) ? $p['sale_price'] : $p['price'];
if ($finalPrice !== null) {
    $schema['offers'] = ['@type' => 'Offer', 'price' => number_format((float)$finalPrice, 2, '.', ''), 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStoreOnly'];
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<section class="section prod-detail"><div class="container">
  <p class="crumbs"><a href="/katalog">Katalóg</a>
    <?php if ($mainCat && !$mainCat['parent_id']): ?> › <a href="/katalog/<?= e($mainCat['slug']) ?>"><?= e($mainCat['name']) ?></a><?php endif; ?>
    <?php if ($subCat): ?> › <a href="/katalog/<?= e($subCat['slug']) ?>"><?= e($subCat['name']) ?></a><?php endif; ?></p>
  <div class="pd-grid">
    <div class="pd-gallery">
      <div class="pd-main"><?php if ($images): ?><img id="pdMain" src="<?= e(TC_MEDIA_URL . '/' . $images[0]['path']) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?></div>
      <?php if (count($images) > 1): ?><div class="pd-thumbs">
        <?php foreach ($images as $i): ?><button type="button" onclick="document.getElementById('pdMain').src=this.dataset.src" data-src="<?= e(TC_MEDIA_URL . '/' . $i['path']) ?>"><img src="<?= e(TC_MEDIA_URL . '/' . $i['path']) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
      </div><?php endif; ?>
    </div>
    <div class="pd-info">
      <h1><?= e($p['name']) ?></h1>
      <p class="pd-price"><?= price_html($p) ?><?php if ($p['price_note']): ?> <small><?= e($p['price_note']) ?></small><?php endif; ?></p>
      <div class="pd-actions">
        <a class="btn primary" href="tel:+421917346805">Zavolať</a>
        <a class="btn" target="_blank" rel="noopener" href="https://wa.me/421917346805?text=<?= rawurlencode('Dobrý deň, mám záujem o produkt: ' . $p['name']) ?>">Opýtať sa na WhatsApp</a>
      </div>
      <p class="muted">Produkt si môžete pozrieť a kúpiť v našej predajni na Hraničnej 4715 v Poprade.</p>
      <div class="pd-desc"><?= $p['description'] ?></div>
    </div>
  </div>
</div></section>
<?php site_foot();
