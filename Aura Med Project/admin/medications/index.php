<?php
session_start();

// Protection : admin seulement
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

// Récupérer tous les médicaments avec leur catégorie
$stmt = $pdo->query("
    SELECT m.*, c.name AS category_name
    FROM medications m
    LEFT JOIN categories c ON m.category_id = c.id
    ORDER BY m.id DESC
");
$medications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-capsule me-2 text-success"></i>Medicine management</h4>
        <a href="add.php" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>Add medicine
        </a>
    </div>

    <!-- Message succès -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            <?php
                if ($_GET['success'] === 'add')    echo "Medicine added successfully.";
                if ($_GET['success'] === 'edit')   echo "Medicine updated successfully.";
                if ($_GET['success'] === 'delete') echo "Medicine deleted successfully.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tableau -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Prescription</th>
                        <th>Expiration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($medications)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No medicines found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($medications as $med): ?>
                            <tr>
                                <td><?= $med['id'] ?></td>
                                <td>
                                    <?php if ($med['image']): ?>
                                        <img src="../../uploads/medications/<?= htmlspecialchars($med['image']) ?>"
                                            width="50" height="50" style="object-fit:cover; border-radius:6px;">
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($med['name']) ?></td>
                                <td><?= htmlspecialchars($med['category_name'] ?? '—') ?></td>
                                <td><?= number_format($med['price'], 2) ?> TND</td>
                                <td>
                                    <span class="<?= $med['stock'] <= 5 ? 'stock-low' : 'stock-ok' ?>">
                                        <?= $med['stock'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($med['requires_prescription']): ?>
                                        <span class="badge bg-warning text-dark">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $med['expiration_date'] ?? '—' ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $med['id'] ?>"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="return confirmDelete()">
                                        <i class="bi bi-trash"></i>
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