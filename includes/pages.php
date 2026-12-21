<?php
// Obsah informačných stránok. Texty sú prevzaté zo starého webu a upravené.
// 'gallery' = priečinky s fotkami (assets/images/...), 'match' = filter názvov súborov.

return [
    'onas' => [
        'title' => 'O nás',
        'sub' => 'Predajňa farieb a lakov pod Tatrami od roku 2006',
        'image' => '/assets/images/art/office01.jpg',
        'body' => '
<h2>Tatry Color – farby, laky Poprad</h2>
<p>Spoločnosť <strong>Tatry Color s.r.o.</strong> bola založená v roku 2006 a patríme medzi najväčších predajcov farieb a lakov v podtatranskom regióne. Venujeme sa predaju kompletného sortimentu farieb a lakov, maliarskych potrieb, autolakov, pracovných odevov a drogérie.</p>
<p>V oblasti interiérových a fasádnych farieb a fasádnych omietok vám dokážeme namiešať až <strong>14 000 odtieňov</strong> značiek DULUX a CAPAROL. Tónovanie farieb aj autolakov robíme tónovacími systémami na počkanie.</p>
<p>V ponuke služieb nájdete aj prenájom plošín a lešenia, realizáciu zatepľovacích systémov a maliarske práce.</p>
<h3>Prečo nakupovať u nás</h3>
<ul><li><strong>Kvalitné služby</strong> – aj preto sme najsilnejšia prevádzka v Poprade.</li><li><strong>Profesionálny prístup</strong> – zanietený tím ľudí, ktorí sú tu pre vás.</li><li><strong>Spokojný zákazník</strong> – nás stále odporučí.</li></ul>
<p>Vďaka dlhoročnému pôsobeniu pod Tatrami sme vybudovali veľké centrum FARBY LAKY POPRAD. Neváhajte nás kontaktovať.</p>
<div class="people"><div><b>Juraj Valigurský</b>konateľ<br><a href="tel:+421917346805">+421 917 346 805</a></div><div><b>Igor Valigurský</b>konateľ<br><a href="tel:+421948178228">+421 948 178 228</a></div></div>',
        'gallery' => ['art' => '~^office0\d~'],
    ],
    'kontakt' => [
        'title' => 'Kontakt',
        'sub' => 'Navštívte nás na Hraničnej ulici v Poprade',
        'image' => '/assets/images/art/office02.jpg',
        'body' => '
<h2>Tatry Color s.r.o.</h2>
<p>Hraničná 4715, 058 01 Poprad<br>IČO: 367 22 952<br>IČ DPH: SK2022303998</p>
<h3>Zodpovedné osoby</h3>
<div class="people"><div><b>Juraj Valigurský</b>konateľ<br><a href="tel:+421917346805">+421 917 346 805</a></div><div><b>Igor Valigurský</b>konateľ<br><a href="tel:+421948178228">+421 948 178 228</a></div></div>
<h3>Služby, ktoré ponúkame</h3>
<ul><li>Miešanie interiérových a fasádnych farieb a autolakov na počkanie</li><li><a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener">Prenájom plošín</a></li><li><a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener">Prenájom lešenia</a></li><li>Prenájom kontajnerov</li><li><a href="/striekaca_pistol">Prenájom striekacej pištole</a></li></ul>
<iframe class="map" style="height:380px;margin-top:20px" src="https://www.google.com/maps?q=Hrani%C4%8Dn%C3%A1%204715%20Poprad&output=embed" loading="lazy" title="Mapa"></iframe>',
    ],
    'akcie' => [
        'title' => 'Akcie a zľavy',
        'sub' => 'Aktuálny akciový leták Tatry Color',
        'image' => '/assets/images/art/slider03.jpg',
        'body' => '
<h2>Zľavy v Tatry Colore – Zima 2026</h2>
<p>Pozrite si aktuálne zľavy na farby, laky a príslušenstvo. Akcie platia do vypredania zásob. Akciové produkty nájdete aj v <a href="/katalog?akcia=1"><strong>katalógu pod filtrom Akcia</strong></a>.</p>
<p><a class="btn btn-amber" href="/assets/images/pdf/zlavy.pdf" target="_blank">Stiahnuť leták (PDF)</a></p>
<div class="pdfbox"><object data="/assets/images/pdf/zlavy.pdf" type="application/pdf"><p>PDF sa nepodarilo zobraziť. <a href="/assets/images/pdf/zlavy.pdf">Stiahnuť akciový leták</a></p></object></div>',
        'wide' => true,
    ],
    'faq' => [
        'title' => 'Časté otázky',
        'sub' => 'Odpovede na najčastejšie otázky k farbám, lakom a prenájmu',
        'image' => '/assets/images/art/service01.jpg',
        'faq' => [
            ['Prenájom plošín – základné pravidlá', 'Pri zvažovaní výškových prác treba dbať na svoju bezpečnosť. Plošina je ideálne riešenie, ako rýchlo, pohodlne a bezpečne vykonať výškové práce – orezávanie stromov, opravy striech a odkvapových systémov, natieranie fasád a podobne. Skôr než nás oslovíte, odporúčame miesto obhliadnuť, aby bol dostatočný pracovný priestor, vhodná šírka vstupného otvoru a overené možnosti dosahu plošiny.'],
            ['Prenájom plošín – cena prenájmu a doba', 'Cena prenájmu plošín závisí od dĺžky prenájmu. Základné ceny bez DPH sú od 100 € / deň pre INREKA IP 9-2 a od 120 € / deň pre INREKA IP 14-3. Pri prenájme na 3 a viac dní sú ceny o 10 až 50 % nižšie podľa dohody. Odporúčame rezervovať plošinu minimálne týždeň vopred telefonicky alebo e-mailom. Pri prenájme vás zaškolíme na obsluhu plošiny alebo zabezpečíme obsluhu za dohodnutú cenu.'],
            ['Prenájom plošín – doprava a dovoz', 'Ak nemáte vlastné auto s ťažným zariadením, vieme zabezpečiť aj dovoz plošiny. V rámci Popradu je dovoz a odvoz za 10 € bez DPH, mimo Popradu podľa kilometrov a dohody.'],
            ['Ako zistím, aké množstvo farby potrebujem?', 'Vypočítajte obsah natieranej plochy (dĺžka × šírka). Výdatnosť farby je uvedená na štítku plechovky. Pri výpočte myslite aj na počet vrstiev a savosť podkladu. Pomôcť vám môže aj online kalkulačka spotreby Dulux.'],
            ['Ako čistiť štetce a valčeky?', 'Štetce a valčeky použité na vodou riediteľné farby umyte vodou a mydlom. Počas prestávok ich môžete vložiť do igelitovej tašky, aby nestvrdli. Náradie použité na alkydové laky, farby a ochranné prostriedky na drevo najskôr očistite lakovým benzínom a až potom mydlom a vodou. Riedidlá nevylievajte do kanalizácie – po usadení ich môžete použiť znova.'],
            ['Je potrebné farbu vždy riediť?', 'Alkydové a rozpúšťadlové produkty sa obyčajne riedia pred prvým náterom. Informácie o vhodnom riedidle a pomere riedenia nájdete na etikete produktu. Akrylátové latexové farby sa obyčajne neriedia, pri prvej vrstve je možné pridať 5 až 10 % vody.'],
            ['Ako odstrániť farbu z oblečenia?', 'Kým farba nezaschne, dá sa odstrániť vhodným riedidlom (voda, lakový benzín a pod.). Zaschnutú farbu je prakticky nemožné odstrániť bez poškodenia tkaniny – môžete ju len jemne zoškrabať.'],
        ],
    ],
    'maliarske_prace' => [
        'title' => 'Maliarske práce',
        'sub' => 'Maľovanie a striekanie interiérov, fasád aj striech',
        'image' => '/assets/images/art/maliarske1.jpg',
        'body' => '
<h2>Profesionálne maliarske práce</h2>
<p>Postaráme sa o maľovanie bytov, domov, kancelárií, výrobných hál aj novostavieb. Pri veľkých plochách používame <strong>striekanie technológiou AIRLESS</strong>, ktoré je rýchle a dáva rovnomerný výsledok.</p>
<ul><li>maľovanie interiérov a stropov</li><li>nátery fasád a striech</li><li>striekanie AIRLESS – novostavby, domy, byty, haly</li><li>poradenstvo pri výbere farby a odtieňa, miešanie na počkanie</li></ul>
<p>Zavolajte nám a dohodneme obhliadku a cenovú ponuku.</p>',
        'gallery' => ['art' => '~^maliarske\d+~'],
        'catalog' => 'interierove-farby',
    ],
    'zateplovacie_prace' => [
        'title' => 'Zatepľovacie systémy',
        'sub' => 'Zateplenie a fasády s materiálmi overených výrobcov',
        'image' => '/assets/images/art/zateplovacie1.jpg',
        'body' => '
<h2>Zatepľovacie systémy a fasády</h2>
<p>Realizujeme zatepľovacie systémy a fasády s materiálmi výrobcov <strong>JUB, Mapei, Cemix, Baumit</strong> a ďalších. Dodáme kompletný materiál – lepidlá, izolanty, stierky, penetrácie, omietky aj fasádne farby – a poradíme s výberom farebného riešenia.</p>
<p>Chcete vedieť viac? Kontaktujte nás a pripravíme vám ponuku.</p>',
        'gallery' => ['art' => '~^zateplovacie\d~'],
        'catalog' => 'fasadne-farby-omietky-a-mozaikove-omietky',
    ],
    'striekaca_pistol' => [
        'title' => 'Prenájom striekacej pištole',
        'sub' => 'Airless striekacie zariadenie Wagner',
        'image' => '/assets/images/striekacia_pistol/pistol1.jpg',
        'body' => '
<h2>Prenájom Airless striekacej pištole Wagner</h2>
<p>Pre stredné a veľké projekty vám požičiame profesionálne <strong>Airless striekacie zariadenie Wagner</strong>. Je vhodné na interiérové a fasádne farby, laky aj lazúry a výrazne skráti čas práce.</p>
<p>Radi vám poradíme s nastavením, výberom trysky aj vhodnou farbou. Pre aktuálnu cenu a dostupnosť nás kontaktujte.</p>',
        'gallery' => ['striekacia_pistol' => null],
        'catalog' => 'striekacie-zariadenia-a-doplnky',
    ],
    'reklamna_potlac' => [
        'title' => 'Reklamná potlač odevov',
        'sub' => 'Logo vašej firmy na pracovných odevoch a reklamné polepy',
        'image' => '/assets/images/potlac/potlac3.jpg',
        'body' => '
<h2>Reklamná potlač na pracovné odevy</h2>
<p>Chcete, aby vaši zamestnanci reprezentovali firmu? Na <strong>pracovné odevy z nášho sortimentu</strong> vám zabezpečíme potlač s logom vašej firmy. Mikiny, bundy, tričká, vesty aj montérky – logo na hrudi, chrbte či rukáve, v plných farbách.</p>
<ul><li>potlač loga a nápisov na pracovné a reklamné odevy</li><li>jednotné oblečenie pre celý tím alebo firmu</li><li>výber odevov priamo v našej predajni – vyskúšate si veľkosť aj strih</li><li>pomoc s prípravou grafiky loga</li></ul>
<h3>Reklamné polepy pre firmy</h3>
<p>Okrem potlače odevov zabezpečujeme aj <strong>reklamné polepy pre firmy</strong> na produkty z nášho sortimentu. Svoju značku tak budete mať všade, kde pracujete.</p>
<p>Prineste nám logo alebo nás kontaktujte a pripravíme vám cenovú ponuku.</p>',
        'gallery' => ['potlac' => null],
    ],
    'eventy' => [
        'title' => 'Eventy',
        'sub' => 'Predvádzacie akcie a podujatia v Tatry Colore',
        'image' => '/assets/images/art/ev1.jpg',
        'body' => '<p>Pravidelne organizujeme predvádzacie akcie a podujatia so značkami, ktoré predávame. Pozrite si fotky z našich eventov.</p>',
        'gallery' => ['art' => '~^ev\d+~'],
        'wide' => true,
    ],
    'videa' => [
        'title' => 'Aplikačné videá',
        'sub' => 'Predvádzacie akcie DULUX',
        'image' => '/assets/images/art/ev2.jpg',
        'body' => '<p>Ukážky aplikácie farieb z predvádzacích akcií DULUX v našej predajni.</p>',
        'gallery' => ['art' => '~^ev\d+~'],
        'wide' => true,
    ],
    'konferencie' => [
        'title' => 'Konferencie',
        'sub' => 'Konferencie DULUX',
        'image' => '/assets/images/art/ko1.jpg',
        'body' => '<p>Zúčastňujeme sa odborných konferencií našich partnerov, aby sme vám vedeli poradiť s najnovšími produktmi a technológiami.</p>',
        'gallery' => ['art' => '~^ko\d~'],
        'wide' => true,
    ],
    'galeria' => [
        'title' => 'Galéria',
        'sub' => 'Fotografie produktov, realizácií a podujatí',
        'image' => '/assets/images/art/slider01.jpg',
        'body' => '',
        'gallery' => ['akcie' => null, 'art' => '~^(ev|ko|maliarske|zateplovacie|office|slider)~', 'interierove_farby' => null, 'fasadne' => null, 'laky' => null, 'lazury' => null, 'emaily' => null, 'riedidla' => null, 'pomocky' => null, 'drogeria' => null, 'striekacia_pistol' => null, 'potlac' => null],
        'wide' => true,
    ],
    'sluzby' => [
        'title' => 'Služby',
        'sub' => 'Maliarske práce, zateplenie a prenájom techniky',
        'image' => '/assets/images/art/maliarske3.jpg',
        'body' => '
<h2>Čo pre vás urobíme</h2>
<ul>
<li><a href="/maliarske_prace"><strong>Maliarske práce</strong></a> – maľovanie a striekanie AIRLESS interiérov, fasád a striech.</li>
<li><a href="/zateplovacie_prace"><strong>Zatepľovacie systémy</strong></a> – realizácia zateplenia a fasád.</li>
<li><a href="/striekaca_pistol"><strong>Prenájom striekacej pištole</strong></a> – Airless zariadenie Wagner.</li>
<li><a href="/reklamna_potlac"><strong>Reklamná potlač odevov</strong></a> – logo firmy na pracovných odevoch a reklamné polepy.</li>
<li><a href="https://www.plosinypopradtatry.sk/" target="_blank" rel="noopener"><strong>Prenájom plošín</strong></a> – od 100 € / deň.</li>
<li><a href="https://www.leseniepoprad.sk/" target="_blank" rel="noopener"><strong>Prenájom lešenia</strong></a> – od 0,10 € / deň.</li>
<li><strong>Miešanie farieb a autolakov</strong> – tisíce odtieňov DULUX, CAPAROL aj autolaky Lesonal na počkanie, plnenie do sprejov.</li>
</ul>',
    ],
];
