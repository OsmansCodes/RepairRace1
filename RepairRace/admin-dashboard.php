<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['admin']);
$db = new Database();

$totalUsers = $db->fetchOne("SELECT COUNT(*) AS n FROM users WHERE user_type = 'customer'")['n'];
$totalTechs = $db->fetchOne("SELECT COUNT(*) AS n FROM users WHERE user_type = 'technician'")['n'];
$activeRequests = $db->fetchOne("SELECT COUNT(*) AS n FROM repair_requests WHERE status IN ('open','assigned')")['n'];
$completedRequests = $db->fetchOne("SELECT COUNT(*) AS n FROM repair_requests WHERE status = 'completed'")['n'];

$pendingTechs = $db->fetchAll(
    "SELECT u.*, tp.specialization, tp.experience_years, tp.bio FROM users u
     JOIN technician_profiles tp ON tp.technician_id = u.user_id
     WHERE tp.is_verified = 0 ORDER BY u.created_at DESC"
);

$allUsers = $db->fetchAll("SELECT * FROM users WHERE user_type != 'admin' ORDER BY created_at DESC");

$allRequests = $db->fetchAll(
    "SELECT r.*, u.first_name, u.last_name FROM repair_requests r
     JOIN users u ON u.user_id = r.customer_id ORDER BY r.created_at DESC"
);

$pageTitle = 'Admin Dashboard · RepairRace';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2rem;">
    <div class="container">
        <div class="page-head"><div><h2>Admin dashboard</h2><p>Verify technicians, manage users, and monitor every request.</p></div></div>

        <div class="grid-3 mb-2">
            <div class="stat-tile"><div class="icon"><i class="fas fa-users"></i></div><div><div class="value"><?= $totalUsers ?></div><div class="label">Total Customers</div></div></div>
            <div class="stat-tile"><div class="icon"><i class="fas fa-toolbox"></i></div><div><div class="value"><?= $totalTechs ?></div><div class="label">Total Technicians</div></div></div>
            <div class="stat-tile"><div class="icon"><i class="fas fa-bolt"></i></div><div><div class="value"><?= $activeRequests ?></div><div class="label">Active Requests</div></div></div>
            <div class="stat-tile"><div class="icon"><i class="fas fa-check-circle"></i></div><div><div class="value"><?= $completedRequests ?></div><div class="label">Completed Repairs</div></div></div>
        </div>

        <div class="tabs">
            <a href="#" class="tab-link active" data-panel="panel-verify">Verify Technicians <span class="text-muted">(<?= count($pendingTechs) ?>)</span></a>
            <a href="#" class="tab-link" data-panel="panel-users">Manage Users</a>
            <a href="#" class="tab-link" data-panel="panel-requests">Manage Requests</a>
        </div>

        <div id="panel-verify">
            <?php if (empty($pendingTechs)): ?>
                <div class="card"><div class="empty-state"><i class="fas fa-shield-check"></i><h4>No pending applications</h4><p>All technicians are reviewed.</p></div></div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:0.75rem;">
                    <?php foreach ($pendingTechs as $t): ?>
                        <div class="card"><div class="card-body" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
                            <span class="avatar"><?= strtoupper(substr($t['first_name'], 0, 1)) ?></span>
                            <div style="flex:1;min-width:220px;">
                                <div style="font-weight:700;"><?= e($t['first_name'] . ' ' . $t['last_name']) ?> <span class="text-muted" style="font-weight:400;font-size:0.8rem;">&middot; <?= e($t['email']) ?></span></div>
                                <div class="text-muted" style="font-size:0.82rem;"><?= e($t['specialization']) ?> &middot; <?= (int)$t['experience_years'] ?>y experience</div>
                                <?php if ($t['bio']): ?><p class="text-muted" style="font-size:0.8rem;margin-top:0.3rem;"><?= e($t['bio']) ?></p><?php endif; ?>
                            </div>
                            <form action="process_admin_verify.php" method="POST" style="display:flex;gap:0.5rem;">
                                <input type="hidden" name="technician_id" value="<?= (int)$t['user_id'] ?>">
                                <button class="btn btn-primary btn-sm" type="submit" name="action" value="approve"><i class="fas fa-check"></i> Approve</button>
                                <button class="btn btn-danger btn-sm" type="submit" name="action" value="reject"><i class="fas fa-xmark"></i> Reject</button>
                            </form>
                        </div></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="panel-users" class="hidden">
            <div class="card"><div class="table-wrap"><table class="data-table">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($allUsers as $u): ?>
                    <tr>
                        <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td style="text-transform:capitalize;"><?= e($u['user_type']) ?></td>
                        <td><span class="badge <?= status_badge_class($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                        <td class="text-muted"><?= time_ago($u['created_at']) ?></td>
                        <td>
                            <form action="process_admin_user_status.php" method="POST" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                <?php if ($u['status'] === 'active'): ?>
                                    <button class="btn btn-outline btn-sm" type="submit" name="action" value="suspend">Suspend</button>
                                <?php else: ?>
                                    <button class="btn btn-outline btn-sm" type="submit" name="action" value="activate">Activate</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div>
        </div>

        <div id="panel-requests" class="hidden">
            <div class="card"><div class="table-wrap"><table class="data-table">
                <thead><tr><th>Request</th><th>Customer</th><th>Device</th><th>Status</th><th>Posted</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($allRequests as $r): ?>
                    <tr>
                        <td><a href="request-detail.php?id=<?= (int)$r['request_id'] ?>">#RR-<?= 1000 + (int)$r['request_id'] ?></a></td>
                        <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
                        <td><?= e($r['device_type']) ?></td>
                        <td><span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                        <td class="text-muted"><?= time_ago($r['created_at']) ?></td>
                        <td>
                            <?php if ($r['status'] !== 'cancelled' && $r['status'] !== 'completed'): ?>
                            <form action="process_admin_remove_request.php" method="POST" onsubmit="return confirm('Remove this request?');" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                                <button class="btn btn-outline btn-sm" type="submit"><i class="fas fa-ban"></i> Remove</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.tab-link').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelectorAll('.tab-link').forEach(function (l) { l.classList.remove('active'); });
        link.classList.add('active');
        ['panel-verify', 'panel-users', 'panel-requests'].forEach(function (id) {
            document.getElementById(id).classList.toggle('hidden', id !== link.dataset.panel);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
