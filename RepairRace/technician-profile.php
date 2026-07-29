<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login();
$db = new Database();

$techId = intval($_GET['id'] ?? 0);
$tech = $db->fetchOne("SELECT u.*, tp.* FROM users u JOIN technician_profiles tp ON tp.technician_id = u.user_id WHERE u.user_id = $techId AND u.user_type = 'technician' LIMIT 1");

if (!$tech) {
    flash('danger', 'Technician not found.');
    header('Location: index.php');
    exit;
}

$reviews = $db->fetchAll(
    "SELECT rv.*, r.device_type FROM reviews rv JOIN repair_requests r ON r.request_id = rv.request_id
     WHERE rv.technician_id = $techId ORDER BY rv.created_at DESC"
);

$pageTitle = e($tech['first_name'] . ' ' . $tech['last_name']) . ' · RepairRace';
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2rem;">
    <div class="container-narrow">
        <div class="card mb-2">
            <div class="card-body" style="display:flex;gap:1.25rem;flex-wrap:wrap;align-items:flex-start;">
                <span class="avatar avatar-lg"><?= strtoupper(substr($tech['first_name'], 0, 1)) ?></span>
                <div style="flex:1;min-width:220px;">
                    <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                        <h2><?= e($tech['first_name'] . ' ' . $tech['last_name']) ?></h2>
                        <?php if ($tech['is_verified']): ?><span class="badge badge-info"><i class="fas fa-shield-check"></i> Verified</span><?php else: ?><span class="badge badge-warning">Pending verification</span><?php endif; ?>
                    </div>
                    <p class="text-muted"><?= e($tech['specialization']) ?> &middot; <?= (int)$tech['experience_years'] ?> years experience</p>
                    <div class="stars mt-1"><i class="fas fa-star"></i> <span style="color:var(--foreground)"><?= number_format((float)$tech['rating'], 1) ?></span> <span class="text-muted">(<?= (int)$tech['total_reviews'] ?> reviews &middot; <?= (int)$tech['completed_jobs'] ?> jobs completed)</span></div>
                    <?php if ($tech['bio']): ?><p class="mt-2"><?= e($tech['bio']) ?></p><?php endif; ?>
                </div>
            </div>
        </div>

        <h3 class="mb-1">Reviews</h3>
        <?php if (empty($reviews)): ?>
            <div class="card"><div class="empty-state"><i class="fas fa-star"></i><h4>No reviews yet</h4></div></div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:0.75rem;">
                <?php foreach ($reviews as $rv): ?>
                    <div class="card"><div class="card-body">
                        <div style="display:flex;justify-content:space-between;">
                            <div class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><i class="fas fa-star<?= $i > $rv['rating'] ? '-o' : '' ?>"></i><?php endfor; ?></div>
                            <span class="text-muted" style="font-size:0.78rem;"><?= time_ago($rv['created_at']) ?></span>
                        </div>
                        <p class="text-muted mt-1" style="font-size:0.85rem;font-weight:700;"><?= e($rv['device_type']) ?> repair</p>
                        <?php if ($rv['comment']): ?><p class="mt-1"><?= e($rv['comment']) ?></p><?php endif; ?>
                    </div></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
