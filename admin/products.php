<?php
/**
 * SmartSales - Product Management (Module 2)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/products.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id           = (int)($_POST['id'] ?? 0);
        $categoryId   = (int)($_POST['category_id'] ?? 0);
        $name         = trim($_POST['name'] ?? '');
        $description  = trim($_POST['description'] ?? '');
        $costPrice    = (float)($_POST['cost_price'] ?? 0);
        $sellingPrice = (float)($_POST['selling_price'] ?? 0);

        if ($name === '' || $categoryId <= 0 || $costPrice < 0 || $sellingPrice <= 0) {
            setFlash('danger', 'Please provide valid product details, category, cost price, and selling price.');
            redirectTo('admin/products.php');
        }

        if ($id === 0) {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, name, description, cost_price, selling_price) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$categoryId, $name, $description, $costPrice, $sellingPrice]);
            setFlash('success', 'Product added successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE products SET category_id = ?, name = ?, description = ?, cost_price = ?, selling_price = ? WHERE id = ?');
            $stmt->execute([$categoryId, $name, $description, $costPrice, $sellingPrice, $id]);
            setFlash('success', 'Product updated successfully.');
        }
        redirectTo('admin/products.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Product deleted successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete this product because it is referenced in existing sales.');
        }
        redirectTo('admin/products.php');
    }
}

$selectedCategory = (int)($_GET['category_id'] ?? 0);
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$sql = '
    SELECT p.*, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
';
$params = [];
if ($selectedCategory > 0) {
    $sql .= ' WHERE p.category_id = ?';
    $params[] = $selectedCategory;
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products';
$pageDescription = 'Manage product catalog, cost prices, selling prices, and unit profit margins.';
$breadcrumbs = [
    ['label' => 'Operations', 'url' => ''],
    ['label' => 'Products', 'url' => 'admin/products.php'],
];

$pageActionsHtml = '<button type="button" class="btn btn-primary btn-sm" onclick="openProductModal()">
    <i class="fa-solid fa-plus me-1"></i>Add Product
</button>';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="saas-card">
    <div class="saas-card-header flex-wrap gap-2">
        <h2 class="saas-card-title">Product Catalog (<?= count($products) ?>)</h2>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <form method="GET" class="d-flex align-items-center gap-2">
                <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 180px;">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $selectedCategory === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <div class="input-group input-group-sm" style="max-width: 240px;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="productSearch" class="form-control" placeholder="Search products...">
            </div>
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#productSearch" data-page-size="10" data-pagination="#productPagination">
            <thead>
                <tr>
                    <th class="sortable">Product</th>
                    <th class="sortable">Category</th>
                    <th class="sortable text-end">Cost Price</th>
                    <th class="sortable text-end">Selling Price</th>
                    <th class="sortable text-end">Unit Margin</th>
                    <th class="sortable">Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p):
                    $unitProfit = calculateProfit((float)$p['selling_price'], (float)$p['cost_price']);
                    $margin = calculateProfitMargin($unitProfit, (float)$p['selling_price']);
                    $marginClass = $margin >= 35 ? 'badge-soft-success' : ($margin >= 20 ? 'badge-soft-primary' : 'badge-soft-warning');
                ?>
                <tr>
                    <td>
                        <div class="fw-semibold text-dark"><?= e($p['name']) ?></div>
                        <?php if (!empty($p['description'])): ?>
                            <div class="text-muted small text-truncate" style="max-width: 280px;"><?= e($p['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge-soft badge-soft-secondary"><?= e($p['category_name']) ?></span></td>
                    <td class="text-end tabular-nums"><?= formatCurrency((float)$p['cost_price']) ?></td>
                    <td class="text-end tabular-nums fw-semibold text-dark"><?= formatCurrency((float)$p['selling_price']) ?></td>
                    <td class="text-end tabular-nums">
                        <span class="badge-soft <?= $marginClass ?>"><?= formatPercent($margin) ?></span>
                    </td>
                    <td class="tabular-nums"><?= e(date('M d, Y', strtotime($p['created_at']))) ?></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                onclick='openProductModal(<?= json_encode([
                                    'id'            => (int)$p['id'],
                                    'category_id'   => (int)$p['category_id'],
                                    'name'          => $p['name'],
                                    'description'   => $p['description'],
                                    'cost_price'    => (float)$p['cost_price'],
                                    'selling_price' => (float)$p['selling_price'],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete product <?= e($p['name']) ?>?">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="productPagination"></div>
</div>

<!-- Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="prodId" value="0">

            <div class="modal-header">
                <h5 class="modal-title" id="prodModalTitle">Add Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Product Name</label>
                    <input type="text" name="name" id="prodName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category_id" id="prodCategory" class="form-select" required>
                        <option value="">Select category...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Cost Price ($)</label>
                        <input type="number" step="0.01" min="0" name="cost_price" id="prodCost" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Selling Price ($)</label>
                        <input type="number" step="0.01" min="0.01" name="selling_price" id="prodSell" class="form-control" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" id="prodDesc" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

<script>
function openProductModal(prod = null) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('productModal'));
    document.getElementById('prodId').value = prod ? prod.id : 0;
    document.getElementById('prodName').value = prod ? prod.name : '';
    document.getElementById('prodCategory').value = prod ? prod.category_id : '';
    document.getElementById('prodCost').value = prod ? prod.cost_price : '';
    document.getElementById('prodSell').value = prod ? prod.selling_price : '';
    document.getElementById('prodDesc').value = prod ? (prod.description || '') : '';
    document.getElementById('prodModalTitle').textContent = prod ? 'Edit Product' : 'Add Product';
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
