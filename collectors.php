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
    mysqli_query($conn, "DELETE FROM collectors WHERE id = $id");
    $message = "success|Collector deleted successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'create') {
    $full_name = $_POST['full_name'];
    $contact   = $_POST['contact'];
    $zone_id   = $_POST['zone_id'];
    $status    = $_POST['status'];
    $hire_date = $_POST['hire_date'];

    mysqli_query($conn, "INSERT INTO collectors (full_name, contact, zone_id, status, hire_date)
                         VALUES ('$full_name', '$contact', '$zone_id', '$status', '$hire_date')");
    $message = "success|Collector added successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'update') {
    $id        = $_POST['id'];
    $full_name = $_POST['full_name'];
    $contact   = $_POST['contact'];
    $zone_id   = $_POST['zone_id'];
    $status    = $_POST['status'];
    $hire_date = $_POST['hire_date'];

    mysqli_query($conn, "UPDATE collectors SET full_name='$full_name', contact='$contact',
                         zone_id='$zone_id', status='$status', hire_date='$hire_date'
                         WHERE id = $id");
    $message = "success|Collector updated successfully.";
}

$edit_record = null;
if (isset($_GET['edit'])) {
    $id          = $_GET['edit'];
    $res         = mysqli_query($conn, "SELECT * FROM collectors WHERE id = $id");
    $edit_record = mysqli_fetch_assoc($res);
}

$search      = isset($_GET['search']) ? $_GET['search'] : '';
$filter_stat = isset($_GET['status']) ? $_GET['status'] : '';
$filter_zone = isset($_GET['zone_id']) ? $_GET['zone_id'] : '';

$where = "WHERE 1=1";
if ($search != '')      $where .= " AND col.full_name LIKE '%$search%'";
if ($filter_stat != '') $where .= " AND col.status = '$filter_stat'";
if ($filter_zone != '') $where .= " AND col.zone_id = '$filter_zone'";

$result = mysqli_query($conn, "
    SELECT col.*, z.zone_name,
           (SELECT COUNT(*) FROM collections c WHERE c.collector_id = col.id) AS collection_count
    FROM collectors col
    LEFT JOIN zones z ON col.zone_id = z.id
    $where ORDER BY col.id ASC
");

$zones_result = mysqli_query($conn, "SELECT id, zone_name FROM zones ORDER BY zone_name");

function statusBadge($status) {
    $map = ['Active'=>'badge-green','On Leave'=>'badge-orange','Inactive'=>'badge-red'];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collectors - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Collector Management</h1>
            <span><?= date("F j, Y") ?></span>
        </div>

        <?php if ($message != ""):
            $parts = explode("|", $message); ?>
        <div class="alert alert-<?= $parts[0] == 'success' ? 'success' : 'error' ?>"><?= $parts[1] ?></div>
        <?php endif; ?>

        <div class="card">
            <h3><?= $edit_record ? 'Edit Collector' : 'Add New Collector' ?></h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?= $edit_record ? 'update' : 'create' ?>">
                <?php if ($edit_record): ?>
                <input type="hidden" name="id" value="<?= $edit_record['id'] ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?= $edit_record ? htmlspecialchars($edit_record['full_name']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="contact" value="<?= $edit_record ? htmlspecialchars($edit_record['contact']) : '' ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Assigned Zone</label>
                        <select name="zone_id" required>
                            <?php
                            mysqli_data_seek($zones_result, 0);
                            while ($z = mysqli_fetch_assoc($zones_result)): ?>
                            <option value="<?= $z['id'] ?>" <?= ($edit_record && $edit_record['zone_id'] == $z['id']) ? 'selected' : '' ?>><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hire Date</label>
                        <input type="date" name="hire_date" value="<?= $edit_record ? $edit_record['hire_date'] : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <?php foreach (['Active','On Leave','Inactive'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($edit_record && $edit_record['status'] == $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-green"><?= $edit_record ? 'Update Collector' : 'Add Collector' ?></button>
                <?php if ($edit_record): ?>
                <a href="collectors.php" class="btn btn-gray">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <form method="GET" action="">
            <div class="toolbar">
                <input type="text" name="search" placeholder="Search by name..." value="<?= htmlspecialchars($search) ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <?php foreach (['Active','On Leave','Inactive'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_stat == $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="zone_id" onchange="this.form.submit()">
                    <option value="">All Zones</option>
                    <?php
                    $zones_result2 = mysqli_query($conn, "SELECT id, zone_name FROM zones ORDER BY zone_name");
                    while ($z = mysqli_fetch_assoc($zones_result2)): ?>
                    <option value="<?= $z['id'] ?>" <?= $filter_zone == $z['id'] ? 'selected' : '' ?>><?= htmlspecialchars($z['zone_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn btn-blue">Search</button>
                <a href="collectors.php" class="btn btn-gray">Clear</a>
            </div>
        </form>

        <div class="card">
            <h3>All Collectors</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Full Name</th><th>Contact</th><th>Zone</th><th>Hire Date</th><th>Collections</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr><td colspan="8" style="text-align:center; color:#999;">No collectors found.</td></tr>
                    <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['contact']) ?></td>
                        <td><?= htmlspecialchars($row['zone_name']) ?></td>
                        <td><?= $row['hire_date'] ?></td>
                        <td><?= $row['collection_count'] ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td>
                            <a href="collectors.php?edit=<?= $row['id'] ?>" class="btn btn-orange">Edit</a>
                            <a href="collectors.php?delete=<?= $row['id'] ?>" class="btn btn-red"
                               onclick="return confirm('Delete this collector?')">Delete</a>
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