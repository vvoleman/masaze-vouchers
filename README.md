# Vvoleman Vouchers – dárkové poukazy pro WooCommerce

Plugin `vvoleman-vouchers` (repo `masaze-vouchers`), přepis původního `wordpress-plugin-voucher`. Obchod prodává jen poukazy, platba převodem. Po potvrzení platby plugin vytvoří poukaz, vygeneruje PDF a pošle ho e-mailem.

Co už plugin umí:
- Pole „Pro koho je poukaz“ na detailu produktu (nepovinné, max. 60 znaků): uloží se do položky košíku a objednávky (meta `vvoleman_recipient`, v administraci „Pro koho“). Funguje i s blokovým košíkem a pokladnou.
- Blok `vvoleman-vouchers/preview`: živý náhled poukazu na detailu produktu (masáž, délka podle zvolené varianty, jméno obdarovaného). Bez buildu, skripty jsou čisté JS.
- Nastavení platnosti poukazu: WooCommerce → Nastavení → Produkty → Dárkové poukazy (1 až 60 měsíců, výchozí 12). Čte ho náhled poukazu a šablona přes `Vvoleman\Vouchers\validity()`.
- Pokladna bez poštovní adresy: když košík nepotřebuje dopravu (poukazy), skryje adresu, město, PSČ a kraj přes národní nastavení adres WooCommerce. Platí pro blokovou i klasickou pokladnu včetně validace.
- Blok `vvoleman-vouchers/order-payment` pro stránku potvrzení objednávky: poděkování, údaje k převodu (účet z nastavení „Bankovní převod“, částka, variabilní symbol = číslo objednávky) s tlačítky Kopírovat a QR Platbou (SPAYD, knihovna `chillerlan/php-qrcode`, SVG bez GD). Objednávku ukáže jen s platným klíčem v URL.

Zásady nové verze:
- Kódy z `random_int`, dlouhé a bez zaměnitelných znaků (`CodeGenerator`).
- PDF mimo veřejné `uploads/`, ke stažení jen přes ověřený odkaz.
- Kompatibilita s HPOS, žádné logy ani dočasné soubory ve složce pluginu.
- PHPCS (WordPress + Security), PHPStan level 8, PHPUnit.
- Texty ve zdrojích jsou anglicky (text domain `vvoleman-vouchers`), čeština je překlad v `languages/` (.po/.mo a JSON pro skripty bloků). Po změně textů: `make i18n` v masaze-devenv, doplnit překlad v `vvoleman-vouchers-cs_CZ.po` a spustit `make i18n` znovu.
- Starý plugin `wordpress-plugin-voucher` má stejný hlavní soubor i text domain. Dokud je aktivní, tento plugin se nespustí a v administraci ukáže upozornění.

Vývoj běží v repu [masaze-devenv](https://github.com/vvoleman/masaze-devenv) (`make check`). Release: `composer release` → `dist/vvoleman-vouchers-<verze>.zip`.
