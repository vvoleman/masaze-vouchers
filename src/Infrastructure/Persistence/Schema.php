<?php
/**
 * Tabulky pluginu. Vytváří a aktualizuje je dbDelta při aktivaci a při změně verze schématu.
 *
 * Formát SQL je takový, jaký dbDelta vyžaduje (každý sloupec na řádku, dvě mezery za PRIMARY KEY).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

final class Schema {

	public const VERSION = '3';
	public const OPTION  = 'vvoleman_vouchers_db_version';

	/**
	 * Příkazy CREATE TABLE.
	 *
	 * @param string $prefix  Prefix tabulek webu.
	 * @param string $collate Znaková sada a řazení ($wpdb->get_charset_collate()).
	 * @return list<string>
	 */
	public static function statements( string $prefix, string $collate ): array {
		$vouchers    = $prefix . Tables::VOUCHERS;
		$redemptions = $prefix . Tables::REDEMPTIONS;
		$events      = $prefix . Tables::EVENTS;
		$templates   = $prefix . Tables::TEMPLATES;
		$revisions   = $prefix . Tables::REVISIONS;

		return array(
			"CREATE TABLE {$vouchers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(64) NOT NULL,
  code_key varchar(64) NOT NULL,
  type varchar(10) NOT NULL,
  entries_total smallint(5) unsigned NOT NULL,
  status varchar(20) NOT NULL,
  order_id bigint(20) unsigned DEFAULT NULL,
  order_item_id bigint(20) unsigned DEFAULT NULL,
  item_index smallint(5) unsigned DEFAULT NULL,
  product_id bigint(20) unsigned NOT NULL DEFAULT 0,
  variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  service_name varchar(190) NOT NULL,
  service_variant varchar(190) NOT NULL DEFAULT '',
  recipient varchar(100) NOT NULL DEFAULT '',
  amount_minor bigint(20) unsigned NOT NULL DEFAULT 0,
  currency char(3) NOT NULL,
  template_revision_id bigint(20) unsigned DEFAULT NULL,
  issued_at datetime NOT NULL,
  expires_on date NOT NULL,
  cancelled_at datetime DEFAULT NULL,
  source varchar(20) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code_key (code_key),
  UNIQUE KEY order_item (order_item_id,item_index),
  KEY order_id (order_id),
  KEY issued_at (issued_at),
  KEY expires_on (expires_on)
) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$redemptions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  voucher_id bigint(20) unsigned NOT NULL,
  entries smallint(5) unsigned NOT NULL,
  state varchar(10) NOT NULL,
  channel varchar(20) NOT NULL,
  reference varchar(100) NOT NULL DEFAULT '',
  idempotency_key varchar(64) DEFAULT NULL,
  held_until datetime DEFAULT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY idempotency_key (idempotency_key),
  KEY voucher_state (voucher_id,state),
  KEY state_held (state,held_until)
) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$events} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  voucher_id bigint(20) unsigned NOT NULL,
  type varchar(30) NOT NULL,
  redemption_id bigint(20) unsigned DEFAULT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  channel varchar(20) NOT NULL DEFAULT '',
  reference varchar(100) NOT NULL DEFAULT '',
  note varchar(255) NOT NULL DEFAULT '',
  data longtext DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY voucher_id (voucher_id),
  KEY created_at (created_at)
) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$templates} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL,
  enabled tinyint(1) unsigned NOT NULL DEFAULT 1,
  revision_id bigint(20) unsigned DEFAULT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id)
) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$revisions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  template_id bigint(20) unsigned NOT NULL,
  definition longtext NOT NULL,
  created_at datetime NOT NULL,
  created_by bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY template_id (template_id)
) ENGINE=InnoDB {$collate};",
		);
	}
}
