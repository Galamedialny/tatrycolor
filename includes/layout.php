<?php
// Hlavička a pätička webu pre PHP stránky (katalóg). Vygenerované z index.html – pri zmene menu upravte aj tu.
function site_head(string $title, string $description = '', string $canonical = ''): void
{
    ?><!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Tatry Color Poprad</title><meta name="description" content="<?= e($description) ?>">
<?php if ($canonical): ?><link rel="canonical" href="https://www.tatrycolor.com<?= e($canonical) ?>"><?php endif; ?>
<link rel="icon" href="/ico/favicon.png"><link rel="stylesheet" href="/assets/css/modern.css"><link rel="stylesheet" href="/assets/css/katalog.css"></head><body>
<header class="site-header">
<div class="topbar"><div><a href="mailto:info@tatrycolor.com">✉️ info@tatrycolor.com</a></div><div class="toplinks"><a href="tel:+421917346805">📞 +421 917 346 805</a><span>📍 Hraničná 4715, 058 01 Poprad</span><a href="https://www.facebook.com/pracovneodevypp" target="_blank" rel="noopener">ⓕ Facebook</a><a href="https://www.instagram.com/tatrycolor_poprad/" target="_blank" rel="noopener">◎ Instagram</a></div></div>
<div class="navwrap"><a class="brand" href="/index.html"><span class="brand-logo"><img src="/assets/images/logo-current.jpg" alt="Tatry Color logo"></span><span>Tatry Color</span></a><nav class="main-nav" aria-label="Hlavné menu">
<a href="/index.html">Domov</a>
<div class="dropdown"><button>O nás</button><div class="dropdown-menu"><a href="/onas.html">Kto sme?</a><a href="/eventy.html">Eventy</a><a href="/videa.html">Aplikačné videá</a><a href="/konferencie.html">Konferencie</a></div></div>
<div class="dropdown wide"><button>Sortiment</button><div class="dropdown-menu menu-products"><a href="/interierove_farby.html">Interiérové farby</a><a href="/fasadne_farby.html">Fasádne farby a omietky</a><a href="/laky.html">Autolaky</a><a href="/lazury.html">Laky, lazúry a moridlá</a><a href="/emaily.html">Emaily</a><a href="/riedidla.html">Riedidlá, tmely a lepidlá</a><a href="/pomocky.html">Maliarske pomôcky</a><a href="/produkty.html">Pracovné odevy a drogéria</a></div></div>
<div class="dropdown"><button>Prenájom</button><div class="dropdown-menu"><a href="https://www.plosinypopradtatry.sk/">Prenájom plošín</a><a href="https://www.leseniepoprad.sk/">Prenájom lešenia</a><a href="/striekaca_pistol.html">Prenájom striekacej pištole</a></div></div>
<div class="dropdown"><button>Služby</button><div class="dropdown-menu"><a href="/maliarske_prace.html">Maliarske práce</a><a href="/zateplovacie_prace.html">Zatepľovacie systémy</a></div></div>
<a href="/galeria.html">Galéria</a>
<a class="catalog" href="/katalog">Online katalóg produktov</a>
<div class="dropdown"><button>Poradenstvo</button><div class="dropdown-menu"><a href="/faq.html">FAQ – často kladené otázky</a><a href="https://www.farby.sk/sluzby/aplikacia-farby-so-sebou/">Aplikácia Farby so sebou</a><a href="http://www.duluxmaliar.sk/vypocet-plochy-stien-stropov">Výpočet spotreby</a></div></div>
<a class="sale" href="/akcie.html">AKCIE</a><a href="/kontakt.html">Kontakt</a>
</nav><button class="menu-toggle" onclick="document.body.classList.toggle('menu-open')">☰</button></div>
</header>
<?php
}

function site_foot(): void
{
    ?><footer class="footer">
<div class="footer-inner">
<div class="footer-brand"><img src="/assets/images/logo-current.jpg" alt="Tatry Color"><div><h2>Tatry Color</h2><p>Farby, laky, miešanie farieb, pracovné odevy a služby pod Tatrami.</p></div></div>
<div><h3>Kontakt</h3><p><a href="tel:+421917346805">📞 +421 917 346 805</a></p><p><a href="mailto:info@tatrycolor.com">✉️ info@tatrycolor.com</a></p><p>📍 Hraničná 4715, 058 01 Poprad</p></div>
<div><h3>Rýchle odkazy</h3><div class="footer-links"><a href="/index.html">Domov</a><a href="/akcie.html">Akcie</a><a href="/produkty.html">Produkty</a><a href="/kontakt.html">Kontakt</a><a href="/galeria.html">Galéria</a><a href="/onas.html">O nás</a><a href="/interierove_farby.html">Interiérové farby</a><a href="/fasadne_farby.html">Fasádne farby a omietky</a><a href="/laky.html">Autolaky a spreje</a><a href="/maliarske_prace.html">Maliarske práce</a><a href="/zateplovacie_prace.html">Zatepľovacie systémy</a><a href="/kontakt.html">Kontakt</a></div></div>
<div><h3>Sledujte nás</h3><div class="social"><a href="https://www.facebook.com/pracovneodevypp" target="_blank">ⓕ Facebook</a><a href="https://www.instagram.com/tatrycolor_poprad/" target="_blank">◎ Instagram</a><a href="https://wa.me/421917346805" target="_blank">💬 WhatsApp</a></div></div>
</div><div class="copyright">© 2026 Tatry Color. Všetky práva vyhradené. Web vytvorila mediálna agentúra <a href="https://www.galamedia.sk/" target="_blank" rel="noopener">GALA MEDIA</a>.</div>
</footer><a class="wa" href="https://wa.me/421917346805" target="_blank"><img src="/assets/images/logo-current.jpg" alt="Tatry Color"><span><strong>🟢 Sme online</strong><small>Napíšte nám na WhatsApp</small></span></a></body></html>
<?php
}
