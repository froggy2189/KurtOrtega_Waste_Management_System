<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once "../db.php";

$total_collections = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM collections"))['total'];
$total_weight      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(weight_kg) AS total FROM collections"))['total'];
if ($total_weight == null) $total_weight = 0;
$pending_schedules = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM schedules WHERE status = 'Pending'"))['total'];
$available_trucks  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM trucks WHERE status = 'Available'"))['total'];

$zone_result = mysqli_query($conn, "
    SELECT z.zone_name, SUM(c.weight_kg) AS total
    FROM zones z JOIN collections c ON z.id = c.zone_id
    GROUP BY z.id, z.zone_name ORDER BY total DESC
");

$recent_result = mysqli_query($conn, "
    SELECT c.collection_date, c.weight_kg, c.status, c.waste_type,
           z.zone_name, col.full_name AS collector_name
    FROM collections c
    JOIN zones z ON c.zone_id = z.id
    JOIN collectors col ON c.collector_id = col.id
    ORDER BY c.collection_date DESC, c.id DESC LIMIT 6
");

$pending_result = mysqli_query($conn, "
    SELECT s.scheduled_date, s.frequency, z.zone_name, col.full_name AS collector_name
    FROM schedules s
    JOIN zones z ON s.zone_id = z.id
    JOIN collectors col ON s.collector_id = col.id
    WHERE s.status = 'Pending' ORDER BY s.scheduled_date ASC LIMIT 5
");

function statusBadge($status) {
    $map = [
        'Active'=>'badge-green','Available'=>'badge-green','Completed'=>'badge-green',
        'Pending'=>'badge-orange','On Route'=>'badge-orange','On Leave'=>'badge-orange',
        'Maintenance'=>'badge-red','Cancelled'=>'badge-red','Inactive'=>'badge-red','Retired'=>'badge-gray',
    ];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}

$max_weight = 1;
$zone_rows  = [];
while ($row = mysqli_fetch_assoc($zone_result)) {
    $zone_rows[] = $row;
    if ($row['total'] > $max_weight) $max_weight = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Dashboard</h1>
            <div class="topbar-right">
                <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
                <span><?= date("F j, Y") ?></span>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-number"><?= $total_collections ?></div>
                <div class="stat-label">Total Collections</div>
            </div>
            <div class="stat-box blue">
                <div class="stat-number"><?= number_format($total_weight / 1000, 1) ?>t</div>
                <div class="stat-label">Total Weight Collected</div>
            </div>
            <div class="stat-box orange">
                <div class="stat-number"><?= $pending_schedules ?></div>
                <div class="stat-label">Pending Schedules</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?= $available_trucks ?></div>
                <div class="stat-label">Available Trucks</div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <h3>Collections by Zone (kg)</h3>
                <div class="bar-chart">
                    <?php foreach ($zone_rows as $row): ?>
                    <div class="bar-row">
                        <div class="bar-label"><?= htmlspecialchars($row['zone_name']) ?></div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: <?= round($row['total'] / $max_weight * 100) ?>%"></div>
                        </div>
                        <div class="bar-val"><?= number_format($row['total']) ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($zone_rows)): ?>
                    <p style="color:#999; font-size:13px;">No data yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h3>Pending Schedules</h3>
                <?php if (mysqli_num_rows($pending_result) == 0): ?>
                <p style="color:#999; font-size:13px;">No pending schedules.</p>
                <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($pending_result)): ?>
                <div class="pending-item">
                    <div>
                        <div class="zone-name"><?= htmlspecialchars($row['zone_name']) ?></div>
                        <div class="meta"><?= $row['scheduled_date'] ?> &middot; <?= $row['frequency'] ?></div>
                        <div class="meta"><?= htmlspecialchars($row['collector_name']) ?></div>
                    </div>
                    <span class="badge badge-orange">Pending</span>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <h3>Recent Collections</h3>
            <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>Date</th><th>Zone</th><th>Collector</th><th>Waste Type</th><th>Weight (kg)</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($recent_result) == 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:#999;">No records yet.</td></tr>
                    <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>
                    <tr>
                        <td><?= $row['collection_date'] ?></td>
                        <td><?= htmlspecialchars($row['zone_name']) ?></td>
                        <td><?= htmlspecialchars($row['collector_name']) ?></td>
                        <td><?= $row['waste_type'] ?></td>
                        <td><?= number_format($row['weight_kg']) ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>