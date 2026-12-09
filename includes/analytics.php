<?php
declare(strict_types=1);
// Meranie návštevnosti: Google Tag Manager na webe + čítanie reportov z GA4 (Google Analytics Data API) pre admin.

require_once __DIR__ . '/db.php';

const TC_GTM_ID = 'GTM-MWSWJCTH';
const TC_GA4_MEASUREMENT_ID = 'G-F6LDGTLV2Q';
const TC_GA4_PROPERTY_ID = '568548527';
const TC_GA4_SERVICE_ACCOUNT = 'tatrycolor-ga4-reader@tatry-color-analytics.iam.gserviceaccount.com';
const TC_GA4_CACHE_TTL = 3600;

/** Meranie beží len na ostrom webe (nie na skúšobnej verzii /novy ani lokálne). */
function tracking_enabled(): bool
{
    if (base_url() !== '') {
        return false;
    }
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    return $host === '' || strpos($host, 'tatrycolor.com') !== false;
}

/** Kód do <head>: predvolený súhlas (Consent Mode v2) + Google Tag Manager. */
function tracking_head(): string
{
    if (!tracking_enabled()) {
        return '';
    }
    $id = TC_GTM_ID;
    return <<<HTML
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
(function(){var c=null;try{c=localStorage.getItem('tc_consent');}catch(e){}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:c==='granted'?'granted':'denied',wait_for_update:500});})();
</script>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','$id');</script>

HTML;
}

/** Kód hneď za <body>: noscript GTM. */
function tracking_body(): string
{
    if (!tracking_enabled()) {
        return '';
    }
    return '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . TC_GTM_ID . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
}

/** Lišta so súhlasom s analytickými cookies (pred </body>). */
function consent_banner(): string
{
    if (!tracking_enabled()) {
        return '';
    }
    return <<<HTML
<div class="consent" id="tcConsent" hidden role="dialog" aria-label="Súhlas s cookies">
  <p>Na meranie návštevnosti používame analytické cookies (Google Analytics). Pomáhajú nám zlepšovať web. Súhlas môžete kedykoľvek zmeniť.</p>
  <div class="consent-btns"><button type="button" class="btn btn-line" data-c="denied">Odmietnuť</button><button type="button" class="btn btn-amber" data-c="granted">Súhlasím</button></div>
</div>
<script>
(function(){var b=document.getElementById('tcConsent'),c=null;try{c=localStorage.getItem('tc_consent');}catch(e){}
if(!c){b.hidden=false;}
b.addEventListener('click',function(e){var v=e.target&&e.target.getAttribute('data-c');if(!v)return;try{localStorage.setItem('tc_consent',v);}catch(x){}
gtag('consent','update',{analytics_storage:v});b.hidden=true;});
window.tcConsentReset=function(){try{localStorage.removeItem('tc_consent');}catch(x){}b.hidden=false;};})();
</script>

HTML;
}

/** dataLayer udalosť view_item pre detail produktu (GA4 e-commerce formát). */
function tracking_view_item(array $p, ?array $cat, $price): string
{
    if (!tracking_enabled()) {
        return '';
    }
    $item = ['item_id' => (string)$p['id'], 'item_name' => (string)$p['name']];
    if ($cat) {
        $item['item_category'] = (string)$cat['name'];
    }
    $ecommerce = ['currency' => 'EUR', 'items' => [$item]];
    if ($price !== null) {
        $item['price'] = round((float)$price, 2);
        $ecommerce['value'] = $item['price'];
        $ecommerce['items'] = [$item];
    }
    $json = json_encode(['event' => 'view_item', 'ecommerce' => $ecommerce], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    return '<script>window.dataLayer=window.dataLayer||[];dataLayer.push({ecommerce:null});dataLayer.push(' . $json . ');</script>' . "\n";
}

/* ---------------- GA4 Data API ---------------- */

/** Uložený kľúč servisného účtu (JSON) alebo null. */
function ga4_credentials(): ?array
{
    try {
        $raw = setting_get('ga4_sa_json');
    } catch (Throwable $e) {
        return null;
    }
    $j = $raw ? json_decode($raw, true) : null;
    return is_array($j) && !empty($j['client_email']) && !empty($j['private_key']) ? $j : null;
}

function ga4_configured(): bool
{
    return ga4_credentials() !== null;
}

function ga4_http(string $url, string $body, array $headers): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) {
            throw new RuntimeException('Spojenie s Googlom zlyhalo: ' . $err);
        }
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => 20, 'ignore_errors' => true]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res === false) {
            throw new RuntimeException('Spojenie s Googlom zlyhalo.');
        }
        $code = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) {
                $code = (int)$m[1];
            }
        }
    }
    $json = json_decode((string)$res, true);
    if ($code < 200 || $code >= 300) {
        $msg = is_array($json) ? ($json['error']['message'] ?? $json['error_description'] ?? $json['error'] ?? '') : '';
        throw new RuntimeException('Google API vrátilo chybu ' . $code . ($msg ? ': ' . (is_string($msg) ? $msg : json_encode($msg)) : ''));
    }
    return is_array($json) ? $json : [];
}

function ga4_b64(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

/** Prístupový token pre servisný účet (JWT → OAuth), drží sa v cache ~55 minút. */
function ga4_token(?array $cred = null, bool $useCache = true): string
{
    $cred = $cred ?? ga4_credentials();
    if (!$cred) {
        throw new RuntimeException('GA4 nie je pripojené – chýba kľúč servisného účtu.');
    }
    if ($useCache) {
        $cached = json_decode((string)setting_get('ga4_token'), true);
        if (is_array($cached) && ($cached['exp'] ?? 0) > time() + 60 && ($cached['email'] ?? '') === $cred['client_email']) {
            return (string)$cached['token'];
        }
    }
    if (!function_exists('openssl_sign')) {
        throw new RuntimeException('Na serveri chýba PHP rozšírenie OpenSSL.');
    }
    $now = time();
    $jwt = ga4_b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . ga4_b64(json_encode([
        'iss' => $cred['client_email'],
        'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]));
    $key = openssl_pkey_get_private($cred['private_key']);
    if (!$key || !openssl_sign($jwt, $sig, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Kľúč servisného účtu sa nedá použiť (neplatný private_key).');
    }
    $jwt .= '.' . ga4_b64($sig);
    $res = ga4_http('https://oauth2.googleapis.com/token', http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
    ]), ['Content-Type: application/x-www-form-urlencoded']);
    if (empty($res['access_token'])) {
        throw new RuntimeException('Google nevydal prístupový token.');
    }
    if ($useCache) {
        setting_set('ga4_token', json_encode(['token' => $res['access_token'], 'exp' => $now + (int)($res['expires_in'] ?? 3600), 'email' => $cred['client_email']]));
    }
    return (string)$res['access_token'];
}

/**
 * Spustí GA4 report (properties/{id}:runReport). Výsledok vráti ako zoznam riadkov
 * [['dim' => [...], 'met' => [...]], ...] a súčty v 'totals'. Výsledky sa hodinu držia v cache.
 */
function ga4_report(array $request, int $ttl = TC_GA4_CACHE_TTL): array
{
    $cacheKey = 'ga4_cache_' . md5(TC_GA4_PROPERTY_ID . json_encode($request));
    if ($ttl > 0) {
        $c = json_decode((string)setting_get($cacheKey), true);
        if (is_array($c) && ($c['t'] ?? 0) > time() - $ttl) {
            return $c['data'];
        }
    }
    $res = ga4_http(
        'https://analyticsdata.googleapis.com/v1beta/properties/' . TC_GA4_PROPERTY_ID . ':runReport',
        json_encode($request),
        ['Content-Type: application/json', 'Authorization: Bearer ' . ga4_token()]
    );
    $rows = [];
    foreach ($res['rows'] ?? [] as $r) {
        $rows[] = [
            'dim' => array_map(fn($v) => (string)($v['value'] ?? ''), $r['dimensionValues'] ?? []),
            'met' => array_map(fn($v) => (float)($v['value'] ?? 0), $r['metricValues'] ?? []),
        ];
    }
    $totals = [];
    foreach ($res['totals'][0]['metricValues'] ?? [] as $v) {
        $totals[] = (float)($v['value'] ?? 0);
    }
    $data = ['rows' => $rows, 'totals' => $totals, 'rowCount' => (int)($res['rowCount'] ?? count($rows))];
    if ($ttl > 0) {
        setting_set($cacheKey, json_encode(['t' => time(), 'data' => $data]));
    }
    return $data;
}

/** Vymaže uložené výsledky reportov (pri zmene kľúča alebo na požiadanie). */
function ga4_clear_cache(): void
{
    db()->exec("DELETE FROM tc_settings WHERE name LIKE 'ga4_cache_%' OR name = 'ga4_token'");
}

function ga4_range(int $days): array
{
    return [['startDate' => ($days - 1) . 'daysAgo', 'endDate' => 'today']];
}

/** Zobrazenia produktových stránok za obdobie: ['slug' => views, ...]. */
function ga4_product_views(int $days = 28): array
{
    $r = ga4_report([
        'dateRanges' => ga4_range($days),
        'dimensions' => [['name' => 'pagePath']],
        'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
        'dimensionFilter' => ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'BEGINS_WITH', 'value' => '/produkt/']]],
        'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
        'limit' => 5000,
    ]);
    $out = [];
    foreach ($r['rows'] as $row) {
        $slug = trim(substr($row['dim'][0], strlen('/produkt/')), '/');
        if ($slug === '') {
            continue;
        }
        $out[$slug]['views'] = ($out[$slug]['views'] ?? 0) + (int)$row['met'][0];
        $out[$slug]['users'] = ($out[$slug]['users'] ?? 0) + (int)$row['met'][1];
    }
    uasort($out, fn($a, $b) => $b['views'] <=> $a['views']);
    return $out;
}

function fmt_num($n): string
{
    return number_format((float)$n, 0, ',', ' ');
}

function fmt_duration(float $sec): string
{
    $sec = (int)round($sec);
    return intdiv($sec, 60) . ' min ' . str_pad((string)($sec % 60), 2, '0', STR_PAD_LEFT) . ' s';
}

/** Denné zobrazenia jednej produktovej stránky za posledných 90 dní: ['Ymd' => ['views'=>, 'users'=>]]. */
function ga4_product_daily(string $slug): array
{
    $r = ga4_report([
        'dateRanges' => ga4_range(90),
        'dimensions' => [['name' => 'date']],
        'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
        'dimensionFilter' => ['filter' => ['fieldName' => 'pagePath', 'inListFilter' => ['values' => ['/produkt/' . $slug, '/produkt/' . $slug . '/']]]],
        'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
        'limit' => 100,
    ]);
    $out = [];
    foreach ($r['rows'] as $row) {
        $out[$row['dim'][0]] = ['views' => (int)$row['met'][0], 'users' => (int)$row['met'][1]];
    }
    return $out;
}

/** Súčet zobrazení za posledných N dní z denných dát. */
function sum_days(array $daily, int $days, string $key = 'views'): int
{
    $from = date('Ymd', strtotime('-' . ($days - 1) . ' days'));
    $sum = 0;
    foreach ($daily as $d => $v) {
        if ((string)$d >= $from) {
            $sum += $v[$key];
        }
    }
    return $sum;
}
