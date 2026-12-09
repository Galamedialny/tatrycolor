<?php
declare(strict_types=1);
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/layout.php';

$slug = trim((string)($_GET['kategoria'] ?? ''), '/');
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['strana'] ?? 1));
$per = 24;

$tree = category_tree();
$current = null;
$parent = null;
if ($slug !== '') {
    $st = db()->prepare('SELECT * FROM tc_categories WHERE slug = ?');
    $st->execute([$slug]);
    $current = $st->fetch() ?: null;
    if (!$current) {
        http_response_code(404);
    } elseif ($current['parent_id']) {
        $st = db()->prepare('SELECT * FROM tc_categories WHERE id = ?');
        $st->execute([$current['parent_id']]);
        $parent = $st->fetch() ?: null;
    }
}

$products = [];
$total = 0;
if ($current || $q !== '') {
    $where = ['p.active = 1'];
    $args = [];
    if ($current) {
        $where[] = 'p.id IN (SELECT product_id FROM tc_product_categories WHERE category_id IN (SELECT id FROM tc_categories WHERE id = ? OR parent_id = ?))';
        $args[] = $current['id'];
        $args[] = $current['id'];
    }
    if ($q !== '') {
        $where[] = 'p.name LIKE ?';
        $args[] = '%' . $q . '%';
    }
    $w = implode(' AND ', $where);
    $st = db()->prepare("SELECT COUNT(*) FROM tc_products p WHERE $w");
    $st->execute($args);
    $total = (int)$st->fetchColumn();
    $st = db()->prepare("SELECT p.* FROM tc_products p WHERE $w ORDER BY p.sort_order, p.name LIMIT $per OFFSET " . (($page - 1) * $per));
    $st->execute($args);
    $products = $st->fetchAll();
}
$pages = max(1, (int)ceil($total / $per));
$base = $current ? '/katalog/' . $current['slug'] : '/katalog';
$pageUrl = fn(int $n) => $base . '?' . http_build_query(array_filter(['q' => $q, 'strana' => $n > 1 ? $n : null]));

$title = $current ? $current['name'] : ($q !== '' ? 'Hľadanie: ' . $q : 'Katalóg produktov');
site_head($title, $current ? $current['name'] . ' – sortiment Tatry Color Poprad.' : 'Katalóg produktov Tatry Color Poprad – farby, laky, náradie, stavebná chémia a pracovné odevy.', $base);
?>
<section class="hero page-hero cat-hero"><div class="hero-bg" style="background-image:linear-gradient(90deg,rgba(3,5,10,.92),rgba(3,5,10,.55)),url('/assets/images/art/slider01.jpg')"></div>
<div class="container hero-content">
  <p class="eyebrow"><a href="/katalog">Katalóg produktov</a><?php if ($parent): ?> › <a href="/katalog/<?= e($parent['slug']) ?>"><?= e($parent['name']) ?></a><?php endif; ?></p>
  <h1><?= e($title) ?></h1>
  <form class="cat-search" action="/katalog" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Hľadať produkt…" aria-label="Hľadať produkt"><button class="btn primary">Hľadať</button></form>
</div></section>

<section class="section"><div class="container catalog">
  <aside class="cat-side">
    <h3>Kategórie</h3>
    <ul>
    <?php foreach ($tree as $t): $open = $current && ((int)$current['id'] === (int)$t['id'] || (int)$current['parent_id'] === (int)$t['id']); ?>
      <li class="<?= $open ? 'open' : '' ?>"><a href="/katalog/<?= e($t['slug']) ?>"<?= $current && (int)$current['id'] === (int)$t['id'] ? ' class="on"' : '' ?>><?= e($t['name']) ?></a>
      <?php if ($open && $t['children']): ?><ul>
        <?php foreach ($t['children'] as $c): ?><li><a href="/katalog/<?= e($c['slug']) ?>"<?= (int)$current['id'] === (int)$c['id'] ? ' class="on"' : '' ?>><?= e($c['name']) ?></a></li><?php endforeach; ?>
      </ul><?php endif; ?></li>
    <?php endforeach; ?>
    </ul>
  </aside>
  <div class="cat-main">
  <?php if (!$current && $q === ''): ?>
    <div class="cat-grid">
      <?php foreach ($tree as $t): ?>
        <a class="cat" href="/katalog/<?= e($t['slug']) ?>"><strong><?= e($t['name']) ?></strong><?php if ($t['children']): ?><small><?= count($t['children']) ?> podkategórií</small><?php endif; ?></a>
      <?php endforeach; ?>
    </div>
  <?php elseif ($slug !== '' && !$current): ?>
    <p>Kategória sa nenašla. <a href="/katalog">Späť na katalóg</a></p>
  <?php else: ?>
    <?php if ($current && !$current['parent_id']):
        $kids = [];
        foreach ($tree as $t) { if ((int)$t['id'] === (int)$current['id']) { $kids = $t['children']; } }
        if ($kids): ?>
      <div class="subcats"><?php foreach ($kids as $c): ?><a href="/katalog/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>
    <?php endif; endif; ?>
    <p class="muted count"><?= $total ?> produktov</p>
    <div class="prod-grid">
      <?php foreach ($products as $p): $img = product_main_image($p); ?>
        <a class="prod" href="/produkt/<?= e($p['slug']) ?>">
          <span class="prod-img"><?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php endif; ?></span>
          <strong><?= e($p['name']) ?></strong>
          <span class="price"><?= price_html($p) ?><?php if ($p['price_note']): ?> <small><?= e($p['price_note']) ?></small><?php endif; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if (!$products): ?><p>Nenašli sa žiadne produkty.</p><?php endif; ?>
    <?php if ($pages > 1): ?><nav class="pager">
      <?php if ($page > 1): ?><a class="btn" href="<?= e($pageUrl($page - 1)) ?>">← Predošlá</a><?php endif; ?>
      <span>Strana <?= $page ?> z <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn" href="<?= e($pageUrl($page + 1)) ?>">Ďalšia →</a><?php endif; ?>
    </nav><?php endif; ?>
  <?php endif; ?>
  </div>
</div></section>
<?php site_foot();
