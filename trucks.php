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
    mysqli_query($conn, "DELETE FROM trucks WHERE id = $id");
    $message = "success|Truck deleted successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'create') {
    $plate    = strtoupper($_POST['plate_number']);
    $model    = $_POST['model'];
    $capacity = $_POST['capacity_kg'];
    $year     = $_POST['year'];
    $status   = $_POST['status'];

    mysqli_query($conn, "INSERT INTO trucks (plate_number, model, capacity_kg, year, status)
                         VALUES ('$plate', '$model', '$capacity', '$year', '$status')");
    $message = "success|Truck added successfully.";
}

if (isset($_POST['action']) && $_POST['action'] == 'update') {
    $id       = $_POST['id'];
    $plate    = strtoupper($_POST['plate_number']);
    $model    = $_POST['model'];
    $capacity = $_POST['capacity_kg'];
    $year     = $_POST['year'];
    $status   = $_POST['status'];

    mysqli_query($conn, "UPDATE trucks SET plate_number='$plate', model='$model',
                         capacity_kg='$capacity', year='$year', status='$status'
                         WHERE id = $id");
    $message = "success|Truck updated successfully.";
}

$edit_record = null;
if (isset($_GET['edit'])) {
    $id          = $_GET['edit'];
    $res         = mysqli_query($conn, "SELECT * FROM trucks WHERE id = $id");
    $edit_record = mysqli_fetch_assoc($res);
}

$search      = isset($_GET['search']) ? $_GET['search'] : '';
$filter_stat = isset($_GET['status']) ? $_GET['status'] : '';

$where = "WHERE 1=1";
if ($search != '')      $where .= " AND (plate_number LIKE '%$search%' OR model LIKE '%$search%')";
if ($filter_stat != '') $where .= " AND status = '$filter_stat'";

$result = mysqli_query($conn, "SELECT * FROM trucks $where ORDER BY id ASC");

function statusBadge($status) {
    $map = ['Available'=>'badge-green','On Route'=>'badge-orange','Maintenance'=>'badge-red','Retired'=>'badge-gray'];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trucks - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Truck Fleet</h1>
            <span><?= date("F j, Y") ?></span>
        </div>

        <?php if ($message != ""):
            $parts = explode("|", $message); ?>
        <div class="alert alert-<?= $parts[0] == 'success' ? 'success' : 'error' ?>"><?= $parts[1] ?></div>
        <?php endif; ?>

        <div class="card">
            <h3><?= $edit_record ? 'Edit Truck' : 'Add New Truck' ?></h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?= $edit_record ? 'update' : 'create' ?>">
                <?php if ($edit_record): ?>
                <input type="hidden" name="id" value="<?= $edit_record['id'] ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Plate Number</label>
                        <input type="text" name="plate_number" value="<?= $edit_record ? htmlspecialchars($edit_record['plate_number']) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Model</label>
                        <input type="text" name="model" value="<?= $edit_record ? htmlspecialchars($edit_record['model']) : '' ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Capacity (kg)</label>
                        <input type="number" step="0.01" name="capacity_kg" value="<?= $edit_record ? $edit_record['capacity_kg'] : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <input type="number" name="year" min="2000" max="2030" value="<?= $edit_record ? $edit_record['year'] : date('Y') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <?php foreach (['Available','On Route','Maintenance','Retired'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($edit_record && $edit_record['status'] == $s) ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-green"><?= $edit_record ? 'Update Truck' : 'Add Truck' ?></button>
                <?php if ($edit_record): ?>
                <a href="trucks.php" class="btn btn-gray">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <form method="GET" action="">
            <div class="toolbar">
                <input type="text" name="search" placeholder="Search plate or model..." value="<?= htmlspecialchars($search) ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <?php foreach (['Available','On Route','Maintenance','Retired'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_stat == $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-blue">Search</button>
                <a href="trucks.php" class="btn btn-gray">Clear</a>
            </div>
        </form>

        <div class="card">
            <h3>All Trucks</h3>
            <table>
                <thead>
                    <tr><th>ID</th><th>Plate Number</th><th>Model</th><th>Capacity (kg)</th><th>Year</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr><td colspan="7" style="text-align:center; color:#999;">No trucks found.</td></tr>
                    <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['plate_number']) ?></td>
                        <td><?= htmlspecialchars($row['model']) ?></td>
                        <td><?= number_format($row['capacity_kg']) ?></td>
                        <td><?= $row['year'] ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td>
                            <a href="trucks.php?edit=<?= $row['id'] ?>" class="btn btn-orange">Edit</a>
                            <a href="trucks.php?delete=<?= $row['id'] ?>" class="btn btn-red"
                               onclick="return confirm('Delete this truck?')">Delete</a>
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