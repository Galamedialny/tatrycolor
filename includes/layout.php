<?php
declare(strict_types=1);
// Spoločný vzhľad webu: hlavička, menu, pätička a karta produktu.

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/analytics.php';

const SITE_PHONE = '+421 910 666 632';
const SITE_PHONE_TEL = '+421910666632';
const SITE_WHATSAPP = '421910666632';
const SITE_EMAIL = 'info@tatrycolor.com';
const SITE_ADDRESS = 'Hraničná 4715, 058 01 Poprad';
const SITE_HOURS = [
    ['Otváracie hodiny', 'Po – Pi 7:00 – 17:00', 'So 8:00 – 12:00'],
];
const SITE_FACEBOOK = 'https://www.facebook.com/pracovneodevypp';
// Aktuálna zimná akcia (plagáty v assets/images/akcie/zima2026). Po tomto dni sa
// akciové bannery na úvodnej stránke a lišta v hlavičke samé skryjú.
const PROMO_UNTIL = '2026-12-31';
function promo_active(): bool
{
    return date('Y-m-d') <= PROMO_UNTIL;
}
const SITE_INSTAGRAM = 'https://www.instagram.com/tatrycolor_poprad/';
// Otváracie hodiny počas sviatkov (lišta úplne hore nad menu). Obdobie sa zobrazí,
// kým neskončí; po poslednom dni sa celá lišta sama skryje.
const HOLIDAY_HOURS = [
    ['2026-12-21', '2026-12-23', '21. – 23. 12.', '7:00 – 17:00'],
    ['2026-12-24', '2026-12-27', '24. – 27. 12.', 'zatvorené'],
    ['2026-12-28', '2026-12-30', '28. – 30. 12.', '8:00 – 14:00'],
    ['2026-12-31', '2027-01-03', '31. 12. – 3. 1.', 'zatvorené'],
    ['2027-01-04', '2027-01-06', '4. – 6. 1.', 'zatvorené (inventúra)'],
    ['2027-01-07', '2027-01-07', 'od 7. 1. 2027', '7:00 – 17:00'],
];
function holiday_bar(): string
{
    $today = date('Y-m-d');
    $items = '';
    foreach (HOLIDAY_HOURS as [$from, $to, $label, $hours]) {
        if ($today > $to) continue;
        $cls = 'hb-i' . ($today >= $from ? ' now' : '') . (strpos($hours, 'zatvor') === 0 ? ' closed' : '');
        $items .= '<li class="' . $cls . '"><b>' . $label . '</b> ' . $hours . '</li>';
    }
    if ($items === '') return '';
    return '<div class="holiday-bar"><div class="container hb-in"><strong class="hb-t">🎄 Otváracie hodiny počas sviatkov</strong><ul>' . $items . '</ul></div></div>';
}

ob_start('tc_output_base_filter');

function icon(string $name): string
{
    $p = [
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'chev' => '<path d="m6 9 6 6 6-6"/>',
        'right' => '<path d="m9 18 6-6-6-6"/>',
        'left' => '<path d="m15 18-6-6 6-6"/>',
        'drop' => '<path d="M12 2.7s7 7.4 7 12.3a7 7 0 0 1-14 0c0-4.9 7-12.3 7-12.3z"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13 17 22l-5-3-5 3 1.5-9"/>',
        'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'truck' => '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'fb' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'ig' => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>',
        'wa' => '<path d="M3 21l1.7-5A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Hlavné kategórie katalógu pre menu (ak databáza ešte nie je pripravená, vráti prázdne pole). */
function nav_categories(): array
{
    static $cats = null;
    if ($cats === null) {
        try {
            $cats = db_installed() ? category_tree() : [];
        } catch (Throwable $e) {
            $cats = [];
        }
    }
    return $cats;
}

function site_head(string $title, string $description = '', string $canonical = '', string $bodyClass = ''): void
{
    $cats = nav_categories();
    $q = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
    ?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<?= tracking_head() ?>
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (base_url() !== ''): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<title><?= e($title) ?><?= $title !== 'Tatry Color Poprad' ? ' | Tatry Color Poprad' : '' ?></title>
<meta name="description" content="<?= e($description ?: 'Farby, laky, autolaky, miešanie farieb, náradie, stavebná chémia a pracovné odevy v Poprade.') ?>">
<?php if ($canonical !== ''): ?><link rel="canonical" href="https://www.tatrycolor.com<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:type" content="website"><meta property="og:image" content="https://www.tatrycolor.com/assets/images/logo-current.jpg">
<link rel="icon" href="/assets/images/favicon.svg?v=2" type="image/svg+xml"><link rel="icon" href="/ico/favicon.png?v=2" sizes="32x32"><link rel="apple-touch-icon" href="/ico/apple-touch-icon.png?v=2"><meta name="theme-color" content="#22254a">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Roboto:wght@500;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/site.css?v=16">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"PaintStore","name":"Tatry Color","image":"https://www.tatrycolor.com/assets/images/logo-current.jpg","address":{"@type":"PostalAddress","streetAddress":"Hraničná 4715","postalCode":"058 01","addressLocality":"Poprad","addressCountry":"SK"},"telephone":"<?= SITE_PHONE ?>","email":"<?= SITE_EMAIL ?>","url":"https://www.tatrycolor.com/"}</script>
</head>
<body class="<?= e($bodyClass) ?>">
<?= tracking_body() ?>
<?= holiday_bar() ?>
<div class="topbar"><div class="container topbar-in">
  <div class="tb-social"><a href="<?= SITE_FACEBOOK ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= icon('fb') ?></a><a href="<?= SITE_INSTAGRAM ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon('ig') ?></a></div>
  <?php if (promo_active()): ?><a class="tb-promo" href="/akcie">❄ Zimné akcie do 31. 12. 2026 →</a><?php endif; ?>
  <div class="tb-info"><span><?= icon('pin') ?> <?= SITE_ADDRESS ?></span><a href="tel:<?= SITE_PHONE_TEL ?>"><?= icon('phone') ?> <?= SITE_PHONE ?></a><a href="mailto:<?= SITE_EMAIL ?>"><?= icon('mail') ?> <?= SITE_EMAIL ?></a></div>
</div></div>
<header class="header">
  <div class="container header-in">
    <a class="logo" href="/" aria-label="Tatry Color – domov"><img src="/assets/images/logo-tc-white.png" alt="Tatry Color – všetko pod jednou strechou" width="151" height="70"></a>
    <nav class="nav" id="nav" aria-label="Hlavné menu">
      <a href="/">Domov</a>
      <div class="dd mega"><a href="/katalog" class="dd-t">Sortiment <?= icon('chev') ?></a>
        <div class="dd-m"><div class="mega-in">
          <?php foreach ($cats as $c): ?><a href="/katalog/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
          <?php if (!$cats): ?><a href="/katalog">Katalóg produktov</a><?php endif; ?>
          <a class="all" href="/katalog">Celý katalóg →</a>
        </div></div></div>
      <div class="dd"><a href="/sluzby" class="dd-t">Služby <?= icon('chev') ?></a>
        <div class="dd-m"><a href="/maliarske_prace">Maliarske práce</a><a href="/zateplovacie_prace">Zatepľovacie systémy</a><a href="/striekaca_pistol">Prenájom striekacej pištole</a><a href="/reklamna_potlac">Reklamná potlač odevov</a><a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener">Prenájom plošín ↗</a><a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener">Prenájom lešenia ↗</a></div></div>
      <a href="/akcie" class="hot">Akcie</a>
      <div class="dd"><a href="/onas" class="dd-t">O nás <?= icon('chev') ?></a>
        <div class="dd-m"><a href="/onas">Kto sme</a><a href="/color_majster">Vernostný program Color Majster</a><a href="/galeria">Galéria</a><a href="/eventy">Eventy</a><a href="/videa">Aplikačné videá</a><a href="/konferencie">Konferencie</a></div></div>
      <div class="dd"><a href="/faq" class="dd-t">Poradenstvo <?= icon('chev') ?></a>
        <div class="dd-m"><a href="/faq">Časté otázky</a><a href="https://www.farby.sk/sluzby/aplikacia-farby-so-sebou/" target="_blank" rel="noopener">Aplikácia Farby so sebou ↗</a><a href="http://www.duluxmaliar.sk/vypocet-plochy-stien-stropov" target="_blank" rel="noopener">Výpočet spotreby farby ↗</a></div></div>
      <a href="/kontakt">Kontakt</a>
    </nav>
    <div class="h-actions">
      <form class="h-search" action="/katalog" method="get" role="search"><input name="q" value="<?= e($q) ?>" placeholder="Hľadať produkt…" aria-label="Hľadať produkt"><button aria-label="Hľadať"><?= icon('search') ?></button></form>
      <a class="btn btn-amber h-cat" href="/katalog"><?= icon('grid') ?> Katalóg</a>
      <button class="burger" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<main>
<?php
}

function page_banner(string $title, array $crumbs = [], string $image = '/assets/images/art/fasada.jpg', string $sub = ''): void
{
    ?><section class="banner" style="background-image:linear-gradient(rgba(20,23,52,.72),rgba(20,23,52,.72)),url('<?= e($image) ?>')">
  <div class="container"><h1><?= e($title) ?></h1><?php if ($sub): ?><p><?= e($sub) ?></p><?php endif; ?>
  <nav class="crumbs" aria-label="Omrvinky"><a href="/">Domov</a><?php foreach ($crumbs as $label => $href): ?> <span>/</span> <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><b><?= e($label) ?></b><?php endif; ?><?php endforeach; ?></nav></div>
</section>
<?php
}

function product_card(array $p): string
{
    $img = product_main_image($p);
    $sale = ($p['sale_price'] ?? null) !== null && $p['price'] !== null && (float)$p['sale_price'] < (float)$p['price'];
    $h = '<a class="pcard" href="/produkt/' . e($p['slug']) . '">';
    $h .= '<span class="pcard-img">' . ($sale ? '<span class="badge">Akcia</span>' : '');
    $h .= $img ? '<img src="' . e($img) . '" alt="' . e($p['name']) . '" loading="lazy">' : '<span class="noimg">' . icon('drop') . '</span>';
    $h .= '</span><span class="pcard-body"><span class="pcard-name">' . e($p['name']) . '</span>';
    $h .= '<span class="pcard-price">' . price_html($p) . (!empty($p['price_note']) ? ' <small>' . e($p['price_note']) . '</small>' : '') . '</span></span></a>';
    return $h;
}

function site_foot(): void
{
    $cats = array_slice(nav_categories(), 0, 8);
    ?>
</main>
<section class="cta-band"><div class="container cta-in">
  <div><h2>Potrebujete poradiť alebo namiešať farbu?</h2><p>Zavolajte nám alebo sa zastavte v predajni. Odtieň vám namiešame na počkanie.</p></div>
  <div class="cta-btns"><a class="btn btn-amber" href="tel:<?= SITE_PHONE_TEL ?>"><?= icon('phone') ?> Zavolajte nám</a></div>
</div></section>
<footer class="footer">
  <div class="container footer-in">
    <div class="f-col f-brand"><a class="logo" href="/"><img src="/assets/images/logo-tc-white.png" alt="Tatry Color" width="194" height="90"></a>
      <p>Predajňa farieb, lakov a autolakov v Poprade od roku 2006. Miešanie tisícov odtieňov na počkanie, náradie, stavebná chémia a pracovné odevy pod jednou strechou.</p>
      <div class="f-social"><a href="<?= SITE_FACEBOOK ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= icon('fb') ?></a><a href="<?= SITE_INSTAGRAM ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon('ig') ?></a></div></div>
    <div class="f-col"><h3>Sortiment</h3><?php foreach ($cats as $c): ?><a href="/katalog/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?><a href="/katalog"><b>Celý katalóg →</b></a></div>
    <div class="f-col"><h3>Informácie</h3><a href="/onas">O nás</a><a href="/akcie">Akcie a zľavy</a><a href="/color_majster">Vernostný program Color Majster</a><a href="/maliarske_prace">Maliarske práce</a><a href="/zateplovacie_prace">Zatepľovacie systémy</a><a href="/striekaca_pistol">Prenájom striekacej pištole</a><a href="/reklamna_potlac">Reklamná potlač odevov</a><a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener">Prenájom plošín</a><a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener">Prenájom lešenia</a><a href="https://www.pracovneodevypoprad.sk/" target="_blank" rel="noopener">Pracovné odevy Poprad</a><a href="/galeria">Galéria</a><a href="/faq">Časté otázky</a><?php if (tracking_enabled()): ?><a href="#" onclick="window.tcConsentReset&&tcConsentReset();return false">Nastavenia cookies</a><?php endif; ?></div>
    <div class="f-col"><h3>Kontakt</h3>
      <p><?= icon('pin') ?> <?= SITE_ADDRESS ?></p>
      <p><?= icon('phone') ?> <a href="tel:<?= SITE_PHONE_TEL ?>"><?= SITE_PHONE ?></a></p>
      <p><?= icon('mail') ?> <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a></p>
      <?php foreach (SITE_HOURS as $h): ?><p class="hours"><?= icon('clock') ?> <span><b><?= e($h[0]) ?></b><br><?= e($h[1]) ?>, <?= e($h[2]) ?></span></p><?php endforeach; ?>
    </div>
  </div>
  <div class="copy"><div class="container">© <?= date('Y') ?> Tatry Color s.r.o. · Web vytvorila mediálna agentúra <a href="https://www.galamedia.sk/" target="_blank" rel="noopener">GALA MEDIA</a></div></div>
</footer>
<a class="wa-float" href="https://wa.me/<?= SITE_WHATSAPP ?>" target="_blank" rel="noopener" aria-label="Napíšte nám na WhatsApp"><?= icon('wa') ?><span>Napíšte nám</span></a>
<?= consent_banner() ?>
<script src="/assets/js/site.js?v=3" defer></script>
</body>
</html>
<?php
}
