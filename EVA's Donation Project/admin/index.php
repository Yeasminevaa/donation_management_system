<?php
require_once 'auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$stats          = getSiteStats($pdo);
$top_donors     = getTopDonors($pdo, 5);
$recent_donations = getRecentDonations($pdo, 6);

// Recent fraud reports
$stmt = $pdo->query("
    SELECT r.*, c.title AS campaign_title, c.id AS campaign_id
    FROM reports r
    JOIN campaigns c ON r.campaign_id = c.id
    ORDER BY r.created_at DESC
    LIMIT 5
");
$recent_reports = $stmt->fetchAll();

// Campaign breakdown
$stmt2 = $pdo->query("SELECT status, COUNT(*) as cnt FROM campaigns GROUP BY status");
$statusCounts = [];
foreach ($stmt2->fetchAll() as $row) {
    $statusCounts[$row['status']] = $row['cnt'];
}
?>
<?php include 'header.php'; ?>

<!-- ===== STAT CARDS ===== -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-bullhorn"></i></div>
        <div class="stat-info">
            <div class="label">Total Campaigns</div>
            <div class="value"><?php echo number_format($stats['total_campaigns']); ?></div>
            <div class="change"><i class="fas fa-circle-dot"></i> <?php echo $statusCounts['Active'] ?? 0; ?> active</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon orange"><i class="fas fa-hand-holding-dollar"></i></div>
        <div class="stat-info">
            <div class="label">Total Collected</div>
            <div class="value"><?php echo formatCurrency($stats['total_collected']); ?></div>
            <div class="change trend-up"><i class="fas fa-arrow-trend-up"></i> All time</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="label">Total Donations</div>
            <div class="value"><?php echo number_format($stats['total_donors']); ?></div>
            <div class="change trend-up"><i class="fas fa-arrow-trend-up"></i> <?php echo $stats['today_donors'] ?? 0; ?> today</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon red"><i class="fas fa-flag"></i></div>
        <div class="stat-info">
            <div class="label">Pending Reports</div>
            <div class="value"><?php echo count($recent_reports); ?></div>
            <div class="change"><i class="fas fa-circle-info"></i> Needs review</div>
        </div>
    </div>
</div>
<!-- /stat cards -->

<!-- ===== MAIN GRID ===== -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px;" class="admin-dashboard-grid">

    <!-- Recent Donations -->
    <div class="admin-table-wrap">
        <div class="admin-table-header">
            <h3><i class="fas fa-clock-rotate-left" style="color:var(--primary);"></i> Recent Donations</h3>
            <a href="donations.php" class="btn btn-sm btn-outline" style="border-color:#e8eaf0;color:var(--text-secondary);">View All</a>
        </div>
        <div style="padding:8px 0;">
            <?php if (empty($recent_donations)): ?>
                <div class="empty-state" style="padding:30px;"><i class="fas fa-inbox"></i><p>No donations yet.</p></div>
            <?php else: foreach ($recent_donations as $don): ?>
            <div class="report-item" style="padding:14px 22px;">
                <div class="top-donor-avatar"><?php echo strtoupper(substr($don['donor_name'],0,1)); ?></div>
                <div style="flex:1;">
                    <div style="font-size:0.88rem;font-weight:600;color:var(--text-dark);"><?php echo htmlspecialchars($don['donor_name']); ?></div>
                    <div style="font-size:0.78rem;color:var(--text-secondary);"><?php echo htmlspecialchars($don['campaign_title']); ?></div>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:700;color:var(--success);font-size:0.92rem;"><?php echo formatCurrency($don['amount']); ?></div>
                    <div style="font-size:0.72rem;color:#b0b7c3;"><?php echo timeAgo($don['created_at']); ?></div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- Top Donors -->
    <div class="admin-table-wrap">
        <div class="admin-table-header">
            <h3><i class="fas fa-trophy" style="color:var(--primary);"></i> Top Donors</h3>
            <a href="../leaderboard.php" target="_blank" class="btn btn-sm btn-outline" style="border-color:#e8eaf0;color:var(--text-secondary);">Leaderboard</a>
        </div>
        <div style="padding:8px 0;">
            <?php if (empty($top_donors)): ?>
                <div class="empty-state" style="padding:30px;"><i class="fas fa-star"></i><p>No donors yet.</p></div>
            <?php else: foreach ($top_donors as $i => $donor): ?>
            <div class="top-donor-row" style="padding:14px 22px;border-bottom:1px solid #f4f5f8;">
                <div class="top-donor-rank"><?php echo $i + 1; ?></div>
                <div class="top-donor-avatar"><?php echo strtoupper(substr($donor['donor_name'],0,1)); ?></div>
                <div class="top-donor-name"><?php echo htmlspecialchars($donor['donor_name']); ?></div>
                <div class="top-donor-amt"><?php echo formatCurrency($donor['total_donated']); ?></div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- ===== FRAUD REPORTS ===== -->
<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3><i class="fas fa-shield-halved" style="color:var(--danger);"></i> Recent Fraud Reports</h3>
        <a href="reports.php" class="btn btn-sm btn-outline" style="border-color:#e8eaf0;color:var(--text-secondary);">View All</a>
    </div>
    <?php if (empty($recent_reports)): ?>
        <div class="empty-state" style="padding:40px;">
            <i class="fas fa-shield-check" style="color:#d1fae5;"></i>
            <h4>No reports</h4>
            <p>All campaigns appear to be in order.</p>
        </div>
    <?php else: ?>
    <div style="padding:8px 0;">
        <?php foreach ($recent_reports as $rep): ?>
        <div class="report-item" style="padding:14px 22px;">
            <div class="report-icon"><i class="fas fa-flag"></i></div>
            <div class="report-info" style="flex:1;">
                <div class="ri-campaign"><?php echo htmlspecialchars($rep['campaign_title']); ?></div>
                <div class="ri-reason"><?php echo htmlspecialchars(mb_substr($rep['reason'], 0, 90)) . (strlen($rep['reason'])>90?'…':''); ?></div>
                <div class="ri-date"><?php echo date('M j, Y', strtotime($rep['created_at'])); ?></div>
            </div>
            <div class="report-actions">
                <a href="campaigns.php?edit=<?php echo $rep['campaign_id']; ?>"
                   class="btn btn-sm btn-primary">
                   <i class="fas fa-eye"></i> Review
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<style>
@media (max-width:768px) { .admin-dashboard-grid { grid-template-columns:1fr !important; } }
</style>

<?php include 'footer.php'; ?>
