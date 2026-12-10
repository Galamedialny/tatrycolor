<?php
require __DIR__ . '/_boot.php';
require_once __DIR__ . '/../includes/analytics.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$product = null;
if ($id) {
    $st = db()->prepare('SELECT * FROM tc_products WHERE id = ?');
    $st->execute([$id]);
    $product = $st->fetch() ?: null;
    if (!$product) {
        flash('Produkt neexistuje.', 'err');
        redirect('/admin/');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete' && $product) {
        foreach (product_images($id) as $img) {
            delete_image_file($img['path']);
        }
        db()->prepare('DELETE FROM tc_products WHERE id = ?')->execute([$id]);
        flash('Produkt „' . $product['name'] . '“ bol zmazaný.');
        redirect('/admin/');
    }

    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') {
        flash('Názov produktu je povinný.', 'err');
        redirect('/admin/product.php' . ($id ? "?id=$id" : ''));
    }
    $priceRaw = trim((string)($_POST['price'] ?? ''));
    $price = $priceRaw === '' ? null : parse_price($priceRaw);
    $saleRaw = trim((string)($_POST['sale_price'] ?? ''));
    $sale = $saleRaw === '' ? null : parse_price($saleRaw);
    $priceNote = trim((string)($_POST['price_note'] ?? '')) ?: null;
    $desc = clean_description((string)($_POST['description'] ?? ''));
    $active = isset($_POST['active']) ? 1 : 0;
    $slugIn = trim((string)($_POST['slug'] ?? ''));
    $slug = unique_slug('tc_products', $slugIn !== '' ? $slugIn : $name, $id ?: null);
    $now = date('Y-m-d H:i:s');

    $pdo = db();
    $pdo->beginTransaction();
    if ($product) {
        $pdo->prepare('UPDATE tc_products SET name=?, slug=?, price=?, sale_price=?, price_note=?, description=?, active=?, updated_at=? WHERE id=?')
            ->execute([$name, $slug, $price, $sale, $priceNote, $desc, $active, $now, $id]);
    } else {
        $pdo->prepare('INSERT INTO tc_products (name, slug, price, sale_price, price_note, description, active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$name, $slug, $price, $sale, $priceNote, $desc, $active, $now, $now]);
        $id = (int)$pdo->lastInsertId();
    }
    // kategórie
    $pdo->prepare('DELETE FROM tc_product_categories WHERE product_id = ?')->execute([$id]);
    $ins = $pdo->prepare('INSERT INTO tc_product_categories (product_id, category_id) VALUES (?, ?)');
    foreach (array_unique(array_map('intval', (array)($_POST['categories'] ?? []))) as $cid) {
        if ($cid > 0) {
            $ins->execute([$id, $cid]);
        }
    }
    // poradie / mazanie fotiek
    $order = array_map('intval', (array)($_POST['img_order'] ?? []));
    $del = array_map('intval', (array)($_POST['img_delete'] ?? []));
    foreach (product_images($id) as $img) {
        if (in_array((int)$img['id'], $del, true)) {
            delete_image_file($img['path']);
            $pdo->prepare('DELETE FROM tc_product_images WHERE id = ?')->execute([$img['id']]);
        } else {
            $pos = array_search((int)$img['id'], $order, true);
            $pdo->prepare('UPDATE tc_product_images SET sort_order = ? WHERE id = ?')->execute([$pos === false ? 999 : $pos, $img['id']]);
        }
    }
    $pdo->commit();
    setting_set('import_lock_' . $id, '1'); // opätovný import tento produkt neprepíše

    // nové fotky
    $added = 0;
    $failed = 0;
    if (!empty($_FILES['images']['name'][0])) {
        $next = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM tc_product_images WHERE product_id = ' . $id)->fetchColumn();
        foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
            if (($_FILES['images']['error'][$i] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                $failed++;
                continue;
            }
            $rel = store_image($tmp, $id);
            if ($rel) {
                $pdo->prepare('INSERT INTO tc_product_images (product_id, path, sort_order) VALUES (?,?,?)')->execute([$id, $rel, $next++]);
                $added++;
            } else {
                $failed++;
            }
        }
    }
    flash('Uložené.' . ($added ? " Pridané fotky: $added." : '') . ($failed ? " Nepodarilo sa nahrať: $failed (povolené sú JPG, PNG, WebP, GIF)." : ''), $failed ? 'err' : 'ok');
    redirect('/admin/product.php?id=' . $id);
}

$selected = [];
$images = [];
if ($product) {
    $st = db()->prepare('SELECT category_id FROM tc_product_categories WHERE product_id = ?');
    $st->execute([$id]);
    $selected = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $images = product_images($id);
}
$tree = category_tree();
$p = $product ?? ['name' => '', 'slug' => '', 'price' => null, 'sale_price' => null, 'price_note' => '', 'description' => '', 'active' => 1];

admin_header($product ? $p['name'] : 'Nový produkt', 'products');
?>
<div class="head-row">
  <h1><?= $product ? e($p['name']) : 'Nový produkt' ?></h1>
  <div><a class="btn" href="/admin/">← Späť na zoznam</a>
  <?php if ($product && $p['active']): ?><a class="btn" target="_blank" href="/produkt.php?slug=<?= e($p['slug']) ?>">Zobraziť na webe ↗</a><?php endif; ?></div>
</div>
<form method="post" enctype="multipart/form-data" class="edit" id="editForm">
  <?= csrf_field() ?>
  <div class="cols">
    <div class="card">
      <label>Názov<input name="name" required value="<?= e($p['name']) ?>"></label>
      <div class="row3">
        <label>Cena s DPH (€)<input name="price" inputmode="decimal" placeholder="napr. 12,90" value="<?= $p['price'] !== null ? e(str_replace('.', ',', (string)(float)$p['price'])) : '' ?>"></label>
        <label>Akciová cena (€)<input name="sale_price" inputmode="decimal" placeholder="prázdne = bez akcie" value="<?= $p['sale_price'] !== null ? e(str_replace('.', ',', (string)(float)$p['sale_price'])) : '' ?>"></label>
        <label>Poznámka k cene<input name="price_note" placeholder="napr. za 1 l, od, cena na dopyt" value="<?= e($p['price_note']) ?>"></label>
      </div>
      <label>Popis</label>
      <div class="rte-bar">
        <button type="button" data-cmd="bold"><b>B</b></button>
        <button type="button" data-cmd="italic"><i>I</i></button>
        <button type="button" data-cmd="formatBlock" data-val="h3">Nadpis</button>
        <button type="button" data-cmd="formatBlock" data-val="p">Odsek</button>
        <button type="button" data-cmd="insertUnorderedList">• Zoznam</button>
        <button type="button" data-cmd="createLink">Odkaz</button>
        <button type="button" data-cmd="removeFormat">Vyčistiť</button>
      </div>
      <div class="rte" contenteditable="true" id="rte"><?= $p['description'] ?></div>
      <input type="hidden" name="description" id="descField">
      <label>Fotky</label>
      <div class="images" id="images">
        <?php foreach ($images as $img): ?>
          <div class="img" draggable="true">
            <img src="<?= e(TC_MEDIA_URL . '/' . $img['path']) ?>" alt="">
            <input type="hidden" name="img_order[]" value="<?= $img['id'] ?>">
            <label class="del"><input type="checkbox" name="img_delete[]" value="<?= $img['id'] ?>"> zmazať</label>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="muted small">Prvá fotka je hlavná. Poradie zmeníte potiahnutím.</p>
      <label>Pridať fotky<input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif"></label>
    </div>
    <div class="card side">
      <label class="check"><input type="checkbox" name="active" <?= $p['active'] ? 'checked' : '' ?>> Zobraziť na webe</label>
      <label>URL adresa (slug)<input name="slug" value="<?= e($p['slug']) ?>" placeholder="vytvorí sa z názvu"></label>
      <h3>Kategórie</h3>
      <div class="cat-pick">
        <?php foreach ($tree as $t): ?>
          <label class="check top"><input type="checkbox" name="categories[]" value="<?= $t['id'] ?>" <?= in_array((int)$t['id'], $selected, true) ? 'checked' : '' ?>> <?= e($t['name']) ?></label>
          <?php foreach ($t['children'] as $c): ?>
            <label class="check sub"><input type="checkbox" name="categories[]" value="<?= $c['id'] ?>" <?= in_array((int)$c['id'], $selected, true) ? 'checked' : '' ?>> <?= e($c['name']) ?></label>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
      <button class="btn primary big" name="action" value="save">Uložiť</button>
      <?php if ($product): ?>
        <button class="btn danger" name="action" value="delete" formnovalidate onclick="return confirm('Naozaj zmazať tento produkt? Nedá sa to vrátiť.')">Zmazať produkt</button>
      <?php endif; ?>
    </div>
  </div>
</form>
<?php if ($product): ?>
<div class="card ga-card">
  <div class="head-row"><h2>Návštevnosť produktu <span class="muted small">Google Analytics 4</span></h2><a class="btn" href="/admin/stats.php">Všetky štatistiky →</a></div>
  <?php if (!ga4_configured()): ?>
    <p class="muted">GA4 ešte nie je pripojené. Nastavíte ho v sekcii <a href="/admin/stats.php">Štatistiky</a>.</p>
  <?php else:
    try {
        $daily = ga4_product_daily($p['slug']);
        $max = max(1, ...array_values(array_map(fn($d) => $d['views'], $daily ?: [['views' => 0]])));
        ?>
    <div class="kpis">
      <div class="kpi"><b><?= fmt_num(sum_days($daily, 7)) ?></b><span>zobrazení za 7 dní</span></div>
      <div class="kpi"><b><?= fmt_num(sum_days($daily, 28)) ?></b><span>zobrazení za 28 dní</span></div>
      <div class="kpi"><b><?= fmt_num(sum_days($daily, 90)) ?></b><span>zobrazení za 90 dní</span></div>
    </div>
    <?php if ($daily): ?>
      <div class="bars" aria-label="Zobrazenia po dňoch za 90 dní">
        <?php for ($i = 89; $i >= 0; $i--): $d = date('Ymd', strtotime("-$i days")); $v = $daily[$d]['views'] ?? 0; ?>
          <span style="height:<?= max(2, round($v / $max * 100)) ?>%" title="<?= e(date('j. n. Y', strtotime($d))) ?>: <?= $v ?> zobrazení"></span>
        <?php endfor; ?>
      </div>
      <p class="muted small">Zobrazenia stránky /produkt/<?= e($p['slug']) ?> po dňoch za posledných 90 dní (údaje sa obnovujú raz za hodinu).</p>
    <?php else: ?>
      <p class="muted">Za posledných 90 dní tento produkt v GA4 nemá žiadne zobrazenia.</p>
    <?php endif;
    } catch (Throwable $e) {
        echo '<p class="flash err">' . e($e->getMessage()) . '</p>';
    }
  endif; ?>
</div>
<?php endif; ?>
<script>
document.querySelectorAll('.rte-bar button').forEach(b => b.addEventListener('click', () => {
  let val = b.dataset.val || null;
  if (b.dataset.cmd === 'createLink') { val = prompt('Adresa odkazu (https://…)'); if (!val) return; }
  document.execCommand(b.dataset.cmd, false, val);
  document.getElementById('rte').focus();
}));
document.getElementById('editForm').addEventListener('submit', () => {
  document.getElementById('descField').value = document.getElementById('rte').innerHTML;
});
// sub-kategória automaticky zaškrtne aj hlavnú
document.querySelectorAll('.cat-pick .sub input').forEach(cb => cb.addEventListener('change', () => {
  if (!cb.checked) return;
  let el = cb.closest('label').previousElementSibling;
  while (el && !el.classList.contains('top')) el = el.previousElementSibling;
  if (el) el.querySelector('input').checked = true;
}));
// drag & drop poradie fotiek
let drag;
document.querySelectorAll('#images .img').forEach(el => {
  el.addEventListener('dragstart', () => { drag = el; el.classList.add('dragging'); });
  el.addEventListener('dragend', () => el.classList.remove('dragging'));
  el.addEventListener('dragover', ev => { ev.preventDefault(); const box = document.getElementById('images'); if (drag && drag !== el) box.insertBefore(drag, el.compareDocumentPosition(drag) & 4 ? el : el.nextSibling); });
});
</script>
<?php admin_footer();
