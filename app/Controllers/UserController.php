<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Store;
use App\Models\User;

class UserController
{
    public function index(): string
    {
        $perPage = 20;
        $page = max(1, (int) (Request::capture()->query('page', 1)));
        $total = (int) Database::value('SELECT COUNT(*) FROM users');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $users = Database::fetchAll(
            'SELECT u.*, s.name AS store_name
             FROM users u
             LEFT JOIN stores s ON s.id = u.store_id
             ORDER BY u.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset
        );

        return view('users.index', [
            'title' => 'Users',
            'users' => $users,
            'stores' => Store::all('name ASC'),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,manager,cashier',
            'store_id' => 'exists:stores,id',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/users');
        }

        User::create([
            'store_id' => ($input['store_id'] ?? '') ?: null,
            'name' => trim((string) $input['name']),
            'email' => trim((string) $input['email']),
            'password' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
            'role' => $input['role'],
            'is_active' => 1,
        ]);

        flash_success('User created successfully.');

        return back('/users');
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,manager,cashier',
            'store_id' => 'exists:stores,id',
            'password' => 'min:6',
        ]);

        if ($errors) {
            flash_errors($errors);

            return back('/users');
        }

        $data = [
            'store_id' => ($input['store_id'] ?? '') ?: null,
            'name' => trim((string) $input['name']),
            'email' => trim((string) $input['email']),
            'role' => $input['role'],
            'is_active' => isset($input['is_active']) ? 1 : 0,
        ];

        if (!empty($input['password'])) {
            $data['password'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
        }

        User::update($id, $data);

        flash_success('User updated successfully.');

        return back('/users');
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        if ((int) $user['id'] === (int) auth_id()) {
            flash_error('You cannot delete your own account.');

            return back('/users');
        }

        User::delete($id);

        flash_success('User deleted successfully.');

        return back('/users');
    }
}
