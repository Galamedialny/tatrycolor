<?php
require __DIR__ . '/_boot.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $cid = (int)($_POST['id'] ?? 0);
    if ($action === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $parent = (int)($_POST['parent_id'] ?? 0) ?: null;
        $sort = (int)($_POST['sort_order'] ?? 0);
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($name === '') {
            flash('Názov kategórie je povinný.', 'err');
        } elseif ($cid && $parent === $cid) {
            flash('Kategória nemôže byť sama sebe nadradená.', 'err');
        } else {
            if ($cid) {
                db()->prepare('UPDATE tc_categories SET name=?, parent_id=?, sort_order=?, description=? WHERE id=?')
                    ->execute([$name, $parent, $sort, $desc, $cid]);
            } else {
                db()->prepare('INSERT INTO tc_categories (name, slug, parent_id, sort_order, description) VALUES (?,?,?,?,?)')
                    ->execute([$name, unique_slug('tc_categories', $name), $parent, $sort, $desc]);
            }
            flash('Kategória uložená.');
        }
    } elseif ($action === 'delete' && $cid) {
        db()->prepare('UPDATE tc_categories SET parent_id = NULL WHERE parent_id = ?')->execute([$cid]);
        db()->prepare('DELETE FROM tc_categories WHERE id = ?')->execute([$cid]);
        flash('Kategória zmazaná. Produkty v nej zostali, len už k nej nie sú priradené.');
    }
    redirect('/admin/categories.php');
}

$tree = category_tree();
$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM tc_categories WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$parentName = '';
if (!$edit && !empty($_GET['parent'])) {
    foreach ($tree as $t) { if ((int)$t['id'] === (int)$_GET['parent']) { $parentName = $t['name']; break; } }
}
$focus = $edit || $parentName !== '';
$e = $edit ?? ['id' => 0, 'name' => '', 'parent_id' => (int)($_GET['parent'] ?? 0), 'sort_order' => 0, 'description' => ''];

admin_header('Kategórie', 'categories');
?>
<div class="head-row"><h1>Kategórie</h1></div>
<div class="cols">
  <div class="card">
    <table class="list cats">
      <thead><tr><th>Názov</th><th>Produkty</th><th>Poradie</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($tree as $t): ?>
        <tr class="topcat<?= (int)$e['id'] === (int)$t['id'] || ($parentName !== '' && (int)$e['parent_id'] === (int)$t['id']) ? ' current' : '' ?>"><td><strong><?= e($t['name']) ?></strong></td><td><?= (int)$t['product_count'] ?></td><td><?= (int)$t['sort_order'] ?></td>
          <td class="actions"><a href="?edit=<?= $t['id'] ?>#cat-form">Upraviť</a> · <a href="?parent=<?= $t['id'] ?>#cat-form">+ podkategória</a> · <a href="/admin/?cat=<?= $t['id'] ?>">produkty</a></td></tr>
        <?php foreach ($t['children'] as $c): ?>
          <tr<?= (int)$e['id'] === (int)$c['id'] ? ' class="current"' : '' ?>><td class="subname">– <?= e($c['name']) ?></td><td><?= (int)$c['product_count'] ?></td><td><?= (int)$c['sort_order'] ?></td>
            <td class="actions"><a href="?edit=<?= $c['id'] ?>#cat-form">Upraviť</a> · <a href="/admin/?cat=<?= $c['id'] ?>">produkty</a></td></tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card side<?= $focus ? ' active' : '' ?>" id="cat-form">
    <h3><?php if ($edit): ?>Upraviť kategóriu: <?= e($edit['name']) ?><?php elseif ($parentName !== ''): ?>Nová podkategória v: <?= e($parentName) ?><?php else: ?>Nová kategória<?php endif; ?></h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
      <label>Názov<input name="name" required value="<?= e($e['name']) ?>"<?= $focus ? ' autofocus' : '' ?>></label>
      <label>Nadradená kategória
        <select name="parent_id"><option value="">— hlavná kategória —</option>
          <?php foreach ($tree as $t): if ((int)$t['id'] === (int)$e['id']) continue; ?>
            <option value="<?= $t['id'] ?>" <?= (int)$e['parent_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label>Poradie (menšie číslo = vyššie)<input type="number" name="sort_order" value="<?= (int)$e['sort_order'] ?>"></label>
      <label>Popis (nepovinné)<textarea name="description" rows="3"><?= e($e['description']) ?></textarea></label>
      <button class="btn primary" name="action" value="save">Uložiť</button>
      <?php if ($parentName !== ''): ?>
        <a class="btn" href="/admin/categories.php">Zrušiť</a>
      <?php endif; ?>
      <?php if ($edit): ?>
        <button class="btn danger" name="action" value="delete" onclick="return confirm('Zmazať kategóriu? Produkty zostanú, iba sa z nej vyradia.')">Zmazať</button>
        <a class="btn" href="/admin/categories.php">Zrušiť</a>
      <?php endif; ?>
    </form>
  </div>
</div>
<?php admin_footer();
