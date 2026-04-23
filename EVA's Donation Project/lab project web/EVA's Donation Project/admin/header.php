<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel – HopeRelief</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<div class="admin-wrapper">

    <!-- ===== SIDEBAR ===== -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar-brand">
            <a href="../index.php" class="logo" style="font-size:1.15rem;">
                <i class="fas fa-hands-holding-heart"></i>
                Hope<span>Relief</span>
            </a>
            <div class="admin-tag">Admin Control Panel</div>
        </div>

        <nav class="admin-nav">
            <div class="admin-nav-section">Main</div>
            <a href="index.php"     class="admin-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php'     ? 'active' : ''; ?>">
                <i class="fas fa-gauge-high"></i> Dashboard
            </a>
            <a href="campaigns.php" class="admin-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'campaigns.php' ? 'active' : ''; ?>">
                <i class="fas fa-bullhorn"></i> Campaigns
            </a>
            <a href="donations.php" class="admin-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'donations.php' ? 'active' : ''; ?>">
                <i class="fas fa-hand-holding-dollar"></i> Donations
            </a>
            <a href="reports.php"   class="admin-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php'   ? 'active' : ''; ?>">
                <i class="fas fa-flag"></i> Reports
            </a>

            <div class="admin-nav-section">Site</div>
            <a href="../index.php" class="admin-nav-link" target="_blank">
                <i class="fas fa-globe"></i> View Site
            </a>
            <a href="../leaderboard.php" class="admin-nav-link" target="_blank">
                <i class="fas fa-trophy"></i> Leaderboard
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <i class="fas fa-circle" style="color:var(--success-light);font-size:0.55rem;margin-right:6px;"></i>
            System Online &nbsp;|&nbsp;
            <a href="../index.php">Exit Admin</a>
        </div>
    </aside>
    <!-- ===== /SIDEBAR ===== -->

    <div class="admin-main">
        <!-- Topbar -->
        <div class="admin-topbar">
            <div style="display:flex;align-items:center;gap:14px;">
                <button class="admin-mobile-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open')">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="admin-topbar-title">
                    <?php
                    $pageTitles = [
                        'index.php'     => 'Dashboard',
                        'campaigns.php' => 'Manage Campaigns',
                        'donations.php' => 'All Donations',
                        'reports.php'   => 'Fraud Reports',
                    ];
                    echo $pageTitles[basename($_SERVER['PHP_SELF'])] ?? 'Admin';
                    ?>
                </span>
            </div>
            <div class="admin-topbar-right">
                <a href="../index.php" target="_blank" class="btn btn-sm btn-outline" style="border-color:#e8eaf0;color:var(--text-secondary);">
                    <i class="fas fa-external-link"></i> View Site
                </a>
                <div class="admin-user-profile" style="display:flex;align-items:center;gap:12px;">
                    <div style="text-align:right;line-height:1.2;">
                        <div style="font-size:0.85rem;font-weight:700;color:var(--text-dark);"><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></div>
                        <a href="logout.php" style="font-size:0.75rem;color:var(--danger);text-decoration:none;font-weight:600;">Logout</a>
                    </div>
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.9rem;">
                        <?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Page content starts here -->
        <div class="admin-content">
