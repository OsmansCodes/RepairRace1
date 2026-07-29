<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
$db = new Database();
$pageTitle = 'RepairRace — Post a repair, get bids, pick your technician';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-content">
            <span class="hero-eyebrow"><i class="fas fa-shield-check"></i> Verified technicians only</span>
            <h1 class="hero-title">Post your repair problem. Get bids. Pick your technician.</h1>
            <p class="hero-subtitle">Describe the issue, add a photo or video, and drop a pin on the map. Verified technicians bid with a service cost — and a transport cost if they need to travel to you.</p>
            <div class="hero-actions">
                <a href="login.php?tab=signup&role=customer" class="btn btn-primary btn-lg"><i class="fas fa-plus"></i> Post a repair</a>
                <a href="login.php?tab=signup&role=technician" class="btn btn-outline btn-lg"><i class="fas fa-toolbox"></i> Become a technician</a>
            </div>
        </div>
    </div>
</section>

<section class="section" id="how-it-works">
    <div class="container">
        <div class="section-title">
            <span class="eyebrow">How it works</span>
            <h2>Five simple steps</h2>
        </div>
        <div class="grid-3">
            <div class="step">
                <div class="step-number">1</div>
                <h4>Post the problem</h4>
                <p class="text-muted">Description, photo or video, and your location on the map.</p>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <h4>Technicians bid</h4>
                <p class="text-muted">Only verified technicians can bid — service cost, plus transport cost if needed.</p>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <h4>You choose</h4>
                <p class="text-muted">Compare bids and pick whichever technician you trust most.</p>
            </div>
            <div class="step">
                <div class="step-number">4</div>
                <h4>Repair happens</h4>
                <p class="text-muted">Your technician does the work and marks the job complete.</p>
            </div>
            <div class="step">
                <div class="step-number">5</div>
                <h4>Rate it (optional)</h4>
                <p class="text-muted">Leave a rating if you'd like — it's never required.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-title">
            <span class="eyebrow">Why RepairRace</span>
            <h2>Built for trust, kept simple</h2>
        </div>
        <div class="grid-3">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-user-check"></i></div>
                <h3>Verified technicians</h3>
                <p class="text-muted">An admin reviews every technician before they can place a bid.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-map-marker-alt"></i></div>
                <h3>Location on the map</h3>
                <p class="text-muted">Drop a pin so technicians know exactly where the job is.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-hand-holding-usd"></i></div>
                <h3>Transparent pricing</h3>
                <p class="text-muted">Every bid clearly separates the service cost from the transport cost.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-narrow text-center">
        <h2>Ready to get it fixed?</h2>
        <p class="text-muted mb-2">Join as a customer to post a job, or as a technician to start bidding.</p>
        <div class="hero-actions">
            <a href="login.php?tab=signup" class="btn btn-primary btn-lg">Create a free account</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
