<?php
require __DIR__ . '/_boot.php';

// Prvé spustenie: vytvorí tabuľky a účet administrátora. Keď admin existuje, stránka je zablokovaná.
if (db_installed() && (int)db()->query('SELECT COUNT(*) FROM tc_admin_users')->fetchColumn() > 0) {
    redirect('/admin/login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');
    $dbPass = (string)(tc_config()['db_pass'] ?? '');
    if ($dbPass === '' || !hash_equals($dbPass, (string)($_POST['dbpass'] ?? ''))) {
        $error = 'Heslo k databáze nesedí. Je to to isté heslo, ktoré ste uložili do GitHubu ako DB_PASSWORD.';
    } elseif ($user === '' || strlen($pass) < 10) {
        $error = 'Zadajte meno a heslo s aspoň 10 znakmi.';
    } elseif ($pass !== $pass2) {
        $error = 'Heslá sa nezhodujú.';
    } else {
        db_install();
        db()->prepare('INSERT INTO tc_admin_users (username, password_hash) VALUES (?, ?)')
            ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)db()->lastInsertId();
        $_SESSION['admin_name'] = $user;
        flash('Admin je pripravený. Teraz môžete spustiť import produktov.');
        redirect('/admin/import.php');
    }
}
admin_header('Prvé nastavenie');
?>
<div class="card narrow">
  <h1>Prvé nastavenie adminu</h1>
  <p class="muted">Vytvorte si prihlasovacie meno a heslo. Táto stránka funguje iba raz.</p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Heslo k databáze (overenie, že ste to vy – DB_PASSWORD)<input type="password" name="dbpass" required autocomplete="off"></label>
    <label>Prihlasovacie meno<input name="username" required autocomplete="username" value="<?= e($_POST['username'] ?? 'admin') ?>"></label>
    <label>Heslo (min. 10 znakov)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label>Heslo znova<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn primary">Vytvoriť admin</button>
  </form>
</div>
<?php admin_footer();
