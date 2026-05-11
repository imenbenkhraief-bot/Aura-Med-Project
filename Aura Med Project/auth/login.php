<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header($_SESSION['role'] === 'admin'
        ? 'Location: ../admin/dashboard.php' : 'Location: ../client/catalog.php');
    exit;
}

require_once '../config/db.php';

$error = '';
$old_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Check if the password matches the hash
            $is_password_correct = password_verify($password, $user['password']);
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
    
                header($user['role'] === 'admin'
                    ? 'Location: ../admin/dashboard.php'
                    : 'Location: ../client/catalog.php');
                exit;
            } else {
                $error = "Incorrect email or password.";
                $old_email = $email;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in — Aura Med</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card auth-card p-4 p-md-5" id="loginCard">

                <div class="text-center mb-4">
                    <img src="..\assets\img\AuraMedLogo.png" alt="Logo" height="100">
                    <p class="text-muted small">Sign in to your account</p>
                </div>

                <?php if (isset($_GET['logout'])): ?>
                    <div class="alert alert-success py-2 small">
                        <i class="bi bi-check-circle me-1"></i> You have been logged out.
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" novalidate>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control"
                            placeholder="flen.lfouleni@email.com"
                            value="<?= htmlspecialchars($old_email ?? '') ?>"
                            autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" id="password"
                                class="form-control" placeholder="••••••••">
                            <button class="btn btn-outline-secondary" type="button" id="togglePwd">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success btn-lg fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Log in
                        </button>
                    </div>

                    <p class="text-center mt-3 text-muted small">
                        Don't have an account yet?
                        <a href="register.php" class="text-success fw-semibold">Sign up</a>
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
        const pwd  = document.getElementById('password');
        const icon = document.getElementById('eyeIcon');
        pwd.type   = pwd.type === 'password' ? 'text' : 'password';
        icon.className = pwd.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    });

    <?php if (!empty($error)): ?>
    document.getElementById('loginCard').style.animation = 'shake 0.4s ease';
    <?php endif; ?>
</script>

</body>
</html>