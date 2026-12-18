<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

class ReportController
{
    public function index(Request $request): string
    {
        $storeId = user_store_id();
        $dateFrom = (string) $request->query('date_from', date('Y-m-01'));
        $dateTo = (string) $request->query('date_to', date('Y-m-d'));

        // Sargable, index-friendly range: [dateFrom, dateTo] inclusive.
        // Cancelled sales are retained for audit but never count as revenue.
        $range = "s.created_at >= ? AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY) AND s.status = 'completed'";
        $rangeParams = [$dateFrom, $dateTo];

        $totals = Database::fetch(
            "SELECT COUNT(*) AS sale_count, COALESCE(SUM(total), 0) AS total_sales
             FROM sales s WHERE s.store_id = ? AND $range",
            array_merge([$storeId], $rangeParams)
        );
        $totalSales = round((float) $totals['total_sales'], 2);
        $saleCount = (int) $totals['sale_count'];
        $avgSale = $saleCount > 0 ? round($totalSales / $saleCount, 2) : 0.0;

        $totalItems = (int) Database::value(
            "SELECT COALESCE(SUM(si.quantity), 0)
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND $range",
            array_merge([$storeId], $rangeParams)
        );

        $topProducts = Database::fetchAll(
            "SELECT si.product_name, SUM(si.quantity) AS total_qty, SUM(si.subtotal) AS total
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND $range
             GROUP BY si.product_name
             ORDER BY total DESC
             LIMIT 10",
            array_merge([$storeId], $rangeParams)
        );

        $cogs = round((float) Database::value(
            "SELECT COALESCE(SUM(si.cost_price * si.quantity), 0)
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND $range",
            array_merge([$storeId], $rangeParams)
        ), 2);

        $expenses = (float) Database::value(
            'SELECT COALESCE(SUM(amount), 0) FROM expenses e
             WHERE e.store_id = ? AND e.created_at >= ? AND e.created_at < DATE_ADD(?, INTERVAL 1 DAY)',
            [$storeId, $dateFrom, $dateTo]
        );

        $profit = round($totalSales - $cogs - $expenses, 2);

        $perPage = 30;
        $page = max(1, (int) $request->query('page', 1));
        $lastPage = max(1, (int) ceil($saleCount / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $sales = Database::fetchAll(
            "SELECT id, invoice_number, created_at, total
             FROM sales s WHERE s.store_id = ? AND $range
             ORDER BY s.created_at DESC
             LIMIT $perPage OFFSET $offset",
            array_merge([$storeId], $rangeParams)
        );

        return view('reports.index', [
            'title' => 'Reports',
            'sales' => $sales,
            'totalSales' => $totalSales,
            'totalItems' => $totalItems,
            'avgSale' => $avgSale,
            'topProducts' => $topProducts,
            'cogs' => $cogs,
            'expenses' => $expenses,
            'profit' => $profit,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'total' => $saleCount,
            'page' => $page,
            'last_page' => $lastPage,
        ]);
    }

    public function export(Request $request)
    {
        $storeId = user_store_id();
        $dateFrom = (string) $request->query('date_from', date('Y-m-01'));
        $dateTo = (string) $request->query('date_to', date('Y-m-d'));

        $totalSales = (float) Database::value(
            "SELECT COALESCE(SUM(total), 0) FROM sales
             WHERE store_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
             AND status = 'completed'",
            [$storeId, $dateFrom, $dateTo]
        );
        $totalCogs = (float) Database::value(
            "SELECT COALESCE(SUM(si.cost_price * si.quantity), 0)
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND s.created_at >= ? AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY)
             AND s.status = 'completed'",
            [$storeId, $dateFrom, $dateTo]
        );
        $totalExpenses = (float) Database::value(
            'SELECT COALESCE(SUM(amount), 0) FROM expenses
             WHERE store_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)',
            [$storeId, $dateFrom, $dateTo]
        );

        $filename = 'report_' . $dateFrom . '_to_' . $dateTo . '.csv';

        return Response::download($filename, static function () use ($storeId, $dateFrom, $dateTo, $totalSales, $totalCogs, $totalExpenses): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

            $profit = $totalSales - $totalCogs - $totalExpenses;

            // Summary section
            fputcsv($handle, ['JIMS - SALES REPORT'], ',', '"', "\\");
            fputcsv($handle, ['Period:', $dateFrom . ' to ' . $dateTo], ',', '"', "\\");
            fputcsv($handle, [], ',', '"', "\\");
            fputcsv($handle, ['SUMMARY'], ',', '"', "\\");
            fputcsv($handle, ['Total Sales', csv_cell(number_format($totalSales, 2))], ',', '"', "\\");
            fputcsv($handle, ['Cost of Goods Sold', csv_cell(number_format($totalCogs, 2))], ',', '"', "\\");
            fputcsv($handle, ['Total Expenses', csv_cell(number_format($totalExpenses, 2))], ',', '"', "\\");
            fputcsv($handle, ['Net Profit', csv_cell(number_format($profit, 2))], ',', '"', "\\");
            fputcsv($handle, [], ',', '"', "\\");

            // Sales details, streamed in batches so large periods stay light.
            fputcsv($handle, ['SALES DETAILS'], ',', '"', "\\");
            fputcsv($handle, ['Invoice', 'Date', 'Subtotal', 'Tax', 'Total', 'Paid', 'Change', 'Payment Method', 'Status'], ',', '"', "\\");
            $batch = 500;
            $offset = 0;
            while (true) {
                $rows = Database::fetchAll(
                    "SELECT * FROM sales
                     WHERE store_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
                     AND status = 'completed'
                     ORDER BY id DESC
                     LIMIT " . $batch . ' OFFSET ' . $offset,
                    [$storeId, $dateFrom, $dateTo]
                );
                if ($rows === []) {
                    break;
                }
                foreach ($rows as $sale) {
                    fputcsv($handle, [
                        csv_cell($sale['invoice_number']),
                        date('Y-m-d H:i', strtotime((string) $sale['created_at'])),
                        csv_cell(number_format((float) $sale['subtotal'], 2)),
                        csv_cell(number_format((float) $sale['tax_amount'], 2)),
                        csv_cell(number_format((float) $sale['total'], 2)),
                        csv_cell(number_format((float) $sale['paid'], 2)),
                        csv_cell(number_format((float) $sale['change'], 2)),
                        csv_cell($sale['payment_method']),
                        csv_cell($sale['status']),
                    ], ',', '"', "\\");
                }
                if (count($rows) < $batch) {
                    break;
                }
                $offset += $batch;
            }
            fputcsv($handle, [], ',', '"', "\\");

            // Expense details, streamed in batches.
            fputcsv($handle, ['EXPENSES DETAILS'], ',', '"', "\\");
            fputcsv($handle, ['Date', 'Type', 'Description', 'Amount', 'Note'], ',', '"', "\\");
            $offset = 0;
            while (true) {
                $rows = Database::fetchAll(
                    'SELECT * FROM expenses
                     WHERE store_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
                     ORDER BY id DESC
                     LIMIT ' . $batch . ' OFFSET ' . $offset,
                    [$storeId, $dateFrom, $dateTo]
                );
                if ($rows === []) {
                    break;
                }
                foreach ($rows as $expense) {
                    fputcsv($handle, [
                        date('Y-m-d', strtotime((string) $expense['created_at'])),
                        csv_cell($expense['type']),
                        csv_cell($expense['description']),
                        csv_cell(number_format((float) $expense['amount'], 2)),
                        csv_cell($expense['note'] ?? ''),
                    ], ',', '"', "\\");
                }
                if (count($rows) < $batch) {
                    break;
                }
                $offset += $batch;
            }

            fclose($handle);
        }, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function commissions(Request $request): string
    {
        $where = '1=1';
        $params = [];

        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        if ($dateFrom !== '') {
            $where .= ' AND c.created_at >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where .= ' AND c.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $dateTo;
        }

        $distributorId = (int) $request->query('distributor_id', 0);
        if ($distributorId > 0) {
            $where .= ' AND c.distributor_id = ?';
            $params[] = $distributorId;
        }

        $status = (string) $request->query('status', '');
        if ($status !== '' && in_array($status, ['earned', 'reversed', 'paid'], true)) {
            $where .= ' AND c.status = ?';
            $params[] = $status;
        }

        $perPage = 30;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM commissions c WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $commissions = Database::fetchAll(
            "SELECT c.*, d.name AS distributor_name, d.code AS distributor_code
             FROM commissions c
             JOIN distributors d ON d.id = c.distributor_id
             WHERE $where
             ORDER BY c.created_at DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        $distributors = Database::fetchAll(
            'SELECT id, name FROM distributors WHERE is_active = 1 ORDER BY name ASC'
        );

        $summary = Database::fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN c.status IN ('earned', 'paid') THEN c.commission_amount ELSE 0 END), 0) AS total_earned,
                COALESCE(SUM(c.paid_amount), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN c.status = 'earned' THEN c.commission_amount - c.paid_amount ELSE 0 END), 0) AS total_outstanding,
                COALESCE(SUM(CASE WHEN c.status = 'reversed' THEN c.commission_amount ELSE 0 END), 0) AS total_reversed
             FROM commissions c WHERE $where",
            $params
        );

        return view('reports.commissions', [
            'title' => 'Commission Report',
            'commissions' => $commissions,
            'distributors' => $distributors,
            'summary' => $summary,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filterDistributorId' => $distributorId,
            'filterStatus' => $status,
        ]);
    }

    public function commissionsExport(Request $request)
    {
        $where = '1=1';
        $params = [];

        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        if ($dateFrom !== '') {
            $where .= ' AND c.created_at >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where .= ' AND c.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $dateTo;
        }

        $distributorId = (int) $request->query('distributor_id', 0);
        if ($distributorId > 0) {
            $where .= ' AND c.distributor_id = ?';
            $params[] = $distributorId;
        }

        $status = (string) $request->query('status', '');
        if ($status !== '' && in_array($status, ['earned', 'reversed', 'paid'], true)) {
            $where .= ' AND c.status = ?';
            $params[] = $status;
        }

        $filename = 'commission_report_' . date('Y-m-d') . '.csv';

        return Response::download($filename, static function () use ($where, $params): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['JIMS - COMMISSION REPORT'], ',', '"', "\\");
            fputcsv($handle, ['Generated:', date('Y-m-d H:i')], ',', '"', "\\");
            fputcsv($handle, [], ',', '"', "\\");
            fputcsv($handle, ['Date', 'Invoice', 'Distributor', 'Product', 'SKU', 'Qty', 'Cost', 'Sell', 'Profit/Unit', 'Rate %', 'Commission', 'Paid', 'Balance', 'Status'], ',', '"', "\\");

            $batch = 500;
            $offset = 0;
            while (true) {
                $rows = Database::fetchAll(
                    "SELECT c.*, d.name AS distributor_name, s.invoice_number
                     FROM commissions c
                     JOIN distributors d ON d.id = c.distributor_id
                     LEFT JOIN sales s ON s.id = c.sale_id
                     WHERE $where
                     ORDER BY c.created_at DESC
                     LIMIT $batch OFFSET $offset",
                    $params
                );
                if ($rows === []) { break; }
                foreach ($rows as $r) {
                    $commission = (float) $r['commission_amount'];
                    $paid = (float) $r['paid_amount'];
                    $balance = $r['status'] === 'earned' ? round($commission - $paid, 2) : 0.0;

                    fputcsv($handle, [
                        date('Y-m-d H:i', strtotime((string) $r['created_at'])),
                        csv_cell($r['invoice_number'] ?? ''),
                        csv_cell($r['distributor_name']),
                        csv_cell($r['product_name']),
                        csv_cell($r['product_sku']),
                        (int) $r['quantity'],
                        csv_cell(number_format((float) $r['cost_price'], 2)),
                        csv_cell(number_format((float) $r['sell_price'], 2)),
                        csv_cell(number_format((float) $r['profit_per_unit'], 2)),
                        number_format((float) $r['commission_rate'], 2),
                        csv_cell(number_format($commission, 2)),
                        csv_cell(number_format($paid, 2)),
                        csv_cell(number_format($balance, 2)),
                        csv_cell($r['status']),
                    ], ',', '"', "\\");
                }
                if (count($rows) < $batch) { break; }
                $offset += $batch;
            }

            fclose($handle);
        }, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
