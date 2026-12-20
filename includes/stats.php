<?php
/* Live statistics used by dashboards and reports. $where fragments are fixed strings built in code, never user text. */

function grievance_counts(string $where = '1=1', array $params = []): array
{
    $r = db_row(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(g.status = 'pending'), 0)     AS pending,
                COALESCE(SUM(g.status = 'in_progress'), 0) AS in_progress,
                COALESCE(SUM(g.status = 'resolved'), 0)    AS resolved
         FROM grievances g WHERE $where",
        $params
    );
    return array_map('intval', $r ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0]);
}

/** @return array<string,array{total:int,pending:int,in_progress:int,resolved:int}> keyed by category */
function category_matrix(string $where = '1=1', array $params = []): array
{
    $out = [];
    foreach (CATEGORIES as $k => $_) {
        $out[$k] = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0];
    }
    $rows = db_all(
        "SELECT g.grievance_type AS cat, COUNT(*) AS total,
                SUM(g.status = 'pending') AS pending, SUM(g.status = 'in_progress') AS in_progress, SUM(g.status = 'resolved') AS resolved
         FROM grievances g WHERE $where GROUP BY g.grievance_type",
        $params
    );
    foreach ($rows as $r) {
        $out[$r['cat']] = ['total' => (int)$r['total'], 'pending' => (int)$r['pending'], 'in_progress' => (int)$r['in_progress'], 'resolved' => (int)$r['resolved']];
    }
    return $out;
}

function recent_activity(string $where, array $params, int $limit = 8): array
{
    $params[] = $limit;
    return db_all(
        "SELECT h.action, h.old_status, h.new_status, h.actor_role, h.actor_name, h.note, h.created_at,
                g.id AS gid, g.grievance_ref, g.title
         FROM grievance_history h JOIN grievances g ON g.id = h.grievance_id
         WHERE $where ORDER BY h.created_at DESC, h.id DESC LIMIT ?",
        $params
    );
}

function render_activity(array $rows, string $role): string
{
    if (!$rows) {
        return '<p class="muted">No activity yet.</p>';
    }
    $out = '<ul class="timeline">';
    foreach ($rows as $r) {
        $who = $r['actor_role'] === 'student' ? ($role === 'student' ? 'You' : 'Student') : $r['actor_name'];
        $out .= '<li><span class="tl-dot"></span><div><a href="' . e(url($role . '/grievance_view.php') . '?id=' . (int)$r['gid']) . '">'
            . e($r['grievance_ref'] ?: '#' . $r['gid']) . ' &ndash; ' . e($r['title']) . '</a>'
            . '<p>' . e(history_text($r)) . ' <span class="muted">by ' . e($who) . '</span></p>'
            . '<small>' . e(fmt_dt($r['created_at'])) . '</small></div></li>';
    }
    return $out . '</ul>';
}

function render_stat_cards(array $c, array $extra = []): string
{
    $cards = [
        ['stat-total', 'Total', $c['total']],
        ['stat-pending', 'Pending', $c['pending']],
        ['stat-progress', 'In Progress', $c['in_progress']],
        ['stat-resolved', 'Resolved', $c['resolved']],
    ];
    foreach ($extra as $label => $val) {
        $cards[] = ['stat-extra', $label, $val];
    }
    $out = '<div class="stat-grid">';
    foreach ($cards as [$cls, $label, $val]) {
        $out .= '<div class="stat ' . $cls . '"><span class="stat-num">' . (int)$val . '</span><span class="stat-label">' . e($label) . '</span></div>';
    }
    return $out . '</div>';
}

/** Safe JSON for embedding in <script type="application/json">. */
function chart_json(array $data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
