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
                <input type="password" id="password" name="password" minlength="6" required>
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
                            <a class="btn btn-sm" href="<?= e(url('/profile')) ?>">Profile</a>
                        <?php else: ?>
                            <div class="inline-form">
                                <button type="button"
                                        class="btn btn-sm btn-edit-user"
                                        data-user-id="<?= (int) $u['id'] ?>"
                                        data-user-name="<?= e($u['name']) ?>"
                                        data-user-email="<?= e($u['email']) ?>"
                                        data-user-role="<?= e($u['role']) ?>"
                                        data-user-store="<?= e((string) ($u['store_id'] ?? '')) ?>"
                                        data-user-active="<?= $u['is_active'] ? '1' : '0' ?>">Edit</button>
                                <form method="post" action="<?= e(url('/users/' . $u['id'])) ?>" class="inline" data-confirm="Delete this user?">
                                    <?= csrf_field() ?>
                                    <?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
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

<?= partial('partials.pagination', ['total' => $total, 'page' => $page, 'per_page' => $per_page, 'last_page' => $last_page]) ?>

<dialog id="editUserModal" class="edit-modal" aria-labelledby="editUserTitle">
    <div class="edit-modal-content">
        <div class="edit-modal-header">
            <h2 id="editUserTitle">Edit User</h2>
            <button type="button" id="closeEditUserModal" class="barcode-modal-close" aria-label="Close modal">&times;</button>
        </div>
        <form id="editUserForm" method="post" action="">
            <?= csrf_field() ?>
            <?= method_field('PUT') ?>
            <div class="form-group">
                <label for="edit_user_name">Name <span class="req">*</span></label>
                <input type="text" id="edit_user_name" name="name" required>
            </div>
            <div class="form-group">
                <label for="edit_user_email">Email <span class="req">*</span></label>
                <input type="email" id="edit_user_email" name="email" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_user_role">Role <span class="req">*</span></label>
                    <select id="edit_user_role" name="role">
                        <option value="cashier">Cashier</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_user_store">Store</label>
                    <select id="edit_user_store" name="store_id">
                        <option value="">-- None --</option>
                        <?php foreach ($stores as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="edit_user_password">New Password</label>
                <input type="password" id="edit_user_password" name="password" minlength="6" placeholder="Leave blank to keep current" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" id="edit_user_active" name="is_active" value="1">
                    <span>Account active</span>
                </label>
            </div>
            <div class="confirm-actions">
                <button type="button" id="cancelEditUserModal" class="btn">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</dialog>
