<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;

class ReportPresetsController
{
    /** @var array<string, string> */
    private const FILTER_LABELS = [
        'in' => 'Inventory: In Stock',
        'low' => 'Inventory: Low Stock',
        'out' => 'Inventory: Out of Stock',
        'all' => 'Inventory: All Products',
        'inventory' => 'Inventory: All Products',
        'sales' => 'Sales Records',
        'purchases' => 'Purchases',
        'returns' => 'Returns',
        'shifts' => 'Cash Shifts',
    ];

    public function index(Request $request): string
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $userId = Auth::id();
        $presets = Database::fetchAll(
            'SELECT rp.*, u.name AS user_name
             FROM report_presets rp
             LEFT JOIN users u ON u.id = rp.user_id
             WHERE (rp.user_id = ? OR rp.is_shared = 1)
             ORDER BY rp.is_shared DESC, rp.name ASC',
            [$userId]
        );

        foreach ($presets as &$preset) {
            $type = (string) ($preset['filter_type'] ?? 'inventory');
            $search = (string) ($preset['search_term'] ?? '');
            $preset['filter_label'] = self::FILTER_LABELS[$type] ?? ucfirst($type);
            $preset['apply_url'] = self::buildApplyUrl($type, $search);
        }
        unset($preset);

        return view('report-presets/index', [
            'title' => 'Report Presets',
            'presets' => $presets,
            'filterOptions' => [
                'all' => 'Inventory — All Products',
                'in' => 'Inventory — In Stock',
                'low' => 'Inventory — Low Stock',
                'out' => 'Inventory — Out of Stock',
                'sales' => 'Sales Records',
                'purchases' => 'Purchases',
                'returns' => 'Returns',
                'shifts' => 'Cash Shifts',
            ],
        ]);
    }

    public function store(Request $request)
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $input = $request->all();
        $input['name'] = trim((string) ($input['name'] ?? ''));
        $input['filter_type'] = trim((string) ($input['filter_type'] ?? ''));
        $input['search_term'] = trim((string) ($input['search_term'] ?? ''));

        $errors = Validator::validate($input, [
            'name' => 'required|max:191',
            'filter_type' => 'required|in:inventory,in,low,out,all,sales,purchases,returns,shifts',
            'search_term' => 'max:500',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/report-presets');
        }

        $userId = Auth::id();
        $isShared = !empty($input['is_shared']) ? 1 : 0;

        $presetId = Database::insert('report_presets', [
            'name' => $input['name'],
            'user_id' => $userId,
            'filter_type' => $input['filter_type'],
            'search_term' => $input['search_term'] !== '' ? $input['search_term'] : null,
            'is_shared' => $isShared,
        ]);

        Audit::log('report_preset.created', 'report_preset', $presetId, [
            'name' => $input['name'],
            'filter_type' => $input['filter_type'],
        ]);

        flash_success('Report preset saved.');

        return back('/report-presets');
    }

    public function destroy(Request $request, int $id)
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $preset = Database::fetch('SELECT * FROM report_presets WHERE id = ?', [$id]);
        if ($preset === null) {
            abort(404, 'Report preset not found.');
        }

        if ((int) $preset['user_id'] !== (int) Auth::id() && (int) $preset['is_shared'] !== 1 && !Auth::isAdmin()) {
            abort(403, 'You cannot delete another user\'s private preset.');
        }

        Database::delete('report_presets', 'id = ?', [$id]);
        Audit::log('report_preset.deleted', 'report_preset', $id);
        flash_success('Report preset deleted.');

        return redirect('/report-presets');
    }

    private static function buildApplyUrl(string $filterType, string $searchTerm): string
    {
        $query = [];
        if ($searchTerm !== '') {
            $query['search'] = $searchTerm;
        }

        switch ($filterType) {
            case 'in':
            case 'low':
            case 'out':
            case 'all':
                $query['filter'] = $filterType;
                return '/inventory?' . http_build_query($query);
            case 'inventory':
                $query['filter'] = 'all';
                return '/inventory?' . http_build_query($query);
            case 'sales':
                return '/sales';
            case 'purchases':
                return '/purchases';
            case 'returns':
                return '/returns';
            case 'shifts':
                return '/shifts';
            default:
                return '/inventory';
        }
    }
}
