<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Models\CashShift;
use App\Models\Setting;

class CopilotAgent
{
    private int $storeId;
    private string $role;
    private bool $isManager;
    private string $symbol;
    private string $storeName;

    /** @var array<int, string> */
    private array $toolsUsed = [];

    /** @var array<int, array<string, mixed>> */
    private array $cards = [];

    /** @var array<int, array<string, string>> */
    private array $actions = [];

    /** @var array<int, string> */
    private array $suggestions = [];

    public function __construct()
    {
        $store = current_store();
        $this->storeId = (int) ($store['id'] ?? user_store_id());
        $this->symbol = (string) ($store['currency_symbol'] ?? '₦');
        $this->storeName = (string) ($store['name'] ?? config('app.name', 'Jeilo IMS'));
        $this->role = (string) (Auth::role() ?? 'cashier');
        $this->isManager = in_array($this->role, ['admin', 'manager'], true);
    }

    /**
     * Execute the agentic reasoning loop: classify user intent(s), invoke live
     * store tools + feature knowledge base, and synthesize a plain-language response.
     *
     * @param array<string, mixed> $context
     * @return array{
     *   reply: string,
     *   tools_used: array<int, string>,
     *   cards: array<int, array<string, mixed>>,
     *   actions: array<int, array<string, string>>,
     *   suggestions: array<int, string>
     * }
     */
    public function respond(string $prompt, array $context = []): array
    {
        $clean = trim($prompt);
        if ($clean === '') {
            return $this->welcomeResponse();
        }

        $q = strtolower($clean);
        $parts = [];

        // 1. Agentic write action: create a report preset from natural language
        if ($this->isManager && preg_match('/\b(save|create|add)\b.*\bpreset\b/', $q)) {
            $parts[] = $this->toolCreatePreset($clean);
        }

        // 2. Full daily store briefing ("brief me", "summary", "copilot", "overview", "status")
        $isBriefing = (bool) preg_match('/\b(brief|briefing|overview|daily update|store status|how is the store|how are we doing)\b/', $q);

        // 3. How-to / feature walkthrough requests
        $isHowTo = (bool) preg_match('/\b(how (do|to|can)|guide|help me|explain|what is|where (is|do)|steps to|tutorial|walkthrough|feature)\b/', $q);

        // 4. Specific live data intents
        $wantsProfit = (bool) preg_match('/\b(profit|revenue|sales today|daily sales|cogs|margin|expense|expenses|income|earning|summary|how much did we sell|today\'?s? sales)\b/', $q);
        $wantsRestock = (bool) preg_match('/\b(restock|reorder|low stock|out of stock|stockout|run out|running low|predict|forecast|replenish|buy next)\b/', $q);
        $wantsExpiry = (bool) preg_match('/\b(expir|expired|spoil|dead stock|slow moving|unsold|shelf life)\b/', $q);
        $wantsShift = (bool) preg_match('/\b(shift|drawer|float|variance|register|cashier cash)\b/', $q);
        $wantsCreditComm = (bool) preg_match('/\b(credit|debt|owe|receivable|commission|distributor|payable|supplier due)\b/', $q);
        $wantsLookup = (bool) preg_match('/\b(price of|stock of|how many|check stock|find product|do we have|available)\b/', $q);

        if ($isHowTo && !$isBriefing && !$wantsProfit && !$wantsRestock && !$wantsExpiry) {
            $parts[] = $this->toolFeatureGuide($q, $context);
        } else {
            if ($isBriefing) {
                $parts[] = $this->toolDailyProfitSummary('today');
                $parts[] = $this->toolPredictRestocks();
                $parts[] = $this->toolCheckExpiryAndDeadStock();
                $parts[] = $this->toolCashShiftStatus();
            } else {
                if ($wantsProfit) {
                    $period = $this->detectPeriod($q);
                    $parts[] = $this->toolDailyProfitSummary($period);
                }
                if ($wantsRestock) {
                    $parts[] = $this->toolPredictRestocks();
                }
                if ($wantsExpiry) {
                    $parts[] = $this->toolCheckExpiryAndDeadStock();
                }
                if ($wantsShift && !$isHowTo) {
                    $parts[] = $this->toolCashShiftStatus();
                }
                if ($wantsCreditComm && !$isHowTo) {
                    $parts[] = $this->toolCreditAndCommissions();
                }
                if ($wantsLookup) {
                    $parts[] = $this->toolLookupProduct($clean);
                }
                if ($isHowTo) {
                    $parts[] = $this->toolFeatureGuide($q, $context);
                }
            }
        }

        // Fallback: try product lookup or feature guide so the user always gets a helpful answer
        if ($parts === []) {
            $guide = $this->matchFeatureTopic($q);
            if ($guide !== null) {
                $parts[] = $this->toolFeatureGuide($q, $context);
            } else {
                $lookup = $this->tryImplicitProductSearch($clean);
                if ($lookup !== null) {
                    $parts[] = $lookup;
                } else {
                    $parts[] = $this->toolFeatureGuide($q, $context);
                }
            }
        }

        if ($this->suggestions === []) {
            $this->suggestions = $this->defaultSuggestions();
        }

        return [
            'reply' => implode("\n\n", array_filter($parts)),
            'tools_used' => array_values(array_unique($this->toolsUsed)),
            'cards' => array_slice($this->cards, 0, 6),
            'actions' => $this->dedupeActions($this->actions),
            'suggestions' => array_slice(array_values(array_unique($this->suggestions)), 0, 4),
        ];
    }

    private function welcomeResponse(): array
    {
        return [
            'reply' => "Hello! I'm the {$this->storeName} AI Store Copilot. Ask me by text or voice to summarize today's profit, predict restocks, flag expiring items, check your cash shift, look up a product, or guide you through any feature in Jeilo IMS.",
            'tools_used' => [],
            'cards' => [],
            'actions' => [
                ['label' => 'Open POS Terminal', 'url' => '/pos', 'kind' => 'nav'],
            ],
            'suggestions' => $this->defaultSuggestions(),
        ];
    }

    private function detectPeriod(string $q): string
    {
        if (str_contains($q, 'yesterday')) {
            return 'yesterday';
        }
        if (str_contains($q, 'week') || str_contains($q, '7 day')) {
            return 'week';
        }
        if (str_contains($q, 'month')) {
            return 'month';
        }

        return 'today';
    }

    private function toolDailyProfitSummary(string $period): string
    {
        $this->toolsUsed[] = 'daily_profit_summary';

        [$from, $to, $label] = match ($period) {
            'yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day')), 'Yesterday'],
            'week' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d'), 'Last 7 Days'],
            'month' => [date('Y-m-01'), date('Y-m-d'), 'This Month'],
            default => [date('Y-m-d'), date('Y-m-d'), 'Today'],
        };

        if (!$this->isManager) {
            $mySales = Database::fetch(
                "SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS gross
                 FROM sales
                 WHERE store_id = ? AND user_id = ? AND status = 'completed'
                   AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)",
                [$this->storeId, (int) Auth::id(), $from, $to]
            );
            $cnt = (int) ($mySales['cnt'] ?? 0);
            $gross = (float) ($mySales['gross'] ?? 0);

            $this->cards[] = [
                'title' => "$label (Your Register)",
                'metric' => $this->fmt($gross),
                'detail' => "$cnt completed sale(s)",
                'tone' => 'primary',
            ];
            $this->actions[] = ['label' => 'View Sales', 'url' => '/sales', 'kind' => 'nav'];

            return "$label you completed $cnt sale(s) totaling {$this->fmt($gross)}. Full store profit & COGS reports are restricted to managers and admins.";
        }

        $totals = Database::fetch(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS gross
             FROM sales
             WHERE store_id = ? AND status = 'completed'
               AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$this->storeId, $from, $to]
        );
        $saleCount = (int) ($totals['cnt'] ?? 0);
        $grossSales = round((float) ($totals['gross'] ?? 0), 2);

        $returnsTotal = round((float) Database::value(
            "SELECT COALESCE(SUM(sr.total), 0)
             FROM sale_returns sr
             INNER JOIN sales s ON s.id = sr.sale_id
             WHERE sr.store_id = ? AND s.status = 'completed'
               AND sr.created_at >= ? AND sr.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$this->storeId, $from, $to]
        ), 2);

        $netSales = round(max(0.0, $grossSales - $returnsTotal), 2);

        $soldCogs = (float) Database::value(
            "SELECT COALESCE(SUM(si.cost_price * si.quantity), 0)
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND s.status = 'completed'
               AND s.created_at >= ? AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$this->storeId, $from, $to]
        );
        $returnedCogs = (float) Database::value(
            "SELECT COALESCE(SUM(sri.cost_price * sri.quantity), 0)
             FROM sale_return_items sri
             INNER JOIN sale_returns sr ON sr.id = sri.sale_return_id
             INNER JOIN sales s ON s.id = sr.sale_id
             WHERE sr.store_id = ? AND s.status = 'completed'
               AND sr.created_at >= ? AND sr.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            [$this->storeId, $from, $to]
        );
        $cogs = round(max(0.0, $soldCogs - $returnedCogs), 2);

        $expenses = round((float) Database::value(
            'SELECT COALESCE(SUM(amount), 0) FROM expenses
             WHERE store_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)',
            [$this->storeId, $from, $to]
        ), 2);

        $netProfit = round($netSales - $cogs - $expenses, 2);
        $marginPct = $netSales > 0 ? round(($netProfit / $netSales) * 100, 1) : 0.0;

        $top = Database::fetch(
            "SELECT si.product_name, SUM(si.quantity) AS qty
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE s.store_id = ? AND s.status = 'completed'
               AND s.created_at >= ? AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY)
             GROUP BY si.product_name
             ORDER BY qty DESC
             LIMIT 1",
            [$this->storeId, $from, $to]
        );

        $this->cards[] = [
            'title' => "$label Net Profit",
            'metric' => $this->fmt($netProfit),
            'detail' => "Net Sales {$this->fmt($netSales)} · COGS {$this->fmt($cogs)} · Exp {$this->fmt($expenses)}",
            'tone' => $netProfit >= 0 ? 'success' : 'danger',
        ];
        $this->actions[] = ['label' => 'Open P&L Report', 'url' => "/reports?date_from=$from&date_to=$to", 'kind' => 'nav'];

        if ($saleCount === 0 && $expenses <= 0) {
            return "$label ($from to $to): No completed sales or expenses recorded yet.";
        }

        $returnNote = $returnsTotal > 0 ? " (after {$this->fmt($returnsTotal)} in returns)" : '';
        $topNote = $top ? " Top mover: {$top['product_name']} (" . (int) $top['qty'] . " sold)." : '';

        return "$label ($from" . ($from !== $to ? " to $to" : '') . "): $saleCount sale(s) generated {$this->fmt($netSales)} in net sales{$returnNote}. "
            . "After {$this->fmt($cogs)} in COGS and {$this->fmt($expenses)} in expenses, your net profit is {$this->fmt($netProfit)} ({$marginPct}% margin).{$topNote}";
    }

    private function toolPredictRestocks(): string
    {
        $this->toolsUsed[] = 'predict_restocks';

        $rows = Database::fetchAll(
            "SELECT p.id, p.name, p.sku,
                    COALESCE(ps.quantity, 0) AS stock,
                    COALESCE(ps.alert_quantity, p.alert_quantity) AS alert_qty,
                    COALESCE((
                        SELECT SUM(si.quantity - COALESCE(si.returned_quantity, 0))
                        FROM sale_items si
                        INNER JOIN sales s ON s.id = si.sale_id
                        WHERE si.product_id = p.id
                          AND s.store_id = ?
                          AND s.status = 'completed'
                          AND s.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                    ), 0) AS sold_14d
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1
             ORDER BY COALESCE(ps.quantity, 0) ASC, sold_14d DESC",
            [$this->storeId, $this->storeId]
        );

        $urgent = [];
        foreach ($rows as $row) {
            $stock = max(0, (int) $row['stock']);
            $alert = max(1, (int) $row['alert_qty']);
            $sold14 = max(0, (int) $row['sold_14d']);
            $dailyRate = $sold14 / 14.0;
            $daysLeft = $dailyRate > 0 ? round($stock / $dailyRate, 1) : null;

            $needsRestock = $stock <= $alert || ($daysLeft !== null && $daysLeft <= 7.0);
            if (!$needsRestock) {
                continue;
            }

            $targetStock = max($alert * 2, (int) ceil($dailyRate * 14));
            $suggestedQty = max(1, $targetStock - $stock);

            $urgent[] = [
                'name' => (string) $row['name'],
                'sku' => (string) $row['sku'],
                'stock' => $stock,
                'daily_rate' => $dailyRate,
                'days_left' => $daysLeft,
                'suggested' => $suggestedQty,
            ];
        }

        usort($urgent, static function (array $a, array $b): int {
            $aScore = ($a['stock'] === 0 ? -1000 : ($a['days_left'] ?? 999)) - ($a['daily_rate'] * 2);
            $bScore = ($b['stock'] === 0 ? -1000 : ($b['days_left'] ?? 999)) - ($b['daily_rate'] * 2);

            return $aScore <=> $bScore;
        });

        $this->actions[] = ['label' => 'Review Low Stock', 'url' => '/inventory?filter=low', 'kind' => 'nav'];
        if ($this->isManager) {
            $this->actions[] = ['label' => 'Create Purchase Order', 'url' => '/purchases', 'kind' => 'nav'];
        }

        if ($urgent === []) {
            $this->cards[] = [
                'title' => 'Restock Forecast',
                'metric' => 'Healthy',
                'detail' => 'No products are below reorder level or within 7-day stockout risk.',
                'tone' => 'success',
            ];

            return 'Stock levels look healthy: no active items are below their reorder threshold or predicted to stock out within 7 days.';
        }

        $topItems = array_slice($urgent, 0, 5);
        $lines = [];
        foreach ($topItems as $item) {
            $eta = $item['stock'] === 0
                ? 'OUT OF STOCK'
                : ($item['days_left'] !== null ? "~{$item['days_left']} days left" : 'below alert level');
            $lines[] = "{$item['name']} ({$item['stock']} left, {$eta} — suggest +{$item['suggested']})";
        }

        $this->cards[] = [
            'title' => 'Restock Priority',
            'metric' => count($urgent) . ' SKU(s)',
            'detail' => implode(' · ', array_slice(array_column($topItems, 'name'), 0, 3)),
            'tone' => 'warning',
        ];

        return 'Restock prediction (' . count($urgent) . ' item(s) need attention based on 14-day sales velocity & reorder thresholds): '
            . implode('; ', $lines) . '.';
    }

    private function toolCheckExpiryAndDeadStock(): string
    {
        $this->toolsUsed[] = 'check_expiry_and_dead_stock';

        $alertDays = (int) Setting::get('expiry_alert_days', 30);
        $today = date('Y-m-d');

        $expiring = Database::fetchAll(
            'SELECT p.name, p.sku, p.expiry_date, p.sell_price, ps.quantity AS stock
             FROM products p
             INNER JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE ps.quantity > 0
               AND p.expiry_date IS NOT NULL
               AND p.expiry_date < DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY p.expiry_date ASC
             LIMIT 10',
            [$this->storeId, $alertDays]
        );

        $expiredCount = 0;
        $soonCount = 0;
        $valueAtRisk = 0.0;
        $highlights = [];

        foreach ($expiring as $item) {
            $qty = (int) $item['stock'];
            $valueAtRisk += $qty * (float) $item['sell_price'];
            if ((string) $item['expiry_date'] < $today) {
                $expiredCount++;
                $highlights[] = "{$item['name']} (EXPIRED {$item['expiry_date']}, qty $qty — blocked at POS)";
            } else {
                $soonCount++;
                $highlights[] = "{$item['name']} (expiring {$item['expiry_date']}, qty $qty)";
            }
        }

        $deadCount = (int) Database::value(
            "SELECT COUNT(*)
             FROM products p
             INNER JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1 AND ps.quantity > 0
               AND NOT EXISTS (
                   SELECT 1 FROM sale_items si
                   INNER JOIN sales s ON s.id = si.sale_id
                   WHERE si.product_id = p.id AND s.store_id = ? AND s.status = 'completed'
                     AND s.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
               )",
            [$this->storeId, $this->storeId]
        );

        $this->actions[] = ['label' => 'Check Expiry Alerts', 'url' => '/inventory', 'kind' => 'nav'];

        $this->cards[] = [
            'title' => "Expiry Window ({$alertDays}d)",
            'metric' => ($expiredCount + $soonCount) . ' Alert(s)',
            'detail' => "{$expiredCount} expired · {$soonCount} expiring soon · Value at risk {$this->fmt($valueAtRisk)}",
            'tone' => $expiredCount > 0 ? 'danger' : ($soonCount > 0 ? 'warning' : 'success'),
        ];

        if ($expiring === []) {
            return "No stocked products are expired or expiring within your {$alertDays}-day alert window. Dead stock (unsold 90+ days): {$deadCount} SKU(s).";
        }

        $advice = $soonCount > 0
            ? ' Consider a quick clearance discount on expiring-soon items before they reach their cutoff date.'
            : '';

        return "Expiry watch ({$alertDays}-day window): {$expiredCount} expired (automatically blocked from POS sale) and {$soonCount} expiring soon, with {$this->fmt($valueAtRisk)} in retail value at risk. Top items: "
            . implode('; ', array_slice($highlights, 0, 4)) . ". Dead stock (90+ days): {$deadCount} SKU(s).{$advice}";
    }

    private function toolCashShiftStatus(): string
    {
        $this->toolsUsed[] = 'check_cash_shift';

        $current = CashShift::currentForUser();
        $this->actions[] = ['label' => 'Open Cash Shifts', 'url' => '/shifts', 'kind' => 'nav'];

        if ($current !== null) {
            $expected = CashShift::expectedCash((int) $current['id']);
            $this->cards[] = [
                'title' => 'Your Open Shift #' . (int) $current['id'],
                'metric' => $this->fmt($expected),
                'detail' => 'Expected drawer cash (float ' . $this->fmt((float) $current['opening_float']) . ')',
                'tone' => 'primary',
            ];

            return "Your shift #" . (int) $current['id'] . " is currently open since {$current['opened_at']}. Opening float was {$this->fmt((float) $current['opening_float'])}, and expected drawer cash right now is {$this->fmt($expected)}.";
        }

        if ($this->isManager) {
            $lastClosed = Database::fetch(
                "SELECT cs.*, u.name AS user_name
                 FROM cash_shifts cs
                 LEFT JOIN users u ON u.id = cs.user_id
                 WHERE cs.store_id = ? AND cs.status = 'closed'
                 ORDER BY cs.id DESC
                 LIMIT 1",
                [$this->storeId]
            );
            if ($lastClosed !== null) {
                $var = (float) $lastClosed['variance'];
                return "You don't have an open shift right now. The last closed store shift (#" . (int) $lastClosed['id'] . " by " . ($lastClosed['user_name'] ?? 'staff') . ") closed with expected {$this->fmt((float) $lastClosed['expected_cash'])}, counted {$this->fmt((float) $lastClosed['closing_amount'])}, variance {$this->fmt($var)}.";
            }
        }

        return 'You do not have an open cash shift right now. Open a shift on the Cash Shifts page before taking cash sales so your drawer reconciles accurately.';
    }

    private function toolCreditAndCommissions(): string
    {
        $this->toolsUsed[] = 'credit_and_commissions';

        if (!$this->isManager) {
            return 'Customer credit ledgers and distributor commission balances are only available to managers and administrators.';
        }

        $creditDue = round((float) Database::value(
            "SELECT COALESCE(SUM(total - paid), 0)
             FROM sales
             WHERE store_id = ? AND status = 'completed' AND total > paid",
            [$this->storeId]
        ), 2);

        $commDue = round((float) Database::value(
            "SELECT COALESCE(SUM(commission_amount - paid_amount), 0)
             FROM commissions
             WHERE status = 'earned' AND paid_amount < commission_amount"
        ), 2);

        $supplierDue = round((float) Database::value(
            'SELECT COALESCE(SUM(total - paid_amount), 0)
             FROM purchases
             WHERE store_id = ? AND total > paid_amount',
            [$this->storeId]
        ), 2);

        $this->cards[] = [
            'title' => 'Receivables & Payables',
            'metric' => $this->fmt($creditDue),
            'detail' => "Customer credit owed · Comm. due {$this->fmt($commDue)} · Supplier due {$this->fmt($supplierDue)}",
            'tone' => 'primary',
        ];
        $this->actions[] = ['label' => 'Customers', 'url' => '/customers', 'kind' => 'nav'];
        $this->actions[] = ['label' => 'Commissions', 'url' => '/reports/commissions', 'kind' => 'nav'];

        return "Balances summary: Customers owe {$this->fmt($creditDue)} on credit sales, unpaid distributor commissions total {$this->fmt($commDue)}, and unpaid supplier purchase orders total {$this->fmt($supplierDue)}.";
    }

    private function toolLookupProduct(string $prompt): string
    {
        $this->toolsUsed[] = 'lookup_product';

        $term = $this->extractSearchTerm($prompt);
        if ($term === '') {
            $this->actions[] = ['label' => 'Browse Inventory', 'url' => '/inventory?filter=all', 'kind' => 'nav'];
            return 'Tell me the product name, SKU, or barcode you want to check (for example: "check stock of milk" or "price of PROD-001").';
        }

        $like = '%' . $term . '%';
        $matches = Database::fetchAll(
            'SELECT p.id, p.name, p.sku, p.barcode, p.sell_price, p.cost_price, p.expiry_date, p.is_active,
                    COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.name LIKE ? OR p.sku LIKE ? OR p.barcode = ?
             ORDER BY p.is_active DESC, p.name ASC
             LIMIT 5',
            [$this->storeId, $like, $like, $term]
        );

        if ($matches === []) {
            return "I couldn't find any product matching \"$term\". Try searching by partial name, SKU, or barcode on the POS or Inventory page.";
        }

        $lines = [];
        foreach ($matches as $m) {
            $exp = !empty($m['expiry_date']) ? ", exp {$m['expiry_date']}" : '';
            $status = (int) $m['is_active'] === 1 ? '' : ' [Inactive]';
            $lines[] = "{$m['name']} ({$m['sku']}): {$this->fmt((float) $m['sell_price'])}, " . (int) $m['stock'] . " in stock{$exp}{$status}";
        }

        $first = $matches[0];
        $this->cards[] = [
            'title' => (string) $first['name'],
            'metric' => $this->fmt((float) $first['sell_price']),
            'detail' => (int) $first['stock'] . ' in stock · SKU ' . $first['sku'],
            'tone' => (int) $first['stock'] > 0 ? 'success' : 'danger',
        ];
        $this->actions[] = ['label' => 'Search in Inventory', 'url' => '/inventory?filter=all&search=' . urlencode($term), 'kind' => 'nav'];

        return 'Matching product(s): ' . implode('; ', $lines) . '.';
    }

    private function tryImplicitProductSearch(string $prompt): ?string
    {
        $words = preg_split('/\s+/', trim($prompt)) ?: [];
        if (count($words) > 4 || strlen($prompt) < 2) {
            return null;
        }
        $term = trim($prompt);
        $like = '%' . $term . '%';
        $found = Database::fetch(
            'SELECT p.name, p.sku, p.sell_price, COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.name LIKE ? OR p.sku = ? OR p.barcode = ?
             LIMIT 1',
            [$this->storeId, $like, $term, $term]
        );
        if ($found === null) {
            return null;
        }

        return $this->toolLookupProduct($term);
    }

    private function toolCreatePreset(string $prompt): string
    {
        $this->toolsUsed[] = 'create_report_preset';

        $filterType = 'all';
        if (str_contains($prompt, 'low')) {
            $filterType = 'low';
        } elseif (str_contains($prompt, 'out')) {
            $filterType = 'out';
        } elseif (str_contains($prompt, 'in stock')) {
            $filterType = 'in';
        } elseif (str_contains($prompt, 'sales')) {
            $filterType = 'sales';
        } elseif (str_contains($prompt, 'purchase')) {
            $filterType = 'purchases';
        } elseif (str_contains($prompt, 'return')) {
            $filterType = 'returns';
        } elseif (str_contains($prompt, 'shift')) {
            $filterType = 'shifts';
        }

        $name = 'Copilot ' . ucfirst($filterType) . ' Preset';
        if (preg_match('/(?:named|called)\s+["\']?([^"\']{2,60})["\']?/i', $prompt, $m)) {
            $name = trim($m[1]);
        }

        $id = Database::insert('report_presets', [
            'name' => $name,
            'user_id' => Auth::id(),
            'filter_type' => $filterType,
            'search_term' => null,
            'is_shared' => str_contains(strtolower($prompt), 'shared') ? 1 : 0,
        ]);

        Audit::log('report_preset.created', 'report_preset', $id, [
            'name' => $name,
            'filter_type' => $filterType,
            'via' => 'copilot',
        ]);

        $this->actions[] = ['label' => 'View Report Presets', 'url' => '/report-presets', 'kind' => 'nav'];

        return "Done! I saved a new preset named \"$name\" targeting \"$filterType\". You can apply or manage it anytime in Report Presets.";
    }

    private function toolFeatureGuide(string $q, array $context): string
    {
        $this->toolsUsed[] = 'feature_guide';

        $topic = $this->matchFeatureTopic($q);
        $currentPage = (string) ($context['path'] ?? '');

        if ($topic === 'barcode') {
            if ($currentPage === '/pos') {
                $this->actions[] = ['label' => 'Launch Camera Scanner', 'uiAction' => 'open-pos-scanner', 'kind' => 'ui'];
            }
            $this->actions[] = ['label' => 'Open POS Terminal', 'url' => '/pos', 'kind' => 'nav'];

            return "How Barcode Scanning works in Jeilo IMS:\n"
                . "1. Phone / Webcam Scanner: In POS (or Create/Edit Product), click 'Scan'. Allow camera access (requires HTTPS or localhost). Switch lenses or toggle flash anytime.\n"
                . "2. Hardware USB/Bluetooth Readers: Simply scan any barcode while on POS or a barcode input—Jeilo IMS auto-detects rapid scanner keystrokes and adds the matching SKU/barcode directly to the cart.";
        }

        if ($topic === 'pos') {
            $this->actions[] = ['label' => 'Open POS Terminal', 'url' => '/pos', 'kind' => 'nav'];

            return "Using the POS Terminal:\n"
                . "1. Find items via Search (F2), Category pills, Recent Favourites, or the Camera/USB Scanner.\n"
                . "2. Adjust quantities with +/- or type directly into the quantity box; optionally select a Customer (F4), Distributor, or Discount.\n"
                . "3. Click 'Hold' to park a customer's cart and serve someone else, or choose Cash / Card / Mobile / Transfer / Credit / Split Payment and press Complete Sale (F8).\n"
                . "4. Expired products are automatically blocked from checkout.";
        }

        if ($topic === 'returns') {
            $this->actions[] = ['label' => 'Open Sales Records', 'url' => '/sales', 'kind' => 'nav'];
            $this->actions[] = ['label' => 'View Returns', 'url' => '/returns', 'kind' => 'nav'];

            return "Processing Returns & Cancellations:\n"
                . "1. Open Sales Records and click 'View' on the completed invoice.\n"
                . "2. Under 'Process Return', enter the return quantity per item and an optional reason, then submit—stock is restored, discounts/tax are prorated, and cash drawer refunds/commissions update automatically.\n"
                . "3. Managers/Admins can also cancel an entire sale from the invoice page to reverse all remaining stock and commissions.";
        }

        if ($topic === 'shifts') {
            $this->actions[] = ['label' => 'Open Cash Shifts', 'url' => '/shifts', 'kind' => 'nav'];

            return "Managing Cash Drawer Shifts:\n"
                . "1. Before taking cash sales, go to Cash Shifts and enter your Opening Float to open a shift.\n"
                . "2. Cash sales and cash refunds automatically log to your active shift; you can also record manual Pay In / Pay Out drawer movements.\n"
                . "3. At end of day, click Close Shift and enter the counted cash—Jeilo IMS calculates your exact expected cash and variance.";
        }

        if ($topic === 'expiry') {
            $this->actions[] = ['label' => 'Open Inventory', 'url' => '/inventory', 'kind' => 'nav'];
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Store Settings', 'url' => '/settings', 'kind' => 'nav'];
            }

            return "Expiry Alert Window & Checkout Blocking:\n"
                . "1. Set each product's Expiry Date when creating or editing a product (or via CSV import).\n"
                . "2. Managers/Admins configure the Expiry Alert Window (1–365 days) in Settings.\n"
                . "3. Items inside the window appear amber on Dashboard & Inventory; past-date items appear red and are strictly blocked from sale at POS.";
        }

        if ($topic === 'products') {
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Manage Products', 'url' => '/products', 'kind' => 'nav'];
                $this->actions[] = ['label' => 'Add Product', 'url' => '/products/create', 'kind' => 'nav'];
            }

            return "Products & Bulk CSV Import (Managers/Admins):\n"
                . "1. Go to Catalog & Stock -> Products to add single items (with cost, sell price, tax %, commission %, alert level, and optional expiry date) or manage Categories, Brands, and Units.\n"
                . "2. For bulk upload, download the Sample CSV Template on the Products page, fill your rows, and upload via 'Import Products from CSV'.";
        }

        if ($topic === 'purchases') {
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Open Purchases', 'url' => '/purchases', 'kind' => 'nav'];
                $this->actions[] = ['label' => 'Suppliers', 'url' => '/suppliers', 'kind' => 'nav'];
            }

            return "Purchases & Supplier Payables (Managers/Admins):\n"
                . "1. Open Catalog & Stock -> Purchases, select a Supplier, and add line items.\n"
                . "2. Saving a PO automatically increments store stock, refreshes the product's current cost price (without altering past sale COGS), and logs stock movements.\n"
                . "3. If paid partially, record follow-up supplier payments directly on the purchase row.";
        }

        if ($topic === 'commissions') {
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Distributors', 'url' => '/distributors', 'kind' => 'nav'];
                $this->actions[] = ['label' => 'Commission Report', 'url' => '/reports/commissions', 'kind' => 'nav'];
            }

            return "Distributor Commissions:\n"
                . "1. Set a Commission Rate (%) on products and create sales reps under Sales & Orders -> Distributors.\n"
                . "2. Select a Distributor during POS checkout—commission is earned on profit: (Sell Price - Cost Price) × Qty × Rate%.\n"
                . "3. Pay out partial or full balances FIFO from the Distributors page, and track everything in Commission Reports.";
        }

        if ($topic === 'credit') {
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Customers', 'url' => '/customers', 'kind' => 'nav'];
            }

            return "Customer Credit & Repayments:\n"
                . "1. Set a customer's Credit Limit under Sales & Orders -> Customers (Managers/Admins).\n"
                . "2. At POS, select the customer and choose Credit (or Split payment with a balance due)—Jeilo IMS checks their live Limit | Used | Available credit.\n"
                . "3. Record customer debt payments on the Customers page; repayments apply FIFO across unpaid invoices.";
        }

        if ($topic === '2fa' || $topic === 'security' || $topic === 'users') {
            $this->actions[] = ['label' => 'My Profile & 2FA', 'url' => '/profile', 'kind' => 'nav'];
            if ($this->role === 'admin') {
                $this->actions[] = ['label' => 'User Management', 'url' => '/users', 'kind' => 'nav'];
            }

            return "Users, Roles & Two-Factor Authentication:\n"
                . "1. Roles: Admin (full access + Users), Manager (products, purchases, reports export, settings), Cashier (POS, sales, returns, inventory view, shifts).\n"
                . "2. Enable TOTP 2FA anytime in My Profile -> Start 2FA Setup, scan the QR code, verify the 6-digit code, and save your 8 one-time backup recovery codes.";
        }

        if ($topic === 'reports' || $topic === 'presets') {
            $this->actions[] = ['label' => 'Open Reports', 'url' => '/reports', 'kind' => 'nav'];
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Report Presets', 'url' => '/report-presets', 'kind' => 'nav'];
            }

            return "Sales, COGS Profit & Presets:\n"
                . "1. Open Finance & Reports -> Sales Reports and filter by date range to see Net Sales, COGS, Expenses, Net Profit, and Top Products.\n"
                . "2. Managers/Admins can export Excel-safe CSV reports and save reusable filter shortcuts in Report Presets (or ask me: 'Save a low stock preset called Morning Check').";
        }

        if ($topic === 'warehouses' || $topic === 'transfer') {
            $this->actions[] = ['label' => 'Open Inventory', 'url' => '/inventory', 'kind' => 'nav'];
            if ($this->isManager) {
                $this->actions[] = ['label' => 'Warehouses', 'url' => '/warehouses', 'kind' => 'nav'];
            }

            return "Inventory Adjustments, Transfers & Warehouses:\n"
                . "1. Managers/Admins can adjust stock (+ or -) or transfer units to another active store from the Inventory page.\n"
                . "2. Manage storage facilities under Catalog & Stock -> Warehouses. Every adjustment and transfer is recorded in Stock Movements.";
        }

        $this->actions[] = ['label' => 'Open POS Terminal', 'url' => '/pos', 'kind' => 'nav'];
        $this->actions[] = ['label' => 'Open Inventory', 'url' => '/inventory', 'kind' => 'nav'];

        return "I can help you run {$this->storeName} or explain any Jeilo IMS feature! Try asking:\n"
            . "• \"Summarize today's profit\"\n"
            . "• \"What should I restock?\"\n"
            . "• \"Flag expiring items\"\n"
            . "• \"Check my cash shift\"\n"
            . "• \"How do I scan barcodes or process a return?\"";
    }

    private function matchFeatureTopic(string $q): ?string
    {
        $map = [
            'barcode' => ['barcode', 'scanner', 'scan', 'camera', 'qr'],
            'pos' => ['pos', 'checkout', 'cart', 'hold', 'park', 'receipt', 'thermal', 'split payment', 'discount'],
            'returns' => ['return', 'refund', 'cancel sale'],
            'shifts' => ['shift', 'float', 'pay in', 'pay out', 'drawer'],
            'expiry' => ['expir', 'alert window'],
            'products' => ['product', 'csv', 'import', 'category', 'brand', 'unit', 'sku'],
            'purchases' => ['purchase', 'supplier', 'po ', 'stock in', 'receive'],
            'commissions' => ['commission', 'distributor'],
            'credit' => ['credit', 'customer debt', 'pay later'],
            '2fa' => ['2fa', 'two-factor', 'two factor', 'authenticator', 'recovery code', 'password', 'profile'],
            'users' => ['user', 'role', 'cashier', 'manager', 'permission'],
            'reports' => ['report', 'p&l', 'profit', 'cogs', 'export'],
            'presets' => ['preset'],
            'warehouses' => ['warehouse', 'transfer', 'adjust'],
        ];

        foreach ($map as $topic => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($q, $kw)) {
                    return $topic;
                }
            }
        }

        return null;
    }

    private function extractSearchTerm(string $prompt): string
    {
        $cleaned = preg_replace(
            '/^(?:please\s+)?(?:can you\s+)?(?:check\s+|find\s+|show\s+|what is\s+|what\'s\s+)?(?:the\s+)?(?:price|stock|quantity|availability|details|info)\s+(?:of|for)\s+/i',
            '',
            trim($prompt)
        ) ?? trim($prompt);
        $cleaned = preg_replace('/^(?:do we have|how many)\s+/i', '', $cleaned) ?? $cleaned;

        return trim($cleaned, " \t\n\r\0\x0B?.,!\"'");
    }

    /** @return array<int, string> */
    private function defaultSuggestions(): array
    {
        if ($this->isManager) {
            return [
                "Summarize today's profit",
                'Predict restocks',
                'Flag expiring items',
                'How do I scan barcodes?',
            ];
        }

        return [
            'Check my cash shift',
            'Flag expiring items',
            'How do I scan barcodes?',
            'How do I process a return?',
        ];
    }

    /**
     * @param array<int, array<string, string>> $actions
     * @return array<int, array<string, string>>
     */
    private function dedupeActions(array $actions): array
    {
        $seen = [];
        $out = [];
        foreach ($actions as $action) {
            $key = ($action['url'] ?? '') . '|' . ($action['uiAction'] ?? '') . '|' . ($action['label'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $action;
        }

        return array_slice($out, 0, 4);
    }

    private function fmt(float $amount): string
    {
        return $this->symbol . number_format($amount, 2);
    }
}
