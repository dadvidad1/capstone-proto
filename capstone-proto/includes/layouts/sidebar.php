<?php
// includes/layouts/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$isAdmin = ($_SESSION['role'] === 'admin');
?>
<nav id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-shield-alt me-2"></i>Safe<span>Path</span></h3>
        <div class="mt-2">
            <span class="badge <?php echo $isAdmin ? 'bg-primary' : 'bg-success'; ?> text-uppercase" style="font-size: 0.6rem; letter-spacing: 1px;">
                <?php echo $isAdmin ? 'Administrator' : 'User Portal'; ?>
            </span>
        </div>
    </div>

    <ul class="list-unstyled components">
        <?php if ($isAdmin): ?>
            <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fas fa-th-large"></i> <span>Dashboard</span></a>
            </li>
            <li class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php"><i class="fas fa-file-alt"></i> <span>Incident Reports</span></a>
            </li>
            <li class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                <a href="users.php"><i class="fas fa-users"></i> <span>User Management</span></a>
            </li>
            <li class="<?php echo $current_page == 'hotlines.php' ? 'active' : ''; ?>">
                <a href="hotlines.php"><i class="fas fa-phone-alt"></i> <span>Hotlines Directory</span></a>
            </li>
            <li class="<?php echo $current_page == 'chatbot.php' ? 'active' : ''; ?>">
                <a href="chatbot.php"><i class="fas fa-robot"></i> <span>Chatbot Knowledge</span></a>
            </li>
            <li class="<?php echo $current_page == 'chat.php' ? 'active' : ''; ?>">
                <a href="chat.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
            </li>
            <li class="<?php echo $current_page == 'evacuation.php' ? 'active' : ''; ?>">
                <a href="evacuation.php"><i class="fas fa-map-marker-alt"></i> <span>Evacuation Centers</span></a>
            </li>
            <li class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <a href="profile.php"><i class="fas fa-user"></i> <span>My Profile</span></a>
            </li>
        <?php else: ?>
            <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fas fa-home"></i> <span>Overview</span></a>
            </li>
            <li class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php"><i class="fas fa-plus-circle"></i> <span>Report Incident</span></a>
            </li>
            <li class="<?php echo $current_page == 'chat.php' ? 'active' : ''; ?>">
                <a href="chat.php"><i class="fas fa-comments"></i> <span>Chat</span></a>
            </li>
            <li class="<?php echo $current_page == 'evacuation.php' ? 'active' : ''; ?>">
                <a href="evacuation.php"><i class="fas fa-clinic-medical"></i> <span>Safety Centers</span></a>
            </li>
            <li class="<?php echo $current_page == 'alerts.php' ? 'active' : ''; ?>">
                <a href="alerts.php"><i class="fas fa-bell"></i> <span>Alerts</span></a>
            </li>
            <li class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <a href="profile.php"><i class="fas fa-user"></i> <span>My Profile</span></a>
            </li>
        <?php endif; ?>
        
        <li class="mt-5">
            <a href="<?php echo $baseUrl; ?>logout.php" class="text-danger">
                <i class="fas fa-power-off"></i> <span>Sign Out</span>
            </a>
        </li>
    </ul>
</nav>

<div id="content">
    <div class="topbar">
        <h5 class="page-title"><?php echo $pageTitle ?? 'Dashboard'; ?></h5>
        <div class="d-flex align-items-center">
            <div class="me-3 text-end d-none d-md-block">
                <div class="fw-bold small"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="text-muted" style="font-size: 0.7rem;"><?php echo ucfirst($_SESSION['role']); ?> Account</div>
            </div>
            <?php if (!empty($_SESSION['profile_photo'])): ?>
                <?php $photoPath = ltrim($_SESSION['profile_photo'], '/'); ?>
                <img src="<?php echo htmlspecialchars($baseUrl . $photoPath); ?>" alt="Profile" class="rounded-circle shadow-sm" style="width: 45px; height: 45px; object-fit: cover;">
            <?php else: ?>
                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 45px; height: 45px; font-weight: 700;">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Removed p-4 animate-fade-in from here to avoid modal backdrop issues -->
    <div>
