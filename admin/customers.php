<?php
/**
 * SmartSales - Customer Management (Module 4)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/customers.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $regionId = (int)($_POST['region_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');

        if ($name === '' || $regionId <= 0) {
            setFlash('danger', 'Customer name and region are required.');
            redirectTo('admin/customers.php');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Please provide a valid email address.');
            redirectTo('admin/customers.php');
        }

        if ($id === 0) {
            $stmt = $pdo->prepare('INSERT INTO customers (region_id, name, email, phone, address) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$regionId, $name, $email, $phone, $address]);
            setFlash('success', 'Customer added successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE customers SET region_id = ?, name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$regionId, $name, $email, $phone, $address, $id]);
            setFlash('success', 'Customer updated successfully.');
        }
        redirectTo('admin/customers.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM customers WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Customer deleted successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete this customer because they have recorded sales.');
        }
        redirectTo('admin/customers.php');
    }
}

$regions = $pdo->query('SELECT id, name, city FROM regions ORDER BY name ASC')->fetchAll();
$customers = $pdo->query('
    SELECT c.*, r.name AS region_name, r.city AS region_city
    FROM customers c
    INNER JOIN regions r ON r.id = c.region_id
    ORDER BY c.id DESC
')->fetchAll();

$pageTitle = 'Customers';
$pageDescription = 'Manage business customers, contact details, and regional assignments.';
$breadcrumbs = [
    ['label' => 'Operations', 'url' => ''],
    ['label' => 'Customers', 'url' => 'admin/customers.php'],
];

$pageActionsHtml = '<button type="button" class="btn btn-primary btn-sm" onclick="openCustomerModal()">
    <i class="fa-solid fa-user-plus me-1"></i>Add Customer
</button>';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">Customer Directory (<?= count($customers) ?>)</h2>
        <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="customerSearch" class="form-control" placeholder="Search customers...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#customerSearch" data-page-size="10" data-pagination="#customerPagination">
            <thead>
                <tr>
                    <th class="sortable">Customer Name</th>
                    <th class="sortable">Region</th>
                    <th class="sortable">Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $cust): ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($cust['name']) ?></td>
                    <td>
                        <span class="badge-soft badge-soft-primary">
                            <?= e($cust['region_name']) ?> (<?= e($cust['region_city']) ?>)
                        </span>
                    </td>
                    <td><?= e($cust['email'] ?: '—') ?></td>
                    <td class="tabular-nums"><?= e($cust['phone'] ?: '—') ?></td>
                    <td class="text-muted small"><?= e($cust['address'] ?: '—') ?></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                onclick='openCustomerModal(<?= json_encode([
                                    'id'        => (int)$cust['id'],
                                    'region_id' => (int)$cust['region_id'],
                                    'name'      => $cust['name'],
                                    'email'     => $cust['email'],
                                    'phone'     => $cust['phone'],
                                    'address'   => $cust['address'],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$cust['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete customer <?= e($cust['name']) ?>?">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="customerPagination"></div>
</div>

<!-- Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="custId" value="0">

            <div class="modal-header">
                <h5 class="modal-title" id="custModalTitle">Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Customer Name</label>
                    <input type="text" name="name" id="custName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Region</label>
                    <select name="region_id" id="custRegion" class="form-select" required>
                        <option value="">Select region...</option>
                        <?php foreach ($regions as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?> &mdash; <?= e($r['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="custEmail" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" id="custPhone" class="form-control">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Address</label>
                    <textarea name="address" id="custAddress" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCustomerModal(cust = null) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('customerModal'));
    document.getElementById('custId').value = cust ? cust.id : 0;
    document.getElementById('custName').value = cust ? cust.name : '';
    document.getElementById('custRegion').value = cust ? cust.region_id : '';
    document.getElementById('custEmail').value = cust ? (cust.email || '') : '';
    document.getElementById('custPhone').value = cust ? (cust.phone || '') : '';
    document.getElementById('custAddress').value = cust ? (cust.address || '') : '';
    document.getElementById('custModalTitle').textContent = cust ? 'Edit Customer' : 'Add Customer';
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
