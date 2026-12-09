<?php
require __DIR__ . '/_boot.php';
require_login();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT * FROM tc_admin_users WHERE id = ?');
    $st->execute([$_SESSION['admin_id']]);
    $u = $st->fetch();
    $new = (string)($_POST['new'] ?? '');
    if (!$u || !password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) {
        $error = 'Súčasné heslo nesedí.';
    } elseif (strlen($new) < 10 || $new !== ($_POST['new2'] ?? '')) {
        $error = 'Nové heslo musí mať aspoň 10 znakov a obe zadania sa musia zhodovať.';
    } else {
        db()->prepare('UPDATE tc_admin_users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        flash('Heslo bolo zmenené.');
        redirect('/admin/account.php');
    }
}
admin_header('Účet', 'account');
?>
<div class="card narrow">
  <h1>Zmena hesla</h1>
  <p class="muted">Prihlásený: <strong><?= e($_SESSION['admin_name'] ?? '') ?></strong></p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Súčasné heslo<input type="password" name="current" required autocomplete="current-password"></label>
    <label>Nové heslo<input type="password" name="new" required minlength="10" autocomplete="new-password"></label>
    <label>Nové heslo znova<input type="password" name="new2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn primary">Zmeniť heslo</button>
  </form>
</div>
<?php admin_footer();
