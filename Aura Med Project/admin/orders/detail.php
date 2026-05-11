<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Récupérer la commande avec le client
$stmt = $pdo->prepare("
    SELECT c.*, u.first_name, u.last_name, u.email, u.phone
    FROM orders c
    JOIN users u ON c.user_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit;
}

// Récupérer les lignes de commande
$stmt = $pdo->prepare("
    SELECT ci.*, m.name AS med_name, m.image
    FROM order_items ci
    JOIN medications m ON ci.medication_id = m.id
    WHERE ci.order_id = ?
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// Mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $newStatus = $_POST['status'];
    $validStatus = ['pending', 'confirmed', 'shipped', 'delivered', 'canceled'];

    if (in_array($newStatus, $validStatus)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $order['status'] = $newStatus;
        header('Location: detail.php?id=' . $id . '&success=1');
        exit;
    }
}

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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?= $id ?> — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold">
            <i class="bi bi-bag-check me-2 text-success"></i>Order #<?= $id ?>
        </h4>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Status updated successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Infos client -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-3">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-person me-2"></i>Customer</h6>
                <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
                <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                <p class="mb-1"><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? '—') ?></p>
                <p class="mb-0"><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
            </div>
        </div>

        <!-- Infos commande -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-3">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-info-circle me-2"></i>Order</h6>
                <p class="mb-1"><strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
                <p class="mb-1"><strong>Total:</strong> <?= number_format($order['total'], 2) ?> TND</p>
                <p class="mb-0">
                    <strong>Status:</strong>
                    <span class="badge <?= $badges[$order['status']] ?? 'bg-secondary' ?>">
                        <?= $labels[$order['status']] ?? $order['status'] ?>
                    </span>
                </p>
            </div>
        </div>

        <!-- Changer le statut -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-3">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-arrow-repeat me-2"></i>Change status</h6>
                <form method="POST">
                    <select name="status" class="form-select mb-3">
                        <?php foreach ($labels as $val => $label): ?>
                            <option value="<?= $val ?>" <?= $order['status'] === $val ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-success fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Articles commandés -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-list-ul me-2 text-success"></i>Ordered items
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
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['image']): ?>
                                            <img src="../../uploads/medications/<?= htmlspecialchars($item['image']) ?>"
                                                width="45" height="45" style="object-fit:cover; border-radius:6px;">
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['med_name']) ?></td>
                                    <td><?= number_format($item['unit_price'], 2) ?> TND</td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><?= number_format($item['unit_price'] * $item['quantity'], 2) ?> TND</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end">Total:</td>
                                <td><?= number_format($order['total'], 2) ?> TND</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>