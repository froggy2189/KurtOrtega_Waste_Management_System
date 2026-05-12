<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once "../db.php";

$message = "";

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM schedules WHERE id = $id");
    $message = "success|Schedule deleted successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'create') {
    $zone_id        = $_POST['zone_id'];
    $collector_id   = $_POST['collector_id'];
    $truck_id       = $_POST['truck_id'];
    $scheduled_date = $_POST['scheduled_date'];
    $frequency      = $_POST['frequency'];
    $status         = $_POST['status'];

    mysqli_query($conn, "INSERT INTO schedules (zone_id, collector_id, truck_id, scheduled_date, frequency, status)
                         VALUES ('$zone_id','$collector_id','$truck_id','$scheduled_date','$frequency','$status')");
    $message = "success|Schedule added successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'update') {
    $id             = $_POST['id'];
    $zone_id        = $_POST['zone_id'];
    $collector_id   = $_POST['collector_id'];
    $truck_id       = $_POST['truck_id'];
    $scheduled_date = $_POST['scheduled_date'];
    $frequency      = $_POST['frequency'];
    $status         = $_POST['status'];

    mysqli_query($conn, "UPDATE schedules SET zone_id='$zone_id', collector_id='$collector_id',
                         truck_id='$truck_id', scheduled_date='$scheduled_date',
                         frequency='$frequency', status='$status' WHERE id = $id");
    $message = "success|Schedule updated successfully.";
}

$edit_record = null;
if (isset($_GET['edit'])) {
    $id          = $_GET['edit'];
    $res         = mysqli_query($conn, "SELECT * FROM schedules WHERE id = $id");
    $edit_record = mysqli_fetch_assoc($res);
}

$search      = isset($_GET['search']) ? $_GET['search'] : '';
$filter_stat = isset($_GET['status']) ? $_GET['status'] : '';
$filter_zone = isset($_GET['zone_id']) ? $_GET['zone_id'] : '';

$where = "WHERE 1=1";
if ($search != '')      $where .= " AND (z.zone_name LIKE '%$search%' OR col.full_name LIKE '%$search%')";
if ($filter_stat != '') $where .= " AND s.status = '$filter_stat'";
if ($filter_zone != '') $where .= " AND s.zone_id = '$filter_zone'";

$result = mysqli_query($conn, "
    SELECT s.*, z.zone_name, col.full_name AS collector_name, t.plate_number
    FROM schedules s
    JOIN zones z ON s.zone_id = z.id
    JOIN collectors col ON s.collector_id = col.id
    JOIN trucks t ON s.truck_id = t.id
    $where ORDER BY s.scheduled_date DESC
");

$zones_result      = mysqli_query($conn, "SELECT id, zone_name FROM zones ORDER BY zone_name");
$collectors_result = mysqli_query($conn, "SELECT id, full_name FROM collectors WHERE status='Active' ORDER BY full_name");
$trucks_result     = mysqli_query($conn, "SELECT id, plate_number, model FROM trucks ORDER BY plate_number");

function statusBadge($status) {
    $map = ['Completed'=>'badge-green','Pending'=>'badge-orange','Cancelled'=>'badge-red'];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Schedules - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Collection Schedules</h1>
            <span><?= date("F j, Y") ?></span>
        </div>

        <?php if ($message != ""):
            $parts = explode("|", $message); ?>
        <div class="alert alert-<?= $parts[0] == 'success' ? 'success' : 'error' ?>"><?= $parts[1] ?></div>
        <?php endif; ?>

        <div class="card">
            <h3><?= $edit_record ? 'Edit Schedule' : 'Add New Schedule' ?></h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?= $edit_record ? 'update' : 'create' ?>">
                <?php if ($edit_record): ?>
                <input type="hidden" name="id" value="<?= $edit_record['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Zone</label>
                    <select name="zone_id" required>
                        <?php while ($z = mysqli_fetch_assoc($zones_result)): ?>
                        <option value="<?= $z['id'] ?>" <?= ($edit_record && $edit_record['zone_id'] == $z['id']) ? 'selected' : '' ?>><?= htmlspecialchars($z['zone_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Collector</label>
                        <select name="collector_id" required>
                            <?php while ($c = mysqli_fetch_assoc($collectors_result)): ?>
                            <option value="<?= $c['id'] ?>" <?= ($edit_record && $edit_record['collector_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Truck</label>
                        <select name="truck_id" required>
                            <?php while ($t = mysqli_fetch_assoc($trucks_result)): ?>
                            <option value="<?= $t['id'] ?>" <?= ($edit_record && $edit_record['truck_id'] == $t['id']) ? 'selected' : '' ?>><?= htmlspecialchars($t['plate_number']) ?> - <?= htmlspecialchars($t['model']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Scheduled Date</label>
                        <input type="date" name="scheduled_date" value="<?= $edit_record ? $edit_record['scheduled_date'] : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Frequency</label>
                        <select name="frequency" required>
                            <?php foreach (['Daily','Weekly','Bi-weekly','Monthly'] as $f): ?>
                            <option value="<?= $f ?>" <?= ($edit_record && $edit_record['frequency'] == $f) ? 'selected' : '' ?>><?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <?php foreach (['Pending','Completed','Cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($edit_record && $edit_record['status'] == $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-green"><?= $edit_record ? 'Update Schedule' : 'Add Schedule' ?></button>
                <?php if ($edit_record): ?>
                <a href="schedules.php" class="btn btn-gray">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <form method="GET" action="">
            <div class="toolbar">
                <input type="text" name="search" placeholder="Search zone or collector..." value="<?= htmlspecialchars($search) ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <?php foreach (['Pending','Completed','Cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_stat == $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-blue">Search</button>
                <a href="schedules.php" class="btn btn-gray">Clear</a>
            </div>
        </form>

        <div class="card">
            <h3>All Schedules</h3>
            <table>
                <thead>
                    <tr><th>ID</th><th>Zone</th><th>Collector</th><th>Truck</th><th>Scheduled Date</th><th>Frequency</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr><td colspan="8" style="text-align:center; color:#999;">No schedules found.</td></tr>
                    <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['zone_name']) ?></td>
                        <td><?= htmlspecialchars($row['collector_name']) ?></td>
                        <td><?= htmlspecialchars($row['plate_number']) ?></td>
                        <td><?= $row['scheduled_date'] ?></td>
                        <td><?= $row['frequency'] ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td>
                            <a href="schedules.php?edit=<?= $row['id'] ?>" class="btn btn-orange">Edit</a>
                            <a href="schedules.php?delete=<?= $row['id'] ?>" class="btn btn-red"
                               onclick="return confirm('Delete this schedule?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>