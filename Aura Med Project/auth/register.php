<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../client/catalog.php');
    exit;
}

require_once '../config/db.php';

$errors  = [];
$success = '';
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $old = compact('last_name', 'first_name', 'email', 'phone', 'address');

    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($first_name)) $errors[] = "First name is required.";

    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email address is not valid.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "This email is already in use.";
        }
    }

    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 7) {
        $errors[] = "Password must be at least 7 characters long.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO users (last_name, first_name, email, password, role, phone, address)
            VALUES (?, ?, ?, ?, 'client', ?, ?)
        ");
        $stmt->execute([$last_name, $first_name, $email, $hashed, $phone, $address]);
        $success = "Account created successfully! You can now log in.";
        $old = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up — Aura Med</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card auth-card p-4 p-md-5">

                <div class="text-center mb-4">
                    <img src="..\assets\img\AuraMedLogo.png" alt="Logo" height="100">
                    <h3 class="fw-bold text-success">Your Online Pharmacy</h3>
                    <p class="text-muted">Create a new account</p>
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

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= htmlspecialchars($success) ?>
                        <a href="login.php" class="alert-link ms-1">Log in</a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" novalidate>
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Last name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control"
                                placeholder="Lfouleni"
                                value="<?= htmlspecialchars($old['last_name'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">First name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control"
                                placeholder="Flen"
                                value="<?= htmlspecialchars($old['first_name'] ?? '') ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control"
                                    placeholder="flen.lfouleni@email.com"
                                    value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                <input type="tel" name="phone" class="form-control"
                                    placeholder="+216 XX XXX XXX"
                                    value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" name="address" class="form-control"
                                    placeholder="Sousse, Tunisia"
                                    value="<?= htmlspecialchars($old['address'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-12"><hr><small class="text-muted">Account security</small></div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password"
                                    class="form-control" placeholder="Min. 7 characters">
                                <button class="btn btn-outline-secondary" type="button" id="togglePwd">
                                    <i class="bi bi-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div class="mt-1" style="height:4px; border-radius:2px; background:#eee;">
                                <div id="strengthFill" style="height:100%; width:0; border-radius:2px; transition:all .3s;"></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Confirm password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="confirm" id="confirm"
                                    class="form-control" placeholder="Repeat password">
                            </div>
                            <small id="matchMsg" class="form-text"></small>
                        </div>

                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-success btn-lg fw-semibold">
                            <i class="bi bi-person-plus me-2"></i>Create my account
                        </button>
                    </div>

                    <p class="text-center mt-3 text-muted small">
                        Already have an account?
                        <a href="login.php" class="text-success fw-semibold">Log in</a>
                    </p>
                </form>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
    document.getElementById('togglePwd').addEventListener('click', function () {
        const pwd = document.getElementById('password');
        const icon = document.getElementById('eyeIcon');
        pwd.type = pwd.type === 'password' ? 'text' : 'password';
        icon.className = pwd.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    });

    document.getElementById('password').addEventListener('input', function () {
        const val  = this.value;
        const fill = document.getElementById('strengthFill');
        let strength = 0;
        if (val.length >= 7)          strength++;
        if (/[A-Z]/.test(val))        strength++;
        if (/[0-9]/.test(val))        strength++;
        if (/[^A-Za-z0-9]/.test(val)) strength++;
        const colors = ['#ef5350', '#ffa726', '#66bb6a', '#2e7d32'];
        const widths = ['25%', '50%', '75%', '100%'];
        fill.style.width      = strength > 0 ? widths[strength - 1] : '0';
        fill.style.background = strength > 0 ? colors[strength - 1] : '#eee';
    });

    document.getElementById('confirm').addEventListener('input', function () {
        const pwd = document.getElementById('password').value;
        const msg = document.getElementById('matchMsg');
        if (this.value === '') {
            msg.textContent = '';
        } else if (this.value === pwd) {
            msg.textContent = 'Passwords match';
            msg.className   = 'form-text text-success';
        } else {
            msg.textContent = 'Passwords do not match';
            msg.className   = 'form-text text-danger';
        }
    });
</script>

</body>
</html>