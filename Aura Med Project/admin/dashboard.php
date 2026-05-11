<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

//Statistiques clés

$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

$pendingOrdersCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();

$revenue = $pdo->query("SELECT SUM(total) FROM orders WHERE status = 'delivered'")->fetchColumn();

$totalMedications = $pdo->query("SELECT COUNT(*) FROM medications")->fetchColumn();

$lowStock = $pdo->query("SELECT COUNT(*) FROM medications WHERE stock <= 5")->fetchColumn();

$pendingPrescriptions = $pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status = 'pending'")->fetchColumn();

$totalClients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();

$expiredMedications = $pdo->query("SELECT COUNT(*) FROM medications WHERE expiration_date < CURDATE()")->fetchColumn();

$latestOrders = $pdo->query("
    SELECT c.*, u.first_name, u.last_name
    FROM orders c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 5
")->fetchAll();

$latestPrescriptions = $pdo->query("
    SELECT o.*, u.first_name, u.last_name
    FROM prescriptions o
    JOIN users u ON o.user_id = u.id
    WHERE o.status = 'pending'
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="mb-4">
        <h4 class="fw-bold"><i class="bi bi-speedometer2 me-2 text-success"></i>Dashboard</h4>
        <p class="text-muted small">Welcome, <?= htmlspecialchars($_SESSION['last_name'] . ' ' . $_SESSION['first_name']) ?></p>
    </div>

    <!-- Statistiques clés-->
    <div class="row g-3 mb-4">

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-success"><i class="bi bi-bag-check"></i></div>
                <div class="fs-3 fw-bold"><?= $totalOrders ?></div>
                <div class="text-muted small">Total orders</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-warning"><i class="bi bi-clock-history"></i></div>
                <div class="fs-3 fw-bold text-warning"><?= $pendingOrdersCount ?></div>
                <div class="text-muted small">Pending orders</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-primary"><i class="bi bi-currency-dollar"></i></div>
                <div class="fs-3 fw-bold text-primary"><?= number_format($revenue ?? 0, 2) ?></div>
                <div class="text-muted small">Revenue (TND)</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-info"><i class="bi bi-people"></i></div>
                <div class="fs-3 fw-bold text-info"><?= $totalClients ?></div>
                <div class="text-muted small">Registered clients</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-success"><i class="bi bi-capsule"></i></div>
                <div class="fs-3 fw-bold"><?= $totalMedications ?></div>
                <div class="text-muted small">Medicines</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-danger"><i class="bi bi-box-seam"></i></div>
                <div class="fs-3 fw-bold text-danger"><?= $lowStock ?></div>
                <div class="text-muted small">Low stock</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-warning"><i class="bi bi-file-medical"></i></div>
                <div class="fs-3 fw-bold text-warning"><?= $pendingPrescriptions ?></div>
                <div class="text-muted small">Pending prescriptions</div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center">
                <div class="fs-2 text-dark"><i class="bi bi-slash-circle"></i></div>
                <div class="fs-3 fw-bold text-dark"><?= $expiredMedications ?></div>
                <div class="text-muted small">Expired medicines</div>
            </div>
        </div>

    </div>

    <div class="row g-4">

        <!-- ── Dernières commandes ── -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bag me-2 text-success"></i>Latest orders</span>
                    <a href="orders/index.php" class="btn btn-sm btn-outline-success">View all</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($latestOrders)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No orders.</td></tr>
                            <?php else: ?>
                                <?php
                                $badges = [
                                    'pending' => 'bg-warning text-dark',
                                    'confirmed' => 'bg-primary',
                                    'shipped' => 'bg-info text-dark',
                                    'delivered' => 'bg-success',
                                    'canceled' => 'bg-danger',
                                ];
                                $labels = [
                                    'pending' => 'Pending',
                                    'confirmed' => 'Confirmed',
                                    'shipped' => 'Out for delivery',
                                    'delivered' => 'Delivered',
                                    'canceled' => 'Canceled',
                                ];
                                ?>
                                <?php foreach ($latestOrders as $cmd): ?>
                                    <tr>
                                        <td><a href="orders/detail.php?id=<?= $cmd['id'] ?>">#<?= $cmd['id'] ?></a></td>
                                        <td><?= htmlspecialchars($cmd['last_name'] . ' ' . $cmd['first_name']) ?></td>
                                        <td><?= number_format($cmd['total'], 2) ?> TND</td>
                                        <td>
                                            <span class="badge <?= $badges[$cmd['status']] ?? 'bg-secondary' ?>">
                                                <?= $labels[$cmd['status']] ?? $cmd['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── Ordonnances en attente ── -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-medical me-2 text-success"></i>Pending prescriptions</span>
                    <a href="prescriptions/index.php" class="btn btn-sm btn-outline-success">View all</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Order</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($latestPrescriptions)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No pending prescriptions.</td></tr>
                            <?php else: ?>
                                <?php foreach ($latestPrescriptions as $ord): ?>
                                    <tr>
                                        <td>#<?= $ord['id'] ?></td>
                                        <td><?= htmlspecialchars($ord['last_name'] . ' ' . $ord['first_name']) ?></td>
                                        <td><a href="orders/detail.php?id=<?= $ord['order_id'] ?>">#<?= $ord['order_id'] ?></a></td>
                                        <td><?= date('d/m/Y', strtotime($ord['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>

<?php require_once '../includes/footer.php'; ?>