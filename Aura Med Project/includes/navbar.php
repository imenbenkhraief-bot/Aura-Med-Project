<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container">

        <a class="navbar-brand fw-bold" href="/Aura Med Project/index.php">
            Aura Med Pharmacy
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>

                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/admin/dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/admin/medications/index.php">
                            <i class="bi bi-capsule me-1"></i>Medications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/admin/orders/index.php">
                            <i class="bi bi-bag me-1"></i>Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/admin/prescriptions/index.php">
                            <i class="bi bi-file-medical me-1"></i>Prescriptions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/admin/stock/alerts.php">
                            <i class="bi bi-exclamation-triangle me-1"></i>Stock
                        </a>
                    </li>
                </ul>

            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'client'): ?>

                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/client/catalog.php">
                            <i class="bi bi-grid me-1"></i>Catalog
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/client/cart.php">
                            <i class="bi bi-cart me-1"></i>Cart
                            <?php if (!empty($_SESSION['cart'])): ?>
                                <span class="badge bg-warning text-dark">
                                    <?= count($_SESSION['cart']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/client/history.php">
                            <i class="bi bi-clock-history me-1"></i>My orders
                        </a>
                    </li>
                </ul>

            <?php else: ?>
                <ul class="navbar-nav me-auto"></ul>
            <?php endif; ?>

            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= htmlspecialchars($_SESSION['last_name'] . ' ' . $_SESSION['first_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text text-muted small">
                                    <?= htmlspecialchars($_SESSION['email']) ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="/Aura Med Project/auth/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Log out
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/auth/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Log in
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Aura Med Project/auth/register.php">
                            <i class="bi bi-person-plus me-1"></i>Sign up
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

        </div>
    </div>
</nav>
<div class="content-wrapper">