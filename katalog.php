<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';

$slug = trim((string)($_GET['kategoria'] ?? ''), '/');
$q = trim((string)($_GET['q'] ?? ''));
$sale = !empty($_GET['akcia']);
$sort = (string)($_GET['zoradit'] ?? '');
$page = max(1, (int)($_GET['strana'] ?? 1));
$per = 24;

$tree = nav_categories();
$current = null;
$parent = null;
if ($slug !== '') {
    foreach ($tree as $t) {
        if ($t['slug'] === $slug) { $current = $t; }
        foreach ($t['children'] as $c) {
            if ($c['slug'] === $slug) { $current = $c; $parent = $t; }
        }
    }
    if (!$current) {
        http_response_code(404);
    }
}

$where = ['p.active = 1'];
$args = [];
if ($current) {
    $where[] = 'p.id IN (SELECT product_id FROM tc_product_categories WHERE category_id IN (SELECT id FROM tc_categories WHERE id = ? OR parent_id = ?))';
    array_push($args, $current['id'], $current['id']);
}
if ($q !== '') {
    foreach (array_slice(preg_split('~\s+~u', $q) ?: [], 0, 6) as $word) {
        $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
        array_push($args, "%$word%", "%$word%");
    }
}
if ($sale) {
    $where[] = 'p.sale_price IS NOT NULL';
}
$orders = [
    '' => 'p.sort_order, p.name',
    'nazov' => 'p.name',
    'cena-asc' => 'COALESCE(p.sale_price, p.price) IS NULL, COALESCE(p.sale_price, p.price) ASC',
    'cena-desc' => 'COALESCE(p.sale_price, p.price) DESC',
    'najnovsie' => 'p.id DESC',
];
$orderBy = $orders[$sort] ?? $orders[''];
$w = implode(' AND ', $where);

$total = 0;
$products = [];
if ($slug === '' || $current) {
    try {
        $st = db()->prepare("SELECT COUNT(*) FROM tc_products p WHERE $w");
        $st->execute($args);
        $total = (int)$st->fetchColumn();
        $page = min($page, max(1, (int)ceil($total / $per)));
        $st = db()->prepare("SELECT p.* FROM tc_products p WHERE $w ORDER BY $orderBy LIMIT $per OFFSET " . (($page - 1) * $per));
        $st->execute($args);
        $products = $st->fetchAll();
    } catch (Throwable $e) {
        $products = [];
    }
}
$pages = max(1, (int)ceil($total / $per));
$base = '/katalog' . ($current ? '/' . $current['slug'] : '');
$link = function (array $over = []) use ($base, $q, $sale, $sort): string {
    $params = array_merge(['q' => $q !== '' ? $q : null, 'akcia' => $sale ? 1 : null, 'zoradit' => $sort !== '' ? $sort : null, 'strana' => null], $over);
    $params = array_filter($params, function ($v) { return $v !== null; });
    return $base . ($params ? '?' . http_build_query($params) : '');
};

$title = $current ? $current['name'] : ($q !== '' ? 'Výsledky hľadania' : ($sale ? 'Produkty v akcii' : 'Katalóg produktov'));
$crumbs = ['Katalóg' => ($current || $q !== '' || $sale) ? '/katalog' : ''];
if ($parent) { $crumbs[$parent['name']] = '/katalog/' . $parent['slug']; }
if ($current) { $crumbs[$current['name']] = ''; }
if (!$current && ($q !== '' || $sale)) { $crumbs[$title] = ''; }

site_head(
    $title . ($page > 1 ? " – strana $page" : ''),
    $current ? $current['name'] . ' v predajni Tatry Color Poprad – ceny, popisy a fotky produktov.' : 'Katalóg viac ako 1500 produktov Tatry Color Poprad – farby, laky, autolaky, náradie, stavebná chémia a pracovné odevy.',
    $base . ($page > 1 ? '?strana=' . $page : ''),
    'shop-page'
);
page_banner($title, $crumbs, '/assets/images/art/slider02.jpg', $q !== '' ? 'Hľadaný výraz: „' . $q . '“' : '');
?>
<section class="sec sec-shop"><div class="container shop">
  <aside class="sidebar">
    <details class="side-box cat-box" id="catBox" open>
      <summary><h3>Kategórie</h3><span class="cat-cur"><?= e($current ? $current['name'] : ($sale ? 'Akcie a zľavy' : 'Všetky produkty')) ?></span></summary>
      <ul class="catmenu">
        <li><a href="/katalog"<?= !$current && !$sale && $q === '' ? ' class="on"' : '' ?>>Všetky produkty</a></li>
        <li><a href="/katalog?akcia=1"<?= $sale && !$current ? ' class="on"' : '' ?>>Akcie a zľavy</a></li>
        <?php foreach ($tree as $t):
            $open = $current && ((int)$current['id'] === (int)$t['id'] || ($parent && (int)$parent['id'] === (int)$t['id'])); ?>
          <li><a href="/katalog/<?= e($t['slug']) ?>"<?= $current && (int)$current['id'] === (int)$t['id'] ? ' class="on"' : '' ?>><?= e($t['name']) ?></a>
          <?php if ($open && $t['children']): ?><ul>
            <?php foreach ($t['children'] as $c): ?><li><a href="/katalog/<?= e($c['slug']) ?>"<?= (int)$current['id'] === (int)$c['id'] ? ' class="on"' : '' ?>><?= e($c['name']) ?> <small><?= (int)$c['product_count'] ?></small></a></li><?php endforeach; ?>
          </ul><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </details>
    <script>if (window.matchMedia('(max-width: 980px)').matches) document.getElementById('catBox').removeAttribute('open');</script>
    <div class="side-box side-help">
      <h3>Poradíme vám</h3>
      <p style="margin:0 0 12px">Neviete si vybrať alebo potrebujete namiešať odtieň?</p>
      <a class="btn btn-amber" style="width:100%;justify-content:center" href="tel:<?= SITE_PHONE_TEL ?>"><?= icon('phone') ?> Zavolajte nám</a>
    </div>
  </aside>

  <div>
    <?php if ($slug !== '' && !$current): ?>
      <div class="empty"><h3>Kategória sa nenašla</h3><a class="btn btn-amber" href="/katalog">Späť na katalóg</a></div>
    <?php else: ?>
      <?php
      $kids = [];
      if ($current && !$parent) { $kids = $current['children'] ?? []; }
      if ($parent) { $kids = $parent['children']; }
      if ($kids): ?>
        <div class="chips"><?php foreach ($kids as $c): ?><a href="/katalog/<?= e($c['slug']) ?>"<?= $current && (int)$current['id'] === (int)$c['id'] ? ' class="on"' : '' ?>><?= e($c['name']) ?></a><?php endforeach; ?></div>
      <?php endif; ?>
      <form class="toolbar" method="get" action="<?= e($base) ?>">
        <span><b><?= $total ?></b> produktov<?= $pages > 1 ? " · strana $page z $pages" : '' ?></span>
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <?php if ($sale): ?><input type="hidden" name="akcia" value="1"><?php endif; ?>
        <label>Zoradiť: <select name="zoradit" id="sortSel">
          <?php foreach (['' => 'Odporúčané', 'nazov' => 'Podľa názvu', 'cena-asc' => 'Od najlacnejších', 'cena-desc' => 'Od najdrahších', 'najnovsie' => 'Najnovšie'] as $k => $label): ?>
            <option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select></label>
        <noscript><button class="btn btn-navy">OK</button></noscript>
      </form>
      <?php if ($products): ?>
        <div class="pgrid"><?php foreach ($products as $p) { echo product_card($p); } ?></div>
      <?php else: ?>
        <div class="empty"><h3>Nenašli sme žiadne produkty</h3><p>Skúste iný výraz alebo nás kontaktujte – radi poradíme.</p><a class="btn btn-amber" href="/katalog">Celý katalóg</a></div>
      <?php endif; ?>
      <?php if ($pages > 1): ?><nav class="pager" aria-label="Stránkovanie">
        <?php if ($page > 1): ?><a href="<?= e($link(['strana' => $page - 1 > 1 ? $page - 1 : null])) ?>" aria-label="Predošlá"><?= icon('left') ?></a><?php endif; ?>
        <?php for ($i = 1; $i <= $pages; $i++):
            if ($i !== 1 && $i !== $pages && abs($i - $page) > 2) {
                if ($i === 2 || $i === $pages - 1) { echo '<span>…</span>'; }
                continue;
            }
            echo $i === $page ? '<span class="on">' . $i . '</span>' : '<a href="' . e($link(['strana' => $i > 1 ? $i : null])) . '">' . $i . '</a>';
        endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e($link(['strana' => $page + 1])) ?>" aria-label="Ďalšia"><?= icon('right') ?></a><?php endif; ?>
      </nav><?php endif; ?>
    <?php endif; ?>
  </div>
</div></section>
<?php site_foot();
