<?php
require __DIR__ . '/_boot.php';

if (!db_installed()) {
    redirect('/admin/setup.php');
}
if (is_logged_in()) {
    redirect('/admin/');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] > 5) {
        sleep(min(10, $_SESSION['login_attempts']));
    }
    $st = db()->prepare('SELECT * FROM tc_admin_users WHERE username = ?');
    $st->execute([trim((string)($_POST['username'] ?? ''))]);
    $u = $st->fetch();
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$u['id'];
        $_SESSION['admin_name'] = $u['username'];
        $_SESSION['login_attempts'] = 0;
        redirect('/admin/');
    }
    $error = 'Nesprávne meno alebo heslo.';
}
admin_header('Prihlásenie');
?>
<div class="card narrow login">
  <img src="/assets/images/logo-current.jpg" alt="Tatry Color" class="login-logo">
  <h1>Prihlásenie do adminu</h1>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Meno<input name="username" required autocomplete="username" autofocus></label>
    <label>Heslo<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn primary">Prihlásiť</button>
  </form>
</div>
<?php admin_footer();
