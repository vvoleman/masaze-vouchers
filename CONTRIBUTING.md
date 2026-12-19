# Zásady kódu (masaze-core, masaze-theme, masaze-vouchers)

Píšeme jako profesionální PHP vývojáři: čitelně, bezpečně, jednoduše (KISS) a s dobrým návrhem.

## PHP
- `declare(strict_types=1);` v každém souboru, typy u parametrů, návratových hodnot i vlastností. PHP 8.2+.
- Malé třídy s jednou odpovědností, `final` (a `readonly`, kde to jde), constructor promotion, enumy místo „magických“ řetězců.
- Doménová logika (hodnoty, výpočty, sanitizace) v objektech nezávislých na hoocích WordPressu, aby šla testovat PHPUnitem bez WP.
- Závislosti přes konstruktor. Jeden composition root (`Plugin::boot()`), který služby sestaví a zaregistruje (rozhraní `Hookable`). Žádné globální funkce kromě tenkého veřejného API (např. `site_info()` pluginu masaze-core).
- Čtení dat přes rozhraní (`SiteInfoProvider`), ne přes statické gettery rozeseté po kódu.
- Názvy metod a proměnných `snake_case` podle WordPress Coding Standards, třídy `PascalCase`, namespace `Vvoleman\<Balík>`.

## Bezpečnost
- Escapovat až při výstupu (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`), sanitizovat při vstupu.
- Administrace: capability check (`manage_options` apod.) a nonce (Settings API ho řeší přes `settings_fields`).
- Žádné externí CDN, písma a skripty lokálně.

## Kontroly
`make check` v [masaze-devenv](https://github.com/vvoleman/masaze-devenv) musí být zelený: PHPCS (WordPress-Extra + Security + PHPCompatibility), PHPStan level 8, PHPUnit, audit závislostí. Nový kód = nové testy tam, kde je logika.

## Šablona
Vzhled podle `docs/DESIGN.md` (žádná kurzíva, hranaté prvky, zaoblená jen tlačítka 6 px). Data firmy patří do pluginu masaze-core, šablona je jen zobrazuje přes bloky a Block Bindings a funguje i bez něj.

## Git
Commity česky, malé a tematické. Kód se do `main` dostává až po `make check`.
