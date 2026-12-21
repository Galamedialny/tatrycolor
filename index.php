<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';

$ready = false;
$tiles = [];
$featured = [];
$saleCount = 0;
try {
    if (db_installed()) {
        $ready = true;
        $rand = db_driver() === 'sqlite' ? 'RANDOM()' : 'RAND()';
        // hlavné kategórie + obrázok produktu z nich
        $imgSt = db()->prepare("SELECT i.path FROM tc_product_images i JOIN tc_product_categories pc ON pc.product_id = i.product_id JOIN tc_products p ON p.id = i.product_id AND p.active = 1
            WHERE pc.category_id IN (SELECT id FROM tc_categories WHERE id = ? OR parent_id = ?) ORDER BY i.sort_order, i.product_id LIMIT 1");
        foreach (nav_categories() as $c) {
            $imgSt->execute([$c['id'], $c['id']]);
            $path = $imgSt->fetchColumn();
            $count = (int)$c['total'];
            $tiles[] = $c + ['img' => $path ? TC_MEDIA_URL . '/' . $path : null, 'count' => $count];
        }
        $saleCount = (int)db()->query('SELECT COUNT(*) FROM tc_products WHERE active = 1 AND sale_price IS NOT NULL')->fetchColumn();
        $featured = db()->query("SELECT p.* FROM tc_products p WHERE p.active = 1 AND EXISTS (SELECT 1 FROM tc_product_images i WHERE i.product_id = p.id)
            ORDER BY (p.sale_price IS NOT NULL) DESC, $rand LIMIT 8")->fetchAll();
    }
} catch (Throwable $e) {
    $ready = false;
}

$slides = [
    ['/assets/images/art/fasada.jpg', 'Od roku 2006 • Poprad', 'Tatry Color – všetko pod jednou strechou <em>už 20 rokov!</em>', 'Miešacie centrum, farby a laky, pracovné odevy, prenájom plošín a lešenia, autolaky, dekoratívne omietky San Marco, drogéria, prenájom striekacieho zariadenia a maliarske práce.', ['Do katalógu', '/katalog'], ['Kontakt', '/kontakt']],
    ['/assets/images/art/slider03.jpg', 'Miešanie na počkanie', 'Miešacie <em>centrum</em>', 'Miešame až 12 000 odtieňov farieb, fasádne farby, mozaikové omietky, polyuretánové farby, oleje a vosky, syntetické farby a dekoratívne omietky na počkanie.', ['Interiérové farby', '/katalog/interierove-farby'], ['Kontakt', '/kontakt']],
    ['/assets/images/art/predajna-odevy-wide.jpg', 'Pracovné odevy • služby • San Marco', 'Pracovné odevy, služby a <em>San Marco</em>', 'Pracovné odevy od A po Z na poschodí, prenájom plošín a lešenia, prenájom striekacích zariadení a dekoratívne omietky SAN MARCO na počkanie + SHOWROOM.', ['Pracovné odevy', 'https://www.pracovneodevypoprad.sk/'], ['Naše služby', '/sluzby']],
];
if (promo_active()) {
    array_splice($slides, count($slides), 0, [
        ['/assets/images/akcie/zima2026/slide-1.jpg|/assets/images/akcie/zima2026/slide-1-m.jpg', 'Akcia do 31. 12. 2026', 'Zima plná <em>farieb</em>', 'Dulux, Remal, Stemal, Knauf, Het aj striekacia pištoľ Wagner za zimné ceny. Akcia platí do 31. 12. 2026.', ['Pozrieť akcie', '/akcie#farby'], ['Stiahnuť leták', '/assets/images/pdf/zlavy.pdf?v=zima26']],
        ['/assets/images/akcie/zima2026/slide-2.jpg|/assets/images/akcie/zima2026/slide-2-m.jpg', 'Pracovné odevy • akcia', 'Zimná výbava za <em>horúce ceny</em>', 'Zimné bundy, montérky a pracovná obuv CXS so zľavou. Akcia platí do 31. 12. 2026.', ['Pozrieť akcie', '/akcie#odevy'], ['Pracovné odevy', 'https://www.pracovneodevypoprad.sk/']],
    ]);
}

site_head('Tatry Color Poprad', 'Farby, laky, autolaky a miešanie farieb v Poprade. Katalóg viac ako 1500 produktov – farby, náradie, stavebná chémia a pracovné odevy.', '/', 'home');
?>
<section class="hero" aria-label="Novinky">
  <?php foreach ($slides as $i => $s): [$bg, $bgM] = array_pad(explode('|', $s[0]), 2, ''); ?>
  <div class="slide<?= $i === 0 ? ' on' : '' ?>" style="background-image:url('<?= e($bg) ?>')<?= $bgM ? ";--bg-m:url('" . e($bgM) . "')" : '' ?>"><div class="container"><div class="slide-txt">
    <span class="kick"><?= e($s[1]) ?></span>
    <?= $i === 0 ? '<h1>' . $s[2] . '</h1>' : '<h2>' . $s[2] . '</h2>' ?>
    <p><?= e($s[3]) ?></p>
    <a class="btn btn-amber" href="<?= e($s[4][1]) ?>"><?= e($s[4][0]) ?></a>
    <a class="btn btn-ghost" href="<?= e($s[5][1]) ?>"<?= strpos($s[5][1], 'http') === 0 ? ' target="_blank" rel="noopener"' : '' ?>><?= e($s[5][0]) ?></a>
  </div></div></div>
  <?php endforeach; ?>
  <button class="hero-arr l" aria-label="Predošlý"><?= icon('left') ?></button><button class="hero-arr r" aria-label="Ďalší"><?= icon('right') ?></button>
  <div class="hero-dots"><?php foreach ($slides as $i => $s): ?><button class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Snímka <?= $i + 1 ?>"></button><?php endforeach; ?></div>
</section>

<div class="container"><div class="usp">
  <div><?= icon('drop') ?><span><b>12 000 odtieňov</b><small>miešanie farieb a autolakov na počkanie</small></span></div>
  <div><?= icon('award') ?><span><b>Od roku 2006</b><small>najväčší predajca farieb pod Tatrami</small></span></div>
  <div><?= icon('chat') ?><span><b>Odborné poradenstvo</b><small>poradíme s výberom aj aplikáciou</small></span></div>
  <div><?= icon('truck') ?><span><b>Prenájom techniky</b><small>plošiny, lešenie, striekacie zariadenia</small></span></div>
</div></div>

<?php if ($tiles): ?>
<section class="sec"><div class="container">
  <div class="sec-head"><div><h2>Sortiment</h2><p>Vyberte si z <?= array_sum(array_column($tiles, 'count')) ?> produktov v <?= count($tiles) ?> kategóriách.</p></div><a class="btn btn-line" href="/katalog">Celý katalóg</a></div>
  <div class="cats">
    <?php foreach (array_slice($tiles, 0, 12) as $t): ?>
      <a class="ctile" href="/katalog/<?= e($t['slug']) ?>"><span class="ctile-img"><?php if ($t['img']): ?><img src="<?= e($t['img']) ?>" alt="<?= e($t['name']) ?>" loading="lazy"><?php else: ?><?= icon('drop') ?><?php endif; ?></span>
      <span class="ctile-b"><b><?= e($t['name']) ?></b><small><?= $t['count'] ?> produktov</small></span></a>
    <?php endforeach; ?>
  </div>
  <?php if (count($tiles) > 12): ?><p style="text-align:center;margin-top:26px"><a class="btn btn-amber" href="/katalog">Zobraziť všetkých <?= count($tiles) ?> kategórií</a></p><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="sec soft"><div class="container">
  <div class="sec-head"><div><h2><?= $saleCount ? 'Produkty v akcii' : 'Vybrané produkty' ?></h2><p>Ceny sú s DPH. Produkty kúpite v našej predajni v Poprade.</p></div><a class="btn btn-line" href="/katalog<?= $saleCount ? '?akcia=1' : '' ?>">Zobraziť viac</a></div>
  <div class="pgrid"><?php foreach ($featured as $p) { echo product_card($p); } ?></div>
</div></section>
<?php endif; ?>

<section class="sec"><div class="container promo promo-3">
  <a class="promo-card" href="/akcie#farby" style="background-image:url('/assets/images/art/predajna-farby.jpg')"><span class="tag">Zima 2026</span><div><h3>Zima plná farieb</h3><p>Interiérové farby, omietky a penetrácie v akcii do 31. 12. 2026.</p><span class="btn btn-amber">Pozrieť akcie</span></div></a>
  <a class="promo-card" href="/akcie#odevy" style="background-image:url('/assets/images/art/predajna-odevy.jpg')"><span class="tag">Zima 2026</span><div><h3>Zimná výbava</h3><p>Zimné bundy, montérky a obuv za horúce ceny do 31. 12. 2026.</p><span class="btn btn-amber">Pozrieť akcie</span></div></a>
  <a class="promo-card" href="https://www.facebook.com/sanmarcopoprad" target="_blank" rel="noopener" style="background-image:url('/assets/images/art/slider06.jpg')"><span class="tag">Novinka</span><div><h3>Showroom San Marco</h3><p>Otvorili sme nový showroom dekoratívnych omietok San Marco v Poprade.</p><span class="btn btn-amber">Viac na Facebooku</span></div></a>
</div></section>

<section class="sec soft"><div class="container">
  <div class="sec-head center"><h2>Naše služby</h2><p>Okrem predaja vám pomôžeme aj s realizáciou.</p></div>
  <div class="services">
    <div class="svc"><img src="/assets/images/art/maliarske2.jpg" alt="Maliarske práce" loading="lazy"><h3>Maliarske práce</h3><p>Maľovanie a striekanie AIRLESS – novostavby, domy, byty aj haly.</p><a class="more" href="/maliarske_prace">Viac informácií</a></div>
    <div class="svc"><img src="/assets/images/art/zateplovacie2.jpg" alt="Zatepľovacie systémy" loading="lazy"><h3>Zatepľovacie systémy</h3><p>Zateplenie a fasády s materiálmi JUB, Mapei, Cemix a Baumit.</p><a class="more" href="/zateplovacie_prace">Viac informácií</a></div>
    <div class="svc"><img src="/assets/images/striekacia_pistol/pistol2.jpg" alt="Prenájom techniky" loading="lazy"><h3>Prenájom techniky</h3><p>Plošiny od 100 € / deň, lešenie od 0,10 € / deň a Airless striekacie zariadenie Wagner.</p><a class="more" href="/sluzby">Viac informácií</a></div>
    <div class="svc"><img src="/assets/images/potlac/potlac2.jpg" alt="Reklamná potlač odevov" loading="lazy"><h3>Reklamná potlač odevov</h3><p>Logo vašej firmy na pracovných odevoch a reklamné polepy pre firmy.</p><a class="more" href="/reklamna_potlac">Viac informácií</a></div>
  </div>
</div></section>

<section class="parallax" style="background-image:url('/assets/images/art/slider04.jpg')"><div class="container">
  <h2>Namiešame vám presný odtieň na počkanie</h2>
  <p>Interiérové a fasádne farby DULUX a CAPAROL, autolaky Lesonal aj polyuretánové farby 2v1. Prineste vzorku a my sa postaráme o zvyšok.</p>
  <a class="btn btn-amber" href="/kontakt">Kde nás nájdete</a>
</div></section>

<section class="sec"><div class="container">
  <div class="sec-head"><h2>Novinky</h2></div>
  <div class="news">
    <a href="/katalog/natery-na-kov"><?= icon('drop') ?><b>Polyuretánové farby 2v1</b><span>Miešame polyuretánové farby (základ aj vrch) na počkanie.</span></a>
    <a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener"><?= icon('truck') ?><b>Prenájom plošín</b><span>Pracovné plošiny od 100 € / deň vrátane zaškolenia.</span></a>
    <a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener"><?= icon('grid') ?><b>Prenájom lešenia</b><span>Lešenie od 0,10 € / deň pre menšie aj veľké stavby.</span></a>
    <a href="https://www.pracovneodevypoprad.sk/" target="_blank" rel="noopener"><?= icon('tag') ?><b>Pracovné odevy</b><span>Zimné bundy, montérky, obuv, rukavice a ochranné pomôcky.</span></a>
  </div>
</div></section>

<section class="sec soft"><div class="container">
  <div class="sec-head center"><h2>Naši partneri</h2><p>Poskytujeme tie najkvalitnejšie produkty od najlepších značiek na svete.</p></div>
  <div class="brands"><div><img src="/assets/images/art/work03.jpg" alt="Dulux" title="Dulux" loading="lazy"></div><div><img src="/assets/images/art/work07.jpg" alt="Caparol" title="Caparol" loading="lazy"></div><div><img src="/assets/images/art/workx.jpg" alt="Xyladecor" title="Xyladecor" loading="lazy"></div><div><img src="/assets/images/art/work09.jpg" alt="Osmo" title="Osmo" loading="lazy"></div><div><img src="/assets/images/art/g1.jpg" alt="Graco" title="Graco" loading="lazy"></div><div><img src="/assets/images/art/g2.jpg" alt="Luxol" title="Luxol" loading="lazy"></div><div><img src="/assets/images/art/work10.jpg" alt="Hammerite" title="Hammerite" loading="lazy"></div><div><img src="/assets/images/art/work221.jpg" alt="Kana" title="Kana" loading="lazy"></div><div><img src="/assets/images/art/work222.jpg" alt="San Marco" title="San Marco" loading="lazy"></div><div><img src="/assets/images/art/work13.jpg" alt="Soudal" title="Soudal" loading="lazy"></div><div><img src="/assets/images/art/brand-alkyton.jpg?v=3" alt="Alkyton" title="Alkyton" loading="lazy"></div><div><img src="/assets/images/art/brand-chemolak.jpg?v=3" alt="Chemolak" title="Chemolak" loading="lazy"></div><div><img src="/assets/images/art/brand-eksil.jpg?v=3" alt="Eksil" title="Eksil" loading="lazy"></div><div><img src="/assets/images/art/brand-wagner.jpg?v=3" alt="Wagner Professionals" title="Wagner Professionals" loading="lazy"></div></div>
  <div class="sec-head center partners-head"><h3>Spolupracujeme</h3></div>
  <div class="brands partners"><a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener"><img src="/assets/images/partneri/p1.jpg" alt="Plošiny Poprad Tatry" title="Plošiny Poprad Tatry" loading="lazy"></a><a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener"><img src="/assets/images/partneri/p2.jpg" alt="Lešenie Poprad" title="Lešenie Poprad" loading="lazy"></a><a href="https://www.pracovneodevypoprad.sk/" target="_blank" rel="noopener"><img src="/assets/images/partneri/p3.jpg" alt="Pracovné odevy Poprad" title="Pracovné odevy Poprad" loading="lazy"></a><a href="https://www.galamedia.sk/" target="_blank" rel="noopener"><img src="/assets/images/partneri/p4.jpg" alt="Galamedia – reklamná agentúra" title="Galamedia – reklamná agentúra" loading="lazy"></a></div>
</div></section>

<section class="sec"><div class="container visit">
  <div class="visit-card"><h2>Navštívte nás</h2>
    <p><?= icon('pin') ?> <?= SITE_ADDRESS ?></p>
    <p><?= icon('phone') ?> <a href="tel:<?= SITE_PHONE_TEL ?>"><?= SITE_PHONE ?></a></p>
    <p><?= icon('mail') ?> <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a></p>
    <?php foreach (SITE_HOURS as $h): ?><p><?= icon('clock') ?> <span><b><?= e($h[0]) ?>:</b> <?= e($h[1]) ?>, <?= e($h[2]) ?></span></p><?php endforeach; ?>
    <p style="margin-top:20px"><a class="btn btn-amber" href="https://www.google.com/maps/dir/?api=1&destination=Hrani%C4%8Dn%C3%A1+4715+Poprad" target="_blank" rel="noopener">Navigovať</a></p>
  </div>
  <iframe class="map" src="https://www.google.com/maps?q=Hrani%C4%8Dn%C3%A1%204715%20Poprad&output=embed" loading="lazy" title="Mapa – Tatry Color"></iframe>
</div></section>
<?php site_foot();
