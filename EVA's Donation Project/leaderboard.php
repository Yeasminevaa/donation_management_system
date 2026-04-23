<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Top 20 donors overall
$stmt = $pdo->query("
    SELECT donor_name,
           SUM(amount)  AS total_donated,
           COUNT(id)    AS donation_count,
           MAX(created_at) AS last_donation
    FROM donations
    GROUP BY donor_name
    ORDER BY total_donated DESC
    LIMIT 20
");
$top_donors = $stmt->fetchAll();

// Site total for context
$stats = getSiteStats($pdo);
?>
<?php include 'includes/header.php'; ?>

<!-- Leaderboard Hero Banner -->
<section class="leaderboard-hero">
    <div class="container">
        <div class="hero-eyebrow" style="margin:0 auto 16px;display:table;">
            <i class="fas fa-trophy"></i> Hall of Heroes
        </div>
        <h1 style="font-family:'Poppins',sans-serif;font-size:clamp(1.9rem,4vw,3rem);">
            Top Donor Leaderboard
        </h1>
        <p>Honoring the generous hearts who have made the biggest impact.</p>
    </div>
</section>

<div class="container" style="padding-top:60px;padding-bottom:80px;">

    <?php if (!empty($top_donors)): ?>

    <!-- ===== TOP 3 PODIUM ===== -->
    <?php if (count($top_donors) >= 3): ?>
    <div class="leaderboard-podium">
        <!-- 2nd place -->
        <?php $d = $top_donors[1]; ?>
        <div class="podium-item">
            <div class="podium-avatar"><?php echo strtoupper(substr($d['donor_name'],0,1)); ?></div>
            <div class="podium-name"><?php echo htmlspecialchars(mb_substr($d['donor_name'],0,14)); ?></div>
            <div class="podium-amount"><?php echo formatCurrency($d['total_donated']); ?></div>
            <div class="podium-block">2</div>
        </div>
        <!-- 1st place -->
        <?php $d = $top_donors[0]; ?>
        <div class="podium-item">
            <div class="podium-avatar"><?php echo strtoupper(substr($d['donor_name'],0,1)); ?></div>
            <div class="podium-name"><?php echo htmlspecialchars(mb_substr($d['donor_name'],0,14)); ?></div>
            <div class="podium-amount"><?php echo formatCurrency($d['total_donated']); ?></div>
            <div class="podium-block">1 <i class="fas fa-crown" style="font-size:1rem;"></i></div>
        </div>
        <!-- 3rd place -->
        <?php $d = $top_donors[2]; ?>
        <div class="podium-item">
            <div class="podium-avatar"><?php echo strtoupper(substr($d['donor_name'],0,1)); ?></div>
            <div class="podium-name"><?php echo htmlspecialchars(mb_substr($d['donor_name'],0,14)); ?></div>
            <div class="podium-amount"><?php echo formatCurrency($d['total_donated']); ?></div>
            <div class="podium-block">3</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== FULL TABLE ===== -->
    <div class="leaderboard-table-wrap">
        <div style="padding:20px 24px;border-bottom:1px solid #f0f2f8;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <h3 style="font-size:1rem;font-weight:700;color:var(--text-dark);margin:0;">
                <i class="fas fa-list-ol" style="color:var(--primary);margin-right:8px;"></i>
                All-Time Top Donors
            </h3>
            <span style="font-size:0.82rem;color:var(--text-secondary);">
                Showing top <?php echo count($top_donors); ?> donors
            </span>
        </div>

        <table class="leaderboard-table">
            <thead>
                <tr>
                    <th style="width:60px;">Rank</th>
                    <th>Donor</th>
                    <th>Total Donated</th>
                    <th>Contributions</th>
                    <th>Last Donation</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_donors as $i => $donor):
                    $rank = $i + 1;
                    $initial = strtoupper(substr($donor['donor_name'], 0, 1));
                    $rankClass = $rank === 1 ? 'gold' : ($rank === 2 ? 'silver' : ($rank === 3 ? 'bronze' : ''));
                    $medal = $rank === 1 ? '<i class="fas fa-crown" style="color:#ffd700;margin-left:4px;"></i>'
                           : ($rank === 2 ? '<i class="fas fa-medal" style="color:#c0c0c0;margin-left:4px;"></i>'
                           : ($rank === 3 ? '<i class="fas fa-medal" style="color:#cd7f32;margin-left:4px;"></i>' : ''));
                ?>
                <tr>
                    <td>
                        <span class="lb-rank <?php echo $rankClass; ?>">#<?php echo $rank; ?></span>
                        <?php echo $medal; ?>
                    </td>
                    <td>
                        <div class="lb-donor">
                            <div class="lb-avatar"><?php echo $initial; ?></div>
                            <div class="lb-name"><?php echo htmlspecialchars($donor['donor_name']); ?></div>
                        </div>
                    </td>
                    <td><span class="lb-amount"><?php echo formatCurrency($donor['total_donated']); ?></span></td>
                    <td><span class="lb-count"><?php echo number_format($donor['donation_count']); ?> donations</span></td>
                    <td style="color:var(--text-secondary);font-size:0.82rem;">
                        <?php echo date('M j, Y', strtotime($donor['last_donation'])); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Stats Row -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;margin-top:28px;">
        <?php
        $lbStats = [
            ['fas fa-users','Total Donors',number_format($stats['total_donors']),'All-time contributors'],
            ['fas fa-hand-holding-dollar','Total Raised',formatCurrency($stats['total_collected']),'Across all campaigns'],
            ['fas fa-bullhorn','Campaigns',number_format($stats['total_campaigns']),'Active &amp; completed'],
        ];
        foreach ($lbStats as [$icon, $label, $value, $sub]):
        ?>
        <div style="background:#fff;border-radius:14px;padding:22px;box-shadow:var(--shadow-sm);border:1px solid #e8eaf0;text-align:center;">
            <i class="fas <?php echo $icon; ?>" style="font-size:1.5rem;color:var(--primary);margin-bottom:12px;display:block;"></i>
            <div style="font-size:1.5rem;font-weight:800;color:var(--text-dark);font-family:'Poppins',sans-serif;"><?php echo $value; ?></div>
            <div style="font-size:0.82rem;font-weight:600;color:var(--text-dark);margin-top:2px;"><?php echo $label; ?></div>
            <div style="font-size:0.75rem;color:var(--text-secondary);margin-top:2px;"><?php echo $sub; ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-trophy"></i>
            <h4>No donors yet</h4>
            <p>Be the first to appear on the leaderboard! <a href="index.php" style="color:var(--primary);">Donate now →</a></p>
        </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>
