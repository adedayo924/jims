<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Customer;
use App\Models\CustomerPayment;

class CustomerController
{
    public function index(Request $request): string
    {
        $where = '1=1';
        $params = [];
        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $where .= ' AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM customers WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $customers = Database::fetchAll(
            "SELECT c.*,
                    (SELECT COALESCE(SUM(s.total - s.paid), 0) FROM sales s
                     WHERE s.customer_id = c.id AND s.status = 'completed' AND s.total > s.paid) AS outstanding
             FROM customers c
             WHERE $where
             ORDER BY c.name ASC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return view('customers.index', [
            'title' => 'Customers',
            'customers' => $customers,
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
        if (isset($input['credit_limit']) && is_string($input['credit_limit'])) {
            $input['credit_limit'] = str_replace([',', ' '], '', trim($input['credit_limit']));
        }

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'email',
            'phone' => 'max:50',
            'credit_limit' => 'numeric|gte:0',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/customers');
        }

        $id = Customer::create([
            'name' => trim((string) $input['name']),
            'email' => trim((string) ($input['email'] ?? '')) ?: null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
            'credit_limit' => round(max(0, (float) ($input['credit_limit'] ?? 0)), 2),
            'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
        ]);

        Audit::log('customer.created', 'customer', $id);
        flash_success('Customer created.');

        return back('/customers');
    }

    public function edit(Request $request, int $id): string
    {
        return view('customers.edit', [
            'title' => 'Edit Customer',
            'customer' => Customer::findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        Customer::findOrFail($id);
        $input = $request->all();
        $input['id'] = $id;
        if (isset($input['credit_limit']) && is_string($input['credit_limit'])) {
            $input['credit_limit'] = str_replace([',', ' '], '', trim($input['credit_limit']));
        }

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'email',
            'phone' => 'max:50',
            'credit_limit' => 'numeric|gte:0',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/customers/' . $id . '/edit');
        }

        Customer::update($id, [
            'name' => trim((string) $input['name']),
            'email' => trim((string) ($input['email'] ?? '')) ?: null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
            'credit_limit' => round(max(0, (float) ($input['credit_limit'] ?? 0)), 2),
            'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
        ]);

        Audit::log('customer.updated', 'customer', $id);
        flash_success('Customer updated.');

        return redirect('/customers');
    }

    public function destroy(Request $request, int $id)
    {
        Customer::findOrFail($id);

        try {
            Customer::delete($id);
            Audit::log('customer.deleted', 'customer', $id);
            flash_success('Customer deleted.');
        } catch (\Throwable $e) {
            flash_error('This customer has sales or payment records and cannot be deleted.');
        }

        return back('/customers');
    }

    public function pay(Request $request, int $id)
    {
        $customer = Customer::findOrFail($id);

        try {
            $amount = (float) str_replace([',', ' '], '', (string) $request->input('amount', 0));
            $paymentId = CustomerPayment::record(
                $id,
                $amount,
                null,
                (string) $request->input('method', 'cash'),
                trim((string) $request->input('reference', '')) ?: null,
                trim((string) $request->input('note', '')) ?: null
            );
            Audit::log('customer.payment', 'customer', $id, ['payment_id' => $paymentId, 'amount' => $amount]);
            flash_success('Payment recorded for ' . $customer['name'] . '.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return back('/customers');
    }
}
