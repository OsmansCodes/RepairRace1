<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
$db = new Database();

if (is_logged_in()) {
    header('Location: ' . dashboard_url_for(current_role()));
    exit;
}

$pageTitle = 'Log in or sign up · RepairRace';
$tab = ($_GET['tab'] ?? 'login') === 'signup' ? 'signup' : 'login';
$preRole = ($_GET['role'] ?? '') === 'technician' ? 'technician' : 'customer';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem;">
    <div class="container-narrow">
        <div class="card">
            <div class="card-body">
                <div class="tabs" style="margin-bottom:1.5rem;">
                    <a href="#" class="tab-link <?= $tab === 'login' ? 'active' : '' ?>" data-tab="login-form">Log in</a>
                    <a href="#" class="tab-link <?= $tab === 'signup' ? 'active' : '' ?>" data-tab="signup-form">Sign up</a>
                </div>

                <form id="login-form" action="process_login.php" method="POST" class="<?= $tab === 'signup' ? 'hidden' : '' ?>">
                    <h3 class="mb-2">Welcome back</h3>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input class="form-control" type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input class="form-control" type="password" name="password" required>
                    </div>
                    <button class="btn btn-primary btn-block btn-lg" type="submit">Log in</button>
                    <p class="text-muted mt-2" style="font-size:0.8rem;">Demo accounts (password <code>password123</code>): admin@repairrace.com &middot; osman@example.com &middot; rahim@example.com</p>
                </form>

                <form id="signup-form" action="process_signup.php" method="POST" class="<?= $tab === 'signup' ? '' : 'hidden' ?>">
                    <h3 class="mb-2">Create your account</h3>

                    <div class="form-group">
                        <label class="form-label">I am a...</label>
                        <div class="radio-group">
                            <label class="radio-card <?= $preRole === 'customer' ? 'checked' : '' ?>">
                                <input type="radio" name="userType" value="customer" <?= $preRole === 'customer' ? 'checked' : '' ?>>
                                <i class="fas fa-user"></i><br>Customer
                            </label>
                            <label class="radio-card <?= $preRole === 'technician' ? 'checked' : '' ?>">
                                <input type="radio" name="userType" value="technician" <?= $preRole === 'technician' ? 'checked' : '' ?>>
                                <i class="fas fa-toolbox"></i><br>Technician
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">First name</label>
                            <input class="form-control" type="text" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last name</label>
                            <input class="form-control" type="text" name="last_name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input class="form-control" type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input class="form-control" type="text" name="phone">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input class="form-control" type="password" name="password" required minlength="6">
                    </div>

                    <div id="technician-fields" class="<?= $preRole === 'technician' ? '' : 'hidden' ?>">
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input class="form-control" type="text" name="specialization" placeholder="e.g. Smartphone & Laptop Repair">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Years of experience</label>
                                <input class="form-control" type="number" name="experience_years" min="0" max="60">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Short bio</label>
                                <input class="form-control" type="text" name="bio" placeholder="A line about your experience">
                            </div>
                        </div>
                        <div class="alert alert-info" style="font-size:0.8rem;">An admin needs to verify your account before you can bid on jobs.</div>
                    </div>

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Create account</button>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.tab-link').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelectorAll('.tab-link').forEach(function (l) { l.classList.remove('active'); });
        link.classList.add('active');
        document.getElementById('login-form').classList.toggle('hidden', link.dataset.tab !== 'login-form');
        document.getElementById('signup-form').classList.toggle('hidden', link.dataset.tab !== 'signup-form');
    });
});
document.querySelectorAll('#signup-form input[name="userType"]').forEach(function (input) {
    input.addEventListener('change', function () {
        document.getElementById('technician-fields').classList.toggle('hidden', input.value !== 'technician');
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
