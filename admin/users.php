<?php
/**
 * SmartSales - User Management (Admin Only)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

$pdo = getDBConnection();

// Handle POST Actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/users.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = ($_POST['role'] ?? 'manager') === 'admin' ? 'admin' : 'manager';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $password = $_POST['password'] ?? '';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Please provide a valid full name and email address.');
            redirectTo('admin/users.php');
        }

        // Check duplicate email
        $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $dupStmt->execute([$email, $id]);
        if ($dupStmt->fetch()) {
            setFlash('danger', 'That email address is already registered.');
            redirectTo('admin/users.php');
        }

        if ($id === 0) {
            if (strlen($password) < 6) {
                setFlash('danger', 'Password must be at least 6 characters for new users.');
                redirectTo('admin/users.php');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$fullName, $email, $hash, $role, $isActive]);
            setFlash('success', 'User account created successfully.');
        } else {
            // Prevent deactivating own account
            if ($id === (int)$_SESSION['user_id'] && $isActive === 0) {
                setFlash('warning', 'You cannot deactivate your own account.');
                redirectTo('admin/users.php');
            }

            if ($password !== '') {
                if (strlen($password) < 6) {
                    setFlash('danger', 'New password must be at least 6 characters.');
                    redirectTo('admin/users.php');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, password_hash = ?, role = ?, is_active = ? WHERE id = ?');
                $stmt->execute([$fullName, $email, $hash, $role, $isActive, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, role = ?, is_active = ? WHERE id = ?');
                $stmt->execute([$fullName, $email, $role, $isActive, $id]);
            }
            setFlash('success', 'User account updated successfully.');
        }

        redirectTo('admin/users.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            setFlash('danger', 'You cannot delete your own logged-in account.');
            redirectTo('admin/users.php');
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'User deleted successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete user because they have recorded sales transactions.');
        }
        redirectTo('admin/users.php');
    }
}

$users = $pdo->query('SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'User Management';
$pageDescription = 'Manage administrator and manager accounts and role permissions.';
$breadcrumbs = [
    ['label' => 'System', 'url' => ''],
    ['label' => 'Users', 'url' => 'admin/users.php'],
];

$pageActionsHtml = '<button type="button" class="btn btn-primary btn-sm" onclick="openUserModal()">
    <i class="fa-solid fa-user-plus me-1"></i>Add User
</button>';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">System Users (<?= count($users) ?>)</h2>
        <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="userSearch" class="form-control" placeholder="Search users...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#userSearch" data-page-size="10" data-pagination="#userPagination">
            <thead>
                <tr>
                    <th class="sortable">Name</th>
                    <th class="sortable">Email</th>
                    <th class="sortable">Role</th>
                    <th class="sortable">Status</th>
                    <th class="sortable">Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <span class="badge-soft <?= $u['role'] === 'admin' ? 'badge-soft-primary' : 'badge-soft-secondary' ?>">
                            <?= e(ucfirst($u['role'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((int)$u['is_active'] === 1): ?>
                            <span class="badge-soft badge-soft-success">Active</span>
                        <?php else: ?>
                            <span class="badge-soft badge-soft-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="tabular-nums"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                onclick='openUserModal(<?= json_encode([
                                    'id' => (int)$u['id'],
                                    'full_name' => $u['full_name'],
                                    'email' => $u['email'],
                                    'role' => $u['role'],
                                    'is_active' => (int)$u['is_active'],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete user <?= e($u['full_name']) ?>?">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="userPagination"></div>
</div>

<!-- Add / Edit User Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="userId" value="0">

            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" id="userFullName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Address</label>
                    <input type="email" name="email" id="userEmail" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" id="userRole" class="form-select">
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">
                        Password <span class="text-muted fw-normal" id="passwordHint">(min 6 chars)</span>
                    </label>
                    <input type="password" name="password" id="userPassword" class="form-control">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="userActive" checked>
                    <label class="form-check-label small" for="userActive">Account is active</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal(user = null) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal'));
    document.getElementById('userId').value = user ? user.id : 0;
    document.getElementById('userFullName').value = user ? user.full_name : '';
    document.getElementById('userEmail').value = user ? user.email : '';
    document.getElementById('userRole').value = user ? user.role : 'manager';
    document.getElementById('userActive').checked = user ? (user.is_active === 1) : true;
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').required = !user;
    document.getElementById('userModalTitle').textContent = user ? 'Edit User' : 'Add User';
    document.getElementById('passwordHint').textContent = user ? '(leave blank to keep current)' : '(min 6 chars)';
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
