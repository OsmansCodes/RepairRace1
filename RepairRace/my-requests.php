<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['customer']);
$db = new Database();

$requests = $db->fetchAll(
    "SELECT r.*,
        (SELECT COUNT(*) FROM bids b WHERE b.request_id = r.request_id AND b.status != 'rejected') AS bid_count,
        (SELECT file_path FROM request_media m WHERE m.request_id = r.request_id AND m.media_type = 'photo' LIMIT 1) AS thumb
     FROM repair_requests r
     WHERE r.customer_id = " . intval($_SESSION['user_id']) . "
     ORDER BY r.created_at DESC"
);

$pageTitle = 'My Requests · RepairRace';
$activeNav = 'my-requests';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem;">
    <div class="container">
        <div class="page-head">
            <div>
                <h2>My requests</h2>
                <p>Everything you've posted, and where it stands.</p>
            </div>
            <a href="post-repair.php" class="btn btn-primary"><i class="fas fa-plus"></i> Post a repair</a>
        </div>

        <?php if (empty($requests)): ?>
            <div class="card"><div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <h4>No requests yet</h4>
                <p>Post your first repair job to start receiving bids.</p>
            </div></div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($requests as $r): ?>
                    <a href="request-detail.php?id=<?= (int)$r['request_id'] ?>" class="request-card" style="text-decoration:none;color:inherit;">
                        <div class="request-card-top">
                            <div>
                                <div class="request-id">#RR-<?= 1000 + (int)$r['request_id'] ?> &middot; <?= time_ago($r['created_at']) ?></div>
                                <h4><?= e($r['device_type']) ?></h4>
                            </div>
                            <span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                        </div>
                        <p class="request-desc"><?= e($r['issue_description']) ?></p>
                        <div class="request-meta">
                            <span class="badge badge-neutral"><?= e($r['urgency']) ?> urgency</span>
                        </div>
                        <div class="request-foot">
                            <span><i class="fas fa-map-marker-alt"></i> <?= e($r['address'] ?: 'Location pinned') ?></span>
                            <span><i class="fas fa-gavel"></i> <?= (int)$r['bid_count'] ?> bid<?= $r['bid_count'] == 1 ? '' : 's' ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
