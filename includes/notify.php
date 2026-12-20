<?php
/* In-app notifications (+ optional e-mail for students). */

function notify(string $type, int $recipientId, ?int $grievanceId, string $message): void
{
    db_exec(
        'INSERT INTO notifications (recipient_type, recipient_id, grievance_id, message) VALUES (?, ?, ?, ?)',
        [$type, $recipientId, $grievanceId, substr($message, 0, 255)]
    );
}

function notify_category_staff(string $category, int $grievanceId, string $message): void
{
    db_exec(
        "INSERT INTO notifications (recipient_type, recipient_id, grievance_id, message)
         SELECT 'staff', id, ?, ? FROM users WHERE grievance_type = ? AND status = 1",
        [$grievanceId, substr($message, 0, 255), $category]
    );
}

/** In-app notification for the grievance owner, plus e-mail when enabled by admin AND opted-in by the student. */
function notify_student(array $g, string $message): void
{
    $sid = (int)$g['student_id'];
    notify('student', $sid, (int)$g['id'], $message);
    if (setting('email_notifications', '0') === '1' && mail_configured()) {
        $s = db_row('SELECT email, notify_email, status FROM stud_students WHERE id = ?', [$sid]);
        if ($s && (int)$s['notify_email'] === 1 && (int)$s['status'] === 1) {
            send_mail($s['email'], 'Grievance update: ' . ($g['grievance_ref'] ?? ('#' . $g['id'])), $message . "\n\nLog in to the Grievance Portal to view details.", null, 'student_update');
        }
    }
}

/** Shared handler for the notifications pages (student + staff). */
function notifications_page(string $role, array $user, string $grievancePath): void
{
    if (is_post()) {
        csrf_verify();
        $uid = (int)$user['id'];
        if (post_str('action') === 'mark_all') {
            db_exec('UPDATE notifications SET is_read = 1 WHERE recipient_type = ? AND recipient_id = ?', [$role, $uid]);
            flash('success', 'All notifications marked as read.');
        } elseif (post_str('action') === 'mark_one') {
            db_exec('UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_type = ? AND recipient_id = ?', [int_param($_POST, 'id'), $role, $uid]);
        }
        redirect($role . '/notifications.php');
    }
    $p = paginate((int)db_val('SELECT COUNT(*) FROM notifications WHERE recipient_type = ? AND recipient_id = ?', [$role, (int)$user['id']]), 15, int_param($_GET, 'page'));
    $rows = db_all(
        'SELECT n.*, g.grievance_type AS g_type FROM notifications n LEFT JOIN grievances g ON g.id = n.grievance_id
         WHERE n.recipient_type = ? AND n.recipient_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT ? OFFSET ?',
        [$role, (int)$user['id'], $p['per'], $p['offset']]
    );
    render_header('Notifications', $role, 'notifications', $user);
    echo '<div class="page-head"><h1>Notifications</h1>';
    if ($rows) {
        echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="mark_all"><button class="btn btn-outline btn-sm">Mark all as read</button></form>';
    }
    echo '</div>';
    if (!$rows) {
        echo '<div class="card empty">You have no notifications yet.</div>';
    } else {
        echo '<ul class="notif-list">';
        foreach ($rows as $n) {
            echo '<li class="notif' . ($n['is_read'] ? '' : ' unread') . '"><div class="notif-body"><p>' . e($n['message']) . '</p><small>' . e(fmt_dt($n['created_at'])) . '</small></div><div class="notif-actions">';
            // Only link grievances the recipient can still open (a staff member loses access if it is reassigned).
            if ($n['g_type'] !== null && ($role !== 'staff' || $n['g_type'] === $user['grievance_type'])) {
                echo '<a class="btn btn-sm" href="' . e(url($grievancePath) . '?id=' . (int)$n['grievance_id']) . '">View</a>';
            }
            if (!$n['is_read']) {
                echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="mark_one"><input type="hidden" name="id" value="' . (int)$n['id'] . '"><button class="btn btn-outline btn-sm">Mark read</button></form>';
            }
            echo '</div></li>';
        }
        echo '</ul>' . pagination_html($p, [], $role . '/notifications.php');
    }
    render_footer();
}
