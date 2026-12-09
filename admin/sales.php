<?php
/**
 * SmartSales - Sales Management (Module 5)
 * Supports multi-item sale creation, historical price snapshotting,
 * date filtering, sale detail inspection, and status toggling (completed/cancelled).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

$pdo = getDBConnection();

// Lightweight JSON endpoint for inspecting a single sale's line items
if (isset($_GET['ajax']) && $_GET['ajax'] === 'details') {
    header('Content-Type: application/json');
    $saleId = (int)($_GET['id'] ?? 0);

    $saleStmt = $pdo->prepare('
        SELECT s.*, c.name AS customer_name, c.email AS customer_email,
               r.name AS region_name, r.city AS region_city, u.full_name AS recorded_by
        FROM sales s
        INNER JOIN customers c ON c.id = s.customer_id
        INNER JOIN regions r ON r.id = c.region_id
        INNER JOIN users u ON u.id = s.user_id
        WHERE s.id = ?
        LIMIT 1
    ');
    $saleStmt->execute([$saleId]);
    $sale = $saleStmt->fetch();

    if (!$sale) {
        echo json_encode(['error' => 'Sale not found']);
        exit;
    }

    $itemsStmt = $pdo->prepare('
        SELECT si.*, p.name AS product_name, cat.name AS category_name
        FROM sale_items si
        INNER JOIN products p ON p.id = si.product_id
        INNER JOIN categories cat ON cat.id = p.category_id
        WHERE si.sale_id = ?
        ORDER BY si.id ASC
    ');
    $itemsStmt->execute([$saleId]);
    $items = $itemsStmt->fetchAll();

    echo json_encode(['sale' => $sale, 'items' => $items]);
    exit;
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/sales.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create_sale') {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $saleDate   = $_POST['sale_date'] ?? date('Y-m-d');
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];

        if ($customerId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $saleDate)) {
            setFlash('danger', 'Please select a valid customer and sale date.');
            redirectTo('admin/sales.php');
        }

        // Collect valid line items
        $lineItems = [];
        for ($i = 0; $i < count($productIds); $i++) {
            $pid = (int)($productIds[$i] ?? 0);
            $qty = (int)($quantities[$i] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $lineItems[] = ['product_id' => $pid, 'quantity' => $qty];
            }
        }

        if (empty($lineItems)) {
            setFlash('danger', 'Please add at least one product with a quantity greater than 0.');
            redirectTo('admin/sales.php');
        }

        try {
            $pdo->beginTransaction();

            $prodStmt = $pdo->prepare('SELECT id, cost_price, selling_price FROM products WHERE id = ? LIMIT 1');
            $preparedItems = [];
            $totalAmount = 0.0;
            $totalCost   = 0.0;

            foreach ($lineItems as $item) {
                $prodStmt->execute([$item['product_id']]);
                $prod = $prodStmt->fetch();
                if (!$prod) {
                    throw new RuntimeException('Selected product not found.');
                }

                $qty          = $item['quantity'];
                $costPrice    = (float)$prod['cost_price'];
                $sellingPrice = (float)$prod['selling_price'];
                $subtotal     = round($qty * $sellingPrice, 2);
                $lineCost     = round($qty * $costPrice, 2);

                $totalAmount += $subtotal;
                $totalCost   += $lineCost;

                $preparedItems[] = [
                    'product_id'    => (int)$prod['id'],
                    'quantity'      => $qty,
                    'cost_price'    => $costPrice,
                    'selling_price' => $sellingPrice,
                    'subtotal'      => $subtotal,
                ];
            }

            $totalProfit = calculateProfit($totalAmount, $totalCost);

            $saleInsert = $pdo->prepare('
                INSERT INTO sales (customer_id, user_id, sale_date, total_amount, total_cost, total_profit, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $saleInsert->execute([
                $customerId,
                (int)$_SESSION['user_id'],
                $saleDate,
                $totalAmount,
                $totalCost,
                $totalProfit,
                'completed',
            ]);

            $saleId = (int)$pdo->lastInsertId();

            $itemInsert = $pdo->prepare('
                INSERT INTO sale_items (sale_id, product_id, quantity, cost_price, selling_price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ');

            foreach ($preparedItems as $pi) {
                $itemInsert->execute([
                    $saleId,
                    $pi['product_id'],
                    $pi['quantity'],
                    $pi['cost_price'],
                    $pi['selling_price'],
                    $pi['subtotal'],
                ]);
            }

            $pdo->commit();
            setFlash('success', 'Sale #' . $saleId . ' recorded successfully (' . formatCurrency($totalAmount) . ').');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'Failed to save sale transaction: ' . $e->getMessage());
        }

        redirectTo('admin/sales.php');
    }

    if ($action === 'toggle_status') {
        $saleId    = (int)($_POST['id'] ?? 0);
        $newStatus = ($_POST['status'] ?? '') === 'cancelled' ? 'cancelled' : 'completed';

        $stmt = $pdo->prepare('UPDATE sales SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $saleId]);
        setFlash('success', 'Sale #' . $saleId . ' marked as ' . $newStatus . '.');
        redirectTo('admin/sales.php');
    }
}

// Date Filter Handling
$fromDate = $_GET['from_date'] ?? '';
$toDate   = $_GET['to_date'] ?? '';

$whereClauses = [];
$params = [];

if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $whereClauses[] = 's.sale_date >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $whereClauses[] = 's.sale_date <= ?';
    $params[] = $toDate;
}

$whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$salesStmt = $pdo->prepare("
    SELECT s.*, c.name AS customer_name, r.name AS region_name, u.full_name AS user_name,
           (SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si WHERE si.sale_id = s.id) AS total_units
    FROM sales s
    INNER JOIN customers c ON c.id = s.customer_id
    INNER JOIN regions r ON r.id = c.region_id
    INNER JOIN users u ON u.id = s.user_id
    $whereSql
    ORDER BY s.sale_date DESC, s.id DESC
");
$salesStmt->execute($params);
$sales = $salesStmt->fetchAll();

// Summary totals (excluding cancelled sales)
$completedRevenue = 0.0;
$completedProfit  = 0.0;
$completedCount   = 0;
foreach ($sales as $row) {
    if ($row['status'] === 'completed') {
        $completedRevenue += (float)$row['total_amount'];
        $completedProfit  += (float)$row['total_profit'];
        $completedCount++;
    }
}

$customers = $pdo->query('SELECT c.id, c.name, r.name AS region_name FROM customers c INNER JOIN regions r ON r.id = c.region_id ORDER BY c.name ASC')->fetchAll();
$products  = $pdo->query('SELECT id, name, selling_price FROM products ORDER BY name ASC')->fetchAll();

$pageTitle = 'Sales Management';
$pageDescription = 'Record multi-item transactions, inspect sale breakdowns, and filter sales history.';
$breadcrumbs = [
    ['label' => 'Operations', 'url' => ''],
    ['label' => 'Sales', 'url' => 'admin/sales.php'],
];

$pageActionsHtml = '<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newSaleModal">
    <i class="fa-solid fa-cart-plus me-1"></i>New Sale
</button>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Date Filter & Quick Summary -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="saas-card h-100">
            <div class="saas-card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                        <input type="date" name="from_date" class="form-control form-control-sm" value="<?= e($fromDate) ?>">
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                        <input type="date" name="to_date" class="form-control form-control-sm" value="<?= e($toDate) ?>">
                    </div>
                    <div class="col-12 col-sm-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                            <i class="fa-solid fa-filter me-1"></i>Filter
                        </button>
                        <?php if ($fromDate !== '' || $toDate !== ''): ?>
                            <a href="<?= e(baseUrl('admin/sales.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="saas-card h-100">
            <div class="saas-card-body d-flex align-items-center">
                <div class="row g-3 text-center w-100 align-items-center">
                    <div class="col-12 col-sm-4">
                        <div class="text-muted small">Completed Orders</div>
                        <div class="fw-bold fs-6 tabular-nums"><?= formatNumber($completedCount) ?></div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="text-muted small">Revenue</div>
                        <div class="fw-bold fs-6 text-primary tabular-nums" title="<?= e(formatCurrency($completedRevenue)) ?>"><?= formatCurrencyCompact($completedRevenue) ?></div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="text-muted small">Profit</div>
                        <div class="fw-bold fs-6 text-success tabular-nums" title="<?= e(formatCurrency($completedProfit)) ?>"><?= formatCurrencyCompact($completedProfit) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sales History Table -->
<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">Sales Transactions (<?= count($sales) ?>)</h2>
        <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="salesSearch" class="form-control" placeholder="Search sales...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#salesSearch" data-page-size="12" data-pagination="#salesPagination">
            <thead>
                <tr>
                    <th class="sortable">Sale #</th>
                    <th class="sortable">Date</th>
                    <th class="sortable">Customer</th>
                    <th class="sortable">Region</th>
                    <th class="sortable text-center">Units</th>
                    <th class="sortable text-end">Revenue</th>
                    <th class="sortable text-end">Profit</th>
                    <th class="sortable">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $s): ?>
                <tr>
                    <td class="fw-semibold tabular-nums text-nowrap">#<?= (int)$s['id'] ?></td>
                    <td class="tabular-nums text-nowrap"><?= e(date('M d, Y', strtotime($s['sale_date']))) ?></td>
                    <td class="fw-semibold text-dark text-truncate" style="max-width: 210px;" title="<?= e($s['customer_name']) ?>"><?= e($s['customer_name']) ?></td>
                    <td class="text-nowrap"><span class="badge-soft badge-soft-secondary"><?= e($s['region_name']) ?></span></td>
                    <td class="text-center tabular-nums text-nowrap"><?= (int)$s['total_units'] ?></td>
                    <td class="text-end tabular-nums fw-semibold text-dark text-nowrap"><?= formatCurrency((float)$s['total_amount']) ?></td>
                    <td class="text-end tabular-nums text-success text-nowrap"><?= formatCurrency((float)$s['total_profit']) ?></td>
                    <td>
                        <?php if ($s['status'] === 'completed'): ?>
                            <span class="badge-soft badge-soft-success">Completed</span>
                        <?php else: ?>
                            <span class="badge-soft badge-soft-danger">Cancelled</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                onclick="viewSaleDetails(<?= (int)$s['id'] ?>)" title="View Sale Details">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <?php if ($s['status'] === 'completed'): ?>
                                <input type="hidden" name="status" value="cancelled">
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                        data-confirm="Mark Sale #<?= (int)$s['id'] ?> as cancelled? It will be excluded from analytics."
                                        title="Cancel Sale">
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="btn btn-sm btn-outline-success"
                                        data-confirm="Restore Sale #<?= (int)$s['id'] ?> to completed?"
                                        title="Restore Sale">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="salesPagination"></div>
</div>

<!-- New Sale Modal -->
<div class="modal fade" id="newSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content" id="newSaleForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_sale">

            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-cart-plus text-primary me-2"></i>Create New Sale</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-7">
                        <label class="form-label small fw-semibold">Customer</label>
                        <select name="customer_id" class="form-select" required>
                            <option value="">Select customer...</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int)$c['id'] ?>">
                                    <?= e($c['name']) ?> (<?= e($c['region_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold">Sale Date</label>
                        <input type="date" name="sale_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small fw-semibold mb-0">Order Line Items</label>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addSaleRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Product
                    </button>
                </div>

                <div class="table-responsive border rounded">
                    <table class="table table-sm align-middle mb-0" id="saleItemsTable">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 200px;">Product</th>
                                <th style="width: 130px;" class="text-nowrap">Unit Price</th>
                                <th style="width: 85px;">Qty</th>
                                <th style="width: 140px;" class="text-end text-nowrap">Subtotal</th>
                                <th style="width: 44px;"></th>
                            </tr>
                        </thead>
                        <tbody id="saleItemsBody"></tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-end align-items-center mt-3 gap-3">
                    <span class="text-muted fw-semibold">Total Amount:</span>
                    <span class="fs-4 fw-bold text-primary tabular-nums text-nowrap" id="saleGrandTotal">Rs. 0</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check me-1"></i>Complete Sale
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Sale Details Modal -->
<div class="modal fade" id="saleDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalTitle">Sale Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="detailModalBody">
                <div class="text-center py-4 text-muted">Loading...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
const CATALOG_PRODUCTS = <?= json_encode($products, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function formatPKR(amount) {
    return 'Rs. ' + Math.round(Number(amount) || 0).toLocaleString('en-US');
}

function addSaleRow() {
    const tbody = document.getElementById('saleItemsBody');
    const tr = document.createElement('tr');

    let optionsHtml = '<option value="">Select product...</option>';
    CATALOG_PRODUCTS.forEach(p => {
        optionsHtml += `<option value="${p.id}" data-price="${p.selling_price}">${escapeHtml(p.name)} (${formatPKR(p.selling_price)})</option>`;
    });

    tr.innerHTML = `
        <td>
            <select name="product_id[]" class="form-select form-select-sm product-select" required onchange="recalcSaleTotals()">
                ${optionsHtml}
            </select>
        </td>
        <td class="tabular-nums text-muted text-nowrap unit-price">Rs. 0</td>
        <td>
            <input type="number" name="quantity[]" class="form-control form-control-sm qty-input" min="1" value="1" required oninput="recalcSaleTotals()">
        </td>
        <td class="text-end fw-semibold tabular-nums text-nowrap line-subtotal">Rs. 0</td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeSaleRow(this)" title="Remove">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    recalcSaleTotals();
}

function removeSaleRow(btn) {
    const tbody = document.getElementById('saleItemsBody');
    if (tbody.children.length > 1) {
        btn.closest('tr').remove();
        recalcSaleTotals();
    }
}

function recalcSaleTotals() {
    let grandTotal = 0;
    document.querySelectorAll('#saleItemsBody tr').forEach(tr => {
        const select = tr.querySelector('.product-select');
        const qtyInput = tr.querySelector('.qty-input');
        const selectedOpt = select.options[select.selectedIndex];
        const price = parseFloat(selectedOpt?.getAttribute('data-price') || '0');
        const qty = Math.max(0, parseInt(qtyInput.value || '0', 10));
        const sub = price * qty;

        tr.querySelector('.unit-price').textContent = formatPKR(price);
        tr.querySelector('.line-subtotal').textContent = formatPKR(sub);
        grandTotal += sub;
    });
    document.getElementById('saleGrandTotal').textContent = formatPKR(grandTotal);
}

function viewSaleDetails(saleId) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('saleDetailsModal'));
    const body = document.getElementById('detailModalBody');
    document.getElementById('detailModalTitle').textContent = 'Sale #' + saleId + ' Details';
    body.innerHTML = '<div class="text-center py-4 text-muted">Loading transaction details...</div>';
    modal.show();

    fetch('<?= e(baseUrl('admin/sales.php')) ?>?ajax=details&id=' + saleId)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                body.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.error)}</div>`;
                return;
            }
            const s = data.sale;
            const margin = parseFloat(s.total_amount) > 0
                ? ((parseFloat(s.total_profit) / parseFloat(s.total_amount)) * 100).toFixed(1)
                : '0.0';

            let rows = '';
            data.items.forEach(item => {
                const lineProfit = (parseFloat(item.selling_price) - parseFloat(item.cost_price)) * parseInt(item.quantity, 10);
                rows += `
                    <tr>
                        <td>
                            <div class="fw-semibold">${escapeHtml(item.product_name)}</div>
                            <div class="text-muted small">${escapeHtml(item.category_name)}</div>
                        </td>
                        <td class="text-center tabular-nums text-nowrap">${item.quantity}</td>
                        <td class="text-end tabular-nums text-nowrap">${formatPKR(item.cost_price)}</td>
                        <td class="text-end tabular-nums text-nowrap">${formatPKR(item.selling_price)}</td>
                        <td class="text-end tabular-nums fw-semibold text-nowrap">${formatPKR(item.subtotal)}</td>
                        <td class="text-end tabular-nums text-success text-nowrap">${formatPKR(lineProfit)}</td>
                    </tr>
                `;
            });

            body.innerHTML = `
                <div class="row g-3 mb-3 p-3 bg-light rounded">
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Customer</div>
                        <div class="fw-semibold">${escapeHtml(s.customer_name)}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Region</div>
                        <div class="fw-semibold">${escapeHtml(s.region_name)} (${escapeHtml(s.region_city)})</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Sale Date</div>
                        <div class="fw-semibold tabular-nums">${escapeHtml(s.sale_date)}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Recorded By</div>
                        <div class="fw-semibold">${escapeHtml(s.recorded_by)}</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Cost</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end">Profit</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-3 gap-md-4 border-top pt-3 mt-2">
                    <div><span class="text-muted small">Total Cost:</span> <strong class="tabular-nums text-nowrap">${formatPKR(s.total_cost)}</strong></div>
                    <div><span class="text-muted small">Total Revenue:</span> <strong class="text-primary tabular-nums text-nowrap">${formatPKR(s.total_amount)}</strong></div>
                    <div><span class="text-muted small">Profit (${margin}%):</span> <strong class="text-success tabular-nums text-nowrap">${formatPKR(s.total_profit)}</strong></div>
                </div>
            `;
        })
        .catch(() => {
            body.innerHTML = '<div class="alert alert-danger">Could not load sale details.</div>';
        });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

// Initialize with one empty product row when modal opens
document.getElementById('newSaleModal').addEventListener('show.bs.modal', function () {
    const tbody = document.getElementById('saleItemsBody');
    if (tbody.children.length === 0) {
        addSaleRow();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
