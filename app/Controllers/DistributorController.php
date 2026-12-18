<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Commission;
use App\Models\Distributor;

class DistributorController
{
    public function index(Request $request): string
    {
        $where = '1=1';
        $params = [];
        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $where .= ' AND (name LIKE ? OR code LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term, $term];
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM distributors WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $distributors = Database::fetchAll(
            "SELECT d.*,
                (SELECT COUNT(*) FROM sales s WHERE s.distributor_id = d.id) AS sale_count,
                (SELECT COALESCE(SUM(CASE WHEN c.status = 'earned' THEN c.commission_amount - c.paid_amount ELSE 0 END), 0)
                 FROM commissions c WHERE c.distributor_id = d.id) AS pending_commission
             FROM distributors d
             WHERE $where
             ORDER BY d.name ASC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return view('distributors.index', [
            'title' => 'Distributors',
            'distributors' => $distributors,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'code' => 'max:255|unique:distributors,code',
            'phone' => 'max:50',
            'email' => 'email',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/distributors');
        }

        Distributor::create([
            'name' => trim((string) $input['name']),
            'code' => ($input['code'] ?? '') ?: null,
            'phone' => ($input['phone'] ?? '') ?: null,
            'email' => ($input['email'] ?? '') ?: null,
            'address' => ($input['address'] ?? '') ?: null,
            'is_active' => isset($input['is_active']) ? 1 : 1,
        ]);

        flash_success('Distributor created.');

        return back('/distributors');
    }

    public function update(Request $request, int $id)
    {
        $distributor = Distributor::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'code' => 'max:255|unique:distributors,code',
            'phone' => 'max:50',
            'email' => 'email',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/distributors');
        }

        Distributor::update($id, [
            'name' => trim((string) $input['name']),
            'code' => ($input['code'] ?? '') ?: null,
            'phone' => ($input['phone'] ?? '') ?: null,
            'email' => ($input['email'] ?? '') ?: null,
            'address' => ($input['address'] ?? '') ?: null,
            'is_active' => isset($input['is_active']) ? 1 : 0,
        ]);

        flash_success('Distributor updated.');

        return back('/distributors');
    }

    public function destroy(Request $request, int $id)
    {
        $distributor = Distributor::findOrFail($id);

        $hasSales = (int) Database::value(
            'SELECT COUNT(*) FROM sales WHERE distributor_id = ?',
            [$id]
        );

        if ($hasSales > 0) {
            flash_error('Cannot delete a distributor with associated sales. Deactivate instead.');

            return back('/distributors');
        }

        Distributor::delete($id);

        flash_success('Distributor deleted.');

        return back('/distributors');
    }

    public function recordPayment(Request $request, int $id)
    {
        $distributor = Distributor::findOrFail($id);

        $input = $request->all();
        if (isset($input['amount']) && is_string($input['amount'])) {
            $input['amount'] = str_replace([',', ' '], '', trim($input['amount']));
        }

        $errors = Validator::validate($input, [
            'amount' => 'required|numeric|min:0.01',
        ]);

        if ($errors) {
            flash_errors($errors);

            return back('/distributors');
        }

        $amount = round((float) $input['amount'], 2);
        $reference = ($input['reference'] ?? '') ?: null;
        $note = ($input['note'] ?? '') ?: null;

        try {
            Commission::payOutstanding($id, $amount, Auth::id(), $reference, $note);
        } catch (\RuntimeException $e) {
            Session::flashOld($input);
            flash_error($e->getMessage());

            return back('/distributors');
        }

        flash_success('Payment recorded for ' . $distributor['name'] . '.');

        return back('/distributors');
    }
}
