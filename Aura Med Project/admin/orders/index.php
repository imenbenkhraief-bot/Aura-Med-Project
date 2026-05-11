<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

// Récupérer toutes les commandes avec le nom du client
$stmt = $pdo->query("
    SELECT c.*, u.first_name AS first_name, u.last_name, u.email
    FROM orders c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-bag me-2 text-success"></i>Order management</h4>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Order status updated.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No orders found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $cmd): ?>
                            <tr>
                                <td><?= $cmd['id'] ?></td>
                                <td><?= htmlspecialchars($cmd['first_name'] . ' ' . $cmd['last_name']) ?></td>
                                <td><?= htmlspecialchars($cmd['email']) ?></td>
                                <td><?= number_format($cmd['total'], 2) ?> TND</td>
                                <td>
                                    <?php
                                    $badges = [
                                        'pending'   => 'bg-warning text-dark',
                                        'confirmed'    => 'bg-primary',
                                        'shipped' => 'bg-info text-dark',
                                        'delivered'       => 'bg-success',
                                        'canceled'      => 'bg-danger',
                                    ];
                                    $labels = [
                                        'pending' => 'Pending',
                                        'confirmed' => 'Confirmed',
                                        'shipped' => 'Out for delivery',
                                        'delivered' => 'Delivered',
                                        'canceled' => 'Canceled',
                                    ];
                                    $status = $cmd['status'];
                                    ?>
                                    <span class="badge <?= $badges[$status] ?? 'bg-secondary' ?>">
                                        <?= $labels[$status] ?? $status ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($cmd['created_at'])) ?></td>
                                <td>
                                    <a href="detail.php?id=<?= $cmd['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> Details
                                    </a>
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