<?php
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function getActiveCampaigns($pdo) {
    $stmt = $pdo->query("
        SELECT c.*,
               (SELECT COUNT(*) FROM donations d WHERE d.campaign_id = c.id) AS donor_count
        FROM campaigns c
        WHERE c.status = 'Active'
        ORDER BY c.is_urgent DESC, c.created_at DESC
    ");
    return $stmt->fetchAll();
}

function getAllCampaigns($pdo) {
    $stmt = $pdo->query("
        SELECT c.*,
               (SELECT COUNT(*) FROM donations d WHERE d.campaign_id = c.id) AS donor_count
        FROM campaigns c
        ORDER BY c.created_at DESC
    ");
    return $stmt->fetchAll();
}

function getCampaignById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getDonationsByCampaign($pdo, $campaign_id, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT * FROM donations
        WHERE campaign_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $campaign_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit,       PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getSiteStats($pdo) {
    $stmt = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM campaigns)             AS total_campaigns,
            (SELECT COUNT(*) FROM donations)             AS total_donors,
            (SELECT COALESCE(SUM(amount), 0) FROM donations) AS total_collected,
            (SELECT amount FROM donations ORDER BY created_at DESC LIMIT 1) AS latest_donation,
            (SELECT COUNT(*) FROM donations WHERE DATE(created_at) = CURDATE()) AS today_donors,
            (SELECT COUNT(*) FROM campaigns WHERE status = 'Active') AS active_campaigns
    ");
    return $stmt->fetch();
}

function getTopDonors($pdo, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT donor_name,
               SUM(amount)  AS total_donated,
               COUNT(id)    AS donation_count
        FROM donations
        GROUP BY donor_name
        ORDER BY total_donated DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getRecentDonations($pdo, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT d.*, c.title AS campaign_title
        FROM donations d
        JOIN campaigns c ON d.campaign_id = c.id
        ORDER BY d.created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function formatCurrency($amount) {
    return '$' . number_format((float)$amount, 2);
}

function calculateProgress($collected, $target) {
    if ($target <= 0) return 0;
    $pct = ($collected / $target) * 100;
    return $pct > 100 ? 100 : round($pct, 1);
}

function timeAgo($datetime) {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . 'y ago';
    if ($diff->m > 0) return $diff->m . 'mo ago';
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}

function statusPill($status) {
    $map = [
        'Active'    => 'pill-active',
        'Completed' => 'pill-completed',
        'Rejected'  => 'pill-rejected',
    ];
    $cls = $map[$status] ?? 'pill-active';
    return '<span class="pill ' . $cls . '">' . htmlspecialchars($status) . '</span>';
}
?>
