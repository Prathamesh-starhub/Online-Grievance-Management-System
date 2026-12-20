<?php
/* Shared grievance loading / display / actions for student, staff and admin pages.
 * Authorization is enforced HERE on the server, in the SQL itself. */

/**
 * Loads one grievance only if $user may see it:
 *   student -> only their own, staff -> only their assigned category, admin -> all.
 * Returns null otherwise (callers answer 404 so ids cannot be probed).
 */
function load_grievance_for(string $role, array $user, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $sql = 'SELECT g.*, s.full_name AS s_name, s.enrollment_number AS s_enrollment, s.course AS s_course, s.email AS s_email, s.mobile_number AS s_mobile
            FROM grievances g JOIN stud_students s ON s.id = g.student_id WHERE g.id = ?';
    $params = [$id];
    if ($role === 'student') {
        $sql .= ' AND g.student_id = ?';
        $params[] = (int)$user['id'];
    } elseif ($role === 'staff') {
        $sql .= ' AND g.grievance_type = ?';
        $params[] = (string)$user['grievance_type'];
    }
    return db_row($sql, $params);
}

function require_grievance(string $role, array $user): array
{
    $g = load_grievance_for($role, $user, int_param($_GET, 'id') ?: int_param($_POST, 'id'));
    if (!$g) {
        abort(404, 'Grievance not found, or you do not have access to it.');
    }
    return $g;
}

function actor_label(string $role, array $actor): string
{
    return $role === 'admin' ? 'Administrator (' . $actor['username'] . ')' : (string)$actor['name'];
}

function render_grievance_detail(array $g, string $role): void
{
    echo '<div class="card"><div class="detail-head"><div><span class="ref">' . e($g['grievance_ref']) . '</span><h1>' . e($g['title']) . '</h1></div>'
        . status_badge($g['status']) . '</div><dl class="meta">'
        . '<div><dt>Category</dt><dd>' . e(category_label($g['grievance_type'])) . '</dd></div>'
        . '<div><dt>Submitted</dt><dd>' . e(fmt_dt($g['created_at'])) . '</dd></div>'
        . '<div><dt>Last updated</dt><dd>' . e(fmt_dt($g['updated_at'])) . '</dd></div>';
    if ($g['resolved_at']) {
        echo '<div><dt>Resolved</dt><dd>' . e(fmt_dt($g['resolved_at'])) . '</dd></div>';
    }
    if ($role === 'student') {
        echo '<div><dt>Visibility</dt><dd>' . ((int)$g['anonymous_submission'] ? 'Submitted anonymously (hidden from staff)' : 'Your name is visible to staff') . '</dd></div>';
    } else {
        $anon = (int)$g['anonymous_submission'] === 1;
        if ($anon && $role === 'staff') {
            echo '<div><dt>Submitted by</dt><dd><em>Anonymous &ndash; identity hidden</em></dd></div>';
        } else {
            echo '<div><dt>Submitted by</dt><dd>' . e($g['s_name']) . ' (' . e($g['s_course']) . ', ' . e($g['s_enrollment']) . ')'
                . ($anon ? ' <span class="tag">anonymous to staff</span>' : '');
            if ($role === 'admin') {
                echo '<br><small>' . e($g['s_email']) . ' &middot; ' . e($g['s_mobile']) . '</small>';
            }
            echo '</dd></div>';
        }
    }
    echo '</dl><h3>Description</h3><div class="prose">' . nl2br(e($g['description'])) . '</div>';
    if ($g['attachment_path']) {
        echo '<h3>Attachment</h3><p><a class="btn btn-outline btn-sm" href="' . e(url($role . '/attachment.php') . '?id=' . (int)$g['id']) . '">Download ' . e($g['attachment_original']) . '</a></p>';
    }
    echo '</div>';
}

function render_responses(int $gid): void
{
    $rows = db_all('SELECT * FROM grievance_responses WHERE grievance_id = ? ORDER BY created_at, id', [$gid]);
    echo '<div class="card"><h2>Responses</h2>';
    if (!$rows) {
        echo '<p class="muted">No responses yet.</p>';
    }
    foreach ($rows as $r) {
        echo '<div class="response"><div class="response-head"><strong>' . e($r['author_name']) . '</strong> <span class="tag">' . e($r['author_role']) . '</span> <small>' . e(fmt_dt($r['created_at'])) . '</small></div><p>' . nl2br(e($r['response'])) . '</p></div>';
    }
    echo '</div>';
}

function render_notes(int $gid): void
{
    $rows = db_all('SELECT * FROM grievance_comments WHERE grievance_id = ? ORDER BY created_at, id', [$gid]);
    echo '<div class="card"><h2>Internal notes <small class="muted">(not visible to the student)</small></h2>';
    if (!$rows) {
        echo '<p class="muted">No internal notes.</p>';
    }
    foreach ($rows as $r) {
        echo '<div class="response note"><div class="response-head"><strong>' . e($r['author_name']) . '</strong> <small>' . e(fmt_dt($r['created_at'])) . '</small></div><p>' . nl2br(e($r['comment'])) . '</p></div>';
    }
    echo '</div>';
}

function render_history(int $gid, string $role): void
{
    $rows = db_all('SELECT * FROM grievance_history WHERE grievance_id = ? ORDER BY created_at, id', [$gid]);
    echo '<div class="card"><h2>History</h2><ul class="timeline">';
    foreach ($rows as $h) {
        $who = ($h['actor_role'] === 'student' && $role === 'student') ? 'You' : $h['actor_name'];
        echo '<li><span class="tl-dot"></span><div><p>' . e(history_text($h)) . ' <span class="muted">by ' . e($who) . '</span></p>'
            . ($h['note'] && $h['action'] !== 'reassigned' ? '<p class="muted">' . e($h['note']) . '</p>' : '')
            . '<small>' . e(fmt_dt($h['created_at'])) . '</small></div></li>';
    }
    echo '</ul></div>';
}

/** Status / response / note forms for staff and admin. */
function render_action_forms(array $g, string $role): void
{
    $self = url($role . '/grievance_view.php') . '?id=' . (int)$g['id'];
    echo '<div class="card"><h2>Update status</h2><form method="post" action="' . e($self) . '" class="form-grid">' . csrf_field()
        . '<input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="' . (int)$g['id'] . '">'
        . '<label>Status<select name="status">';
    foreach (STATUSES as $k => $v) {
        echo '<option value="' . e($k) . '"' . selected($g['status'], $k) . '>' . e($v) . '</option>';
    }
    echo '</select></label><label class="span2">Message to student (optional)<textarea name="message" rows="2" maxlength="2000"></textarea></label>'
        . '<div class="span2"><button class="btn" type="submit">Save status</button></div></form></div>';

    echo '<div class="card"><h2>Respond to student</h2><form method="post" action="' . e($self) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="add_response"><input type="hidden" name="id" value="' . (int)$g['id'] . '">'
        . '<label>Response<textarea name="response" rows="3" minlength="3" maxlength="2000" required></textarea></label>'
        . '<button class="btn" type="submit">Send response</button></form></div>';

    echo '<div class="card"><h2>Add internal note</h2><form method="post" action="' . e($self) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="add_note"><input type="hidden" name="id" value="' . (int)$g['id'] . '">'
        . '<label>Note (staff and administrators only)<textarea name="comment" rows="2" minlength="3" maxlength="2000" required></textarea></label>'
        . '<button class="btn btn-outline" type="submit">Save note</button></form></div>';
}

function render_admin_only_forms(array $g): void
{
    $self = url('admin/grievance_view.php') . '?id=' . (int)$g['id'];
    echo '<div class="card"><h2>Administrative actions</h2><form method="post" action="' . e($self) . '" class="form-inline" data-confirm="Move this grievance to the selected category? The new department will be notified.">'
        . csrf_field() . '<input type="hidden" name="action" value="reassign"><input type="hidden" name="id" value="' . (int)$g['id'] . '">'
        . '<label>Reassign category<select name="category">';
    foreach (CATEGORIES as $k => $v) {
        echo '<option value="' . e($k) . '"' . selected($g['grievance_type'], $k) . '>' . e($v) . '</option>';
    }
    echo '</select></label><button class="btn btn-outline" type="submit">Reassign</button></form><hr>'
        . '<form method="post" action="' . e($self) . '" data-confirm="Permanently delete this grievance, its responses, history and attachment? This cannot be undone.">'
        . csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$g['id'] . '">'
        . '<button class="btn btn-danger" type="submit">Delete grievance</button></form></div>';
}

/**
 * Handles POSTed actions for staff/admin. $g was already loaded through load_grievance_for(),
 * and every write below repeats the department check inside the SQL (defence in depth).
 */
function handle_grievance_post(array $g, string $role, array $actor): void
{
    csrf_verify();
    $gid    = (int)$g['id'];
    $action = post_str('action');
    $name   = actor_label($role, $actor);
    $idCol  = $role === 'staff' ? 'staff_id' : 'admin_id';
    $back   = $role . '/grievance_view.php?id=' . $gid;
    $deptSql = $role === 'staff' ? ' AND grievance_type = ?' : '';
    $deptArg = $role === 'staff' ? [(string)$actor['grievance_type']] : [];

    $ref = $g['grievance_ref'] ?: ('#' . $gid);

    if ($action === 'update_status') {
        $new = post_str('status');
        $msg = post_str('message');
        if (!isset(STATUSES[$new])) {
            flash('error', 'Invalid status.');
            redirect($back);
        }
        if (str_len($msg) > 2000) {
            flash('error', 'Message is too long (max 2000 characters).');
            redirect($back);
        }
        $changed = db_transaction(function () use ($gid, $new, $msg, $role, $actor, $name, $idCol, $deptSql, $deptArg) {
            $cur = db_row('SELECT status FROM grievances WHERE id = ?' . $deptSql . ' FOR UPDATE', array_merge([$gid], $deptArg));
            if (!$cur) {
                abort(403, 'You are not allowed to modify this grievance.');
            }
            if ($cur['status'] === $new) {
                return false;
            }
            db_exec('UPDATE grievances SET status = ?, resolved_at = ' . ($new === 'resolved' ? 'NOW()' : 'NULL') . ' WHERE id = ?' . $deptSql, array_merge([$new, $gid], $deptArg));
            db_insert('INSERT INTO grievance_history (grievance_id, actor_role, actor_name, action, old_status, new_status, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$gid, $role, $name, 'status_changed', $cur['status'], $new, $msg !== '' ? substr($msg, 0, 255) : null]);
            if ($msg !== '') {
                db_insert("INSERT INTO grievance_responses (grievance_id, author_role, $idCol, author_name, response) VALUES (?, ?, ?, ?, ?)", [$gid, $role, (int)$actor['id'], $name, $msg]);
            }
            return true;
        });
        if ($changed) {
            notify_student($g, 'Your grievance ' . $ref . ' is now ' . status_label($new) . '.');
            flash('success', 'Status updated to ' . status_label($new) . '.');
        } else {
            flash('info', 'The grievance already has that status.');
        }
    } elseif ($action === 'add_response') {
        $text = post_str('response');
        if (str_len($text) < 3 || str_len($text) > 2000) {
            flash('error', 'A response must be between 3 and 2000 characters.');
            redirect($back);
        }
        db_transaction(function () use ($gid, $text, $role, $actor, $name, $idCol, $deptSql, $deptArg) {
            if (!db_row('SELECT id FROM grievances WHERE id = ?' . $deptSql . ' FOR UPDATE', array_merge([$gid], $deptArg))) {
                abort(403, 'You are not allowed to respond to this grievance.');
            }
            db_insert("INSERT INTO grievance_responses (grievance_id, author_role, $idCol, author_name, response) VALUES (?, ?, ?, ?, ?)", [$gid, $role, (int)$actor['id'], $name, $text]);
            db_insert('INSERT INTO grievance_history (grievance_id, actor_role, actor_name, action) VALUES (?, ?, ?, ?)', [$gid, $role, $name, 'response_added']);
        });
        notify_student($g, 'New response on your grievance ' . $ref . '.');
        flash('success', 'Response sent to the student.');
    } elseif ($action === 'add_note') {
        $text = post_str('comment');
        if (str_len($text) < 3 || str_len($text) > 2000) {
            flash('error', 'A note must be between 3 and 2000 characters.');
            redirect($back);
        }
        db_transaction(function () use ($gid, $text, $role, $actor, $name, $idCol, $deptSql, $deptArg) {
            if (!db_row('SELECT id FROM grievances WHERE id = ?' . $deptSql . ' FOR UPDATE', array_merge([$gid], $deptArg))) {
                abort(403, 'You are not allowed to annotate this grievance.');
            }
            db_insert("INSERT INTO grievance_comments (grievance_id, author_role, $idCol, author_name, comment) VALUES (?, ?, ?, ?, ?)", [$gid, $role, (int)$actor['id'], $name, $text]);
        });
        flash('success', 'Internal note saved.');
    } elseif ($action === 'reassign' && $role === 'admin') {
        $cat = post_str('category');
        if (!isset(CATEGORIES[$cat])) {
            flash('error', 'Invalid category.');
            redirect($back);
        }
        if ($cat === $g['grievance_type']) {
            flash('info', 'The grievance is already in that category.');
            redirect($back);
        }
        db_transaction(function () use ($gid, $cat, $g, $name) {
            db_exec('UPDATE grievances SET grievance_type = ? WHERE id = ?', [$cat, $gid]);
            db_insert('INSERT INTO grievance_history (grievance_id, actor_role, actor_name, action, note) VALUES (?, ?, ?, ?, ?)',
                [$gid, 'admin', $name, 'reassigned', category_label($g['grievance_type']) . ' → ' . category_label($cat)]);
        });
        notify_category_staff($cat, $gid, 'Grievance ' . $ref . ' was assigned to your category.');
        notify_student($g, 'Your grievance ' . $ref . ' was moved to the ' . category_label($cat) . ' category.');
        flash('success', 'Grievance reassigned to ' . category_label($cat) . '.');
    } elseif ($action === 'delete' && $role === 'admin') {
        $file = $g['attachment_path'];
        db_exec('DELETE FROM grievances WHERE id = ?', [$gid]);
        delete_stored_file($file);
        flash('success', 'Grievance ' . $ref . ' was deleted.');
        redirect('admin/grievances.php');
    } else {
        flash('error', 'Unknown or not permitted action.');
    }
    redirect($back);
}
