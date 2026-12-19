<?php
/**
 * Database nad $wpdb. Hodnoty jdou vždy přes $wpdb->prepare, insert a update přes $wpdb->insert/update.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use wpdb;

final readonly class WpdbDatabase implements Database {

	public function __construct( private wpdb $wpdb ) {}

	public function table( string $name ): string {
		return $this->wpdb->prefix . $name;
	}

	public function row( string $sql, array $params = array() ): ?array {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- připraveno v prepare(), vlastní tabulky bez cache.
		$row = $this->wpdb->get_row( $this->prepare( $sql, $params ), ARRAY_A );
		$this->fail_on_error();
		return is_array( $row ) ? $row : null;
	}

	public function rows( string $sql, array $params = array() ): array {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- připraveno v prepare(), vlastní tabulky bez cache.
		$rows = $this->wpdb->get_results( $this->prepare( $sql, $params ), ARRAY_A );
		$this->fail_on_error();
		return is_array( $rows ) ? $rows : array();
	}

	public function insert( string $table, array $data ): int {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- vlastní tabulka.
		$result = $this->wpdb->insert( $table, $data, $this->formats( $data ) );
		if ( false === $result ) {
			$error = $this->wpdb->last_error;
			throw str_contains( $error, 'Duplicate entry' ) ? new UniqueViolation( $error ) : new DatabaseError( $error );
		}
		return (int) $this->wpdb->insert_id;
	}

	public function update( string $table, array $data, array $where ): void {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- vlastní tabulka.
		$result = $this->wpdb->update( $table, $data, $where, $this->formats( $data ), $this->formats( $where ) );
		if ( false === $result ) {
			throw new DatabaseError( $this->wpdb->last_error );
		}
	}

	public function execute( string $sql, array $params = array() ): void {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- připraveno v prepare() nebo pevný příkaz.
		$result = $this->wpdb->query( array() === $params ? $sql : $this->prepare( $sql, $params ) );
		if ( false === $result ) {
			throw new DatabaseError( $this->wpdb->last_error );
		}
	}

	public function lock_clause(): string {
		return ' FOR UPDATE';
	}

	/**
	 * @param literal-string              $sql    Dotaz.
	 * @param list<int|string|float|null> $params Hodnoty.
	 */
	private function prepare( string $sql, array $params ): string {
		if ( array() === $params ) {
			return $sql;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql je pevný řetězec z repozitářů se zástupnými symboly.
		return (string) $this->wpdb->prepare( $sql, ...$params );
	}

	private function fail_on_error(): void {
		if ( '' !== $this->wpdb->last_error ) {
			throw new DatabaseError( $this->wpdb->last_error );
		}
	}

	/**
	 * @param array<string, mixed> $data Sloupce.
	 * @return list<string>
	 */
	private function formats( array $data ): array {
		return array_values( array_map( static fn( $value ): string => is_int( $value ) ? '%d' : ( is_float( $value ) ? '%f' : '%s' ), $data ) );
	}
}
