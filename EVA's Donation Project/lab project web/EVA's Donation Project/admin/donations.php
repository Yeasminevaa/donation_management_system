<?php
require_once 'auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Pagination
$per_page = 25;
$page     = max(1, intval($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

// Search
$search = sanitize($_GET['q'] ?? '');
$where  = '';
$params = [];
if ($search) {
    $where    = "WHERE d.donor_name LIKE ? OR c.title LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM donations d JOIN campaigns c ON d.campaign_id = c.id $where");
$countStmt->execute($params);
$total     = $countStmt->fetchColumn();
$totalPages = ceil($total / $per_page);

// Fetch page
$stmt = $pdo->prepare("
    SELECT d.*, c.title AS campaign_title
    FROM donations d
    JOIN campaigns c ON d.campaign_id = c.id
    $where
    ORDER BY d.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$donations = $stmt->fetchAll();

// Summary stats for this result set
$stmt2 = $pdo->prepare("SELECT SUM(d.amount), COUNT(*) FROM donations d JOIN campaigns c ON d.campaign_id = c.id $where");
$stmt2->execute($params);
[$total_amount, $total_count] = $stmt2->fetch(PDO::FETCH_NUM);
?>
<?php include 'header.php'; ?>

<!-- Summary Bar -->
<div style="display:flex;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <div class="stat-card green" style="flex:1;min-width:180px;padding:18px 22px;">
        <div class="stat-icon green" style="width:44px;height:44px;font-size:1.1rem;"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <div class="label"><?php echo $search ? 'Filtered Records' : 'Total Records'; ?></div>
            <div class="value" style="font-size:1.5rem;"><?php echo number_format($total); ?></div>
        </div>
    </div>
    <div class="stat-card orange" style="flex:1;min-width:180px;padding:18px 22px;">
        <div class="stat-icon orange" style="width:44px;height:44px;font-size:1.1rem;"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-info">
            <div class="label">Total Amount</div>
            <div class="value" style="font-size:1.5rem;"><?php echo formatCurrency($total_amount ?? 0); ?></div>
        </div>
    </div>
</div>

<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3><i class="fas fa-hand-holding-dollar" style="color:var(--primary);margin-right:8px;"></i>
            All Donations
        </h3>
        <!-- Search -->
        <form method="GET" action="donations.php" style="display:flex;gap:8px;align-items:center;">
            <div class="search-bar">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search donor or campaign…">
            </div>
            <button type="submit" class="btn btn-sm btn-primary-solid">Search</button>
            <?php if ($search): ?>
                <a href="donations.php" class="btn btn-sm" style="background:#f0f2f8;color:var(--text-secondary);">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Donor</th>
                <th>Amount</th>
                <th>Campaign</th>
                <th>Message</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($donations)): ?>
            <tr><td colspan="6">
                <div class="empty-state" style="padding:50px;">
                    <i class="fas fa-inbox"></i>
                    <h4><?php echo $search ? 'No results for "' . htmlspecialchars($search) . '"' : 'No donations yet'; ?></h4>
                </div>
            </td></tr>
            <?php else: foreach ($donations as $d): ?>
            <tr>
                <td data-label="ID" class="td-muted" style="width:60px;">#<?php echo $d['id']; ?></td>
                <td data-label="Donor">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="top-donor-avatar" style="width:34px;height:34px;font-size:0.8rem;">
                            <?php echo strtoupper(substr($d['donor_name'],0,1)); ?>
                        </div>
                        <span style="font-weight:600;color:var(--text-dark);"><?php echo htmlspecialchars($d['donor_name']); ?></span>
                    </div>
                </td>
                <td data-label="Amount" style="font-weight:700;color:var(--success);font-size:0.97rem;">
                    <?php echo formatCurrency($d['amount']); ?>
                </td>
                <td data-label="Campaign">
                    <a href="../campaign.php?id=<?php echo $d['campaign_id']; ?>" target="_blank"
                       style="color:var(--primary);font-weight:500;font-size:0.88rem;">
                        <?php echo htmlspecialchars($d['campaign_title']); ?>
                    </a>
                </td>
                <td data-label="Message" style="font-size:0.83rem;color:var(--text-secondary);max-width:220px;">
                    <?php if ($d['message']): ?>
                        <i>"<?php echo htmlspecialchars(mb_substr($d['message'], 0, 70)) . (mb_strlen($d['message']) > 70 ? '…' : ''); ?>"</i>
                    <?php else: ?>
                        <span style="color:#c8ccda;">—</span>
                    <?php endif; ?>
                </td>
                <td data-label="Date" style="font-size:0.82rem;color:var(--text-secondary);white-space:nowrap;">
                    <?php echo date('M j, Y', strtotime($d['created_at'])); ?><br>
                    <span style="color:#c8ccda;"><?php echo date('g:i A', strtotime($d['created_at'])); ?></span>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="padding:18px 22px;border-top:1px solid #f0f2f8;display:flex;align-items:center;justify-content:space-between;font-size:0.85rem;color:var(--text-secondary);">
        <span>
            Showing <?php echo $offset + 1; ?>–<?php echo min($offset + $per_page, $total); ?> of <?php echo $total; ?>
        </span>
        <div style="display:flex;gap:4px;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?page=<?php echo $p; ?><?php echo $search ? '&q=' . urlencode($search) : ''; ?>"
               style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:6px;font-weight:600;
                      background:<?php echo $p === $page ? 'var(--primary)' : '#f0f2f8'; ?>;
                      color:<?php echo $p === $page ? '#fff' : 'var(--text-secondary)'; ?>;
                      text-decoration:none;">
                <?php echo $p; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
