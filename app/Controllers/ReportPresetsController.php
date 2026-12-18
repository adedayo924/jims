<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;

class ReportPresetsController
{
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

        return view('report-presets/index', [
            'title' => 'Report Presets',
            'presets' => $presets,
        ]);
    }

    public function store(Request $request): void
    {
        $input = $request->all();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'filter_type' => 'required|in:inventory,sales,purchases,returns,shifts',
            'search_term' => 'sometimes|string',
        ]);

        if ($errors) {
            Session::flash('errors', $errors);
            Session::flashOld($input);
            header('Location: ' . url('/report-presets'));
            exit;
        }

        $input['user_id'] = $userId = Auth::id();
        $input['is_shared'] = !empty($input['is_shared']) ? 1 : 0;

        Database::insert('report_presets', [
            'name' => trim((string) $input['name']),
            'user_id' => $userId,
            'filter_type' => trim((string) $input['filter_type']),
            'search_term' => trim((string) ($input['search_term'] ?? '')),
            'is_shared' => (int) $input['is_shared'],
        ]);

        Session::flash('success', 'Report preset saved.');
        header('Location: ' . url('/report-presets'));
        exit;
    }

    public function destroy(Request $request, int $id): void
    {
        Database::query('DELETE FROM report_presets WHERE id = ? AND (user_id = ? OR is_shared = 1)', [$id, Auth::id()]);
        Session::flash('success', 'Report preset deleted.');
        header('Location: ' . url('/report-presets'));
        exit;
    }
}