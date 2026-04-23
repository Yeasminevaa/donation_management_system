<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$campaigns    = getActiveCampaigns($pdo);
$stats        = getSiteStats($pdo);
?>
<?php include 'includes/header.php'; ?>

<!-- =========================================================
     HERO SECTION
     ========================================================= -->
<section class="hero">
    <div class="container">
        <div class="hero-grid">
            <!-- Left: Copy -->
            <div class="hero-copy">
                <div class="hero-eyebrow">
                    <i class="fas fa-circle-radiation fa-beat"></i>
                    Live Disaster Relief Platform
                </div>
                <h1>
                    Bring <em>Hope</em><br>
                    in Times of Crisis
                </h1>
                <p class="hero-desc">
                    Join thousands of donors supporting communities devastated by floods, fires, earthquakes, and emergencies. Every dollar reaches those who need it most.
                </p>
                <div class="hero-actions">
                    <a href="#campaigns" class="btn btn-primary btn-lg">
                        <i class="fas fa-heart"></i> Donate Now
                    </a>
                    <a href="leaderboard.php" class="btn btn-outline-white btn-lg">
                        <i class="fas fa-trophy"></i> Leaderboard
                    </a>
                </div>
                <div class="hero-stats">
                    <div>
                        <div class="hero-stat-num"><?php echo number_format($stats['total_campaigns']); ?>+</div>
                        <div class="hero-stat-lbl">Campaigns</div>
                    </div>
                    <div>
                        <div class="hero-stat-num">$<?php echo number_format($stats['total_collected']); ?></div>
                        <div class="hero-stat-lbl">Total Raised</div>
                    </div>
                    <div>
                        <div class="hero-stat-num"><?php echo number_format($stats['total_donors']); ?>+</div>
                        <div class="hero-stat-lbl">Donors</div>
                    </div>
                </div>
            </div>

            <!-- Right: Floating visual card -->
            <div class="hero-visual">
                <div class="hero-card-stack">
                    <!-- Float top-right -->
                    <div class="hero-float-card top-right">
                        <div class="hfc-label">Latest Donation</div>
                        <div class="hfc-value">$<?php echo number_format($stats['latest_donation'] ?? 50, 0); ?></div>
                        <div class="hfc-sub"><i class="fas fa-arrow-trend-up"></i> Just now</div>
                    </div>
                    <!-- Main Card -->
                    <div class="hero-main-card">
                        <div class="hero-card-badge"><i class="fas fa-fire"></i> Urgent Relief</div>
                        <div class="hero-card-title">Flood Victims — North Region</div>
                        <div class="hero-card-meta">2,340 donors · 14 days left</div>
                        <div class="hero-card-progress-bar">
                            <div class="hero-card-progress-fill"></div>
                        </div>
                        <div class="hero-card-stats">
                            <span>$73,200 raised</span>
                            <span>of $100,000</span>
                        </div>
                    </div>
                    <!-- Float bottom-left -->
                    <div class="hero-float-card bottom-left">
                        <div class="hfc-label">Donors Today</div>
                        <div class="hfc-value"><?php echo $stats['today_donors'] ?? 48; ?></div>
                        <div class="hfc-sub"><i class="fas fa-users"></i> &nbsp;Active</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     ACTIVE CAMPAIGNS
     ========================================================= -->
<section class="section" id="campaigns">
    <div class="container">
        <div class="section-heading">
            <div class="eyebrow"><i class="fas fa-bullhorn"></i> Open Campaigns</div>
            <h2>Active Relief Campaigns</h2>
            <p>Every campaign is verified and funds go directly to the affected communities.</p>
        </div>

        <?php if (empty($campaigns)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <h4>No active campaigns right now</h4>
                <p>Check back soon or contact the admin to create a campaign.</p>
            </div>
        <?php else: ?>
        <div class="campaign-grid">
            <?php foreach ($campaigns as $camp):
                $progress  = calculateProgress($camp['collected_amount'], $camp['target_amount']);
                $image     = $camp['image'] ?: 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=600&q=80';
                $isComplete = $progress >= 100;
            ?>
            <article class="campaign-card">
                <div class="card-img-wrapper">
                    <img src="<?php echo htmlspecialchars($image); ?>"
                         alt="<?php echo htmlspecialchars($camp['title']); ?>"
                         loading="lazy">
                    <div class="card-img-overlay"></div>

                    <?php if ($camp['is_urgent']): ?>
                        <span class="badge badge-urgent"><i class="fas fa-bolt"></i> URGENT</span>
                    <?php endif; ?>

                    <?php if ($isComplete): ?>
                        <span class="badge badge-completed"><i class="fas fa-check"></i> Funded</span>
                    <?php endif; ?>

                    <span class="badge badge-status"><?php echo htmlspecialchars($camp['status']); ?></span>
                </div>

                <div class="card-body">
                    <div class="card-category"><i class="fas fa-map-marker-alt"></i> Disaster Relief</div>
                    <h3 class="card-title"><?php echo htmlspecialchars($camp['title']); ?></h3>
                    <p class="card-text"><?php echo htmlspecialchars(mb_substr($camp['description'], 0, 110)); ?>…</p>

                    <div class="progress-wrapper">
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        <div class="progress-stats">
                            <span class="progress-raised"><?php echo formatCurrency($camp['collected_amount']); ?></span>
                            <span class="progress-pct"><?php echo $progress; ?>%</span>
                            <span class="progress-target">of <?php echo formatCurrency($camp['target_amount']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <span class="card-footer-stat">
                        <i class="fas fa-users" style="color:var(--primary);"></i>
                        <strong><?php echo $camp['donor_count'] ?? '–'; ?></strong> donors
                    </span>
                    <a href="campaign.php?id=<?php echo $camp['id']; ?>" class="btn btn-primary-solid btn-sm">
                        View &amp; Donate <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     HOW IT WORKS
     ========================================================= -->
<section class="section" style="background: var(--navy); padding: 70px 0;">
    <div class="container">
        <div class="section-heading">
            <div class="eyebrow" style="background:rgba(232,93,4,0.18);border-color:rgba(232,93,4,0.4);color:var(--primary-light);">
                <i class="fas fa-circle-info"></i> Simple Process
            </div>
            <h2 style="color:#fff;">How It Works</h2>
            <p style="color:var(--text-muted);">Three simple steps to make an impact in someone's life.</p>
        </div>
        <div class="campaign-grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px;">
            <?php
            $steps = [
                ['fa-magnifying-glass','Browse Campaigns','Find a cause that resonates with you — floods, fires, accidents, or other emergencies.','1'],
                ['fa-hand-holding-dollar','Make a Donation','Choose any amount, leave a message of support, and submit — no account required.','2'],
                ['fa-chart-line','Track Impact','Watch the live progress bar update as your donation joins thousands of others.','3'],
            ];
            foreach ($steps as [$icon, $title, $desc, $num]):
            ?>
            <div style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:16px;padding:28px;text-align:center;">
                <div style="width:60px;height:60px;border-radius:16px;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#fff;margin:0 auto 18px;">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div style="font-size:0.7rem;font-weight:800;letter-spacing:2px;color:var(--primary-light);text-transform:uppercase;margin-bottom:8px;">STEP <?php echo $num; ?></div>
                <h3 style="color:#fff;font-size:1.05rem;margin-bottom:10px;"><?php echo $title; ?></h3>
                <p style="color:var(--text-muted);font-size:0.88rem;line-height:1.7;"><?php echo $desc; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
