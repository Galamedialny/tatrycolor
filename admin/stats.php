<?php
require __DIR__ . '/_boot.php';
require_once __DIR__ . '/../includes/analytics.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save_key') {
        $raw = trim((string)($_POST['sa_json'] ?? ''));
        if ($raw === '' && !empty($_FILES['sa_file']['tmp_name']) && is_uploaded_file($_FILES['sa_file']['tmp_name'])) {
            $raw = trim((string)file_get_contents($_FILES['sa_file']['tmp_name']));
        }
        $j = json_decode($raw, true);
        if (!is_array($j) || ($j['type'] ?? '') !== 'service_account' || empty($j['client_email']) || empty($j['private_key'])) {
            flash('Toto nie je platný JSON kľúč servisného účtu Google.', 'err');
            redirect('/admin/stats.php');
        }
        try {
            ga4_token($j, false);
        } catch (Throwable $e) {
            flash('Kľúč sa nepodarilo overiť: ' . $e->getMessage(), 'err');
            redirect('/admin/stats.php');
        }
        $keep = array_intersect_key($j, array_flip(['type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'client_id']));
        setting_set('ga4_sa_json', json_encode($keep));
        ga4_clear_cache();
        flash('GA4 je pripojené (' . $j['client_email'] . ').');
    } elseif ($action === 'remove_key') {
        setting_set('ga4_sa_json', null);
        ga4_clear_cache();
        flash('Kľúč GA4 bol odstránený.');
    } elseif ($action === 'refresh') {
        ga4_clear_cache();
        flash('Údaje sa načítali nanovo z Google Analytics.');
    }
    redirect('/admin/stats.php' . (isset($_GET['d']) ? '?d=' . (int)$_GET['d'] : ''));
}

$periods = [7 => '7 dní', 28 => '28 dní', 90 => '90 dní', 365 => '12 mesiacov'];
$days = (int)($_GET['d'] ?? 28);
if (!isset($periods[$days])) {
    $days = 28;
}
$cred = ga4_credentials();

admin_header('Štatistiky', 'stats');
?>
<div class="head-row">
  <h1>Štatistiky návštevnosti</h1>
  <?php if ($cred): ?>
  <div class="periods">
    <?php foreach ($periods as $d => $label): ?><a class="btn<?= $d === $days ? ' on' : '' ?>" href="?d=<?= $d ?>"><?= $label ?></a><?php endforeach; ?>
    <form method="post" style="display:inline"><?= csrf_field() ?><button class="btn" name="action" value="refresh" title="Údaje sa inak obnovujú raz za hodinu">↻ Obnoviť</button></form>
  </div>
  <?php endif; ?>
</div>

<?php if ($cred):
    $err = null;
    try {
        $range = ga4_range($days);
        $overview = ga4_report([
            'dateRanges' => $range,
            'metrics' => [['name' => 'activeUsers'], ['name' => 'newUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'averageSessionDuration'], ['name' => 'engagementRate']],
        ]);
        $o = $overview['rows'][0]['met'] ?? [0, 0, 0, 0, 0, 0];
        $daily = ga4_report([
            'dateRanges' => $range,
            'dimensions' => [['name' => 'date']],
            'metrics' => [['name' => 'activeUsers'], ['name' => 'screenPageViews']],
            'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
            'limit' => 400,
        ]);
        $channels = ga4_report([
            'dateRanges' => $range,
            'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
            'metrics' => [['name' => 'sessions']],
            'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
            'metricAggregations' => ['TOTAL'],
            'limit' => 12,
        ]);
        $sources = ga4_report([
            'dateRanges' => $range,
            'dimensions' => [['name' => 'sessionSource']],
            'metrics' => [['name' => 'sessions']],
            'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
            'limit' => 10,
        ]);
        $devices = ga4_report([
            'dateRanges' => $range,
            'dimensions' => [['name' => 'deviceCategory']],
            'metrics' => [['name' => 'activeUsers']],
            'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
            'metricAggregations' => ['TOTAL'],
        ]);
        $pages = ga4_report([
            'dateRanges' => $range,
            'dimensions' => [['name' => 'pagePath'], ['name' => 'pageTitle']],
            'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
            'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
            'limit' => 15,
        ]);
        $prodViews = ga4_product_views($days);
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
    if ($err): ?>
      <div class="flash err">Nepodarilo sa načítať údaje z Google Analytics: <?= e($err) ?></div>
    <?php else:
      $dayMap = [];
      foreach ($daily['rows'] as $r) { $dayMap[$r['dim'][0]] = $r['met']; }
      $maxDay = max(1, ...array_values(array_map(fn($m) => $m[1], $dayMap ?: [[0, 0]])));
      // produkty z databázy podľa slugu
      $topSlugs = array_slice(array_keys($prodViews), 0, 30);
      $prodBySlug = [];
      if ($topSlugs) {
          $in = implode(',', array_fill(0, count($topSlugs), '?'));
          $st = db()->prepare("SELECT id, name, slug, active FROM tc_products WHERE slug IN ($in)");
          $st->execute($topSlugs);
          foreach ($st->fetchAll() as $r) { $prodBySlug[$r['slug']] = $r; }
      }
      $maxProd = max(1, ...array_values(array_map(fn($v) => $v['views'], $prodViews ?: [['views' => 0]])));
      $totalProdViews = array_sum(array_column($prodViews, 'views'));
    ?>
    <div class="kpis">
      <div class="kpi"><b><?= fmt_num($o[0]) ?></b><span>návštevníkov</span></div>
      <div class="kpi"><b><?= fmt_num($o[1]) ?></b><span>nových návštevníkov</span></div>
      <div class="kpi"><b><?= fmt_num($o[2]) ?></b><span>návštev (relácií)</span></div>
      <div class="kpi"><b><?= fmt_num($o[3]) ?></b><span>zobrazení stránok</span></div>
      <div class="kpi"><b><?= fmt_duration($o[4]) ?></b><span>priemerná dĺžka návštevy</span></div>
      <div class="kpi"><b><?= fmt_num($totalProdViews) ?></b><span>zobrazení produktov</span></div>
    </div>

    <div class="card">
      <h2>Zobrazenia stránok po dňoch</h2>
      <?php if ($dayMap): ?>
        <div class="bars">
          <?php for ($i = $days - 1; $i >= 0; $i--): $d = date('Ymd', strtotime("-$i days")); $m = $dayMap[$d] ?? [0, 0]; ?>
            <span style="height:<?= max(2, round($m[1] / $maxDay * 100)) ?>%" title="<?= e(date('j. n. Y', strtotime($d))) ?>: <?= (int)$m[1] ?> zobrazení, <?= (int)$m[0] ?> návštevníkov"></span>
          <?php endfor; ?>
        </div>
        <p class="muted small">Prejdite myšou nad stĺpec pre presné čísla dňa.</p>
      <?php else: ?><p class="muted">Za toto obdobie zatiaľ nie sú žiadne údaje. Prvé údaje sa v GA4 objavia do 24–48 hodín po spustení merania.</p><?php endif; ?>
    </div>

    <div class="card">
      <div class="head-row"><h2>Najviac zobrazované produkty</h2><span class="muted small"><?= count($prodViews) ?> produktov s aspoň jedným zobrazením</span></div>
      <table class="list">
        <thead><tr><th>#</th><th>Produkt</th><th class="num">Zobrazenia</th><th class="num">Návštevníci</th></tr></thead>
        <tbody>
        <?php $n = 0; foreach (array_slice($prodViews, 0, 30, true) as $slug => $v): $pr = $prodBySlug[$slug] ?? null; $n++; ?>
          <tr>
            <td class="muted"><?= $n ?></td>
            <td><?php if ($pr): ?><a href="/admin/product.php?id=<?= (int)$pr['id'] ?>"><strong><?= e($pr['name']) ?></strong></a><?= $pr['active'] ? '' : ' <span class="tag off">Skrytý</span>' ?><?php else: ?><span class="muted">/produkt/<?= e($slug) ?> (už neexistuje)</span><?php endif; ?>
              <span class="meter"><i style="width:<?= round($v['views'] / $maxProd * 100) ?>%"></i></span></td>
            <td class="num"><?= fmt_num($v['views']) ?></td>
            <td class="num"><?= fmt_num($v['users']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$prodViews): ?><tr><td colspan="4" class="muted">Zatiaľ žiadne zobrazenia produktov.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="grid2">
      <div class="card">
        <h2>Odkiaľ prichádzajú návštevníci</h2>
        <table class="list"><thead><tr><th>Kanál</th><th class="num">Návštevy</th><th class="num">Podiel</th></tr></thead><tbody>
        <?php $tot = max(1, $channels['totals'][0] ?? array_sum(array_map(fn($r) => $r['met'][0], $channels['rows']))); foreach ($channels['rows'] as $r): ?>
          <tr><td><?= e($r['dim'][0]) ?></td><td class="num"><?= fmt_num($r['met'][0]) ?></td><td class="num"><?= round($r['met'][0] / $tot * 100) ?> %</td></tr>
        <?php endforeach; ?>
        <?php if (!$channels['rows']): ?><tr><td colspan="3" class="muted">Žiadne údaje.</td></tr><?php endif; ?>
        </tbody></table>
        <h3>Najčastejšie zdroje</h3>
        <table class="list"><thead><tr><th>Zdroj</th><th class="num">Návštevy</th></tr></thead><tbody>
        <?php foreach ($sources['rows'] as $r): ?><tr><td><?= e($r['dim'][0]) ?></td><td class="num"><?= fmt_num($r['met'][0]) ?></td></tr><?php endforeach; ?>
        <?php if (!$sources['rows']): ?><tr><td colspan="2" class="muted">Žiadne údaje.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
      <div class="card">
        <h2>Zariadenia</h2>
        <table class="list"><thead><tr><th>Zariadenie</th><th class="num">Návštevníci</th><th class="num">Podiel</th></tr></thead><tbody>
        <?php $dn = ['mobile' => 'Mobil', 'desktop' => 'Počítač', 'tablet' => 'Tablet', 'smart tv' => 'Smart TV'];
        $tot = max(1, $devices['totals'][0] ?? array_sum(array_map(fn($r) => $r['met'][0], $devices['rows']))); foreach ($devices['rows'] as $r): ?>
          <tr><td><?= e($dn[$r['dim'][0]] ?? $r['dim'][0]) ?></td><td class="num"><?= fmt_num($r['met'][0]) ?></td><td class="num"><?= round($r['met'][0] / $tot * 100) ?> %</td></tr>
        <?php endforeach; ?>
        <?php if (!$devices['rows']): ?><tr><td colspan="3" class="muted">Žiadne údaje.</td></tr><?php endif; ?>
        </tbody></table>
        <h3>Najnavštevovanejšie stránky</h3>
        <table class="list"><thead><tr><th>Stránka</th><th class="num">Zobrazenia</th></tr></thead><tbody>
        <?php foreach ($pages['rows'] as $r): ?>
          <tr><td><a href="<?= e($r['dim'][0]) ?>" target="_blank" title="<?= e($r['dim'][0]) ?>"><?= e(preg_replace('~ \| Tatry Color Poprad$~', '', $r['dim'][1]) ?: $r['dim'][0]) ?></a><div class="muted small"><?= e($r['dim'][0]) ?></div></td><td class="num"><?= fmt_num($r['met'][0]) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$pages['rows']): ?><tr><td colspan="2" class="muted">Žiadne údaje.</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
    <?php endif; ?>
<?php endif; ?>

<div class="card" style="margin-top:18px">
  <h2>Pripojenie Google Analytics</h2>
  <p class="muted small">Vlastníctvo GA4 <b><?= TC_GA4_PROPERTY_ID ?></b> · ID merania <?= TC_GA4_MEASUREMENT_ID ?> · Google Tag Manager <?= TC_GTM_ID ?></p>
  <?php if ($cred): ?>
    <p>Pripojené cez servisný účet <code><?= e($cred['client_email']) ?></code>.</p>
    <form method="post" onsubmit="return confirm('Naozaj odpojiť GA4 z admina?')"><?= csrf_field() ?><button class="btn danger" name="action" value="remove_key">Odpojiť (zmazať kľúč)</button></form>
  <?php else: ?>
    <p>Aby admin vedel čítať štatistiky, vložte sem JSON kľúč servisného účtu <code><?= TC_GA4_SERVICE_ACCOUNT ?></code>. Účet musí mať v GA4 vlastníctve rolu <b>Čitateľ</b>.</p>
    <ol class="small">
      <li>Otvorte <a href="https://console.cloud.google.com/iam-admin/serviceaccounts?project=tatry-color-analytics" target="_blank" rel="noopener">Google Cloud → Servisné účty</a> (projekt Tatry Color Analytics).</li>
      <li>Kliknite na <b>tatrycolor-ga4-reader</b> → záložka <b>Keys</b> → <b>Add key</b> → <b>Create new key</b> → <b>JSON</b>. Stiahne sa súbor.</li>
      <li>Nahrajte ten súbor sem (alebo vložte jeho obsah) a kliknite Uložiť.</li>
    </ol>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
      <label>Súbor s kľúčom (.json)<input type="file" name="sa_file" accept=".json,application/json"></label>
      <label>…alebo obsah súboru<textarea class="code" name="sa_json" placeholder='{"type": "service_account", ...}'></textarea></label>
      <button class="btn primary" name="action" value="save_key">Uložiť a overiť</button>
    </form>
  <?php endif; ?>
</div>
<?php admin_footer();
