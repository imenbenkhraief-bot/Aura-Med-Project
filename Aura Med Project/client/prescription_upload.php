<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$errors  = [];
$success = '';

// Récupérer les commandes du client qui nécessitent une ordonnance
$stmt = $pdo->prepare("
    SELECT c.id, c.created_at, c.total,
    o.id AS ord_id, o.status AS ord_status, o.file
    FROM orders c
    LEFT JOIN prescriptions o ON o.order_id = c.id AND o.user_id = ?
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$orders = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $order_id = intval($_POST['order_id'] ?? 0);

    if ($order_id <= 0) {
        $errors[] = "Please select an order.";
    }

    if (empty($_FILES['prescription']['name'])) {
        $errors[] = "Please select a file.";
    } else {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = "Invalid format (jpg, jpeg, png, pdf).";
        }
    }

    if (empty($errors)) {
        $file = uniqid('ord_') . '.' . $ext;
        $dest = '../uploads/prescriptions/' . $file;

        if (move_uploaded_file($_FILES['prescription']['tmp_name'], $dest)) {
            // Vérifier si une ordonnance existe déjà pour cette commande
            $stmt = $pdo->prepare("SELECT id FROM prescriptions WHERE order_id = ? AND user_id = ?");
            $stmt->execute([$order_id, $_SESSION['user_id']]);
            $existing = $stmt->fetch();
    
            if ($existing) {
                // Mettre à jour
                $stmt = $pdo->prepare("
                    UPDATE prescriptions SET file = ?, status = 'pending' WHERE id = ?
                ");
                $stmt->execute([$file, $existing['id']]);
            } else {
                // Insérer
                $stmt = $pdo->prepare("
                    INSERT INTO prescriptions (user_id, order_id, file, status)
                    VALUES (?, ?, ?, 'pending')
                ");
                $stmt->execute([$_SESSION['user_id'], $order_id, $file]);
            }

            $success = "Prescription submitted successfully. Pending admin review.";
        } else {
            $errors[] = "Error uploading file.";
        }
    }
}

$badges = [
    'pending' => 'bg-warning text-dark', 'validated' => 'bg-success',
    'rejected' => 'bg-danger',
];
$labels = [
    'pending' => 'Pending',
    'validated'    => 'Approved',
    'rejected'    => 'Rejected',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prescriptions — Aura Med Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../includes/navbar.php'; ?>

<div class="container py-4">

    <h4 class="fw-bold mb-4"><i class="bi bi-file-medical me-2 text-success"></i>My Prescriptions</h4>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Formulaire upload -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-upload me-2 text-success"></i>Submit a prescription</h6>
                <form method="POST" enctype="multipart/form-data" novalidate>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Related order <span class="text-danger">*</span></label>
                        <select name="order_id" class="form-select">
                            <option value="">— Choose an order —</option>
                            <?php foreach ($orders as $cmd): ?>
                                <option value="<?= $cmd['id'] ?>">
                                    Order #<?= $cmd['id'] ?> — <?= date('d/m/Y', strtotime($cmd['created_at'])) ?>
                                    (<?= number_format($cmd['total'], 2) ?> TND)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Prescription file <span class="text-danger">*</span></label>
                        <input type="file" name="prescription" class="form-control"
                            accept=".jpg,.jpeg,.png,.pdf">
                        <small class="text-muted">Accepted formats: jpg, jpeg, png, pdf</small>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success fw-semibold">
                            <i class="bi bi-upload me-2"></i>Submit
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Historique ordonnances -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-list-ul me-2 text-success"></i>Prescription history
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>File</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $hasPrescription = false;
                            foreach ($orders as $cmd):
                                if (!$cmd['ord_id']) continue;
                                $hasPrescription = true;
                            ?>
                                <tr>
                                    <td>#<?= $cmd['id'] ?></td>
                                    <td>
                                        <a href="../uploads/prescriptions/<?= htmlspecialchars($cmd['file']) ?>"
                                        target="_blank" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-file-earmark me-1"></i>View
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badges[$cmd['ord_status']] ?? 'bg-secondary' ?>">
                                            <?= $labels[$cmd['ord_status']] ?? $cmd['ord_status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($cmd['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$hasPrescription): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        No prescriptions submitted.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>