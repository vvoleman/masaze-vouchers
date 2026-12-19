# Anna Lou – dárkové poukazy (WooCommerce)

Přepis původního `wordpress-plugin-voucher`. Obchod prodává jen poukazy, platba převodem. Po potvrzení platby plugin vytvoří poukaz, vygeneruje PDF a pošle ho e-mailem.

Co už plugin umí:
- Pole „Pro koho je poukaz“ na detailu produktu (nepovinné, max. 60 znaků): uloží se do položky košíku a objednávky (meta `annalou_recipient`, v administraci „Pro koho“). Funguje i s blokovým košíkem a pokladnou.
- Blok `annalou-vouchers/preview`: živý náhled poukazu na detailu produktu (masáž, délka podle zvolené varianty, jméno obdarovaného). Bez buildu, skripty jsou čisté JS.
- Nastavení platnosti poukazu: WooCommerce → Nastavení → Produkty → Dárkové poukazy (1 až 60 měsíců, výchozí 12). Čte ho náhled poukazu a šablona přes `AnnaLou\Vouchers\validity()`.

Zásady nové verze:
- Kódy z `random_int`, dlouhé a bez zaměnitelných znaků (`CodeGenerator`).
- PDF mimo veřejné `uploads/`, ke stažení jen přes ověřený odkaz.
- Kompatibilita s HPOS, žádné logy ani dočasné soubory ve složce pluginu.
- PHPCS (WordPress + Security), PHPStan level 8, PHPUnit.

Vývoj běží v repu [masaze-devenv](https://github.com/vvoleman/masaze-devenv) (`make check`). Release: `composer release` → `dist/annalou-vouchers-<verze>.zip`.
