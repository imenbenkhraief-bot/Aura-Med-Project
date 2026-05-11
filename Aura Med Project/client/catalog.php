<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

// Filtres
$search = trim($_GET['search'] ?? '');
$category = intval($_GET['category'] ?? 0);
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$available = isset($_GET['available']);

// Pagination
$perPage = 9;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Construction de la requête dynamique
$conditions = ["1=1"];
$params = [];

if ($search !== '') {
    $conditions[] = "(m.name LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category > 0) {
    $conditions[] = "m.category_id = ?";
    $params[] = $category;
}

if ($min_price !== '') {
    $conditions[] = "m.price >= ?";
    $params[] = $min_price;
}

if ($max_price !== '') {
    $conditions[] = "m.price <= ?";
    $params[] = $max_price;
}

if ($available) {
    $conditions[] = "m.stock > 0";
}

$where = implode(' AND ', $conditions);

// Total pour pagination
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM medications m WHERE $where");
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $perPage);

// Médicaments avec pagination
$stmt = $pdo->prepare("
    SELECT m.*, c.name AS category_name
    FROM medications m
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE $where
    ORDER BY m.name ASC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$medications = $stmt->fetchAll();

// Catégories pour le filtre
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <h4 class="fw-bold mb-4"><i class="bi bi-grid me-2 text-success"></i>Medicine Catalog</h4>

    <!-- Filtres -->
    <div class="card border-0 shadow-sm p-3 mb-4">
        <form method="GET" action="" class="row g-2 align-items-end">

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" class="form-control"
                    placeholder="Name, symptom..."
                    value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category" class="form-select">
                    <option value="0">All</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold">Min price (TND)</label>
                <input type="number" name="min_price" class="form-control" min="0" step="0.01"
                    value="<?= htmlspecialchars($min_price) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold">Max price (TND)</label>
                <input type="number" name="max_price" class="form-control" min="0" step="0.01"
                    value="<?= htmlspecialchars($max_price) ?>">
            </div>

            <div class="col-md-2 d-flex align-items-center pt-3">
                <div class="form-check">
                    <input type="checkbox" name="available" id="available"
                        class="form-check-input" <?= $available ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="available">In stock only</label>
                </div>
            </div>

            <div class="col-md-1">
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-search"></i>
                </button>
            </div>

        </form>
    </div>

    <!--Résultats-->
    <p class="text-muted small mb-3"><?= $total ?> item(s) found</p>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-cart-check me-2"></i>Item added to cart.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if (empty($medications)): ?>
            <div class="col-12 text-center text-muted py-5">
                <i class="bi bi-search fs-1"></i>
                <p class="mt-2">No items found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($medications as $med): ?>
                <div class="col-md-4 col-sm-6">
                    <div class="card med-card h-100">

                        <!-- Image -->
                        <?php if ($med['image']): ?>
                            <img src="../uploads/medications/<?= htmlspecialchars($med['image']) ?>"
                                class="card-img-top" alt="<?= htmlspecialchars($med['name']) ?>">
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center"
                                style="height:180px; border-radius:12px 12px 0 0;">
                                <i class="bi bi-capsule text-muted fs-1"></i>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <h6 class="fw-bold"><?= htmlspecialchars($med['name']) ?></h6>
                            <p class="text-muted small mb-1"><?= htmlspecialchars($med['category_name'] ?? '—') ?></p>
                            <p class="text-muted small mb-2" style="font-size:0.8rem;">
                                <?= htmlspecialchars(substr($med['requires_prescription'] ?? '', 0, 80)) ?>
                                <?= strlen($med['requires_prescription'] ?? '') > 80 ? '...' : '' ?>
                            </p>

                            <!-- Badges -->
                            <div class="mb-2">
                                <?php if ($med['requires_prescription']): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-file-medical me-1"></i>Prescription required
                                    </span>
                                <?php endif; ?>
                                <?php if ($med['stock'] <= 0): ?>
                                    <span class="badge bg-danger">Out of stock</span>
                                <?php elseif ($med['stock'] <= 5): ?>
                                    <span class="badge bg-warning text-dark">Low stock</span>
                                <?php endif; ?>
                            </div>

                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-success fs-5">
                                        <?= number_format($med['price'], 2) ?> TND
                                    </span>
                                    <small class="text-muted">Stock: <?= $med['stock'] ?></small>
                                </div>

                                <?php if ($med['stock'] > 0): ?>
                                    <a href="cart.php?action=add&id=<?= $med['id'] ?>"
                                    class="btn btn-success w-100">
                                        <i class="bi bi-cart-plus me-1"></i>Add to cart
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100" disabled>
                                        <i class="bi bi-x-circle me-1"></i>Unavailable
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination-->
    <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link"
                        href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $category ?>&min_price=<?= urlencode($min_price) ?>&max_price=<?= urlencode($max_price) ?><?= $available ? '&available=1' : '' ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>