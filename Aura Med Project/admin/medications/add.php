<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

$errors = [];
$old = [];

// Récupérer les catégories pour le select
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description']  ?? '');
    $price = trim($_POST['price'] ?? '');
    $stock = trim($_POST['stock'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $requires_prescription = isset($_POST['requires_prescription']) ? 1 : 0;
    $expiration_date = trim($_POST['expiration_date'] ?? '');

    $old = compact('name', 'description', 'price', 'stock', 'category_id', 'expiration_date');

    // Validations
    if (empty($name)) $errors[] = "Name is required.";
    if (!is_numeric($price) || $price < 0)   $errors[] = "Price must be a positive number.";
    if (!is_numeric($stock) || $stock < 0) $errors[] = "Stock must be a positive number.";

    // Upload image
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors[] = "Invalid image format (jpg, jpeg, png, webp).";
        } else {
            $image = uniqid('med_') . '.' . $ext;
            $dest  = '../../uploads/medications/' . $image;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $errors[] = "Error uploading image.";
                $image = null;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO medications (name, description, price, stock, category_id, image, requires_prescription, expiration_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $name,
            $description,
            $price,
            $stock,
            $category_id ?: null,
            $image,
            $requires_prescription,
            $expiration_date ?: null
        ]);

        header('Location: index.php?success=add');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add medicine — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>

<?php require_once '../../includes/navbar.php'; ?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="bi bi-plus-circle me-2 text-success"></i>Add medicine</h4>
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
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

    <div class="card border-0 shadow-sm p-4">
        <form method="POST" enctype="multipart/form-data" novalidate>
            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                        value="<?= htmlspecialchars($old['name'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">— Choose a category —</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= ($old['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Price (TND) <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0"
                        value="<?= htmlspecialchars($old['price'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stock <span class="text-danger">*</span></label>
                    <input type="number" name="stock" class="form-control" min="0"
                        value="<?= htmlspecialchars($old['stock'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Expiration date</label>
                    <input type="date" name="expiration_date" class="form-control"
                        value="<?= htmlspecialchars($old['expiration_date'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Image</label>
                    <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">Accepted formats: jpg, jpeg, png, webp</small>
                </div>

                <div class="col-md-6 d-flex align-items-center">
                    <div class="form-check mt-3">
                        <input type="checkbox" name="requires_prescription" id="prescription"
                            class="form-check-input"
                            <?= !empty($old['requires_prescription']) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="prescription">
                            Requires a prescription
                        </label>
                    </div>
                </div>

            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-success btn-lg fw-semibold">
                    <i class="bi bi-plus-circle me-2"></i>Add medicine
                </button>
            </div>
        </form>
    </div>

</div>

<?php require_once '../../includes/footer.php'; ?>