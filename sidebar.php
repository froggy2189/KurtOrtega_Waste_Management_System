<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <h2>EcoTrack</h2>
        <p>Waste Collection System</p>
    </div>

    <nav>
        <div class="nav-label">Main</div>
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            Dashboard
        </a>

        <div class="nav-label">Management</div>
        <a href="zones.php"       class="<?= $current_page == 'zones.php'       ? 'active' : '' ?>">Zones</a>
        <a href="collectors.php"  class="<?= $current_page == 'collectors.php'  ? 'active' : '' ?>">Collectors</a>
        <a href="trucks.php"      class="<?= $current_page == 'trucks.php'      ? 'active' : '' ?>">Trucks</a>
        <a href="schedules.php"   class="<?= $current_page == 'schedules.php'   ? 'active' : '' ?>">Schedules</a>
        <a href="collections.php" class="<?= $current_page == 'collections.php' ? 'active' : '' ?>">Collections</a>

        <div class="nav-label">Analytics</div>
        <a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">Reports</a>
    </nav>

    <div class="sidebar-footer">
        <strong><?= isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : htmlspecialchars($_SESSION['username']) ?></strong>
        <a href="../logout.php">Logout</a>
    </div>
</div>