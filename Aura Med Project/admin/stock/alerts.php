<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

define('STOCK_THRESHOLD', 5);
define('EXPIRATION_THRESHOLD', 30);

// 1. Médicaments en stock faible
$stmt = $pdo->prepare("
    SELECT m.*, c.name AS category_name
    FROM medications m
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE m.stock <= ?
    ORDER BY m.stock ASC
");
$stmt->execute([STOCK_THRESHOLD]);
$lowStock = $stmt->fetchAll();

// 2. Médicaments EXPIRANT BIENTÔT (Futur proche)
$stmt = $pdo->prepare("
    SELECT m.*, c.name AS category_name,
        DATEDIFF(m.expiration_date, CURDATE()) AS days_left
    FROM medications m
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE m.expiration_date IS NOT NULL
    AND DATEDIFF(m.expiration_date, CURDATE()) <= ?
    AND DATEDIFF(m.expiration_date, CURDATE()) >= 0
    ORDER BY days_left ASC
");
$stmt->execute([EXPIRATION_THRESHOLD]);
$expiringSoon = $stmt->fetchAll();

// 3. Médicaments DÉJÀ EXPIRÉS (Passé)
$stmt = $pdo->query("
    SELECT m.*, c.name AS category_name,
        DATEDIFF(m.expiration_date, CURDATE()) AS days_left
    FROM medications m
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE m.expiration_date IS NOT NULL
    AND m.expiration_date < CURDATE()
    ORDER BY m.expiration_date ASC
");
$expires = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Alerts — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Stock alerts</h4>
        <a href="../medications/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-capsule me-1"></i>Manage medicines
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-1 text-danger"><i class="bi bi-box-seam"></i></div>
                <div class="fs-3 fw-bold text-danger"><?= count($lowStock) ?></div>
                <div class="text-muted small">Low stock (≤ <?= STOCK_THRESHOLD ?>)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-1 text-warning"><i class="bi bi-calendar-x"></i></div>
                <div class="fs-3 fw-bold text-warning"><?= count($expiringSoon) ?></div>
                <div class="text-muted small">Expires in <?= EXPIRATION_THRESHOLD ?> days</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <div class="fs-1 text-dark"><i class="bi bi-slash-circle"></i></div>
                <div class="fs-3 fw-bold text-dark"><?= count($expires) ?></div>
                <div class="text-muted small">Expired medicines</div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold text-danger">
            <i class="bi bi-box-seam me-2"></i>Low stock (≤ <?= STOCK_THRESHOLD ?> units)
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>Current stock</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lowStock)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No low-stock items.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lowStock as $med): ?>
                            <tr>
                                <td><?= $med['id'] ?></td>
                                <td><?= htmlspecialchars($med['name']) ?></td>
                                <td><?= htmlspecialchars($med['category_name'] ?? '—') ?></td>
                                <td><span class="badge bg-danger fs-6"><?= $med['stock'] ?></span></td>
                                <td><?= number_format($med['price'], 2) ?> TND</td>
                                <td><a href="../medications/edit.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold text-warning">
            <i class="bi bi-calendar-x me-2"></i>Expires in less than <?= EXPIRATION_THRESHOLD ?> days
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>Expiration date</th>
                        <th>Days left</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($expiringSoon)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No upcoming expirations.</td></tr>
                    <?php else: ?>
                        <?php foreach ($expiringSoon as $med): ?>
                            <tr>
                                <td><?= $med['id'] ?></td>
                                <td><?= htmlspecialchars($med['name']) ?></td>
                                <td><?= htmlspecialchars($med['category_name'] ?? '—') ?></td>
                                <td><?= date('d/m/Y', strtotime($med['expiration_date'])) ?></td>
                                <td><span class="badge bg-warning text-dark fs-6"><?= $med['days_left'] ?> j</span></td>
                                <td><a href="../medications/edit.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white fw-bold">
            <i class="bi bi-slash-circle me-2"></i>Already Expired (Remove from shelf!)
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr class="table-dark">
                        <th>#</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>Expiration date</th>
                        <th>Expired for</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($expires)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No expired medicines.</td></tr>
                    <?php else: ?>
                        <?php foreach ($expires as $med): ?>
                            <tr class="table-danger">
                                <td><?= $med['id'] ?></td>
                                <td><?= htmlspecialchars($med['name']) ?></td>
                                <td><?= htmlspecialchars($med['category_name'] ?? '—') ?></td>
                                <td class="fw-bold"><?= date('d/m/Y', strtotime($med['expiration_date'])) ?></td>
                                <td><span class="badge bg-dark fs-6"><?= abs($med['days_left']) ?> j ago</span></td>
                                <td>
                                    <a href="../medications/edit.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="../medications/delete.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once '../../includes/footer.php'; ?>