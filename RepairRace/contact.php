<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
$db = new Database();
$pageTitle = 'Contact · RepairRace';
$activeNav = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:2.5rem;">
    <div class="container-narrow">
        <div class="section-title">
            <span class="eyebrow">Contact</span>
            <h2>Get in touch</h2>
            <p>Questions about a repair, a bid, or your account — send us a note.</p>
        </div>
        <div class="card">
            <div class="card-body">
                <form action="process_contact.php" method="POST">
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
                            <label class="form-label">Phone (optional)</label>
                            <input class="form-control" type="text" name="phone">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <input class="form-control" type="text" name="subject" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="message" rows="5" required></textarea>
                    </div>
                    <button class="btn btn-primary btn-lg" type="submit">Send message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
