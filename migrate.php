<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    fwrite(STDERR, "The application is not installed. Run install.php first.\n");
    exit(1);
}

try {
    if (!App\Core\Database::isConnected()) {
        App\Core\Database::connect(
            config('db.host', '127.0.0.1'),
            config('db.port', '3306'),
            config('db.database', ''),
            config('db.username', 'root'),
            config('db.password', '')
        );
    }

    App\Core\Migrations::run();
    fwrite(STDOUT, "Database migrations applied successfully.\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
