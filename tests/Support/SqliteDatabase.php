<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use PDO;
use PDOException;
use Vvoleman\Vouchers\Infrastructure\Persistence\Database;
use Vvoleman\Vouchers\Infrastructure\Persistence\DatabaseError;
use Vvoleman\Vouchers\Infrastructure\Persistence\Schema;
use Vvoleman\Vouchers\Infrastructure\Persistence\UniqueViolation;

/**
 * Database nad SQLite v paměti pro testy repozitářů. Schéma se odvozuje z MySQL schématu pluginu,
 * takže test hlídá i to, že repozitáře a tabulky k sobě sedí.
 */
final class SqliteDatabase implements Database {

	public const PREFIX = 'wp_';

	public PDO $pdo;

	/** @var list<string> */
	public array $log = array();

	public function __construct() {
		$this->pdo = new PDO( 'sqlite::memory:' );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->setAttribute( PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC );
		foreach ( Schema::statements( self::PREFIX, '' ) as $statement ) {
			foreach ( self::to_sqlite( $statement ) as $sql ) {
				$this->pdo->exec( $sql );
			}
		}
	}

	public function table( string $name ): string {
		return self::PREFIX . $name;
	}

	public function row( string $sql, array $params = array() ): ?array {
		$rows = $this->rows( $sql, $params );
		return $rows[0] ?? null;
	}

	public function rows( string $sql, array $params = array() ): array {
		$statement = $this->run( $sql, $params );
		return array_values( $statement->fetchAll() );
	}

	public function insert( string $table, array $data ): int {
		$columns = array_keys( $data );
		$sql     = sprintf( 'INSERT INTO "%s" (%s) VALUES (%s)', $table, implode( ', ', $columns ), implode( ', ', array_fill( 0, count( $data ), '?' ) ) );
		try {
			$this->pdo->prepare( $sql )->execute( array_values( $data ) );
		} catch ( PDOException $e ) {
			throw str_contains( $e->getMessage(), 'UNIQUE' ) ? new UniqueViolation( $e->getMessage() ) : new DatabaseError( $e->getMessage() );
		}
		$this->log[] = $sql;
		return (int) $this->pdo->lastInsertId();
	}

	public function update( string $table, array $data, array $where ): void {
		$set  = implode( ', ', array_map( static fn( string $c ): string => "$c = ?", array_keys( $data ) ) );
		$cond = implode( ' AND ', array_map( static fn( string $c ): string => "$c = ?", array_keys( $where ) ) );
		$sql  = sprintf( 'UPDATE "%s" SET %s WHERE %s', $table, $set, $cond );
		$this->pdo->prepare( $sql )->execute( array_merge( array_values( $data ), array_values( $where ) ) );
		$this->log[] = $sql;
	}

	public function execute( string $sql, array $params = array() ): void {
		match ( $sql ) {
			'START TRANSACTION' => $this->pdo->beginTransaction(),
			'COMMIT'            => $this->pdo->commit(),
			'ROLLBACK'          => $this->pdo->rollBack(),
			default             => $this->run( $sql, $params ),
		};
		$this->log[] = $sql;
	}

	public function lock_clause(): string {
		return '';
	}

	/**
	 * @param string                       $sql    Dotaz se zástupnými symboly WordPressu.
	 * @param list<int|string|float|null> $params Hodnoty.
	 */
	private function run( string $sql, array $params ): \PDOStatement {
		$values = array();
		$index  = 0;
		$sql    = (string) preg_replace_callback(
			'/%[dsfi]/',
			static function ( array $m ) use ( $params, &$values, &$index ): string {
				$value = $params[ $index++ ] ?? null;
				if ( '%i' === $m[0] ) {
					return '"' . str_replace( '"', '', (string) $value ) . '"';
				}
				$values[] = $value;
				return '?';
			},
			$sql
		);
		$this->log[] = $sql;
		$statement   = $this->pdo->prepare( $sql );
		$statement->execute( $values );
		return $statement;
	}

	/**
	 * Hrubý převod CREATE TABLE z MySQL do SQLite (stačí pro schéma pluginu).
	 *
	 * @return list<string>
	 */
	private static function to_sqlite( string $mysql ): array {
		preg_match( '/CREATE TABLE (\S+) \((.*)\)[^)]*;$/s', $mysql, $m );
		$table   = $m[1];
		$columns = array();
		$extra   = array();
		foreach ( array_map( 'trim', explode( "\n", trim( $m[2] ) ) ) as $line ) {
			$line = rtrim( $line, ',' );
			if ( str_starts_with( $line, 'PRIMARY KEY' ) ) {
				continue;
			}
			if ( preg_match( '/^UNIQUE KEY (\w+) \(([^)]+)\)/', $line, $k ) ) {
				$extra[] = sprintf( 'CREATE UNIQUE INDEX %s_%s ON "%s" (%s)', $table, $k[1], $table, $k[2] );
				continue;
			}
			if ( preg_match( '/^KEY (\w+) \(([^)]+)\)/', $line, $k ) ) {
				$extra[] = sprintf( 'CREATE INDEX %s_%s ON "%s" (%s)', $table, $k[1], $table, $k[2] );
				continue;
			}
			if ( str_contains( $line, 'AUTO_INCREMENT' ) ) {
				$columns[] = preg_replace( '/^(\w+) .*$/', '$1 INTEGER PRIMARY KEY AUTOINCREMENT', $line );
				continue;
			}
			$columns[] = (string) preg_replace( '/\b(bigint|smallint|tinyint)\(\d+\) unsigned\b/', 'INTEGER', $line );
		}
		return array_merge( array( sprintf( 'CREATE TABLE "%s" (%s)', $table, implode( ', ', $columns ) ) ), $extra );
	}
}
