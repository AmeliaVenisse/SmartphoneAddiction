<?php
// includes/nav.php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">📱</span>
        <div class="brand-text">
            <span class="brand-title">SmartPredict</span>
            <span class="brand-sub">Addiction System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">◉</span>
            <span>Dashboard</span>
        </a>
        <a href="predict.php" class="nav-item <?= $current === 'predict.php' ? 'active' : '' ?>">
            <span class="nav-icon">⚡</span>
            <span>Prediction</span>
        </a>
    </nav>

    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
            <a href="logout.php" class="logout-link">Sign out</a>
        </div>
    </div>
</aside>
