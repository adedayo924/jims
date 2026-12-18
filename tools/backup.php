<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Jeilo IMS database backup
|--------------------------------------------------------------------------
| Usage: php tools/backup.php [output-directory]
| Default output directory: backups/
|
| Dumps every table to a single SQL file using portable INSERT statements.
*/

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

$outputDir = $argv[1] ?? ROOT_PATH . '/backups';
if (!is_dir($outputDir)) {
    @mkdir($outputDir, 0777, true);
    if (!is_dir($outputDir)) {
        fwrite(STDERR, "Could not create output directory: $outputDir\n");
        exit(1);
    }
}

$pdo = Database::pdo();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
sort($tables);

$timestamp = date('Ymd_His');
$filename = "ims_backup_$timestamp.sql";
$path = $outputDir . '/' . $filename;

$fp = fopen($path, 'w');
if ($fp === false) {
    fwrite(STDERR, "Could not open $path for writing\n");
    exit(1);
}

fwrite($fp, "-- Jeilo IMS database backup\n");
fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
fwrite($fp, "-- Database: " . config('db.database', 'unknown') . "\n\n");

fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");

foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1] ?? '';
    fwrite($fp, "\n-- Table: $table\n");
    fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n");
    fwrite($fp, "$create;\n\n");

    $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    $columnList = implode(', ', array_map(static fn (string $c): string => "`$c`", $cols));

    $offset = 0;
    $chunk = 500;
    do {
        $rows = $pdo->query("SELECT * FROM `$table` LIMIT $offset, $chunk")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            break;
        }

        $values = [];
        foreach ($rows as $row) {
            $escaped = [];
            foreach ($cols as $col) {
                $escaped[] = $row[$col] === null ? 'NULL' : $pdo->quote((string) $row[$col]);
            }
            $values[] = '(' . implode(', ', $escaped) . ')';
        }

        fwrite($fp, "INSERT INTO `$table` ($columnList) VALUES\n");
        fwrite($fp, implode(",\n", $values) . ";\n\n");

        $offset += $chunk;
    } while (count($rows) === $chunk);
}

fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");

fclose($fp);

echo "Backup written to: $path\n";
echo "Tables: " . count($tables) . "\n";
