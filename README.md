# Tatry Color – web www.tatrycolor.com

Statický web (HTML stránky v koreňovom priečinku) + PHP katalóg produktov s administráciou. Beží na hostingu **Exohosting** (PHP + MySQL).

## Štruktúra

| Cesta | Čo to je |
|---|---|
| `*.html`, `assets/` | Stránky webu a ich obrázky, štýly |
| `katalog.php` → `/katalog`, `/katalog/{kategória}` | Verejný katalóg produktov |
| `produkt.php` → `/produkt/{slug}` | Detail produktu |
| `admin/` → `/admin` | Administrácia (produkty, kategórie, fotky, import, zmena hesla) |
| `includes/` | Spoločný PHP kód, pripojenie k DB (verejne neprístupné) |
| `media/produkty/` | Fotky produktov – nahrávajú sa cez admin, **nie sú v Gite** |

## Nasadenie

1. V GitHube → *Settings → Secrets and variables → Actions* musia byť secrets:
   `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (voliteľne `FTP_DIR`).
2. *Actions → Nasadenie na Exohosting → Run workflow*. Voliteľne zadajte priečinok (napr. `./novy/` pre skúšobnú verziu).
3. Prvé spustenie: otvorte `https://www.tatrycolor.com/admin/` → **Prvé nastavenie** (overí sa heslom k databáze) → vytvorte si meno a heslo.
4. V admine → **Import** → *Spustiť import*. Prenesie všetky kategórie, produkty, popisy, ceny a fotky zo starého katalógu `produkty.tatrycolor.com`. Dá sa spustiť opakovane; produkty upravené v admine sa neprepíšu.

## Lokálny vývoj

```bash
cp includes/config.sample.php includes/config.php   # napr. 'db_dsn' => 'sqlite:/tmp/tc.sqlite'
php -S 127.0.0.1:8000
```
(Pekné URL `/katalog/...` rieši `.htaccess` na Apache; lokálne použite `katalog.php?kategoria=...`.)
