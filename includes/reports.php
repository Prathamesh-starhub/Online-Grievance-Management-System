<?php
/* Report engine shared by admin/summary.php (all-time) and admin/reports.php (filtered). All numbers come from SQL. */

/** @return array{where:string,params:array,filters:array} */
function report_filters_from_get(): array
{
    $f = ['from' => get_str('from'), 'to' => get_str('to'), 'category' => get_str('category'), 'status' => get_str('status')];
    $isDate = static function (string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };
    if (!$isDate($f['from'])) {
        $f['from'] = '';
    }
    if (!$isDate($f['to'])) {
        $f['to'] = '';
    }
    if (!isset(CATEGORIES[$f['category']])) {
        $f['category'] = '';
    }
    if (!isset(STATUSES[$f['status']])) {
        $f['status'] = '';
    }
    $where = '1=1';
    $params = [];
    if ($f['from'] !== '') {
        $where .= ' AND g.created_at >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $where .= ' AND g.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $f['to'] . ' 00:00:00';
    }
    if ($f['category'] !== '') {
        $where .= ' AND g.grievance_type = ?';
        $params[] = $f['category'];
    }
    if ($f['status'] !== '') {
        $where .= ' AND g.status = ?';
        $params[] = $f['status'];
    }
    return ['where' => $where, 'params' => $params, 'filters' => $f];
}

function build_report(string $where, array $params): array
{
    $counts = grievance_counts($where, $params);
    $matrix = category_matrix($where, $params);
    $byMonth = db_all(
        "SELECT DATE_FORMAT(g.created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM grievances g WHERE $where GROUP BY ym ORDER BY ym",
        $params
    );
    $byCourse = db_all(
        "SELECT s.course AS course, COUNT(*) AS n FROM grievances g JOIN stud_students s ON s.id = g.student_id WHERE $where GROUP BY s.course ORDER BY n DESC, s.course",
        $params
    );
    $avgHours = db_val("SELECT AVG(TIMESTAMPDIFF(HOUR, g.created_at, g.resolved_at)) FROM grievances g WHERE $where AND g.resolved_at IS NOT NULL", $params);
    return ['counts' => $counts, 'matrix' => $matrix, 'byMonth' => $byMonth, 'byCourse' => $byCourse, 'avgHours' => $avgHours === null ? null : (float)$avgHours];
}

function render_report(array $d): void
{
    $c = $d['counts'];
    $rate = $c['total'] > 0 ? round($c['resolved'] * 100 / $c['total'], 1) : 0;
    echo render_stat_cards($c);
    echo '<div class="stat-grid small-stats"><div class="stat"><span class="stat-num">' . e($rate) . '%</span><span class="stat-label">Resolution rate</span></div>'
        . '<div class="stat"><span class="stat-num">' . ($d['avgHours'] === null ? '—' : e(round($d['avgHours'] / 24, 1)) . ' d') . '</span><span class="stat-label">Avg. time to resolve</span></div></div>';

    $catLabels = [];
    $catVals = [];
    foreach ($d['matrix'] as $k => $m) {
        $catLabels[] = category_label($k);
        $catVals[] = $m['total'];
    }
    $charts = [
        'category' => ['type' => 'doughnut', 'label' => 'Grievances', 'labels' => $catLabels, 'values' => $catVals],
        'status'   => ['type' => 'bar', 'label' => 'Grievances', 'labels' => array_values(STATUSES), 'values' => [$c['pending'], $c['in_progress'], $c['resolved']]],
        'month'    => ['type' => 'line', 'label' => 'Submitted', 'labels' => array_column($d['byMonth'], 'ym'), 'values' => array_map('intval', array_column($d['byMonth'], 'n'))],
        'course'   => ['type' => 'bar', 'label' => 'Grievances', 'labels' => array_column($d['byCourse'], 'course'), 'values' => array_map('intval', array_column($d['byCourse'], 'n'))],
    ];
    echo '<script type="application/json" id="chart-data">' . chart_json($charts) . '</script>';
    echo '<div class="chart-grid">';
    foreach (['category' => 'By category', 'status' => 'By status', 'month' => 'Submissions per month', 'course' => 'By student course'] as $id => $title) {
        echo '<div class="card"><h2>' . e($title) . '</h2>' . ($c['total'] ? '<div class="chart-box"><canvas data-chart="' . e($id) . '" aria-label="' . e($title) . '" role="img"></canvas></div>' : '<p class="muted">No data for this selection.</p>') . '</div>';
    }
    echo '</div><div class="card"><h2>Category &times; status</h2><div class="table-wrap"><table class="responsive"><thead><tr><th>Category</th><th>Total</th><th>Pending</th><th>In progress</th><th>Resolved</th></tr></thead><tbody>';
    foreach ($d['matrix'] as $k => $m) {
        echo '<tr><td data-label="Category">' . e(category_label($k)) . '</td><td data-label="Total">' . $m['total'] . '</td><td data-label="Pending">' . $m['pending'] . '</td><td data-label="In progress">' . $m['in_progress'] . '</td><td data-label="Resolved">' . $m['resolved'] . '</td></tr>';
    }
    echo '<tr class="total-row"><td>All categories</td><td>' . $c['total'] . '</td><td>' . $c['pending'] . '</td><td>' . $c['in_progress'] . '</td><td>' . $c['resolved'] . '</td></tr></tbody></table></div></div>';
}

/** Prevents spreadsheet formula injection when opening the CSV in Excel. */
function csv_safe($v): string
{
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

function export_grievances_csv(string $where, array $params): void
{
    $rows = db_all(
        "SELECT g.grievance_ref, g.title, g.grievance_type, g.status, g.created_at, g.resolved_at, s.course,
                CASE WHEN g.anonymous_submission = 1 THEN 'Anonymous' ELSE s.full_name END AS submitter
         FROM grievances g JOIN stud_students s ON s.id = g.student_id WHERE $where ORDER BY g.created_at DESC, g.id DESC",
        $params
    );
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="grievance_report_' . date('Ymd_His') . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Reference', 'Title', 'Category', 'Status', 'Submitted', 'Resolved', 'Course', 'Submitted by']);
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', [$r['grievance_ref'], $r['title'], category_label($r['grievance_type']), status_label($r['status']), $r['created_at'], $r['resolved_at'], $r['course'], $r['submitter']]));
    }
    fclose($out);
    exit;
}
