<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id       = intval($_GET['id']);
$campaign = getCampaignById($pdo, $id);

if (!$campaign) {
    header('Location: index.php');
    exit;
}

$progress   = calculateProgress($campaign['collected_amount'], $campaign['target_amount']);
$image      = $campaign['image'] ?: 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=900&q=80';
$isComplete = $progress >= 100;
$isActive   = $campaign['status'] === 'Active';

// Donor count for this campaign
$stmt       = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE campaign_id = ?");
$stmt->execute([$id]);
$donorCount = $stmt->fetchColumn();
?>
<?php include 'includes/header.php'; ?>

<div class="container campaign-details-page">
    <div class="desktop-layout">

        <!-- ===== LEFT: Campaign Info ===== -->
        <div class="main-column">

            <!-- Breadcrumb -->
            <nav style="font-size:0.83rem;color:var(--text-secondary);margin-bottom:18px;">
                <a href="index.php" style="color:var(--primary);">Campaigns</a>
                <i class="fas fa-chevron-right" style="font-size:0.65rem;margin:0 6px;"></i>
                <span><?php echo htmlspecialchars(mb_substr($campaign['title'], 0, 50)); ?>…</span>
            </nav>

            <!-- Header -->
            <div class="campaign-header">
                <h2><?php echo htmlspecialchars($campaign['title']); ?></h2>
                <?php if ($campaign['is_urgent']): ?>
                    <span class="badge" style="background:var(--danger);color:#fff;padding:6px 14px;font-size:0.78rem;border-radius:20px;">
                        <i class="fas fa-bolt"></i> URGENT
                    </span>
                <?php endif; ?>
            </div>

            <!-- Meta row -->
            <div style="display:flex;gap:20px;flex-wrap:wrap;font-size:0.83rem;color:var(--text-secondary);margin-bottom:16px;">
                <span><i class="fas fa-users" style="color:var(--primary);margin-right:4px;"></i>
                    <?php echo number_format($donorCount); ?> donors
                </span>
                <span><i class="fas fa-calendar" style="color:var(--primary);margin-right:4px;"></i>
                    Since <?php echo date('M j, Y', strtotime($campaign['created_at'])); ?>
                </span>
                <span>
                    <?php
                    $pill_class = ['Active'=>'pill-active','Completed'=>'pill-completed','Rejected'=>'pill-rejected'][$campaign['status']] ?? 'pill-active';
                    ?>
                    <span class="pill <?php echo $pill_class; ?>"><?php echo htmlspecialchars($campaign['status']); ?></span>
                </span>
            </div>

            <!-- Campaign Image -->
            <div style="position:relative;border-radius:16px;overflow:hidden;box-shadow:var(--shadow-md);">
                <img src="<?php echo htmlspecialchars($image); ?>"
                     class="campaign-hero-img"
                     alt="<?php echo htmlspecialchars($campaign['title']); ?>"
                     style="margin:0;border-radius:0;">
            </div>

            <!-- Description -->
            <div class="campaign-description my-3">
                <h3>About This Campaign</h3>
                <p><?php echo nl2br(htmlspecialchars($campaign['description'])); ?></p>
            </div>

            <!-- Completion Banner -->
            <?php if ($isComplete): ?>
            <div class="campaign-complete-banner" id="completionBanner">
                <i class="fas fa-trophy"></i>
                <div>
                    <h4>Target Reached! 🎉</h4>
                    <p>This campaign has been fully funded. Thank you to all our incredible donors!</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Fraud Report -->
            <div class="report-section mt-4">
                <h4><i class="fas fa-shield-halved" style="color:var(--primary);margin-right:6px;"></i> Campaign Integrity</h4>
                <button id="reportBtn" class="btn btn-danger btn-sm">
                    <i class="fas fa-flag"></i> Report Fraud
                </button>
                <div id="reportBox" style="display:none;" class="mt-3">
                    <p style="font-size:0.83rem;color:var(--text-secondary);margin-bottom:10px;">
                        Please describe why you believe this campaign may be fraudulent:
                    </p>
                    <textarea id="reportReason" class="form-control" rows="3"
                              placeholder="Describe the issue (e.g., fake images, misleading info…)"></textarea>
                    <div style="margin-top:10px;display:flex;gap:10px;align-items:center;">
                        <button id="submitReport" class="btn btn-danger btn-sm">
                            <i class="fas fa-paper-plane"></i> Submit Report
                        </button>
                        <button onclick="document.getElementById('reportBox').style.display='none';"
                                class="btn btn-sm" style="background:#f0f2f8;color:var(--text-body);">
                            Cancel
                        </button>
                    </div>
                    <div id="reportStatus" class="mt-2"></div>
                </div>
            </div>
        </div><!-- /.main-column -->

        <!-- ===== RIGHT: Donation Sidebar ===== -->
        <div class="sidebar-column">

            <!-- Progress Card -->
            <div class="donation-sidebar-card" style="margin-bottom:22px;">
                <h3><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Campaign Progress</h3>

                <span id="collectedAmount" class="amount-large">
                    <?php echo formatCurrency($campaign['collected_amount']); ?>
                </span>
                <div class="amount-target">
                    raised of <strong><?php echo formatCurrency($campaign['target_amount']); ?></strong> goal
                </div>

                <div class="progress-wrapper mt-3">
                    <div class="progress-track lg">
                        <div class="progress-fill" id="progressFill"
                             style="width: <?php echo $progress; ?>%"></div>
                    </div>
                    <div class="progress-stats mt-2">
                        <span style="font-size:0.85rem;color:var(--text-secondary);">
                            <strong><?php echo number_format($donorCount); ?></strong> donors
                        </span>
                        <span id="progressPct" class="progress-pct"><?php echo $progress; ?>%</span>
                    </div>
                </div>

                <?php if ($isComplete): ?>
                <div class="alert alert-success mt-3" id="completionBanner">
                    <i class="fas fa-trophy"></i>
                    <span><strong>Goal Reached!</strong> This campaign is fully funded.</span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Donation Form -->
            <?php if ($isActive): ?>
            <div class="donation-sidebar-card" style="margin-bottom:22px;">
                <h3><i class="fas fa-heart" style="color:var(--primary);"></i> Make a Donation</h3>

                <!-- Quick amount buttons -->
                <label class="form-label">Quick Select</label>
                <div class="quick-amounts mb-3">
                    <?php foreach ([10,25,50,100,250,500] as $amt): ?>
                    <button type="button" class="quick-amt-btn" data-amount="<?php echo $amt; ?>">
                        $<?php echo $amt; ?>
                    </button>
                    <?php endforeach; ?>
                </div>

                <form id="donationForm" novalidate>
                    <input type="hidden" id="campaign_id" value="<?php echo $id; ?>">

                    <div class="mb-3">
                        <label class="form-label" for="donor_name">Your Name</label>
                        <input type="text" id="donor_name" class="form-control"
                               placeholder="Your name or 'Anonymous'" autocomplete="name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="donation_amount">Amount (USD)</label>
                        <input type="number" step="0.01" min="1" id="donation_amount"
                               class="form-control" placeholder="Enter custom amount" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="donation_message">Message <span style="color:#b0b7c3;font-weight:400;">(Optional)</span></label>
                        <textarea id="donation_message" class="form-control" rows="2"
                                  placeholder="Leave a message of support…"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-heart"></i> Donate Now
                    </button>
                </form>
                <div id="donationStatus" class="mt-3"></div>

                <p style="font-size:0.75rem;color:var(--text-secondary);margin-top:12px;text-align:center;">
                    <i class="fas fa-lock"></i> This is a demo platform. No real payment is processed.
                </p>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-circle-info"></i>
                This campaign is currently <strong><?php echo htmlspecialchars($campaign['status']); ?></strong>
                and is not accepting new donations.
            </div>
            <?php endif; ?>

            <!-- Recent Donations Feed -->
            <div class="donations-feed-card">
                <div class="donations-feed-header">
                    <h4>
                        <span class="live-dot"></span>
                        Recent Donations
                    </h4>
                    <span style="font-size:0.75rem;color:var(--text-secondary);">Auto-refreshing</span>
                </div>
                <div class="donations-scroll" id="donationsList">
                    <div style="text-align:center;padding:30px 20px;color:var(--text-secondary);font-size:0.88rem;">
                        <i class="fas fa-spinner fa-spin" style="margin-bottom:8px;display:block;"></i>
                        Loading donations…
                    </div>
                </div>
            </div>

        </div><!-- /.sidebar-column -->
    </div><!-- /.desktop-layout -->
</div>

<?php include 'includes/footer.php'; ?>
