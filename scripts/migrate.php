<?php
declare(strict_types=1);

// Tracked, idempotent migration runner.
//
// Applies database/migrations/*.sql and *.php in filename order, recording each
// applied migration in the schema_migrations table so a migration only runs once.
// SQL migrations are additive (CREATE TABLE IF NOT EXISTS / INSERT IGNORE) and
// PHP migrations use the column/index helpers below to stay idempotent.
//
// Usage: php scripts/migrate.php

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();

function hasColumn(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (bool) $stmt->fetch();
}

function ensureColumn(PDO $pdo, string $table, string $column, string $alterSql): void
{
    if (!hasColumn($pdo, $table, $column)) {
        $pdo->exec('ALTER TABLE `' . str_replace('`', '', $table) . '` ' . $alterSql);
    }
}

function ensureColumns(PDO $pdo, string $table, array $defs): void
{
    foreach ($defs as $column => $alterSql) {
        ensureColumn($pdo, $table, $column, $alterSql);
    }
}

function hasIndex(PDO $pdo, string $table, string $index): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $stmt->execute([$table, $index]);
    return (bool) $stmt->fetch();
}

function splitSqlStatements(string $sql): array
{
    $parts = preg_split('/;\s*(?=\r?\n|$)/', $sql) ?: [];
    $statements = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '' || str_starts_with($part, '--')) {
            continue;
        }
        $statements[] = $part;
    }
    return $statements;
}

// Migration history table.
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_schema_migrations_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$appliedSet = array_flip($applied);

$dir = dirname(__DIR__) . '/database/migrations';
$files = glob($dir . '/*');
sort($files, SORT_STRING);

$appliedCount = 0;
$skippedCount = 0;

foreach ($files as $file) {
    if (!is_file($file)) {
        continue;
    }

    $name = basename($file);
    if (isset($appliedSet[$name])) {
        $skippedCount++;
        continue;
    }

    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if ($extension === 'sql') {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Migration file could not be read: ' . $file);
        }
        foreach (splitSqlStatements($sql) as $statement) {
            $pdo->exec($statement);
        }
    } elseif ($extension === 'php') {
        require $file;
    } else {
        continue;
    }

    $pdo->prepare('INSERT INTO schema_migrations (name) VALUES (?)')->execute([$name]);
    $appliedCount++;
}

echo "Migrations applied: {$appliedCount}; already applied: {$skippedCount}\n";
