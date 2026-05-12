<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once "../db.php";

$message = "";

// DELETE
if (isset($_GET['delete'])) {
    $id  = $_GET['delete'];
    $sql = "DELETE FROM zones WHERE id = $id";
    mysqli_query($conn, $sql);
    $message = "success|Zone deleted successfully.";
}

// CREATE
if (isset($_POST['action']) && $_POST['action'] == 'create') {
    $zone_name  = $_POST['zone_name'];
    $zone_type  = $_POST['zone_type'];
    $area_km2   = $_POST['area_km2'];
    $population = $_POST['population'];
    $status     = $_POST['status'];

    $sql = "INSERT INTO zones (zone_name, zone_type, area_km2, population, status)
            VALUES ('$zone_name', '$zone_type', '$area_km2', '$population', '$status')";
    mysqli_query($conn, $sql);
    $message = "success|Zone added successfully.";
}

// UPDATE
if (isset($_POST['action']) && $_POST['action'] == 'update') {
    $id         = $_POST['id'];
    $zone_name  = $_POST['zone_name'];
    $zone_type  = $_POST['zone_type'];
    $area_km2   = $_POST['area_km2'];
    $population = $_POST['population'];
    $status     = $_POST['status'];

    $sql = "UPDATE zones SET zone_name='$zone_name', zone_type='$zone_type',
            area_km2='$area_km2', population='$population', status='$status'
            WHERE id = $id";
    mysqli_query($conn, $sql);
    $message = "success|Zone updated successfully.";
}

// Get zone to edit
$edit_zone = null;
if (isset($_GET['edit'])) {
    $id        = $_GET['edit'];
    $result    = mysqli_query($conn, "SELECT * FROM zones WHERE id = $id");
    $edit_zone = mysqli_fetch_assoc($result);
}

// Search and filter
$search      = isset($_GET['search']) ? $_GET['search'] : '';
$filter_type = isset($_GET['zone_type']) ? $_GET['zone_type'] : '';
$filter_stat = isset($_GET['status']) ? $_GET['status'] : '';

$where = "WHERE 1=1";
if ($search != '')      $where .= " AND zone_name LIKE '%$search%'";
if ($filter_type != '') $where .= " AND zone_type = '$filter_type'";
if ($filter_stat != '') $where .= " AND status = '$filter_stat'";

$result = mysqli_query($conn, "
    SELECT z.*, (SELECT COUNT(*) FROM collections c WHERE c.zone_id = z.id) AS collection_count
    FROM zones z $where ORDER BY z.id ASC
");

function statusBadge($status) {
    $map = ['Active'=>'badge-green','Inactive'=>'badge-red'];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Zones - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Zone Management</h1>
            <span><?= date("F j, Y") ?></span>
        </div>

        <?php if ($message != ""): 
            $parts = explode("|", $message); ?>
        <div class="alert alert-<?= $parts[0] == 'success' ? 'success' : 'error' ?>"><?= $parts[1] ?></div>
        <?php endif; ?>

        <!-- ADD / EDIT FORM -->
        <div class="card">
            <h3><?= $edit_zone ? 'Edit Zone' : 'Add New Zone' ?></h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?= $edit_zone ? 'update' : 'create' ?>">
                <?php if ($edit_zone): ?>
                <input type="hidden" name="id" value="<?= $edit_zone['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Zone Name</label>
                    <input type="text" name="zone_name" value="<?= $edit_zone ? htmlspecialchars($edit_zone['zone_name']) : '' ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Zone Type</label>
                        <select name="zone_type" required>
                            <?php foreach (['Residential','Commercial','Industrial','Mixed'] as $t): ?>
                            <option value="<?= $t ?>" <?= ($edit_zone && $edit_zone['zone_type'] == $t) ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" required>
                            <?php foreach (['Active','Inactive'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($edit_zone && $edit_zone['status'] == $s) ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Area (km&sup2;)</label>
                        <input type="number" step="0.01" name="area_km2" value="<?= $edit_zone ? $edit_zone['area_km2'] : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Population</label>
                        <input type="number" name="population" value="<?= $edit_zone ? $edit_zone['population'] : '' ?>" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-green"><?= $edit_zone ? 'Update Zone' : 'Add Zone' ?></button>
                <?php if ($edit_zone): ?>
                <a href="zones.php" class="btn btn-gray">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- SEARCH AND FILTER -->
        <form method="GET" action="">
            <div class="toolbar">
                <input type="text" name="search" placeholder="Search zone name..." value="<?= htmlspecialchars($search) ?>">
                <select name="zone_type" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <?php foreach (['Residential','Commercial','Industrial','Mixed'] as $t): ?>
                    <option value="<?= $t ?>" <?= $filter_type == $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <?php foreach (['Active','Inactive'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filter_stat == $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-blue">Search</button>
                <a href="zones.php" class="btn btn-gray">Clear</a>
            </div>
        </form>

        <!-- TABLE -->
        <div class="card">
            <h3>All Zones</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Zone Name</th>
                        <th>Type</th>
                        <th>Area (km&sup2;)</th>
                        <th>Population</th>
                        <th>Collections</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) == 0): ?>
                    <tr><td colspan="8" style="text-align:center; color:#999;">No zones found.</td></tr>
                    <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['zone_name']) ?></td>
                        <td><?= $row['zone_type'] ?></td>
                        <td><?= number_format($row['area_km2'], 2) ?></td>
                        <td><?= number_format($row['population']) ?></td>
                        <td><?= $row['collection_count'] ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td>
                            <a href="zones.php?edit=<?= $row['id'] ?>" class="btn btn-orange">Edit</a>
                            <a href="zones.php?delete=<?= $row['id'] ?>" class="btn btn-red"
                               onclick="return confirm('Are you sure you want to delete this zone?')">Delete</a>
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