<?php
/**
 * SmartSales - Category Management (Module 3)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/categories.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            setFlash('danger', 'Category name is required.');
            redirectTo('admin/categories.php');
        }

        $dup = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id != ?');
        $dup->execute([$name, $id]);
        if ($dup->fetch()) {
            setFlash('danger', 'A category with that name already exists.');
            redirectTo('admin/categories.php');
        }

        if ($id === 0) {
            $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
            $stmt->execute([$name, $description]);
            setFlash('success', 'Category added successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $description, $id]);
            setFlash('success', 'Category updated successfully.');
        }
        redirectTo('admin/categories.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Category deleted successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete this category because it has assigned products.');
        }
        redirectTo('admin/categories.php');
    }
}

$categories = $pdo->query('
    SELECT c.id, c.name, c.description, c.created_at, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
')->fetchAll();

$pageTitle = 'Categories';
$pageDescription = 'Organize your product catalog into structured categories.';
$breadcrumbs = [
    ['label' => 'Operations', 'url' => ''],
    ['label' => 'Categories', 'url' => 'admin/categories.php'],
];

$pageActionsHtml = '<button type="button" class="btn btn-primary btn-sm" onclick="openCategoryModal()">
    <i class="fa-solid fa-plus me-1"></i>Add Category
</button>';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">Product Categories (<?= count($categories) ?>)</h2>
        <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="categorySearch" class="form-control" placeholder="Search categories...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#categorySearch" data-page-size="10" data-pagination="#categoryPagination">
            <thead>
                <tr>
                    <th class="sortable">Category Name</th>
                    <th>Description</th>
                    <th class="sortable text-center">Products</th>
                    <th class="sortable">Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($cat['name']) ?></td>
                    <td class="text-muted"><?= e($cat['description'] ?: '—') ?></td>
                    <td class="text-center tabular-nums">
                        <span class="badge-soft badge-soft-primary"><?= (int)$cat['product_count'] ?></span>
                    </td>
                    <td class="tabular-nums"><?= e(date('M d, Y', strtotime($cat['created_at']))) ?></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                onclick='openCategoryModal(<?= json_encode([
                                    'id' => (int)$cat['id'],
                                    'name' => $cat['name'],
                                    'description' => $cat['description'],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete category <?= e($cat['name']) ?>?">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="categoryPagination"></div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="catId" value="0">

            <div class="modal-header">
                <h5 class="modal-title" id="catModalTitle">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category Name</label>
                    <input type="text" name="name" id="catName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" id="catDesc" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Category</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCategoryModal(cat = null) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('categoryModal'));
    document.getElementById('catId').value = cat ? cat.id : 0;
    document.getElementById('catName').value = cat ? cat.name : '';
    document.getElementById('catDesc').value = cat ? (cat.description || '') : '';
    document.getElementById('catModalTitle').textContent = cat ? 'Edit Category' : 'Add Category';
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
