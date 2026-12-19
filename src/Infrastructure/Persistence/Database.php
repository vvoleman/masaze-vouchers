<?php
/**
 * Tenká vrstva nad databází. V provozu $wpdb (WpdbDatabase), v testech SQLite přes PDO,
 * takže repozitáře jdou otestovat bez WordPressu.
 *
 * SQL používá zástupné symboly WordPressu (%d, %s, %f, %i pro identifikátor) a hodnoty
 * se vždy předávají zvlášť, nikdy se neskládají do řetězce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

interface Database {

	/**
	 * Název tabulky s prefixem webu.
	 *
	 * @param string $name Název bez prefixu.
	 */
	public function table( string $name ): string;

	/**
	 * @param literal-string              $sql    Dotaz se zástupnými symboly.
	 * @param list<int|string|float|null> $params Hodnoty.
	 * @return array<string, mixed>|null
	 */
	public function row( string $sql, array $params = array() ): ?array;

	/**
	 * @param literal-string              $sql    Dotaz se zástupnými symboly.
	 * @param list<int|string|float|null> $params Hodnoty.
	 * @return list<array<string, mixed>>
	 */
	public function rows( string $sql, array $params = array() ): array;

	/**
	 * Vloží řádek a vrátí jeho ID.
	 *
	 * @param string                               $table Tabulka (s prefixem).
	 * @param array<string, int|string|float|null> $data  Sloupce.
	 * @throws UniqueViolation Když řádek porušuje unikátní index.
	 * @throws DatabaseError   Při jiné chybě.
	 */
	public function insert( string $table, array $data ): int;

	/**
	 * @param string                               $table Tabulka (s prefixem).
	 * @param array<string, int|string|float|null> $data  Sloupce.
	 * @param array<string, int|string>            $where Podmínka (rovnost).
	 * @throws DatabaseError Při chybě.
	 */
	public function update( string $table, array $data, array $where ): void;

	/**
	 * @param literal-string              $sql    Příkaz se zástupnými symboly.
	 * @param list<int|string|float|null> $params Hodnoty.
	 * @throws DatabaseError Při chybě.
	 */
	public function execute( string $sql, array $params = array() ): void;

	/**
	 * Klauzule pro zamčení čtených řádků do konce transakce (MySQL: FOR UPDATE).
	 *
	 * @return literal-string
	 */
	public function lock_clause(): string;
}
