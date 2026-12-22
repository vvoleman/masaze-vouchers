# Vvoleman Vouchers – dárkové poukazy pro WooCommerce

Plugin `vvoleman-vouchers` (repo `masaze-vouchers`), přepis původního `wordpress-plugin-voucher`. Obchod prodává jen poukazy, platba převodem. Po potvrzení platby plugin vytvoří poukaz, vygeneruje PDF a pošle ho e-mailem.

Co plugin umí:
- Produkty: záložka „Poukaz“ na produktu i variantě (dárkový poukaz nebo permanentka s počtem vstupů, šablona, platnost, název služby).
- Vystavení po zaplacení: stavy „zaplaceno“ z nastavení, úloha v Action Scheduleru, jeden poukaz za každý kus, nikdy dvakrát. PDF se skládá v paměti (Dompdf) a jde e-mailem (třída `WC_Email`, jde upravit ve WooCommerce → Nastavení → E-maily). U vybraných platebních metod jde PDF obchodu k tisku.
- Šablony: menu Poukazy → Šablony, vizuální editor (React z `@wordpress/components`, zdroj v `src-js/`, build v `build/`), náhled skutečného PDF, revize, export a import, vlastní fonty TTF/OTF.
- Administrace: menu Poukazy (pevný slug `vvoleman-vouchers`) se seznamem (hledání, filtry), detailem (úpravy se starou a novou hodnotou v historii, čerpání, storno, zrušení, PDF, znovu poslat), šablonami a exportem CSV. Box „Poukazy“ v detailu objednávky.
- Nástěnka: widget „Ověřit poukaz“ (ověření kódu s limitem 20 pokusů za 10 minut, uplatnění, vrácení vlastního uplatnění do 15 minut) a widget „Vystavit poukaz“ (vytvoří zaplacenou objednávku, PDF k tisku, e-mail zákazníkovi). Bez načítání stránky přes REST `vvoleman-vouchers/v1/dashboard/*` (jen POST, nonce a oprávnění).
- Role „Recepce“ (zobrazit, čerpat, ručně vystavit; na nástěnce vidí jen widgety poukazů) a oprávnění `vvoleman_vouchers_*`.
- Nastavení: WooCommerce → Nastavení → Poukazy (formát kódu, platnost, výchozí šablona, limit v objednávce, stavy „zaplaceno“, tisk, údaje na poukazu, krátký odkaz na rezervace, pokladna, mazání dat při odinstalaci).
- Krátký odkaz `<web>/rezervace` přesměruje na adresu rezervací z nastavení (jen https).
- PHP API pro doplňky (`vvoleman_vouchers()`: lookup, consume, hold, extend_hold, consume_hold, release, revert) a hooky `vvoleman_vouchers/*`.
- Pole „Pro koho je poukaz“ na produktu, blok živého náhledu poukazu, pokladna bez poštovní adresy a blok potvrzení objednávky s QR Platbou (každé jde vypnout v nastavení).

Zásady nové verze:
- Kódy z `random_int`, dlouhé a bez zaměnitelných znaků (`CodeGenerator`).
- PDF mimo veřejné `uploads/`, ke stažení jen přes ověřený odkaz.
- Kompatibilita s HPOS, žádné logy ani dočasné soubory ve složce pluginu.
- PHPCS (WordPress + Security), PHPStan level 8, PHPUnit.
- Texty ve zdrojích jsou anglicky (text domain `vvoleman-vouchers`), čeština je překlad v `languages/` (.po/.mo a JSON pro skripty bloků). Po změně textů: `make i18n` v masaze-devenv, doplnit překlad v `vvoleman-vouchers-cs_CZ.po` a spustit `make i18n` znovu.
- Starý plugin `wordpress-plugin-voucher` má stejný hlavní soubor i text domain. Dokud je aktivní, tento plugin se nespustí a v administraci ukáže upozornění.

Vývoj běží v repu [masaze-devenv](https://github.com/vvoleman/masaze-devenv) (`make check`). Release: `composer release` → `dist/vvoleman-vouchers-<verze>.zip`.
