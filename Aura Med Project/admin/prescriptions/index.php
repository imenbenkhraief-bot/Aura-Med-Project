<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

// Valider ou rejeter une ordonnance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $oid = intval($_POST['id']);
    $action = $_POST['action'];
    $validStatus = ['validated', 'rejected'];

    if (in_array($action, $validStatus)) {
        $stmt = $pdo->prepare("UPDATE prescriptions SET status = ? WHERE id = ?");
        $stmt->execute([$action, $oid]);
    }

    header('Location: index.php?success=1');
    exit;
}

$stmt = $pdo->query("
    SELECT 
        o.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        COALESCE(c.total, 0) as total 
    FROM prescriptions o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN orders c ON o.order_id = c.id
    ORDER BY o.created_at DESC
");
$prescriptions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<main class="flex-fill">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold"><i class="bi bi-file-medical me-2 text-success"></i>Prescription management</h4>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>Prescription updated successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Client</th>
                            <th>Order #</th>
                            <th>Order total</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($prescriptions)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No prescriptions found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prescriptions as $ord): ?>
                                <tr>
                                    <td><?= $ord['id'] ?></td>
                                    <td>
                                        <?= htmlspecialchars($ord['last_name'] . ' ' . $ord['first_name']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($ord['email']) ?></small>
                                    </td>
                                    <td>#<?= $ord['order_id'] ?></td>
                                    <td><?= number_format($ord['total'], 2) ?> TND</td>
                                    <td>
                                        <?php if (!empty($ord['file'])): ?>
                                            <a href="../../uploads/prescriptions/<?= htmlspecialchars($ord['file']) ?>" 
                                               target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1"></i>View File
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">No file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'pending' => 'bg-warning text-dark',
                                            'validated' => 'bg-success',
                                            'rejected' => 'bg-danger',
                                        ];
                                        $labels = [
                                            'pending' => 'Pending',
                                            'validated' => 'Approved',
                                            'rejected' => 'Rejected',
                                        ];
                                        ?>
                                        <span class="badge <?= $badges[$ord['status']] ?? 'bg-secondary' ?>">
                                            <?= $labels[$ord['status']] ?? $ord['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($ord['created_at'])) ?></td>
                                    <td>
                                        <?php if ($ord['status'] === 'pending'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="id" value="<?= $ord['id'] ?>">
                                                <input type="hidden" name="action" value="validated">
                                                <button type="submit" class="btn btn-sm btn-success me-1">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="id" value="<?= $ord['id'] ?>">
                                                <input type="hidden" name="action" value="rejected">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
<?php require_once '../../includes/footer.php'; ?>