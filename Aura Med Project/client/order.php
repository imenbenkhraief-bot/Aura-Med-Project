<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

require_once '../config/db.php';

$errors = [];

// Vérifier si une ordonnance est requise
$requires_prescription = false;
foreach ($_SESSION['cart'] as $item) {
    if ($item['requires_prescription']) {
        $requires_prescription = true;
        break;
    }
}

// Calcul total
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['delivery_address'] ?? '');

    if (empty($address)) {
        $errors[] = "Shipping address is required.";
    }

    // Vérification ordonnance
    $prescription_file = null;
    if ($requires_prescription) {
        if (empty($_FILES['prescription']['name'])) {
            $errors[] = "A prescription is required for some items in your cart.";
        } else {
            $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
            $ext = strtolower(pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $errors[] = "Invalid prescription file format (jpg, jpeg, png, pdf).";
            } else {
                $prescription_file = uniqid('ord_') . '.' . $ext;
                $dest = '../uploads/prescriptions/' . $prescription_file;
                if (!move_uploaded_file($_FILES['prescription']['tmp_name'], $dest)) {
                    $errors[] = "Error uploading the prescription file.";
                    $prescription_file = null;
                }
            }
        }
    }

    // Vérification stock en temps réel
    foreach ($_SESSION['cart'] as $item) {
        $stmt = $pdo->prepare("SELECT stock FROM medications WHERE id = ?");
        $stmt->execute([$item['id']]);
        $actualStock = $stmt->fetchColumn();
        if ($actualStock < $item['quantity']) {
            $errors[] = "Insufficient stock for: " . htmlspecialchars($item['name']);
        }
    }

    if (empty($errors)) {

        // Créer la commande
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, status, total, delivery_address)
            VALUES (?, 'pending', ?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $total, $address]);
        $order_id = $pdo->lastInsertId();

        // Insérer les lignes de commande + décrémenter le stock
        foreach ($_SESSION['cart'] as $item) {
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, medication_id, quantity, unit_price)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);

            // Décrémenter le stock
            $stmt = $pdo->prepare("UPDATE medications SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['id']]);
        }

        // Enregistrer l'ordonnance si présente
        if ($prescription_file) {
            $stmt = $pdo->prepare("
                INSERT INTO prescriptions (user_id, order_id, file, status)
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->execute([$_SESSION['user_id'], $order_id, $prescription_file]);
        }

        // Vider le panier
        $_SESSION['cart'] = [];

        header('Location: history.php?success=' . $order_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-credit-card me-2 text-success"></i>Checkout</h4>
        <a href="cart.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to cart
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Formulaire -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt me-2 text-success"></i>Shipping information</h6>

                <form method="POST" enctype="multipart/form-data" novalidate>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Shipping address <span class="text-danger">*</span></label>
                        <textarea name="delivery_address" class="form-control" rows="3"
                                placeholder="Number, street, city, postal code..."><?= htmlspecialchars($_POST['delivery_address'] ?? '') ?></textarea>
                    </div>

                    <?php if ($requires_prescription): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Medical prescription <span class="text-danger">*</span>
                            </label>
                            <div class="alert alert-warning py-2 small">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Your cart contains items that require a prescription.
                            </div>
                            <input type="file" name="prescription" class="form-control"
                                accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-muted">Accepted formats: jpg, jpeg, png, pdf</small>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-success btn-lg fw-semibold">
                            <i class="bi bi-check-circle me-2"></i>Confirm order
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- Récapitulatif -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-receipt me-2 text-success"></i>Summary</h6>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?= htmlspecialchars($item['name']) ?> x<?= $item['quantity'] ?></span>
                        <span><?= number_format($item['price'] * $item['quantity'], 2) ?> TND</span>
                    </div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between fw-bold fs-5">
                    <span>Total</span>
                    <span class="text-success"><?= number_format($total, 2) ?> TND</span>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>