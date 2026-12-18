<?php
/** @var array<int, array<string, mixed>> $users */
/** @var array<int, array<string, mixed>> $stores */
/** @var int $total */
/** @var int $page */
/** @var int $per_page */
/** @var int $last_page */
?>
<div class="page-head">
    <div>
        <h1>Users</h1>
        <p class="muted"><?= (int) $total ?> user(s)</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Add User</h2>
        <form method="post" action="<?= e(url('/users')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                <?= field_error('name') ?>
            </div>
            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                <?= field_error('email') ?>
            </div>
            <div class="form-group">
                <label for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" required>
                <?= field_error('password') ?>
            </div>
            <div class="form-group">
                <label for="role">Role <span class="req">*</span></label>
                <select id="role" name="role">
                    <option value="cashier" <?= old('role') === 'cashier' ? 'selected' : '' ?>>Cashier</option>
                    <option value="manager" <?= old('role') === 'manager' ? 'selected' : '' ?>>Manager</option>
                    <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                <?= field_error('role') ?>
            </div>
            <div class="form-group">
                <label for="store_id">Store</label>
                <select id="store_id" name="store_id">
                    <option value="">-- None --</option>
                    <?php foreach ($stores as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (string) old('store_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('store_id') ?>
            </div>
            <button type="submit" class="btn btn-primary">Add User</button>
        </form>
    </div>

    <div class="card">
        <h2>All Users</h2>
        <div class="table-scroll">
        <table class="table">
            <caption class="sr-only">Users</caption>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Store</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : ($u['role'] === 'manager' ? 'badge-warning' : '') ?>"><?= e(ucfirst((string) $u['role'])) ?></span></td>
                    <td><?= e($u['store_name'] ?? '-') ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
                    <td class="text-right">
                        <?php if ((int) $u['id'] === (int) auth_id()): ?>
                            <span class="muted">(you)</span>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('/users/' . $u['id'])) ?>" class="inline" data-confirm="Delete this user?">
                                <?= csrf_field() ?>
                                <?= method_field('DELETE') ?>
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($users) === 0): ?>
                <tr><td colspan="6" class="empty">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card">
    <h2>Edit User</h2>
    <p class="muted">Update a user's details below. Leave the password blank to keep the current one.</p>
    <div class="table-scroll">
    <table class="table">
        <caption class="sr-only">Edit users</caption>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Role</th>
                <th scope="col">Store</th>
                <th scope="col">Active</th>
                <th scope="col">New Password</th>
                <th scope="col" class="text-right">Save</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <?php $formId = 'edit-user-' . (int) $u['id']; ?>
            <tr>
                <td>
                    <form id="<?= $formId ?>" method="post" action="<?= e(url('/users/' . $u['id'])) ?>">
                        <?= csrf_field() ?>
                        <?= method_field('PUT') ?>
                    </form>
                    <input type="text" name="name" value="<?= e($u['name']) ?>" class="input-sm" required form="<?= $formId ?>">
                </td>
                <td><input type="email" name="email" value="<?= e($u['email']) ?>" class="input-sm" required form="<?= $formId ?>"></td>
                <td>
                    <select name="role" class="input-sm" form="<?= $formId ?>">
                        <option value="cashier" <?= $u['role'] === 'cashier' ? 'selected' : '' ?>>Cashier</option>
                        <option value="manager" <?= $u['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </td>
                <td>
                    <select name="store_id" class="input-sm" form="<?= $formId ?>">
                        <option value="">-- None --</option>
                        <?php foreach ($stores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (int) $u['store_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><input type="checkbox" name="is_active" value="1" <?= $u['is_active'] ? 'checked' : '' ?> form="<?= $formId ?>"></td>
                <td><input type="password" name="password" class="input-sm" placeholder="Leave blank to keep" autocomplete="new-password" form="<?= $formId ?>"></td>
                <td class="text-right">
                    <?php if ((int) $u['id'] !== (int) auth_id()): ?>
                        <button type="submit" class="btn btn-sm" form="<?= $formId ?>">Save</button>
                    <?php else: ?>
                        <span class="muted">(you)</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>
