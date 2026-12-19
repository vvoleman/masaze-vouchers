# Anna Lou – dárkové poukazy (WooCommerce)

Přepis původního `wordpress-plugin-voucher`. Obchod prodává jen poukazy, platba převodem. Po potvrzení platby plugin vytvoří poukaz, vygeneruje PDF a pošle ho e-mailem.

Zásady nové verze:
- Kódy z `random_int`, dlouhé a bez zaměnitelných znaků (`CodeGenerator`).
- PDF mimo veřejné `uploads/`, ke stažení jen přes ověřený odkaz.
- Kompatibilita s HPOS, žádné logy ani dočasné soubory ve složce pluginu.
- PHPCS (WordPress + Security), PHPStan level 8, PHPUnit.

Vývoj běží v repu [masaze-devenv](https://github.com/vvoleman/masaze-devenv) (`make check`). Release: `composer release` → `dist/annalou-vouchers-<verze>.zip`.
