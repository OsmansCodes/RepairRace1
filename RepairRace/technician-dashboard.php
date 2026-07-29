<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['technician']);
$db = new Database();
$techId = (int)$_SESSION['user_id'];

$profile = $db->fetchOne("SELECT * FROM technician_profiles WHERE technician_id = $techId LIMIT 1");

$openJobs = $db->fetchAll(
    "SELECT r.*, (SELECT COUNT(*) FROM bids b2 WHERE b2.request_id = r.request_id AND b2.status != 'rejected') AS bid_count
     FROM repair_requests r
     WHERE r.status = 'open' AND r.request_id NOT IN (SELECT request_id FROM bids WHERE technician_id = $techId)
     ORDER BY r.created_at DESC"
);

$myBids = $db->fetchAll(
    "SELECT b.*, r.device_type, r.issue_description, r.status AS request_status
     FROM bids b JOIN repair_requests r ON r.request_id = b.request_id
     WHERE b.technician_id = $techId ORDER BY b.created_at DESC"
);

$myJobs = $db->fetchAll(
    "SELECT r.* FROM repair_requests r WHERE r.assigned_technician_id = $techId ORDER BY r.created_at DESC"
);

$activeJobs = count(array_filter($myJobs, fn($j) => $j['status'] === 'assigned'));

$pageTitle = 'Technician Dashboard · RepairRace';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2rem;">
    <div class="container">
        <div class="page-head">
            <div>
                <h2>Welcome, <?= e($_SESSION['user_type'] === 'technician' ? '' : '') ?><?= e(current_user($db)['first_name']) ?></h2>
                <p>Browse jobs, place bids, and manage the work you've been hired for.</p>
            </div>
        </div>

        <?php if (!$profile || !$profile['is_verified']): ?>
            <div class="alert alert-info"><i class="fas fa-circle-info"></i> Your account is pending admin verification. You can browse jobs now, and bid once verified.</div>
        <?php endif; ?>

        <div class="grid-3 mb-2">
            <div class="stat-tile"><div class="icon"><i class="fas fa-check-circle"></i></div><div><div class="value"><?= (int)($profile['completed_jobs'] ?? 0) ?></div><div class="label">Completed Jobs</div></div></div>
            <div class="stat-tile"><div class="icon"><i class="fas fa-briefcase"></i></div><div><div class="value"><?= $activeJobs ?></div><div class="label">Active Jobs</div></div></div>
            <div class="stat-tile"><div class="icon"><i class="fas fa-star"></i></div><div><div class="value"><?= number_format((float)($profile['rating'] ?? 0), 1) ?></div><div class="label">Average Rating</div></div></div>
        </div>

        <div class="tabs">
            <a href="#" class="tab-link active" data-panel="panel-open">Open Jobs <span class="text-muted">(<?= count($openJobs) ?>)</span></a>
            <a href="#" class="tab-link" data-panel="panel-bids">My Bids <span class="text-muted">(<?= count($myBids) ?>)</span></a>
            <a href="#" class="tab-link" data-panel="panel-jobs">My Jobs <span class="text-muted">(<?= count($myJobs) ?>)</span></a>
        </div>

        <div id="panel-open">
            <?php if (empty($openJobs)): ?>
                <div class="card"><div class="empty-state"><i class="fas fa-search"></i><h4>No open jobs right now</h4><p>Check back soon for new requests.</p></div></div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($openJobs as $r): ?>
                        <a href="request-detail.php?id=<?= (int)$r['request_id'] ?>" class="request-card" style="text-decoration:none;color:inherit;">
                            <div class="request-card-top">
                                <div><div class="request-id">#RR-<?= 1000 + (int)$r['request_id'] ?> &middot; <?= time_ago($r['created_at']) ?></div><h4><?= e($r['device_type']) ?></h4></div>
                                <span class="badge badge-neutral"><?= e($r['urgency']) ?></span>
                            </div>
                            <p class="request-desc"><?= e($r['issue_description']) ?></p>
                            <div class="request-foot"><span><i class="fas fa-map-marker-alt"></i> <?= e($r['address'] ?: 'Location pinned') ?></span><span><i class="fas fa-gavel"></i> <?= (int)$r['bid_count'] ?> bids</span></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="panel-bids" class="hidden">
            <?php if (empty($myBids)): ?>
                <div class="card"><div class="empty-state"><i class="fas fa-gavel"></i><h4>No bids placed yet</h4><p>Browse open jobs and place your first bid.</p></div></div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:0.75rem;">
                    <?php foreach ($myBids as $b): ?>
                        <a href="request-detail.php?id=<?= (int)$b['request_id'] ?>" class="bid-card" style="text-decoration:none;color:inherit;">
                            <div class="bid-tech">
                                <div style="font-weight:700;"><?= e($b['device_type']) ?></div>
                                <div class="text-muted request-desc" style="font-size:0.82rem;"><?= e($b['issue_description']) ?></div>
                            </div>
                            <div class="bid-price">
                                <div class="bid-total"><?= money($b['service_cost'] + $b['transport_cost']) ?></div>
                                <span class="badge <?= status_badge_class($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="panel-jobs" class="hidden">
            <?php if (empty($myJobs)): ?>
                <div class="card"><div class="empty-state"><i class="fas fa-briefcase"></i><h4>No jobs yet</h4><p>Jobs you're hired for will appear here.</p></div></div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($myJobs as $r): ?>
                        <a href="request-detail.php?id=<?= (int)$r['request_id'] ?>" class="request-card" style="text-decoration:none;color:inherit;">
                            <div class="request-card-top">
                                <div><div class="request-id">#RR-<?= 1000 + (int)$r['request_id'] ?></div><h4><?= e($r['device_type']) ?></h4></div>
                                <span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                            </div>
                            <p class="request-desc"><?= e($r['issue_description']) ?></p>
                            <div class="request-foot"><span><i class="fas fa-map-marker-alt"></i> <?= e($r['address'] ?: 'Location pinned') ?></span></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.tab-link').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelectorAll('.tab-link').forEach(function (l) { l.classList.remove('active'); });
        link.classList.add('active');
        ['panel-open', 'panel-bids', 'panel-jobs'].forEach(function (id) {
            document.getElementById(id).classList.toggle('hidden', id !== link.dataset.panel);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
