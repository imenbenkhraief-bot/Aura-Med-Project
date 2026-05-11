<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

// Récupérer les commandes du client
$stmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Récupérer les items de chaque commande
$itemsPerOrder = [];
foreach ($orders as $cmd) {
    $stmt = $pdo->prepare("
        SELECT ci.*, m.name AS med_name, m.image
        FROM order_items ci
        JOIN medications m ON ci.medication_id = m.id
        WHERE ci.order_id = ?
    ");
    $stmt->execute([$cmd['id']]);
    $itemsPerOrder[$cmd['id']] = $stmt->fetchAll();
}

$badges = [
    'pending' => 'bg-warning text-dark',
    'confirmed'    => 'bg-primary',
    'shipped' => 'bg-info text-dark',
    'delivered' => 'bg-success',
    'canceled' => 'bg-danger',
];
$labels = [
    'pending'   => 'Pending',
    'confirmed'    => 'Confirmed',
    'shipped' => 'Out for delivery',
    'delivered' => 'Delivered',
    'canceled' => 'Canceled',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <h4 class="fw-bold mb-4"><i class="bi bi-clock-history me-2 text-success"></i>My Orders</h4>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            Order #<?= intval($_GET['success']) ?> placed successfully! It is pending confirmation.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bag-x fs-1"></i>
            <p class="mt-3">You don't have any orders yet.</p>
            <a href="catalog.php" class="btn btn-success mt-2">
                <i class="bi bi-grid me-1"></i>View catalog
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $cmd): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold">Order #<?= $cmd['id'] ?></span>
                        <span class="text-muted small ms-3">
                            <?= date('d/m/Y H:i', strtotime($cmd['created_at'])) ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= $badges[$cmd['status']] ?? 'bg-secondary' ?>">
                            <?= $labels[$cmd['status']] ?? $cmd['status'] ?>
                        </span>
                        <span class="fw-bold text-success"><?= number_format($cmd['total'], 2) ?> TND</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Medicine</th>
                                <th>Unit price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itemsPerOrder[$cmd['id']] as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['image']): ?>
                                            <img src="../uploads/medications/<?= htmlspecialchars($item['image']) ?>"
                                                width="45" height="45" style="object-fit:cover; border-radius:6px;">
                                        <?php else: ?>
                                            <i class="bi bi-capsule text-muted fs-4"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['med_name']) ?></td>
                                    <td><?= number_format($item['unit_price'], 2) ?> TND</td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><?= number_format($item['unit_price'] * $item['quantity'], 2) ?> TND</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-muted small">
                    <i class="bi bi-geo-alt me-1"></i>
                    Shipping: <?= htmlspecialchars($cmd['delivery_address']) ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>