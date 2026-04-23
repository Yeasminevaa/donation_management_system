<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'donate') {
    $campaign_id = intval($_POST['campaign_id'] ?? 0);
    $donor_name  = sanitize($_POST['donor_name']  ?? '');
    $amount      = floatval($_POST['amount']       ?? 0);
    $message     = sanitize($_POST['message']      ?? '');

    if ($amount <= 0 || empty($donor_name) || $campaign_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please provide a valid name and donation amount.']);
        exit;
    }
    if (strlen($donor_name) > 100) {
        echo json_encode(['success' => false, 'message' => 'Name is too long (max 100 characters).']);
        exit;
    }
    if ($amount > 1_000_000) {
        echo json_encode(['success' => false, 'message' => 'Donation amount exceeds the allowed maximum.']);
        exit;
    }

    // Verify campaign exists and is active
    $campaign = getCampaignById($pdo, $campaign_id);
    if (!$campaign || $campaign['status'] !== 'Active') {
        echo json_encode(['success' => false, 'message' => 'This campaign is not currently accepting donations.']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        // Insert donation
        $stmt = $pdo->prepare("INSERT INTO donations (campaign_id, donor_name, amount, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$campaign_id, $donor_name, $amount, $message ?: null]);

        // Update collected amount
        $stmt = $pdo->prepare("UPDATE campaigns SET collected_amount = collected_amount + ? WHERE id = ?");
        $stmt->execute([$amount, $campaign_id]);

        // Auto-complete if target reached
        $stmt = $pdo->prepare("UPDATE campaigns SET status = 'Completed' WHERE id = ? AND collected_amount >= target_amount AND status = 'Active'");
        $stmt->execute([$campaign_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Thank you, ' . htmlspecialchars($donor_name) . '! Your donation of $' . number_format($amount, 2) . ' has been received.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Donation error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
    }

/* ============================================================
   GET CAMPAIGN DATA (progress + donations list)
   ============================================================ */
} elseif ($action === 'get_campaign_data') {
    $campaign_id = intval($_GET['id'] ?? 0);
    $campaign    = getCampaignById($pdo, $campaign_id);

    if (!$campaign) {
        echo json_encode(['success' => false, 'message' => 'Campaign not found.']);
        exit;
    }

    $donations = getDonationsByCampaign($pdo, $campaign_id, 10);

    // Build donations HTML
    if (empty($donations)) {
        $donationsHtml = '<div class="empty-state" style="padding:30px 20px;">
            <i class="fas fa-hand-holding-heart" style="font-size:2rem;color:#d1d5db;margin-bottom:10px;display:block;"></i>
            <p style="font-size:0.85rem;color:var(--text-secondary);">No donations yet — be the first!</p>
        </div>';
    } else {
        $donationsHtml = '';
        foreach ($donations as $don) {
            $initial = strtoupper(substr($don['donor_name'], 0, 1));
            $msg     = $don['message']
                ? '<div class="donation-msg">"' . htmlspecialchars($don['message']) . '"</div>'
                : '';
            $timeAgo = timeAgo($don['created_at']);
            $donationsHtml .= '
            <div class="donation-item">
                <div class="donation-avatar">' . $initial . '</div>
                <div class="donation-info">
                    <strong>' . htmlspecialchars($don['donor_name']) . '</strong>
                    <span class="donation-amount">' . formatCurrency($don['amount']) . '</span>
                    <span class="donation-time">' . $timeAgo . '</span>
                    ' . $msg . '
                </div>
            </div>';
        }
    }

    echo json_encode([
        'success'            => true,
        'collected_amount'   => (float) $campaign['collected_amount'],
        'collected_formatted'=> formatCurrency($campaign['collected_amount']),
        'progress'           => calculateProgress($campaign['collected_amount'], $campaign['target_amount']),
        'donations_html'     => $donationsHtml,
        'status'             => $campaign['status'],
    ]);

/* ============================================================
   SUBMIT FRAUD REPORT
   ============================================================ */
} elseif ($action === 'report') {
    $campaign_id = intval($_POST['campaign_id'] ?? 0);
    $reason      = sanitize($_POST['reason']      ?? '');

    if ($campaign_id <= 0 || empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'Invalid report data.']);
        exit;
    }
    if (strlen($reason) > 2000) {
        echo json_encode(['success' => false, 'message' => 'Report reason is too long.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO reports (campaign_id, reason) VALUES (?, ?)");
        $stmt->execute([$campaign_id, $reason]);
        echo json_encode(['success' => true, 'message' => 'Your report has been submitted.']);
    } catch (Exception $e) {
        error_log('Report error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to submit report.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
