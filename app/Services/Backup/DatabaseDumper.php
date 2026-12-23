<?php

namespace App\Services\Backup;

use PDO;
use RuntimeException;

/**
 * Writes the whole database into a portable SQL file.
 *
 * Rows are written as plain INSERT statements, so the file loads into Postgres
 * with psql (and into sqlite with the sqlite3 shell) without needing pg_dump on
 * the server, which shared hosts rarely provide.
 *
 * The schema is not repeated in the file: it comes from the code version the
 * backup belongs to (`php artisan migrate`), and the manifest records that
 * version. Restoring is: empty database -> migrate -> load this file.
 */
class DatabaseDumper
{
    private const NUMERIC_TYPES = [
        'smallint', 'integer', 'bigint', 'decimal', 'numeric', 'real',
        'double precision', 'smallserial', 'serial', 'bigserial', 'money',
    ];

    /**
     * @return array{driver: string, database: string, tables: int, rows: int}
     */
    public function dump(PDO $pdo, string $path): array
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Could not open the database dump for writing.');
        }

        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        try {
            fwrite($handle, "-- DEMORA database backup\n");
            fwrite($handle, '-- Created: '.gmdate('Y-m-d H:i:s')." UTC\n");
            fwrite($handle, "-- Driver: {$driver}\n");
            fwrite($handle, "-- Restore: create an empty database, run `php artisan migrate --force` with the\n");
            fwrite($handle, "-- matching code version, then load this file, e.g. psql \"\$DB_URL\" -f database.sql\n\n");

            $stats = match ($driver) {
                'pgsql' => $this->dumpPostgres($pdo, $handle),
                'sqlite' => $this->dumpSqlite($pdo, $handle),
                default => throw new RuntimeException("Backups do not support the {$driver} database driver."),
            };
        } finally {
            fclose($handle);
        }

        return $stats + ['driver' => $driver, 'database' => $this->databaseName($pdo, $driver)];
    }

    /**
     * @param  resource  $handle
     * @return array{tables: int, rows: int}
     */
    private function dumpPostgres(PDO $pdo, $handle): array
    {
        // One round trip for the whole schema: on a hosted database a query per
        // table would dominate the download time.
        $columnRows = $pdo->query(
            "select table_name, column_name, data_type from information_schema.columns
             where table_schema = 'public' order by table_name, ordinal_position"
        )->fetchAll(PDO::FETCH_ASSOC);

        $columnsByTable = [];
        foreach ($columnRows as $column) {
            $columnsByTable[(string) $column['table_name']][] = $column;
        }

        $sequenceRows = $pdo->query(
            "select table_name, column_name from information_schema.columns
             where table_schema = 'public' and (is_identity = 'YES' or column_default like 'nextval%')"
        )->fetchAll(PDO::FETCH_ASSOC);

        $sequencesByTable = [];
        foreach ($sequenceRows as $sequence) {
            $sequencesByTable[(string) $sequence['table_name']][] = (string) $sequence['column_name'];
        }

        $tables = array_keys($columnsByTable);

        fwrite($handle, "SET client_encoding = 'UTF8';\nSET standard_conforming_strings = on;\nBEGIN;\n\n");

        $tableCount = 0;
        $rowCount = 0;

        foreach ($tables as $table) {
            $definition = $columnsByTable[$table] ?? [];

            if ($definition === []) {
                continue;
            }

            $types = [];
            $names = [];

            foreach ($definition as $column) {
                $names[] = (string) $column['column_name'];
                $types[(string) $column['column_name']] = strtolower((string) $column['data_type']);
            }

            $quotedTable = $this->identifier((string) $table);
            $rows = $pdo->query("select * from {$quotedTable}")->fetchAll(PDO::FETCH_ASSOC);

            fwrite($handle, "-- {$table} (".count($rows)." rows)\n");

            $columnList = implode(', ', array_map([$this, 'identifier'], $names));

            foreach ($rows as $row) {
                $values = [];

                foreach ($names as $name) {
                    $values[] = $this->literal($row[$name] ?? null, $types[$name] ?? 'text');
                }

                fwrite($handle, "INSERT INTO {$quotedTable} ({$columnList}) VALUES (".implode(', ', $values).");\n");
            }

            foreach ($sequencesByTable[$table] ?? [] as $column) {
                $quotedColumn = $this->identifier((string) $column);
                $sequence = str_replace("'", "''", "public.{$quotedTable}");
                fwrite(
                    $handle,
                    "SELECT setval(pg_get_serial_sequence('{$sequence}', '{$column}'), "
                    ."COALESCE((SELECT MAX({$quotedColumn}) FROM {$quotedTable}), 1), "
                    ."(SELECT COUNT(*) > 0 FROM {$quotedTable}));\n"
                );
            }

            fwrite($handle, "\n");
            $tableCount++;
            $rowCount += count($rows);
        }

        fwrite($handle, "COMMIT;\n");

        return ['tables' => $tableCount, 'rows' => $rowCount];
    }

    /**
     * @param  resource  $handle
     * @return array{tables: int, rows: int}
     */
    private function dumpSqlite(PDO $pdo, $handle): array
    {
        $tables = $pdo->query(
            "select name, sql from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name"
        )->fetchAll(PDO::FETCH_ASSOC);

        fwrite($handle, "BEGIN TRANSACTION;\n\n");

        $tableCount = 0;
        $rowCount = 0;

        foreach ($tables as $table) {
            $name = (string) $table['name'];
            $quotedTable = $this->identifier($name);

            if (! empty($table['sql'])) {
                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n{$table['sql']};\n");
            }

            $rows = $pdo->query("select * from {$quotedTable}")->fetchAll(PDO::FETCH_ASSOC);

            fwrite($handle, "-- {$name} (".count($rows)." rows)\n");

            foreach ($rows as $row) {
                $values = [];

                foreach ($row as $value) {
                    $values[] = $this->literal($value, 'text');
                }

                $columns = implode(', ', array_map([$this, 'identifier'], array_keys($row)));
                fwrite($handle, "INSERT INTO {$quotedTable} ({$columns}) VALUES (".implode(', ', $values).");\n");
            }

            fwrite($handle, "\n");
            $tableCount++;
            $rowCount += count($rows);
        }

        fwrite($handle, "COMMIT;\n");

        return ['tables' => $tableCount, 'rows' => $rowCount];
    }

    /**
     * The tables a backup of this database would carry.
     *
     * @return array<int, string>
     */
    public function tableNames(PDO $pdo): array
    {
        return match ((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) {
            'pgsql' => array_map('strval', $pdo->query(
                "select table_name from information_schema.tables
                 where table_schema = 'public' and table_type = 'BASE TABLE'
                 order by table_name"
            )->fetchAll(PDO::FETCH_COLUMN)),
            'sqlite' => array_map('strval', $pdo->query(
                "select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name"
            )->fetchAll(PDO::FETCH_COLUMN)),
            default => [],
        };
    }

    private function literal(mixed $value, string $type): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($type === 'boolean') {
            return in_array(strtolower((string) $value), ['1', 't', 'true'], true) ? 'true' : 'false';
        }

        if (in_array($type, self::NUMERIC_TYPES, true) && is_numeric($value)) {
            return (string) $value;
        }

        if ($type === 'bytea') {
            $bytes = is_resource($value) ? (string) stream_get_contents($value) : (string) $value;

            if (str_starts_with($bytes, '\x')) {
                $bytes = (string) hex2bin(substr($bytes, 2));
            }

            return "decode('".bin2hex($bytes)."', 'hex')";
        }

        return $this->quote((string) $value);
    }

    private function quote(string $value): string
    {
        // Standard-conforming strings are on, so a backslash is a plain character
        // and only the single quote needs doubling.
        return "'".str_replace("'", "''", $value)."'";
    }

    private function identifier(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }

    public function databaseName(PDO $pdo, string $driver): string
    {
        try {
            if ($driver === 'pgsql') {
                return (string) $pdo->query('select current_database()')->fetchColumn();
            }

            $databases = $pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC);

            return (string) ($databases[0]['file'] ?? '');
        } catch (\Throwable) {
            return '';
        }
    }
}
