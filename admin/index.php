<?php
require __DIR__ . '/_boot.php';
require_once __DIR__ . '/../includes/analytics.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $action = $_POST['bulk'] ?? '';
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($action === 'show' || $action === 'hide') {
            db()->prepare("UPDATE tc_products SET active = ? WHERE id IN ($in)")->execute(array_merge([$action === 'show' ? 1 : 0], $ids));
            flash(count($ids) . ' produktov ' . ($action === 'show' ? 'zobrazených' : 'skrytých') . '.');
        } elseif ($action === 'delete') {
            $st = db()->prepare("SELECT path FROM tc_product_images WHERE product_id IN ($in)");
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $path) {
                delete_image_file($path);
            }
            db()->prepare("DELETE FROM tc_products WHERE id IN ($in)")->execute($ids);
            flash(count($ids) . ' produktov zmazaných.');
        }
    }
    redirect('/admin/?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'cat', 'page', 'status']))));
}

$q = trim((string)($_GET['q'] ?? ''));
$cat = (int)($_GET['cat'] ?? 0);
$status = (string)($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 50;

$where = [];
$args = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.slug LIKE ?)';
    $args[] = "%$q%";
    $args[] = "%$q%";
}
if ($cat) {
    $where[] = 'p.id IN (SELECT product_id FROM tc_product_categories WHERE category_id IN (SELECT id FROM tc_categories WHERE id = ? OR parent_id = ?))';
    $args[] = $cat;
    $args[] = $cat;
}
if ($status === 'hidden') {
    $where[] = 'p.active = 0';
} elseif ($status === 'noimg') {
    $where[] = 'NOT EXISTS (SELECT 1 FROM tc_product_images i WHERE i.product_id = p.id)';
} elseif ($status === 'sale') {
    $where[] = 'p.sale_price IS NOT NULL';
} elseif ($status === 'noprice') {
    $where[] = 'p.price IS NULL';
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = db()->prepare("SELECT COUNT(*) FROM tc_products p $w");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$st = db()->prepare("SELECT p.* FROM tc_products p $w ORDER BY p.updated_at DESC, p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();

$catNames = [];
foreach (db()->query('SELECT pc.product_id, c.name FROM tc_product_categories pc JOIN tc_categories c ON c.id = pc.category_id')->fetchAll() as $r) {
    $catNames[(int)$r['product_id']][] = $r['name'];
}
$tree = category_tree();
$qs = fn(array $over) => '?' . http_build_query(array_merge(['q' => $q, 'cat' => $cat ?: null, 'status' => $status ?: null, 'page' => $page], $over));

$gaViews = null;
if (ga4_configured()) {
    try {
        $gaViews = ga4_product_views(28);
    } catch (Throwable $e) {
        $gaViews = null;
    }
}

admin_header('Produkty', 'products');
?>
<div class="head-row">
  <h1>Produkty <span class="muted">(<?= $total ?>)</span></h1>
  <a class="btn primary" href="/admin/product.php">+ Nový produkt</a>
</div>
<form class="filters" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Hľadať podľa názvu…">
  <select name="cat"><option value="">Všetky kategórie</option>
    <?php foreach ($tree as $t): ?>
      <option value="<?= $t['id'] ?>"<?= $cat === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
      <?php foreach ($t['children'] as $c): ?><option value="<?= $c['id'] ?>"<?= $cat === (int)$c['id'] ? ' selected' : '' ?>>&nbsp;&nbsp;– <?= e($c['name']) ?></option><?php endforeach; ?>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <option value="">Všetky</option>
    <option value="hidden"<?= $status === 'hidden' ? ' selected' : '' ?>>Skryté</option>
    <option value="noimg"<?= $status === 'noimg' ? ' selected' : '' ?>>Bez fotky</option>
    <option value="noprice"<?= $status === 'noprice' ? ' selected' : '' ?>>Bez ceny</option>
    <option value="sale"<?= $status === 'sale' ? ' selected' : '' ?>>V akcii</option>
  </select>
  <button class="btn">Filtrovať</button>
</form>

<form method="post" id="bulk">
<?= csrf_field() ?>
<table class="list">
  <thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.pick').forEach(c=>c.checked=this.checked)"></th><th></th><th>Názov</th><th>Kategórie</th><th>Cena</th><?php if ($gaViews !== null): ?><th class="num" title="Zobrazenia za posledných 28 dní (Google Analytics)">Zobrazenia 28 d</th><?php endif; ?><th>Stav</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $img = product_main_image($r); ?>
    <tr>
      <td><input type="checkbox" class="pick" name="ids[]" value="<?= $r['id'] ?>"></td>
      <td class="thumb"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="noimg">bez fotky</span><?php endif; ?></td>
      <td><a href="/admin/product.php?id=<?= $r['id'] ?>"><strong><?= e($r['name']) ?></strong></a></td>
      <td class="muted small"><?= e(implode(', ', $catNames[(int)$r['id']] ?? [])) ?></td>
      <td><?= price_html($r) ?></td>
      <?php if ($gaViews !== null): ?><td class="num"><?= fmt_num($gaViews[$r['slug']]['views'] ?? 0) ?></td><?php endif; ?>
      <td><?= $r['active'] ? '<span class="tag ok">Zobrazený</span>' : '<span class="tag off">Skrytý</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="<?= $gaViews !== null ? 7 : 6 ?>" class="muted">Žiadne produkty. <?php if (!$total && !$q && !$cat): ?><a href="/admin/import.php">Spustite import</a>.<?php endif; ?></td></tr><?php endif; ?>
  </tbody>
</table>
<div class="bulk-row">
  <select name="bulk"><option value="">Hromadná akcia…</option><option value="show">Zobraziť na webe</option><option value="hide">Skryť z webu</option><option value="delete">Zmazať</option></select>
  <button class="btn" onclick="const a=this.form.bulk.value;if(!a)return false;return a!=='delete'||confirm('Naozaj zmazať vybrané produkty? Nedá sa to vrátiť.')">Použiť</button>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn" href="<?= e($qs(['page' => $page - 1])) ?>">← Predošlá</a><?php endif; ?>
    <span>Strana <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn" href="<?= e($qs(['page' => $page + 1])) ?>">Ďalšia →</a><?php endif; ?>
  </div>
</div>
</form>
<?php admin_footer();
