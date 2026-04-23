<?php
require_once 'auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Delete a report
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM reports WHERE id = ?")->execute([$id]);
    header('Location: reports.php?msg=deleted');
    exit;
}

$stmt = $pdo->query("
    SELECT r.*, c.title AS campaign_title, c.id AS cid, c.status AS campaign_status
    FROM reports r
    JOIN campaigns c ON r.campaign_id = c.id
    ORDER BY r.created_at DESC
");
$reports = $stmt->fetchAll();
?>
<?php include 'header.php'; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
<div class="admin-alert admin-alert-success mb-3"><i class="fas fa-check-circle"></i> Report dismissed.</div>
<?php endif; ?>

<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3><i class="fas fa-flag" style="color:var(--danger);margin-right:8px;"></i>
            Fraud Reports (<?php echo count($reports); ?>)
        </h3>
    </div>

    <?php if (empty($reports)): ?>
    <div class="empty-state" style="padding:60px;">
        <i class="fas fa-shield-check" style="color:#d1fae5;"></i>
        <h4>No reports on file</h4>
        <p>All campaigns appear legitimate. No action needed.</p>
    </div>
    <?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Campaign</th>
                <th>Status</th>
                <th>Reason</th>
                <th>Reported</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $rep): ?>
            <tr>
                <td data-label="ID" class="td-muted">#<?php echo $rep['id']; ?></td>
                <td data-label="Campaign">
                    <a href="../campaign.php?id=<?php echo $rep['cid']; ?>" target="_blank"
                       class="report-campaign-link">
                       <?php echo htmlspecialchars($rep['campaign_title']); ?>
                    </a>
                </td>
                <td data-label="Status"><?php echo statusPill($rep['campaign_status']); ?></td>
                <td data-label="Reason" style="max-width:260px;font-size:0.85rem;color:var(--text-secondary);">
                    <?php echo htmlspecialchars($rep['reason']); ?>
                </td>
                <td data-label="Date" style="font-size:0.82rem;color:var(--text-secondary);white-space:nowrap;">
                    <?php echo date('M j, Y', strtotime($rep['created_at'])); ?>
                </td>
                <td data-label="Actions">
                    <div class="actions-cell">
                        <a href="campaigns.php?edit=<?php echo $rep['cid']; ?>"
                           class="btn btn-sm" style="background:#f0f9ff;color:#2563eb;">
                           <i class="fas fa-pen"></i> Review Campaign
                        </a>
                        <a href="reports.php?delete=<?php echo $rep['id']; ?>"
                           class="btn btn-sm" style="background:#fee2e2;color:var(--danger);"
                           onclick="return confirmDelete('Dismiss this report?')">
                           <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
