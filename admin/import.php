<?php
require __DIR__ . '/_boot.php';
require_login();

/*
 * Import zo starého katalógu (WordPress + Ultimate Product Catalog) na produkty.tatrycolor.com.
 * Beží po dávkach (AJAX), aby nenarazil na časový limit hostingu. Je bezpečné ho spustiť opakovane:
 * produkty sa párujú podľa pôvodného WordPress ID (wp_id) a len sa aktualizujú.
 */

const IMPORT_BATCH = 8;

function import_source(): string
{
    return rtrim((string)(tc_config()['import_source'] ?? 'https://produkty.tatrycolor.com'), '/');
}

function http_get(string $url, int $timeout = 30): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'TatryColor-Import/1.0',
        CURLOPT_HEADER => true,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return [0, [], '', $err];
    }
    $headers = [];
    foreach (explode("\r\n", substr($raw, 0, $hsize)) as $line) {
        if (strpos($line, ':') !== false) {
            [$k, $v] = explode(':', $line, 2);
            $headers[strtolower(trim($k))] = trim($v);
        }
    }
    return [$code, $headers, substr($raw, $hsize), ''];
}

function wp_api(string $route, array $query = []): array
{
    $url = import_source() . '/?rest_route=' . $route . ($query ? '&' . http_build_query($query) : '');
    [$code, $headers, $body, $err] = http_get($url);
    if ($code !== 200) {
        throw new RuntimeException("Zdroj odpovedal chybou ($code $err) pre $route");
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException("Neplatná odpoveď zo zdroja pre $route");
    }
    return [$data, $headers];
}

function import_categories(): int
{
    $all = [];
    for ($page = 1; $page < 20; $page++) {
        [$rows] = wp_api('/wp/v2/upcp-product-category', ['per_page' => 100, 'page' => $page]);
        if (!$rows) {
            break;
        }
        $all = array_merge($all, $rows);
        if (count($rows) < 100) {
            break;
        }
    }
    $pdo = db();
    $find = $pdo->prepare('SELECT id FROM tc_categories WHERE wp_id = ?');
    $order = 0;
    // najprv hlavné, potom podkategórie (aby parent existoval)
    usort($all, fn($a, $b) => ((int)$a['parent'] <=> (int)$b['parent']));
    foreach ($all as $c) {
        $find->execute([(int)$c['id']]);
        $existing = $find->fetchColumn();
        $parentId = null;
        if ((int)$c['parent'] > 0) {
            $find->execute([(int)$c['parent']]);
            $parentId = $find->fetchColumn() ?: null;
        }
        $name = html_entity_decode((string)$c['name'], ENT_QUOTES, 'UTF-8');
        if ($existing) {
            $pdo->prepare('UPDATE tc_categories SET name=?, parent_id=? WHERE id=?')->execute([$name, $parentId, $existing]);
        } else {
            $pdo->prepare('INSERT INTO tc_categories (name, slug, parent_id, description, sort_order, wp_id) VALUES (?,?,?,?,?,?)')
                ->execute([$name, unique_slug('tc_categories', $name), $parentId, (string)($c['description'] ?? ''), $order, (int)$c['id']]);
        }
        $order++;
    }
    return count($all);
}

function parse_wp_product(string $html): array
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    $cls = function (string $c): string {
        return "contains(concat(' ', normalize-space(@class), ' '), ' " . $c . " ')";
    };
    $text = function (string $query) use ($xp): string {
        $n = $xp->query($query)->item(0);
        return $n ? trim((string)$n->textContent) : '';
    };

    $title = $text('//*[' . $cls('ewd-upcp-single-product-title') . ']');
    $price = $text('//*[' . $cls('ewd-upcp-single-product-price') . ']/span[not(' . $cls('ewd-upcp-product-sale-price') . ')]');
    $sale = $text('//*[' . $cls('ewd-upcp-product-sale-price') . ']');

    $images = [];
    foreach ($xp->query('//a[' . $cls('ewd-upcp-thumbnail-anchor') . ']') as $a) {
        $images[] = $a->getAttribute('href');
    }
    foreach ($xp->query('//*[' . $cls('ewd-upcp-single-product-main-image') . ']//img | //*[' . $cls('ewd-upcp-single-product-images-div') . ']//img') as $img) {
        $images[] = $img->getAttribute('src');
    }
    $images = array_values(array_unique(array_filter($images, fn($u) => preg_match('~^https?://~', $u))));

    $desc = '';
    $d = $xp->query('//*[' . $cls('ewd-upcp-single-product-description') . ']')->item(0);
    if ($d) {
        foreach ($d->childNodes as $child) {
            $desc .= $doc->saveHTML($child);
        }
    }
    return ['title' => $title, 'price' => $price, 'sale' => $sale, 'images' => $images, 'description' => clean_description($desc)];
}

function import_products_batch(int $page, bool $withImages): array
{
    [$rows, $headers] = wp_api('/wp/v2/upcp_product', [
        'per_page' => IMPORT_BATCH, 'page' => $page, 'orderby' => 'id', 'order' => 'asc',
        '_fields' => 'id,slug,title,content,upcp-product-category,menu_order,status',
    ]);
    $totalPages = (int)($headers['x-wp-totalpages'] ?? 1);
    $total = (int)($headers['x-wp-total'] ?? 0);
    $pdo = db();
    $catMap = [];
    foreach ($pdo->query('SELECT wp_id, id FROM tc_categories WHERE wp_id IS NOT NULL')->fetchAll() as $r) {
        $catMap[(int)$r['wp_id']] = (int)$r['id'];
    }
    $log = [];
    $imgErrors = 0;
    foreach ($rows as $row) {
        $parsed = parse_wp_product((string)($row['content']['rendered'] ?? ''));
        $name = $parsed['title'] ?: html_entity_decode((string)($row['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8');
        $price = parse_price($parsed['price']);
        $sale = parse_price($parsed['sale']);
        $now = date('Y-m-d H:i:s');

        $st = $pdo->prepare('SELECT id FROM tc_products WHERE wp_id = ?');
        $st->execute([(int)$row['id']]);
        $pid = (int)$st->fetchColumn();
        if ($pid) {
            // existujúci produkt: ak ho už niekto upravil v admine, neprepisujeme ho
            $chk = $pdo->prepare("SELECT value FROM tc_settings WHERE name = ?");
            $chk->execute(['import_lock_' . $pid]);
            if ($chk->fetchColumn()) {
                $log[] = "• preskočený (upravený v admine): $name";
                continue;
            }
            $pdo->prepare('UPDATE tc_products SET name=?, price=?, sale_price=?, description=?, sort_order=?, updated_at=? WHERE id=?')
                ->execute([$name, $price, $sale, $parsed['description'], (int)($row['menu_order'] ?? 0), $now, $pid]);
        } else {
            $pdo->prepare('INSERT INTO tc_products (name, slug, price, sale_price, description, active, sort_order, wp_id, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name, unique_slug('tc_products', (string)($row['slug'] ?: $name)), $price, $sale, $parsed['description'], 1, (int)($row['menu_order'] ?? 0), (int)$row['id'], $now, $now]);
            $pid = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM tc_product_categories WHERE product_id = ?')->execute([$pid]);
        $ins = $pdo->prepare('INSERT INTO tc_product_categories (product_id, category_id) VALUES (?, ?)');
        foreach (array_unique((array)($row['upcp-product-category'] ?? [])) as $wpCat) {
            if (isset($catMap[(int)$wpCat])) {
                $ins->execute([$pid, $catMap[(int)$wpCat]]);
            }
        }
        if ($withImages) {
            $have = $pdo->prepare('SELECT source_url FROM tc_product_images WHERE product_id = ? AND source_url IS NOT NULL');
            $have->execute([$pid]);
            $existing = array_flip($have->fetchAll(PDO::FETCH_COLUMN));
            $sort = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM tc_product_images WHERE product_id = ' . $pid)->fetchColumn();
            foreach ($parsed['images'] as $url) {
                if (isset($existing[$url])) {
                    continue;
                }
                $body = fetch_image($url);
                if ($body === '') {
                    $imgErrors++;
                    $log[] = "  ✗ fotka sa nedá stiahnuť: " . basename($url);
                    continue;
                }
                $tmp = tempnam(sys_get_temp_dir(), 'tci');
                file_put_contents($tmp, $body);
                $rel = store_image($tmp, $pid);
                @unlink($tmp);
                if ($rel) {
                    $pdo->prepare('INSERT INTO tc_product_images (product_id, path, source_url, sort_order) VALUES (?,?,?,?)')
                        ->execute([$pid, $rel, $url, $sort++]);
                } else {
                    $imgErrors++;
                }
            }
        }
        $log[] = "✓ $name";
    }
    return ['page' => $page, 'pages' => $totalPages, 'total' => $total, 'log' => $log, 'imgErrors' => $imgErrors];
}

/** Stiahne obrázok. Pri chybe skúsi https, opakuje pri 429 a nakoniec zmenšenú verziu z WP knižnice médií
 *  (niektoré originály na starom webe vracajú presmerovanie v slučke, ale ich zmenšeniny fungujú). */
class RateLimitException extends RuntimeException {}

function fetch_image(string $url): string
{
    usleep(700000); // šetrné tempo: max. cca 1 požiadavka za sekundu na starý web
    $url = preg_replace('#^http://#i', 'https://', $url);
    $try = function (string $u): string {
        for ($i = 0; $i < 3; $i++) {
            [$code, $headers, $body] = http_get($u, 40);
            if ($code === 200 && $body !== '' && strpos((string)($headers['content-type'] ?? 'image/'), 'image/') === 0) {
                return $body;
            }
            if ($code === 429) {
                throw new RateLimitException('Starý katalóg hlási „Too Many Requests“ (429).');
            }
            if ($code < 500) {
                return '';
            }
            sleep(2 + 3 * $i);
        }
        return '';
    };
    $body = $try($url);
    if ($body !== '') {
        return $body;
    }
    foreach (media_alternatives($url) as $alt) {
        $body = $try($alt);
        if ($body !== '') {
            return $body;
        }
    }
    return '';
}

/** Zoznam náhradných URL (zmenšeniny) toho istého súboru z WP REST API, od najväčšej. */
function media_alternatives(string $url): array
{
    $file = basename((string)parse_url($url, PHP_URL_PATH));
    $stem = preg_replace('/\.[a-z0-9]+$/i', '', $file);
    $search = preg_replace('/-scaled$/', '', $stem);
    try {
        [$items] = wp_api('/wp/v2/media', ['search' => $search, 'per_page' => 20]);
    } catch (Throwable $e) {
        if (strpos($e->getMessage(), '(429') !== false) {
            throw new RateLimitException('Starý katalóg hlási „Too Many Requests“ (429).');
        }
        return [];
    }
    $want = preg_replace('#^https?://#i', '', $url);
    $prefer = ['2048x2048' => 1, '1536x1536' => 2, 'large' => 3, 'medium_large' => 4, 'medium' => 5];
    $out = [];
    foreach ((array)$items as $m) {
        $src = preg_replace('#^https?://#i', '', (string)($m['source_url'] ?? ''));
        if ($src !== $want && basename($src) !== $file) {
            continue;
        }
        $sizes = (array)($m['media_details']['sizes'] ?? []);
        uksort($sizes, function ($a, $b) use ($sizes, $prefer) {
            $pa = $prefer[$a] ?? 9;
            $pb = $prefer[$b] ?? 9;
            return $pa !== $pb ? $pa <=> $pb : ((int)($sizes[$b]['width'] ?? 0) <=> (int)($sizes[$a]['width'] ?? 0));
        });
        foreach ($sizes as $name => $sz) {
            $u = preg_replace('#^http://#i', 'https://', (string)($sz['source_url'] ?? ''));
            if ($u !== '' && $name !== 'full' && basename($u) !== $file && !in_array($u, $out, true)) {
                $out[] = $u;
            }
        }
    }
    return array_slice($out, 0, 4);
}

function import_counts(): array
{
    $q = function ($sql) { return (int)db()->query($sql)->fetchColumn(); };
    return [
        'products' => $q('SELECT COUNT(*) FROM tc_products'),
        'categories' => $q('SELECT COUNT(*) FROM tc_categories'),
        'images' => $q('SELECT COUNT(*) FROM tc_product_images'),
        'noimg' => $q('SELECT COUNT(*) FROM tc_products p WHERE NOT EXISTS (SELECT 1 FROM tc_product_images i WHERE i.product_id = p.id)'),
    ];
}

// ---- AJAX ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step'])) {
    csrf_check();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(120);
    try {
        db_install();
        if ($_POST['step'] === 'counts') {
            echo json_encode(['ok' => true] + import_counts());
        } elseif ($_POST['step'] === 'categories') {
            echo json_encode(['ok' => true, 'categories' => import_categories()]);
        } else {
            $res = import_products_batch(max(1, (int)$_POST['page']), ($_POST['images'] ?? '1') === '1');
            setting_set('import_last', date('Y-m-d H:i:s'));
            echo json_encode(['ok' => true] + $res);
        }
    } catch (RateLimitException $ex) {
        echo json_encode(['ok' => false, 'rateLimited' => true, 'error' => $ex->getMessage()]);
    } catch (Throwable $ex) {
        if (strpos($ex->getMessage(), '(429') !== false) {
            echo json_encode(['ok' => false, 'rateLimited' => true, 'error' => 'Starý katalóg hlási „Too Many Requests“ (429).']);
            exit;
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $ex->getMessage()]);
    }
    exit;
}

$counts = import_counts();
admin_header('Import', 'import');
?>
<div class="head-row"><h1>Import zo starého katalógu</h1></div>
<div class="card">
  <p>Načíta všetky kategórie, podkategórie, produkty, popisy, ceny a fotky z <strong><?= e(import_source()) ?></strong>.
  Import môžete spustiť aj viackrát. Existujúce produkty sa len aktualizujú a fotky sa nesťahujú znova.
  Produkty, ktoré ste už upravili v admine, sa neprepíšu.</p>
  <p class="muted">Teraz v databáze: <span id="counts"><?= $counts['products'] ?> produktov, <?= $counts['categories'] ?> kategórií, <?= $counts['images'] ?> fotiek, bez fotky <?= $counts['noimg'] ?></span>.
  <?php if ($last = setting_get('import_last')): ?>Posledný import: <?= e($last) ?>.<?php endif; ?></p>
  <label class="check"><input type="checkbox" id="withImages" checked> Sťahovať aj fotky (trvá dlhšie, cca 15–30 minút)</label>
  <p><button class="btn primary" id="start">Spustiť import</button> <button class="btn" id="stop" disabled>Pozastaviť</button></p>
  <div class="progress"><div id="bar"></div></div>
  <p id="status" class="muted">Pripravené.</p>
  <pre id="log" class="log"></pre>
</div>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
let running = false;
const $ = id => document.getElementById(id);
function log(t){ const l=$('log'); l.textContent = t + "\n" + l.textContent.slice(0, 20000); }
async function call(data, tries = 3){
  const fd = new FormData(); fd.append('csrf', csrf); for (const k in data) fd.append(k, data[k]);
  for (let i = 1; i <= tries; i++) {
    let j;
    try { const r = await fetch('import.php', {method:'POST', body: fd}); j = await r.json(); if (j.ok) return j; throw new Error(j.error || r.status); }
    catch (e) { if ((j && j.rateLimited) || i === tries) { if (j && j.rateLimited) e.rateLimited = true; throw e; } log('Opakujem ('+e.message+')…'); await new Promise(r => setTimeout(r, 3000 * i)); }
  }
}
$('start').onclick = async () => {
  running = true; $('start').disabled = true; $('stop').disabled = false;
  const imgs = $('withImages').checked ? '1' : '0';
  let page = parseInt(localStorage.getItem('tcImportPage') || '1', 10);
  try {
    if (page === 1) { $('status').textContent = 'Načítavam kategórie…'; const c = await call({step:'categories'}); log('Kategórie: ' + c.categories); }
    let pages = 1, imgErr = 0;
    do {
      const r = await call({step:'products', page, images: imgs});
      pages = r.pages; imgErr += r.imgErrors;
      r.log.forEach(log);
      $('bar').style.width = Math.round(page / pages * 100) + '%';
      $('status').textContent = `Dávka ${page} z ${pages} (${r.total} produktov)` + (imgErr ? ` · nepodarené fotky: ${imgErr}` : '');
      page++; localStorage.setItem('tcImportPage', page);
      await new Promise(res => setTimeout(res, 1500)); // pauza medzi dávkami, aby sa starý web nepreťažil
    } while (running && page <= pages);
    if (page > pages) { localStorage.removeItem('tcImportPage'); $('status').textContent = 'Hotovo ✓ Import dokončený.' + (imgErr ? ` Nepodarené fotky: ${imgErr} (spustite import znova, doplní ich).` : ''); }
    else { $('status').textContent += ' · pozastavené, ďalšie spustenie pokračuje od dávky ' + page; }
    try { const c = await call({step:'counts'}); $('counts').textContent = `${c.products} produktov, ${c.categories} kategórií, ${c.images} fotiek, bez fotky ${c.noimg}`; } catch (e) {}
  } catch (e) { if (e.rateLimited) { $('status').textContent = 'Import zastavený: starý katalóg dočasne obmedzil prístup (429). Počkajte aspoň hodinu a spustite znova, pokračuje sa od dávky ' + page + '.'; } else $('status').textContent = 'Chyba: ' + e.message + ' – spustite znova, pokračuje sa od dávky ' + page + '.'; }
  running = false; $('start').disabled = false; $('stop').disabled = true;
};
$('stop').onclick = () => { running = false; $('stop').disabled = true; };
</script>
<?php admin_footer();
