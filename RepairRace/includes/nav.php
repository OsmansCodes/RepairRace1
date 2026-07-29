<?php
// Expects (optionally) $activeNav set by the including page, e.g. $activeNav = 'my-requests';
$navUser = is_logged_in() ? current_user($db) : null;
?>
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="nav-brand">
            <i class="fas fa-tools icon-primary"></i>
            <span>RepairRace</span>
        </a>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menu"><i class="fas fa-bars"></i></button>

        <div class="nav-menu" id="navMenu">
            <?php if (!is_logged_in()): ?>
                <a href="index.php#how-it-works" class="nav-link">How it works</a>
                <a href="contact.php" class="nav-link <?= ($activeNav ?? '') === 'contact' ? 'active' : '' ?>">Contact</a>
                <a href="login.php" class="btn btn-outline btn-sm">Log in</a>
                <a href="login.php?tab=signup" class="btn btn-primary btn-sm">Sign up</a>
            <?php elseif (current_role() === 'customer'): ?>
                <a href="post-repair.php" class="nav-link <?= ($activeNav ?? '') === 'post-repair' ? 'active' : '' ?>">Post a Repair</a>
                <a href="my-requests.php" class="nav-link <?= ($activeNav ?? '') === 'my-requests' ? 'active' : '' ?>">My Requests</a>
                <span class="nav-user"><span class="avatar avatar-sm"><?= strtoupper(substr($navUser['first_name'], 0, 1)) ?></span> <?= htmlspecialchars($navUser['first_name']) ?></span>
                <a href="logout.php" class="btn btn-ghost btn-sm"><i class="fas fa-sign-out-alt"></i></a>
            <?php elseif (current_role() === 'technician'): ?>
                <a href="technician-dashboard.php" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="technician-profile.php?id=<?= (int)$navUser['user_id'] ?>" class="nav-link <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>">My Profile</a>
                <span class="nav-user"><span class="avatar avatar-sm"><?= strtoupper(substr($navUser['first_name'], 0, 1)) ?></span> <?= htmlspecialchars($navUser['first_name']) ?></span>
                <a href="logout.php" class="btn btn-ghost btn-sm"><i class="fas fa-sign-out-alt"></i></a>
            <?php elseif (current_role() === 'admin'): ?>
                <a href="admin-dashboard.php" class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Admin</a>
                <span class="nav-user"><span class="avatar avatar-sm"><i class="fas fa-user-shield"></i></span> <?= htmlspecialchars($navUser['first_name']) ?></span>
                <a href="logout.php" class="btn btn-ghost btn-sm"><i class="fas fa-sign-out-alt"></i></a>
            <?php endif; ?>
        </div>
    </div>
</nav>
