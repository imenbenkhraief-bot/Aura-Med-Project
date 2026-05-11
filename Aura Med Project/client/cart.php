<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

// Initialiser le panier
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Ajouter au panier 
if ($action === 'add' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM medications WHERE id = ? AND stock > 0");
    $stmt->execute([$id]);
    $med = $stmt->fetch();

    if ($med) {
        if (isset($_SESSION['cart'][$id])) {
            // Vérifier stock disponible
            if ($_SESSION['cart'][$id]['quantity'] < $med['stock']) {
                $_SESSION['cart'][$id]['quantity']++;
            }
        } else {
            $_SESSION['cart'][$id] = [
                'id' => $med['id'],
                'name' => $med['name'],
                'price' => $med['price'],
                'image' => $med['image'],
                'stock' => $med['stock'],
                'requires_prescription' => $med['requires_prescription'],
                'quantity' => 1,
            ];
        }
    }
    header('Location: catalog.php?added=1');
    exit;
}

// Supprimer du panier
if ($action === 'delete' && $id > 0) {
    unset($_SESSION['cart'][$id]);
    header('Location: cart.php');
    exit;
}

// Vider le panier
if ($action === 'empty') {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

//Modifier la quantité 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantites'])) {
    foreach ($_POST['quantites'] as $medId => $qte) {
        $medId = intval($medId);
        $qte = intval($qte);
        if (isset($_SESSION['cart'][$medId])) {
            if ($qte <= 0) {
                unset($_SESSION['cart'][$medId]);
            } else {
                $stock = $_SESSION['cart'][$medId]['stock'];
                $_SESSION['cart'][$medId]['quantity'] = min($qte, $stock);
            }
        }
    }
    header('Location: cart.php');
    exit;
}

// Calcul du total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-cart me-2 text-success"></i>My Cart</h4>
        <?php if (!empty($_SESSION['cart'])): ?>
            <a href="cart.php?action=empty" class="btn btn-outline-danger btn-sm"
            onclick="return confirm('Empty the cart?')">
                <i class="bi bi-trash me-1"></i>Empty cart
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-cart-x fs-1"></i>
            <p class="mt-3">Your cart is empty.</p>
            <a href="catalog.php" class="btn btn-success mt-2">
                <i class="bi bi-grid me-1"></i>View catalog
            </a>
        </div>
    <?php else: ?>
        <form method="POST" action="">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Medicine</th>
                                <th>Unit price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['image']): ?>
                                            <img src="../uploads/medications/<?= htmlspecialchars($item['image']) ?>"
                                                width="50" height="50" style="object-fit:cover; border-radius:6px;">
                                        <?php else: ?>
                                            <i class="bi bi-capsule text-muted fs-4"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($item['name']) ?>
                                        <?php if ($item['requires_prescription']): ?>
                                            <br><span class="badge bg-warning text-dark small">
                                                <i class="bi bi-file-medical me-1"></i>Prescription required
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($item['price'], 2) ?> TND</td>
                                    <td style="width:120px;">
                                        <input type="number"
                                            name="quantites[<?= $item['id'] ?>]"
                                            value="<?= $item['quantity'] ?>"
                                            min="1" max="<?= $item['stock'] ?>"
                                            class="form-control form-control-sm">
                                    </td>
                                    <td class="fw-bold">
                                        <?= number_format($item['price'] * $item['quantity'], 2) ?> TND
                                    </td>
                                    <td>
                                        <a href="cart.php?action=delete&id=<?= $item['id'] ?>"
                                        class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center">
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-repeat me-1"></i>Update cart
                </button>
                <div class="text-end">
                    <p class="fs-5 fw-bold mb-2">Total : <?= number_format($total, 2) ?> TND</p>
                    <a href="order.php" class="btn btn-success btn-lg">
                        <i class="bi bi-credit-card me-1"></i>Checkout
                    </a>
                </div>
            </div>
        </form>
    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>