# Vvoleman Vouchers – dárkové poukazy pro WooCommerce

Plugin `vvoleman-vouchers` (repo `masaze-vouchers`), přepis původního `wordpress-plugin-voucher`. Obchod prodává jen poukazy, platba převodem. Po potvrzení platby plugin vytvoří poukaz, vygeneruje PDF a pošle ho e-mailem.

Co plugin umí:
- Produkty: záložka „Poukaz“ na produktu i variantě (dárkový poukaz nebo permanentka s počtem vstupů, šablona, platnost, název služby).
- Vystavení po zaplacení: stavy „zaplaceno“ z nastavení, úloha v Action Scheduleru, jeden poukaz za každý kus, nikdy dvakrát. PDF se skládá v paměti (Dompdf) a jde e-mailem (třída `WC_Email`, jde upravit ve WooCommerce → Nastavení → E-maily). U vybraných platebních metod jde PDF obchodu k tisku.
- Šablony: menu Poukazy → Šablony, editor nad fotkou poukazu (React, zdroj v `src-js/template-editor/`, build v `build/`): nahrání fotky s kontrolou DPI a ořezem, formát A5, DL nebo A4, volitelná zadní strana, kreslení oblastí (nadpis, služba, věnování, kód, platnost, vstupy, cena, QR kód, vlastní text), velikost písma od do, náhled skutečného PDF, revize, export a import, vlastní fonty TTF/OTF.
- Sazba textu: `Domain/Template/Text/TextFitter` najde největší velikost písma v rozsahu oblasti, zalamuje po slovech (bez jednopísmenných předložek na konci řádku) a na nejmenší velikosti text zkrátí třemi tečkami. Editor má přesnou kopii v `src-js/template-editor/fit.js`, obě hlídají společné testy `tests/fixtures/text-fit.json`, takže editor ukazuje stejné řádky a velikosti jako PDF. Šířky znaků se čtou přímo z TTF (`TtfGlyphMetrics`). Každý řádek má v PDF vlastní pozici a `HtmlLayout` dorovná účaří Dompdf na 0,8 výšky řádku jako v editoru.
- Schéma šablony 2 (druh oblasti, nejmenší velikost písma, svislé zarovnání, posun ořezu fotky). Šablony schématu 1 se načtou s výchozími hodnotami.
- Administrace: menu Poukazy (pevný slug `vvoleman-vouchers`) se seznamem (hledání, filtry), detailem (úpravy se starou a novou hodnotou v historii, čerpání, storno, zrušení, PDF, znovu poslat), šablonami a exportem CSV. Box „Poukazy“ v detailu objednávky.
- Nástěnka: widget „Ověřit poukaz“ (ověření kódu s limitem 20 pokusů za 10 minut, uplatnění, vrácení vlastního uplatnění do 15 minut) a widget „Vystavit poukaz“ (vytvoří zaplacenou objednávku, PDF k tisku, e-mail zákazníkovi). Bez načítání stránky přes REST `vvoleman-vouchers/v1/dashboard/*` (jen POST, nonce a oprávnění).
- Role „Recepce“ (zobrazit, čerpat, ručně vystavit; na nástěnce vidí jen widgety poukazů) a oprávnění `vvoleman_vouchers_*`.
- Nastavení: WooCommerce → Nastavení → Poukazy (formát kódu, platnost, výchozí šablona, limit v objednávce, stavy „zaplaceno“, tisk, údaje na poukazu, krátký odkaz na rezervace, pokladna, mazání dat při odinstalaci).
- Krátký odkaz `<web>/rezervace` přesměruje na adresu rezervací z nastavení (jen https).
- PHP API pro doplňky (`vvoleman_vouchers()`: lookup, consume, hold, extend_hold, consume_hold, release, revert) a hooky `vvoleman_vouchers/*`.
- Pole „Pro koho je poukaz“ na produktu, blok živého náhledu poukazu, pokladna bez poštovní adresy a blok potvrzení objednávky s QR Platbou (každé jde vypnout v nastavení).

Odstoupení od smlouvy (nepovinné napojení na plugin „EU Order Withdrawal Button for WooCommerce“ od vendidera, `src/Integration/Vendidero/`; bez něj se nic nemění):
- Přijatá žádost navázaná na objednávku poukazy zablokuje (bez konce platnosti blokace), zamítnutí nebo smazání je odblokuje, potvrzení nepoužité zruší. Žádost s cizím e-mailem nic neblokuje.
- Uplatněný, načatý nebo rezervovaný poukaz se sám neruší: zbytek se zablokuje a obchod dostane upozornění v poznámce a e-mailu. Po potvrzení jde v detailu poukazu odblokovat nebo zrušit.
- Vždy se srovná celá objednávka podle aktuálních žádostí (`ApplyWithdrawals`, rozdělení kusů `WithdrawalPlan`), takže nezáleží na pořadí událostí a opakování nic nezmění.
- Od poukazu jde odstoupit, i když je virtuální produkt. Pozdní žádost se přijme a označí, lhůta běží od prvního odeslání poukazu a z víkendu nebo svátku se posouvá na další pracovní den (české svátky podle země obchodu, jiné přes filtr `vvoleman_vouchers/is_holiday`).
- Čeština vendidera je v `languages/vendidero/`. Po úpravě `.po`: `wp i18n make-mo <soubor>.po <složka>` (`make i18n` ji nesestavuje).

Zásady nové verze:
- Kódy z `random_int`, dlouhé a bez zaměnitelných znaků (`CodeGenerator`).
- PDF mimo veřejné `uploads/`, ke stažení jen přes ověřený odkaz.
- Kompatibilita s HPOS, žádné logy ani dočasné soubory ve složce pluginu.
- PHPCS (WordPress + Security), PHPStan level 8, PHPUnit.
- Texty ve zdrojích jsou anglicky (text domain `vvoleman-vouchers`), čeština je překlad v `languages/` (.po/.mo a JSON pro skripty bloků). Po změně textů: `make i18n` v masaze-devenv, doplnit překlad v `vvoleman-vouchers-cs_CZ.po` a spustit `make i18n` znovu.
- Starý plugin `wordpress-plugin-voucher` má stejný hlavní soubor i text domain. Dokud je aktivní, tento plugin se nespustí a v administraci ukáže upozornění.

Vývoj běží v repu [masaze-devenv](https://github.com/vvoleman/masaze-devenv) (`make check`). Release: `composer release` → `dist/vvoleman-vouchers-<verze>.zip`.
