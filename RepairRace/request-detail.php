<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login();
$db = new Database();

$requestId = intval($_GET['id'] ?? 0);
$request = $db->fetchOne("SELECT r.*, u.first_name AS customer_first, u.last_name AS customer_last
    FROM repair_requests r JOIN users u ON u.user_id = r.customer_id
    WHERE r.request_id = $requestId LIMIT 1");

if (!$request) {
    flash('danger', 'That request could not be found.');
    header('Location: index.php');
    exit;
}

$role = current_role();
$myId = (int)$_SESSION['user_id'];
$isOwner = $role === 'customer' && (int)$request['customer_id'] === $myId;
$isAssignedTech = $role === 'technician' && (int)$request['assigned_technician_id'] === $myId;
$isAdmin = $role === 'admin';

// Technicians may only view requests to bid on them (or ones they're involved with); customers only their own.
if ($role === 'customer' && !$isOwner) {
    flash('danger', 'You can only view your own requests.');
    header('Location: my-requests.php');
    exit;
}

$media = $db->fetchAll("SELECT * FROM request_media WHERE request_id = $requestId");
$bids = $db->fetchAll(
    "SELECT b.*, u.first_name, u.last_name, tp.rating, tp.total_reviews, tp.experience_years, tp.is_verified
     FROM bids b
     JOIN users u ON u.user_id = b.technician_id
     LEFT JOIN technician_profiles tp ON tp.technician_id = b.technician_id
     WHERE b.request_id = $requestId AND b.status != 'rejected'
     ORDER BY (b.service_cost + b.transport_cost) ASC"
);

$myBid = null;
if ($role === 'technician') {
    foreach ($bids as $b) {
        if ((int)$b['technician_id'] === $myId) { $myBid = $b; break; }
    }
}

$myTechProfile = null;
if ($role === 'technician') {
    $myTechProfile = $db->fetchOne("SELECT * FROM technician_profiles WHERE technician_id = $myId");
}

$assignedTech = null;
if ($request['assigned_technician_id']) {
    $assignedTech = $db->fetchOne("SELECT u.*, tp.rating, tp.total_reviews, tp.specialization FROM users u LEFT JOIN technician_profiles tp ON tp.technician_id = u.user_id WHERE u.user_id = " . (int)$request['assigned_technician_id']);
}

$review = $db->fetchOne("SELECT * FROM reviews WHERE request_id = $requestId LIMIT 1");

$pageTitle = 'Request #RR-' . (1000 + $requestId) . ' · RepairRace';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2rem;">
    <div class="container-narrow">
        <a href="<?= $role === 'technician' ? 'technician-dashboard.php' : ($isAdmin ? 'admin-dashboard.php' : 'my-requests.php') ?>" class="text-muted" style="font-size:0.8rem;font-weight:700;"><i class="fas fa-arrow-left"></i> Back</a>

        <div class="page-head mt-1">
            <div>
                <div class="request-id">#RR-<?= 1000 + $requestId ?> &middot; posted <?= time_ago($request['created_at']) ?> by <?= e($request['customer_first']) ?></div>
                <h2><?= e($request['device_type']) ?> repair</h2>
            </div>
            <div style="display:flex;gap:0.5rem;">
                <span class="badge badge-neutral"><?= e($request['urgency']) ?></span>
                <span class="badge <?= status_badge_class($request['status']) ?>"><?= e(ucfirst($request['status'])) ?></span>
            </div>
        </div>

        <?php if ($request['status'] !== 'cancelled'): ?>
        <div class="card mb-2"><div class="card-body">
            <div class="timeline">
                <?php
                $steps = ['open' => 'Open', 'assigned' => 'Assigned', 'completed' => 'Completed'];
                $order = array_keys($steps);
                $currentIndex = array_search($request['status'], $order, true);
                if ($currentIndex === false) $currentIndex = 0;
                foreach ($order as $i => $key):
                    $cls = $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'active' : '');
                ?>
                <div class="timeline-step <?= $cls ?>">
                    <div class="dot"><?= $i < $currentIndex ? '<i class="fas fa-check"></i>' : $i + 1 ?></div>
                    <div class="label"><?= $steps[$key] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div></div>
        <?php endif; ?>

        <div class="card mb-2">
            <div class="card-body">
                <p class="mb-2"><?= nl2br(e($request['issue_description'])) ?></p>

                <?php if (!empty($media)): ?>
                <div class="preview-grid mb-2">
                    <?php foreach ($media as $m): ?>
                        <?php if ($m['media_type'] === 'photo'): ?>
                            <a href="<?= e($m['file_path']) ?>" target="_blank" class="preview-item" style="width:110px;height:110px;">
                                <img src="<?= e($m['file_path']) ?>" alt="">
                            </a>
                        <?php else: ?>
                            <div class="preview-item" style="width:160px;height:110px;">
                                <video src="<?= e($m['file_path']) ?>" controls></video>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="map-box mb-1" id="viewMap"></div>
                <p class="text-muted" style="font-size:0.82rem;"><i class="fas fa-map-marker-alt"></i> <?= e($request['address'] ?: 'Pinned on map') ?></p>
            </div>
        </div>

        <?php if ($request['status'] === 'completed'): ?>
            <div class="card mb-2"><div class="card-body">
                <?php if ($review): ?>
                    <h4 class="mb-1">Customer review</h4>
                    <div class="stars"><?php for ($i = 1; $i <= 5; $i++): ?><i class="fas fa-star<?= $i > $review['rating'] ? '-o' : '' ?>"></i><?php endfor; ?> <span style="color:var(--foreground)"><?= (int)$review['rating'] ?>/5</span></div>
                    <?php if ($review['comment']): ?><p class="text-muted mt-1"><?= e($review['comment']) ?></p><?php endif; ?>
                <?php elseif ($isOwner): ?>
                    <h4 class="mb-1">Rate this repair <span class="text-muted" style="font-weight:400;font-size:0.8rem;">(optional)</span></h4>
                    <form action="process_rating.php" method="POST">
                        <input type="hidden" name="request_id" value="<?= $requestId ?>">
                        <div class="star-picker" data-input="#ratingValue">
                            <i class="fas fa-star" data-value="1"></i><i class="fas fa-star" data-value="2"></i><i class="fas fa-star" data-value="3"></i><i class="fas fa-star" data-value="4"></i><i class="fas fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" id="ratingValue" name="rating" value="5">
                        <div class="form-group mt-1">
                            <textarea class="form-control" name="comment" rows="2" placeholder="Optional comment"></textarea>
                        </div>
                        <div style="display:flex;gap:0.6rem;">
                            <button class="btn btn-primary" type="submit">Submit rating</button>
                            <a href="my-requests.php" class="btn btn-ghost">Skip</a>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="text-muted">The customer has not left a rating.</p>
                <?php endif; ?>
            </div></div>
        <?php endif; ?>

        <?php if ($assignedTech && $request['status'] !== 'open'): ?>
            <div class="card mb-2"><div class="card-body">
                <h4 class="mb-1">Assigned technician</h4>
                <div style="display:flex;align-items:center;gap:0.9rem;">
                    <span class="avatar avatar-lg"><?= strtoupper(substr($assignedTech['first_name'], 0, 1)) ?></span>
                    <div style="flex:1;">
                        <div style="font-weight:700;"><a href="technician-profile.php?id=<?= (int)$assignedTech['user_id'] ?>"><?= e($assignedTech['first_name'] . ' ' . $assignedTech['last_name']) ?></a></div>
                        <div class="text-muted" style="font-size:0.82rem;"><?= e($assignedTech['specialization'] ?? '') ?> &middot; <i class="fas fa-star" style="color:var(--warning)"></i> <?= number_format((float)($assignedTech['rating'] ?? 0), 1) ?> (<?= (int)($assignedTech['total_reviews'] ?? 0) ?> reviews)</div>
                    </div>
                    <?php if ($isAssignedTech && $request['status'] === 'assigned'): ?>
                        <form action="process_complete_job.php" method="POST" onsubmit="return confirm('Mark this job as completed?');">
                            <input type="hidden" name="request_id" value="<?= $requestId ?>">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-check"></i> Mark job complete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div></div>
        <?php endif; ?>

        <?php if ($request['status'] === 'open'): ?>
            <?php if ($isOwner): ?>
                <div class="page-head"><h3>Bids (<?= count($bids) ?>)</h3></div>
                <?php if (empty($bids)): ?>
                    <div class="card"><div class="empty-state"><i class="fas fa-gavel"></i><h4>No bids yet</h4><p>Verified technicians have been notified — check back soon.</p></div></div>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        <?php foreach ($bids as $b): $total = $b['service_cost'] + $b['transport_cost']; ?>
                            <div class="bid-card">
                                <span class="avatar"><?= strtoupper(substr($b['first_name'], 0, 1)) ?></span>
                                <div class="bid-tech">
                                    <div style="font-weight:700;"><?= e($b['first_name'] . ' ' . $b['last_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.8rem;"><i class="fas fa-star" style="color:var(--warning)"></i> <?= number_format((float)$b['rating'], 1) ?> (<?= (int)$b['total_reviews'] ?>) &middot; <?= (int)$b['experience_years'] ?>y experience &middot; <?= (int)$b['estimated_time'] === 0 ? '' : '' ?><?= e($b['estimated_time']) ?></div>
                                    <?php if ($b['message']): ?><p class="text-muted mt-1" style="font-size:0.82rem;"><?= e($b['message']) ?></p><?php endif; ?>
                                </div>
                                <div class="bid-price">
                                    <div class="bid-total"><?= money($total) ?></div>
                                    <div class="bid-breakdown">
                                        <?= money($b['service_cost']) ?> service
                                        <?php if ($b['includes_transport']): ?> + <?= money($b['transport_cost']) ?> transport<?php else: ?> &middot; no travel fee<?php endif; ?>
                                    </div>
                                    <form action="process_select_bid.php" method="POST" class="mt-1" onsubmit="return confirm('Hire <?= e(addslashes($b['first_name'])) ?> for this job?');">
                                        <input type="hidden" name="request_id" value="<?= $requestId ?>">
                                        <input type="hidden" name="bid_id" value="<?= (int)$b['bid_id'] ?>">
                                        <button class="btn btn-primary btn-sm" type="submit">Select</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($role === 'technician'): ?>
                <?php if ($myBid): ?>
                    <div class="card"><div class="card-body">
                        <h4 class="mb-1">Your bid</h4>
                        <div class="bid-total"><?= money($myBid['service_cost'] + $myBid['transport_cost']) ?></div>
                        <p class="text-muted" style="font-size:0.85rem;"><?= money($myBid['service_cost']) ?> service <?php if ($myBid['includes_transport']): ?>+ <?= money($myBid['transport_cost']) ?> transport<?php endif; ?> &middot; <?= e($myBid['estimated_time']) ?></p>
                        <span class="badge <?= status_badge_class($myBid['status']) ?> mt-1"><?= e(ucfirst($myBid['status'])) ?></span>
                    </div></div>
                <?php elseif (!$myTechProfile || !$myTechProfile['is_verified']): ?>
                    <div class="alert alert-info">Your account needs to be verified by an admin before you can bid.</div>
                <?php else: ?>
                    <div class="card"><div class="card-body">
                        <h4 class="mb-2">Place your bid</h4>
                        <form action="process_submit_bid.php" method="POST">
                            <input type="hidden" name="request_id" value="<?= $requestId ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Service cost</label>
                                    <input class="form-control" type="number" name="service_cost" min="1" step="1" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Estimated time</label>
                                    <input class="form-control" type="text" name="estimated_time" placeholder="e.g. Within 30 minutes" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-line"><input type="checkbox" id="includesTransport" name="includes_transport" value="1"> This bid includes a transport cost (I need to travel to the customer)</label>
                            </div>
                            <div class="form-group" id="transportCostGroup" style="display:none;">
                                <label class="form-label">Transport cost</label>
                                <input class="form-control" type="number" name="transport_cost" min="0" step="1" value="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Message to customer</label>
                                <textarea class="form-control" name="message" rows="2" placeholder="What you'll do, what's included."></textarea>
                            </div>
                            <button class="btn btn-primary btn-lg" type="submit">Submit bid</button>
                        </form>
                    </div></div>
                    <script>
                        document.getElementById('includesTransport').addEventListener('change', function () {
                            document.getElementById('transportCostGroup').style.display = this.checked ? 'block' : 'none';
                        });
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    RepairRaceMap.initViewer('viewMap', <?= (float)$request['latitude'] ?>, <?= (float)$request['longitude'] ?>, <?= json_encode($request['device_type'] . ' repair') ?>);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
