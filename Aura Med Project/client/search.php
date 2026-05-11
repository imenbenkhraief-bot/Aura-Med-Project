<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$search = trim($_GET['q'] ?? '');
$results = [];

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT m.*, c.name AS category_name
        FROM medications m
        LEFT JOIN categories c ON m.category_id = c.id
        WHERE m.name LIKE ?
        OR m.description LIKE ?
        OR c.name LIKE ?
        ORDER BY m.name ASC
    ");
    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);
    $results = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <h4 class="fw-bold mb-4"><i class="bi bi-search me-2 text-success"></i>Search</h4>

    <!-- Barre de recherche -->
    <form method="GET" action="" class="mb-4">
        <div class="input-group input-group-lg">
            <input type="text" name="q" class="form-control"
                placeholder="Search a medicine, symptom, or category..."
                value="<?= htmlspecialchars($search) ?>" autofocus>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>

    <!-- Résultats -->
    <?php if ($search !== ''): ?>
        <p class="text-muted small mb-3">
            <?= count($results) ?> result(s) for "<strong><?= htmlspecialchars($search) ?></strong>"
        </p>

        <?php if (empty($results)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-search fs-1"></i>
                <p class="mt-3">No items found for this search.</p>
                <a href="catalog.php" class="btn btn-outline-success mt-2">View full catalog</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($results as $med): ?>
                    <div class="col-md-4 col-sm-6">
                        <div class="card med-card h-100">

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
                                <p class="text-muted small mb-2">
                                    <?= htmlspecialchars(substr($med['description'] ?? '', 0, 80)) ?>
                                    <?= strlen($med['description'] ?? '') > 80 ? '...' : '' ?>
                                </p>

                                <div class="mb-2">
                                    <?php if ($med['requires_prescription']): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-file-medical me-1"></i>Prescription required
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($med['stock'] <= 0): ?>
                                        <span class="badge bg-danger">Out of stock</span>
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
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>