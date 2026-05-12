<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once "../db.php";

// ── EXCEL EXPORT HANDLER ──────────────────────────────────────────────────────
if (isset($_GET['export'])) {
    $report   = $_GET['export'];
    $filename = 'EcoTrack_' . ucfirst($report) . '_' . date('Y-m-d') . '.xls';

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $style = '
    <style>
        body  { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th    { background-color: #0d4720; color: white; padding: 8px 10px;
                font-size: 10pt; font-weight: bold; border: 1px solid #0d4720; }
        td    { padding: 7px 10px; border: 1px solid #d1d5db; font-size: 10pt; }
        tr:nth-child(even) td { background-color: #f3f4f6; }
        .title-row td { background-color: #1e7e34; color: white; font-size: 14pt;
                        font-weight: bold; text-align: center; padding: 12px; border: none; }
        .sub-row td   { background-color: #eaf6ec; color: #155724; font-size: 10pt;
                        text-align: center; padding: 6px; }
        .total-row td { background-color: #eaf6ec; font-weight: bold; }
    </style>';

    $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office"
                   xmlns:x="urn:schemas-microsoft-com:office:excel"
                   xmlns="http://www.w3.org/TR/REC-html40">
    <head><meta charset="UTF-8">
    <!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets>
    <x:ExcelWorksheet><x:Name>Report</x:Name>
    <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
    </x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->'
    . $style . '</head><body><table>';

    // ── REPORT 1: Zone Weight ──────────────────────────────────────────────────
    if ($report == 'report1') {
        $data = mysqli_query($conn, "
            SELECT z.zone_name, z.zone_type,
                COUNT(c.id)       AS total_collections,
                SUM(c.weight_kg)  AS total_weight,
                AVG(c.weight_kg)  AS avg_weight,
                MAX(c.weight_kg)  AS max_weight,
                MIN(c.weight_kg)  AS min_weight
            FROM zones z
            JOIN collections c ON z.id = c.zone_id
            GROUP BY z.id, z.zone_name, z.zone_type
            ORDER BY total_weight DESC
        ");
        $html .= '<tr class="title-row"><td colspan="7">EcoTrack - Weight Report by Zone</td></tr>';
        $html .= '<tr class="sub-row"><td colspan="7">Generated: ' . date('F j, Y \a\t g:i A') . '</td></tr>';
        $html .= '<tr><th>Zone Name</th><th>Type</th><th>Trips</th><th>Total (kg)</th><th>Avg (kg)</th><th>Max (kg)</th><th>Min (kg)</th></tr>';
        while ($row = mysqli_fetch_assoc($data)) {
            $html .= '<tr>'
                . '<td>' . htmlspecialchars($row['zone_name'])  . '</td>'
                . '<td>' . $row['zone_type']                    . '</td>'
                . '<td>' . $row['total_collections']            . '</td>'
                . '<td>' . number_format($row['total_weight'],2) . '</td>'
                . '<td>' . number_format($row['avg_weight'],  2) . '</td>'
                . '<td>' . number_format($row['max_weight'],  2) . '</td>'
                . '<td>' . number_format($row['min_weight'],  2) . '</td>'
                . '</tr>';
        }
    }

    // ── REPORT 2: Full Collection Details ─────────────────────────────────────
    elseif ($report == 'report2') {
        $data = mysqli_query($conn, "
            SELECT c.collection_date, c.waste_type, c.weight_kg, c.status,
                   z.zone_name, z.zone_type, col.full_name AS collector_name,
                   t.plate_number, t.model
            FROM collections c
            JOIN zones z      ON c.zone_id      = z.id
            JOIN collectors col ON c.collector_id = col.id
            JOIN trucks t     ON c.truck_id      = t.id
            ORDER BY c.collection_date DESC
        ");
        $html .= '<tr class="title-row"><td colspan="9">EcoTrack - Full Collection Details</td></tr>';
        $html .= '<tr class="sub-row"><td colspan="9">Generated: ' . date('F j, Y \a\t g:i A') . '</td></tr>';
        $html .= '<tr><th>Date</th><th>Zone</th><th>Zone Type</th><th>Collector</th><th>Plate No.</th><th>Model</th><th>Waste Type</th><th>Weight (kg)</th><th>Status</th></tr>';
        while ($row = mysqli_fetch_assoc($data)) {
            $html .= '<tr>'
                . '<td>' . $row['collection_date']                    . '</td>'
                . '<td>' . htmlspecialchars($row['zone_name'])        . '</td>'
                . '<td>' . $row['zone_type']                          . '</td>'
                . '<td>' . htmlspecialchars($row['collector_name'])   . '</td>'
                . '<td>' . $row['plate_number']                       . '</td>'
                . '<td>' . htmlspecialchars($row['model'])            . '</td>'
                . '<td>' . $row['waste_type']                         . '</td>'
                . '<td>' . number_format($row['weight_kg'], 2)        . '</td>'
                . '<td>' . $row['status']                             . '</td>'
                . '</tr>';
        }
    }

    // ── REPORT 3: Above-Average Collectors ────────────────────────────────────
    elseif ($report == 'report3') {
        $ga_row     = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT AVG(zone_total) AS ga FROM (
                SELECT SUM(weight_kg) AS zone_total FROM collections GROUP BY collector_id
            ) AS X
        "));
        $global_avg = $ga_row['ga'];

        $data = mysqli_query($conn, "
            SELECT col.full_name, SQ.total_weight, SQ.total_count, SQ.waste_types
            FROM collectors col
            JOIN (
                SELECT collector_id,
                       SUM(weight_kg)             AS total_weight,
                       COUNT(*)                   AS total_count,
                       COUNT(DISTINCT waste_type) AS waste_types
                FROM collections GROUP BY collector_id
            ) SQ ON col.id = SQ.collector_id
            WHERE SQ.total_weight > (
                SELECT AVG(zone_total) FROM (
                    SELECT SUM(weight_kg) AS zone_total FROM collections GROUP BY collector_id
                ) AS per_collector
            )
            ORDER BY SQ.total_weight DESC
        ");
        $html .= '<tr class="title-row"><td colspan="5">EcoTrack - Above-Average Collectors</td></tr>';
        $html .= '<tr class="sub-row"><td colspan="5">Global Average: ' . number_format($global_avg, 2) . ' kg  |  Generated: ' . date('F j, Y \a\t g:i A') . '</td></tr>';
        $html .= '<tr><th>Collector</th><th>Total Weight (kg)</th><th>Total Trips</th><th>Waste Types</th><th>Above Average By (kg)</th></tr>';
        while ($row = mysqli_fetch_assoc($data)) {
            $html .= '<tr>'
                . '<td>' . htmlspecialchars($row['full_name'])            . '</td>'
                . '<td>' . number_format($row['total_weight'], 2)         . '</td>'
                . '<td>' . $row['total_count']                            . '</td>'
                . '<td>' . $row['waste_types']                            . '</td>'
                . '<td>+' . number_format($row['total_weight'] - $global_avg, 2) . '</td>'
                . '</tr>';
        }
    }

    // ── REPORT 4: Monthly Summary ──────────────────────────────────────────────
    elseif ($report == 'report4') {
        $data = mysqli_query($conn, "
            WITH MonthlyStats AS (
                SELECT DATE_FORMAT(collection_date, '%Y-%m') AS month,
                       COUNT(*)                      AS total_trips,
                       SUM(weight_kg)                AS total_weight,
                       COUNT(DISTINCT zone_id)       AS zones_covered,
                       COUNT(DISTINCT collector_id)  AS active_collectors,
                       COUNT(DISTINCT waste_type)    AS waste_type_count
                FROM collections
                GROUP BY DATE_FORMAT(collection_date, '%Y-%m')
            )
            SELECT month, total_trips, total_weight, zones_covered,
                   active_collectors, waste_type_count,
                   SUM(total_weight) OVER (ORDER BY month ASC) AS running_total
            FROM MonthlyStats ORDER BY month DESC
        ");
        $html .= '<tr class="title-row"><td colspan="7">EcoTrack - Monthly Summary with Running Total</td></tr>';
        $html .= '<tr class="sub-row"><td colspan="7">Generated: ' . date('F j, Y \a\t g:i A') . '</td></tr>';
        $html .= '<tr><th>Month</th><th>Trips</th><th>Total Weight (kg)</th><th>Zones</th><th>Collectors</th><th>Waste Types</th><th>Running Total (kg)</th></tr>';
        while ($row = mysqli_fetch_assoc($data)) {
            $html .= '<tr>'
                . '<td>' . $row['month']                               . '</td>'
                . '<td>' . $row['total_trips']                         . '</td>'
                . '<td>' . number_format($row['total_weight'],   2)    . '</td>'
                . '<td>' . $row['zones_covered']                       . '</td>'
                . '<td>' . $row['active_collectors']                   . '</td>'
                . '<td>' . $row['waste_type_count']                    . '</td>'
                . '<td>' . number_format($row['running_total'],  2)    . '</td>'
                . '</tr>';
        }
    }

    // ── REPORT 5: Waste Type Breakdown ────────────────────────────────────────
    elseif ($report == 'report5') {
        $data = mysqli_query($conn, "
            SELECT waste_type, COUNT(*) AS trips,
                   SUM(weight_kg) AS total_weight, AVG(weight_kg) AS avg_weight
            FROM collections GROUP BY waste_type ORDER BY total_weight DESC
        ");
        $html .= '<tr class="title-row"><td colspan="4">EcoTrack - Waste Type Breakdown</td></tr>';
        $html .= '<tr class="sub-row"><td colspan="4">Generated: ' . date('F j, Y \a\t g:i A') . '</td></tr>';
        $html .= '<tr><th>Waste Type</th><th>Total Trips</th><th>Total Weight (kg)</th><th>Avg per Trip (kg)</th></tr>';
        while ($row = mysqli_fetch_assoc($data)) {
            $html .= '<tr>'
                . '<td>' . $row['waste_type']                       . '</td>'
                . '<td>' . $row['trips']                            . '</td>'
                . '<td>' . number_format($row['total_weight'], 2)   . '</td>'
                . '<td>' . number_format($row['avg_weight'],   2)   . '</td>'
                . '</tr>';
        }
    }

    $html .= '</table></body></html>';
    echo $html;
    exit();
}

// ── KPI ────────────────────────────────────────────────────────────────────────
$kpi = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*)       AS total_collections,
           SUM(weight_kg) AS total_weight,
           AVG(weight_kg) AS avg_weight,
           MAX(weight_kg) AS max_weight,
           MIN(weight_kg) AS min_weight
    FROM collections
"));
if ($kpi['total_weight'] == null) $kpi['total_weight'] = 0;

// ── REPORTS ───────────────────────────────────────────────────────────────────
$report1 = mysqli_query($conn, "
    SELECT z.zone_name, z.zone_type,
        COUNT(c.id) AS total_collections, SUM(c.weight_kg) AS total_weight,
        AVG(c.weight_kg) AS avg_weight, MAX(c.weight_kg) AS max_weight,
        MIN(c.weight_kg) AS min_weight
    FROM zones z JOIN collections c ON z.id = c.zone_id
    GROUP BY z.id, z.zone_name, z.zone_type ORDER BY total_weight DESC
");

$report2 = mysqli_query($conn, "
    SELECT c.collection_date, c.waste_type, c.weight_kg, c.status,
           z.zone_name, z.zone_type, col.full_name AS collector_name,
           t.plate_number, t.model
    FROM collections c
    JOIN zones z        ON c.zone_id       = z.id
    JOIN collectors col ON c.collector_id  = col.id
    JOIN trucks t       ON c.truck_id      = t.id
    ORDER BY c.collection_date DESC LIMIT 10
");

$report3 = mysqli_query($conn, "
    SELECT col.full_name, SQ.total_weight, SQ.total_count, SQ.waste_types
    FROM collectors col
    JOIN (
        SELECT collector_id, SUM(weight_kg) AS total_weight,
               COUNT(*) AS total_count, COUNT(DISTINCT waste_type) AS waste_types
        FROM collections GROUP BY collector_id
    ) SQ ON col.id = SQ.collector_id
    WHERE SQ.total_weight > (
        SELECT AVG(zone_total) FROM (
            SELECT SUM(weight_kg) AS zone_total FROM collections GROUP BY collector_id
        ) AS per_collector
    )
    ORDER BY SQ.total_weight DESC
");

$global_avg_row = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT AVG(zone_total) AS ga FROM (
        SELECT SUM(weight_kg) AS zone_total FROM collections GROUP BY collector_id
    ) AS X
"));
$global_avg = $global_avg_row['ga'];

$report4 = mysqli_query($conn, "
    WITH MonthlyStats AS (
        SELECT DATE_FORMAT(collection_date, '%Y-%m') AS month,
               COUNT(*) AS total_trips, SUM(weight_kg) AS total_weight,
               COUNT(DISTINCT zone_id) AS zones_covered,
               COUNT(DISTINCT collector_id) AS active_collectors,
               COUNT(DISTINCT waste_type) AS waste_type_count
        FROM collections GROUP BY DATE_FORMAT(collection_date, '%Y-%m')
    )
    SELECT month, total_trips, total_weight, zones_covered, active_collectors,
           waste_type_count, SUM(total_weight) OVER (ORDER BY month ASC) AS running_total
    FROM MonthlyStats ORDER BY month DESC
");

$report5 = mysqli_query($conn, "
    SELECT waste_type, COUNT(*) AS trips,
           SUM(weight_kg) AS total_weight, AVG(weight_kg) AS avg_weight
    FROM collections GROUP BY waste_type ORDER BY total_weight DESC
");

function statusBadge($status) {
    $map   = ['Completed'=>'badge-green','Pending'=>'badge-orange','Cancelled'=>'badge-red'];
    $class = isset($map[$status]) ? $map[$status] : 'badge-blue';
    return "<span class='badge $class'>$status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - EcoTrack</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="wrapper">
    <?php include "sidebar.php"; ?>

    <div class="main-content">

        <div class="topbar">
            <h1>Reports &amp; Analytics</h1>
            <div class="topbar-right">
                <span><?= date("F j, Y") ?></span>
                <button onclick="window.print()" class="btn btn-blue">Print</button>
            </div>
        </div>

        <!-- KPI -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-number"><?= number_format($kpi['total_collections']) ?></div>
                <div class="stat-label">Total Collections</div>
            </div>
            <div class="stat-box blue">
                <div class="stat-number"><?= number_format($kpi['total_weight'] / 1000, 2) ?>t</div>
                <div class="stat-label">Total Weight</div>
            </div>
            <div class="stat-box orange">
                <div class="stat-number"><?= number_format($kpi['avg_weight'], 1) ?></div>
                <div class="stat-label">Average Per Collection (kg)</div>
            </div>
            <div class="stat-box red">
                <div class="stat-number"><?= number_format($kpi['max_weight']) ?></div>
                <div class="stat-label">Heaviest Trip (kg)</div>
            </div>
        </div>

        <!-- REPORT 1 -->
        <div class="report-section">
            <h3>
                Report 1 — Weight Report by Zone
                <a href="reports.php?export=report1" class="btn btn-excel btn-sm">Export to Excel</a>
            </h3>
            <div class="card">
                <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Zone Name</th><th>Type</th><th>Trips</th><th>Total (kg)</th><th>Avg</th><th>Max</th><th>Min</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($report1) == 0): ?>
                        <tr><td colspan="7" style="text-align:center;color:#999;">No data yet.</td></tr>
                        <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($report1)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['zone_name']) ?></td>
                            <td><?= $row['zone_type'] ?></td>
                            <td><?= $row['total_collections'] ?></td>
                            <td><?= number_format($row['total_weight']) ?></td>
                            <td><?= number_format($row['avg_weight'], 1) ?></td>
                            <td><?= number_format($row['max_weight']) ?></td>
                            <td><?= number_format($row['min_weight']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- REPORT 2 -->
        <div class="report-section">
            <h3>
                Report 2 — Full Collection Details
                <a href="reports.php?export=report2" class="btn btn-excel btn-sm">Export to Excel</a>
            </h3>
            <div class="card">
                <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Zone</th><th>Type</th><th>Collector</th><th>Truck</th><th>Model</th><th>Waste</th><th>Weight (kg)</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($report2) == 0): ?>
                        <tr><td colspan="9" style="text-align:center;color:#999;">No data yet.</td></tr>
                        <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($report2)): ?>
                        <tr>
                            <td><?= $row['collection_date'] ?></td>
                            <td><?= htmlspecialchars($row['zone_name']) ?></td>
                            <td><?= $row['zone_type'] ?></td>
                            <td><?= htmlspecialchars($row['collector_name']) ?></td>
                            <td><?= $row['plate_number'] ?></td>
                            <td><?= htmlspecialchars($row['model']) ?></td>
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

        <!-- REPORT 3 -->
        <div class="report-section">
            <h3>
                Report 3 — Above-Average Collectors
                <a href="reports.php?export=report3" class="btn btn-excel btn-sm">Export to Excel</a>
            </h3>
            <p style="font-size:13px; color:#555; margin-bottom:10px;">
                Global average per collector: <strong><?= number_format($global_avg, 1) ?> kg</strong>
            </p>
            <div class="card">
                <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Collector</th><th>Total Weight (kg)</th><th>Total Trips</th><th>Waste Types</th><th>Above Average By</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($report3) == 0): ?>
                        <tr><td colspan="5" style="text-align:center;color:#999;">No data yet.</td></tr>
                        <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($report3)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= number_format($row['total_weight']) ?></td>
                            <td><?= $row['total_count'] ?></td>
                            <td><?= $row['waste_types'] ?></td>
                            <td><span class="badge badge-green">+<?= number_format($row['total_weight'] - $global_avg, 1) ?> kg</span></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- REPORT 4 -->
        <div class="report-section">
            <h3>
                Report 4 — Monthly Summary with Running Total
                <a href="reports.php?export=report4" class="btn btn-excel btn-sm">Export to Excel</a>
            </h3>
            <div class="card">
                <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Month</th><th>Trips</th><th>Total Weight (kg)</th><th>Zones</th><th>Collectors</th><th>Waste Types</th><th>Running Total (kg)</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$report4 || mysqli_num_rows($report4) == 0): ?>
                        <tr><td colspan="7" style="text-align:center;color:#999;">No data yet. (Requires MySQL 8.0+)</td></tr>
                        <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($report4)): ?>
                        <tr>
                            <td><?= $row['month'] ?></td>
                            <td><?= $row['total_trips'] ?></td>
                            <td><?= number_format($row['total_weight']) ?></td>
                            <td><?= $row['zones_covered'] ?></td>
                            <td><?= $row['active_collectors'] ?></td>
                            <td><?= $row['waste_type_count'] ?></td>
                            <td><strong><?= number_format($row['running_total']) ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- REPORT 5 -->
        <div class="report-section">
            <h3>
                Report 5 — Waste Type Breakdown
                <a href="reports.php?export=report5" class="btn btn-excel btn-sm">Export to Excel</a>
            </h3>
            <div class="card">
                <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Waste Type</th><th>Total Trips</th><th>Total Weight (kg)</th><th>Avg per Trip (kg)</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($report5) == 0): ?>
                        <tr><td colspan="4" style="text-align:center;color:#999;">No data yet.</td></tr>
                        <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($report5)): ?>
                        <tr>
                            <td><?= $row['waste_type'] ?></td>
                            <td><?= $row['trips'] ?></td>
                            <td><?= number_format($row['total_weight']) ?></td>
                            <td><?= number_format($row['avg_weight'], 1) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>