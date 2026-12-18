<?php

declare(strict_types=1);

namespace App\Core;

class Migrations
{
    /**
     * Apply lightweight schema upgrades for databases created before a
     * feature was added. Each step is idempotent and cheap to run.
     */
    public static function run(): void
    {
        if (!Database::isConnected()) {
            return;
        }

        $database = (string) (Database::pdo()->query('SELECT DATABASE()')->fetchColumn() ?: config('db.database', ''));

        // 1.1 products.expiry_date (expiry tracking feature)
        $column = Database::fetch(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'products', 'expiry_date']
        );

        if ($column === null) {
            try {
                Database::pdo()->exec('ALTER TABLE products ADD COLUMN expiry_date DATE NULL AFTER alert_quantity');
            } catch (\Throwable $e) {
                if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
            try {
                Database::pdo()->exec('CREATE INDEX idx_products_expiry ON products (expiry_date)');
            } catch (\Throwable $e) {
                // Ignore if index already exists
            }
        }

        // 1.2 backfill product_store rows so 0-stock products appear in low-stock alerts
        $defaultStore = Database::fetch('SELECT id FROM stores WHERE is_default = 1 LIMIT 1');
        if ($defaultStore !== null) {
            $storeId = (int) $defaultStore['id'];
            Database::pdo()->exec(
                "INSERT IGNORE INTO product_store (product_id, store_id, quantity, alert_quantity)
                 SELECT p.id, $storeId, 0, p.alert_quantity
                 FROM products p
                 LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = $storeId
                 WHERE ps.id IS NULL"
            );
        }

        // 1.3 index product_store by store so store-scoped inventory/report
        // queries can use the index instead of a full scan.
        $storeIndex = Database::fetch(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$database, 'product_store', 'idx_product_store_store']
        );
        if ($storeIndex === null) {
            try {
                Database::pdo()->exec('CREATE INDEX idx_product_store_store ON product_store (store_id, product_id)');
            } catch (\Throwable $e) {}
        }

        // 2.1 products.commission_rate (distributor commission feature)
        $commissionCol = Database::fetch(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'products', 'commission_rate']
        );
        if ($commissionCol === null) {
            try {
                Database::pdo()->exec('ALTER TABLE products ADD COLUMN commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER tax_rate');
            } catch (\Throwable $e) {
                if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
        }

        // 2.2 distributors table
        $distributorsTable = Database::fetch(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'distributors']
        );
        if ($distributorsTable === null) {
            Database::pdo()->exec(
                "CREATE TABLE IF NOT EXISTS distributors (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(191) NOT NULL,
                    code VARCHAR(191) NULL UNIQUE,
                    phone VARCHAR(50) NULL,
                    email VARCHAR(191) NULL,
                    address TEXT NULL,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 2.3 sales.distributor_id
        $distributorFk = Database::fetch(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'sales', 'distributor_id']
        );
        if ($distributorFk === null) {
            try {
                Database::pdo()->exec('ALTER TABLE sales ADD COLUMN distributor_id INT UNSIGNED NULL AFTER customer_id');
            } catch (\Throwable $e) {
                if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
            try {
                Database::pdo()->exec('ALTER TABLE sales ADD CONSTRAINT fk_sales_distributor FOREIGN KEY (distributor_id) REFERENCES distributors(id) ON DELETE SET NULL');
            } catch (\Throwable $e) {
                // FK may already exist or table may not support it yet
            }
        }

        // 2.4 commissions table
        $commissionsTable = Database::fetch(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'commissions']
        );
        if ($commissionsTable === null) {
            Database::pdo()->exec(
                "CREATE TABLE IF NOT EXISTS commissions (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    sale_id INT UNSIGNED NOT NULL,
                    sale_item_id INT UNSIGNED NOT NULL,
                    distributor_id INT UNSIGNED NOT NULL,
                    product_id INT UNSIGNED NULL,
                    product_name VARCHAR(191) NOT NULL,
                    product_sku VARCHAR(191) NOT NULL,
                    quantity INT NOT NULL,
                    cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                    sell_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                    profit_per_unit DECIMAL(10,2) NOT NULL DEFAULT 0,
                    commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
                    commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    status VARCHAR(50) NOT NULL DEFAULT 'earned',
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT fk_commissions_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
                    CONSTRAINT fk_commissions_sale_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(id) ON DELETE CASCADE,
                    CONSTRAINT fk_commissions_distributor FOREIGN KEY (distributor_id) REFERENCES distributors(id) ON DELETE CASCADE,
                    CONSTRAINT fk_commissions_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
                    KEY idx_commissions_distributor (distributor_id),
                    KEY idx_commissions_sale (sale_id),
                    KEY idx_commissions_status (status),
                    KEY idx_commissions_created (created_at),
                    KEY idx_commissions_distributor_status (distributor_id, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 2.5 commission_payments table
        $commissionPaymentsTable = Database::fetch(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'commission_payments']
        );
        if ($commissionPaymentsTable === null) {
            Database::pdo()->exec(
                "CREATE TABLE IF NOT EXISTS commission_payments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    distributor_id INT UNSIGNED NOT NULL,
                    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    reference VARCHAR(191) NULL,
                    note TEXT NULL,
                    paid_by INT UNSIGNED NULL,
                    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT fk_commission_payments_distributor FOREIGN KEY (distributor_id) REFERENCES distributors(id) ON DELETE CASCADE,
                    CONSTRAINT fk_commission_payments_user FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL,
                    KEY idx_commission_payments_distributor (distributor_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 3.1 sale_items.cost_price (historical COGS/profit reporting)
        $costPriceCol = Database::fetch(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'sale_items', 'cost_price']
        );
        if ($costPriceCol === null) {
            try {
                Database::pdo()->exec('ALTER TABLE sale_items ADD COLUMN cost_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER unit_price');
            } catch (\Throwable $e) {
                if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
        }

        // 3.2 sales index for store-scoped report queries filtered by status
        $salesIndex = Database::fetch(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$database, 'sales', 'idx_sales_store_status_created']
        );
        if ($salesIndex === null) {
            try {
                Database::pdo()->exec('CREATE INDEX idx_sales_store_status_created ON sales (store_id, status, created_at)');
            } catch (\Throwable $e) {}
        }

        // 3.3 commissions.paid_amount (exact partial commission payments)
        $paidAmountCol = Database::fetch(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'commissions', 'paid_amount']
        );
        if ($paidAmountCol === null) {
            try {
                Database::pdo()->exec('ALTER TABLE commissions ADD COLUMN paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER commission_amount');
            } catch (\Throwable $e) {
                if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
        }

        $commissionsIndex = Database::fetch(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$database, 'commissions', 'idx_commissions_distributor_status']
        );
        if ($commissionsIndex === null) {
            try {
                Database::pdo()->exec('CREATE INDEX idx_commissions_distributor_status ON commissions (distributor_id, status)');
            } catch (\Throwable $e) {}
        }

        // Old installs marked commissions paid without tracking the amount.
        Database::pdo()->exec(
            "UPDATE commissions SET paid_amount = commission_amount WHERE status = 'paid' AND paid_amount = 0"
        );

        // 4.1 foundation columns for returns, shifts, payables, credit and security
        $hasColumn = static function (string $table, string $column) use ($database): bool {
            return Database::fetch(
                'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$database, $table, $column]
            ) !== null;
        };
        $addColumn = static function (string $table, string $column, string $definition) use ($hasColumn): void {
            if (!$hasColumn($table, $column)) {
                try {
                    Database::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                } catch (\Throwable $e) {
                    if (!str_contains($e->getMessage(), '1060') && stripos($e->getMessage(), 'Duplicate column') === false) {
                        throw $e;
                    }
                }
            }
        };
        $hasIndex = static function (string $table, string $index) use ($database): bool {
            return Database::fetch(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
                [$database, $table, $index]
            ) !== null;
        };

        $addColumn('users', 'two_factor_secret', 'VARCHAR(64) NULL');
        $addColumn('users', 'two_factor_enabled', 'TINYINT(1) NOT NULL DEFAULT 0');
        $addColumn('users', 'two_factor_recovery_codes', 'TEXT NULL');
        $addColumn('users', 'last_login_at', 'DATETIME NULL');
        $addColumn('users', 'password_changed_at', 'DATETIME NULL');
        $addColumn('customers', 'credit_limit', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
        $addColumn('customers', 'notes', 'TEXT NULL');
        $addColumn('sales', 'shift_id', 'INT UNSIGNED NULL');
        $addColumn('sales', 'discount_type', "VARCHAR(20) NOT NULL DEFAULT 'none'");
        $addColumn('sales', 'discount_value', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
        $addColumn('sales', 'discount_amount', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
        $addColumn('sale_items', 'returned_quantity', 'INT NOT NULL DEFAULT 0');
        $purchasePaidAdded = !$hasColumn('purchases', 'paid_amount');
        $addColumn('purchases', 'paid_amount', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
        if ($purchasePaidAdded) {
            Database::pdo()->exec('UPDATE purchases SET paid_amount = total');
        }
        if (!$hasIndex('sales', 'idx_sales_shift')) {
            Database::pdo()->exec('CREATE INDEX idx_sales_shift ON sales (shift_id)');
        }

        // 4.2 new tables (idempotent for fresh and existing databases)
        $hasTable = static function (string $table) use ($database): bool {
            return Database::fetch(
                'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, $table]
            ) !== null;
        };
        $tables = [
            'stock_movements' => "CREATE TABLE stock_movements (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                store_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NULL,
                type VARCHAR(50) NOT NULL,
                quantity INT NOT NULL,
                balance_after INT NOT NULL DEFAULT 0,
                reference_type VARCHAR(50) NULL,
                reference_id INT UNSIGNED NULL,
                note TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_stock_movements_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
                CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_stock_movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                KEY idx_stock_movements_product_store_created (product_id, store_id, created_at),
                KEY idx_stock_movements_reference (reference_type, reference_id),
                KEY idx_stock_movements_store_created (store_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sale_returns' => "CREATE TABLE sale_returns (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                store_id INT UNSIGNED NOT NULL,
                sale_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                invoice_number VARCHAR(191) NOT NULL UNIQUE,
                subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
                tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                total DECIMAL(10,2) NOT NULL DEFAULT 0,
                reason TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_sale_returns_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
                CONSTRAINT fk_sale_returns_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
                CONSTRAINT fk_sale_returns_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_sale_returns_sale (sale_id),
                KEY idx_sale_returns_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sale_return_items' => "CREATE TABLE sale_return_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sale_return_id INT UNSIGNED NOT NULL,
                sale_item_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NULL,
                product_name VARCHAR(191) NOT NULL,
                product_sku VARCHAR(191) NOT NULL,
                quantity INT NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_sale_return_items_return FOREIGN KEY (sale_return_id) REFERENCES sale_returns(id) ON DELETE CASCADE,
                CONSTRAINT fk_sale_return_items_sale_item FOREIGN KEY (sale_item_id) REFERENCES sale_items(id) ON DELETE CASCADE,
                CONSTRAINT fk_sale_return_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
                KEY idx_sale_return_items_return (sale_return_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'cash_shifts' => "CREATE TABLE cash_shifts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                store_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                opening_float DECIMAL(10,2) NOT NULL DEFAULT 0,
                expected_cash DECIMAL(10,2) NOT NULL DEFAULT 0,
                closing_amount DECIMAL(10,2) NULL,
                variance DECIMAL(10,2) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'open',
                notes TEXT NULL,
                opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                closed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_cash_shifts_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
                CONSTRAINT fk_cash_shifts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_cash_shifts_user_status (user_id, status),
                KEY idx_cash_shifts_store_opened (store_id, opened_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'cash_movements' => "CREATE TABLE cash_movements (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                shift_id INT UNSIGNED NOT NULL,
                store_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                type VARCHAR(50) NOT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                reference_type VARCHAR(50) NULL,
                reference_id INT UNSIGNED NULL,
                note TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_cash_movements_shift FOREIGN KEY (shift_id) REFERENCES cash_shifts(id) ON DELETE CASCADE,
                CONSTRAINT fk_cash_movements_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
                CONSTRAINT fk_cash_movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_cash_movements_shift (shift_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'purchase_payments' => "CREATE TABLE purchase_payments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                purchase_id INT UNSIGNED NOT NULL,
                supplier_id INT UNSIGNED NULL,
                user_id INT UNSIGNED NOT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                method VARCHAR(50) NOT NULL DEFAULT 'cash',
                reference VARCHAR(191) NULL,
                note TEXT NULL,
                paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_purchase_payments_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
                CONSTRAINT fk_purchase_payments_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
                CONSTRAINT fk_purchase_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_purchase_payments_purchase (purchase_id),
                KEY idx_purchase_payments_supplier (supplier_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'customer_payments' => "CREATE TABLE customer_payments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id INT UNSIGNED NOT NULL,
                sale_id INT UNSIGNED NULL,
                user_id INT UNSIGNED NOT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                method VARCHAR(50) NOT NULL DEFAULT 'cash',
                reference VARCHAR(191) NULL,
                note TEXT NULL,
                paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_customer_payments_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
                CONSTRAINT fk_customer_payments_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE SET NULL,
                CONSTRAINT fk_customer_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_customer_payments_customer (customer_id),
                KEY idx_customer_payments_sale (sale_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'audit_logs' => "CREATE TABLE audit_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                action VARCHAR(100) NOT NULL,
                entity_type VARCHAR(100) NULL,
                entity_id INT UNSIGNED NULL,
                details TEXT NULL,
                ip VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                KEY idx_audit_logs_user_created (user_id, created_at),
                KEY idx_audit_logs_entity (entity_type, entity_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'login_attempts' => "CREATE TABLE login_attempts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(191) NOT NULL,
                ip VARCHAR(45) NOT NULL,
                user_agent VARCHAR(255) NULL,
                successful TINYINT(1) NOT NULL DEFAULT 0,
                attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_login_attempts_email_time (email, attempted_at),
                KEY idx_login_attempts_ip_time (ip, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
        foreach ($tables as $table => $sql) {
            if (!$hasTable($table)) {
                Database::pdo()->exec($sql);
            }
        }
    }
}
