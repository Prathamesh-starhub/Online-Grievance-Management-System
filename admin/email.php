<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$configured = mail_configured();
$errors = [];
$v = ['audience' => 'custom', 'to' => '', 'subject' => '', 'message' => ''];

if (is_post()) {
    csrf_verify();
    $v['audience'] = post_str('audience');
    $v['to'] = post_str('to');
    $v['subject'] = post_str('subject');
    $v['message'] = post_str('message');
    if (!$configured) {
        $errors[] = 'E-mail is not configured. Set the SMTP_* values in the .env file first.';
    }
    if (!in_array($v['audience'], ['custom', 'staff', 'students'], true)) {
        $errors[] = 'Invalid audience.';
    }
    if ($v['audience'] === 'custom' && !valid_email_addr($v['to'])) {
        $errors[] = 'Enter a valid recipient e-mail address.';
    }
    if (str_len($v['subject']) < 3 || str_len($v['subject']) > 200 || preg_match('/[\r\n]/', $v['subject'])) {
        $errors[] = 'Subject must be 3-200 characters on a single line.';
    }
    if (str_len($v['message']) < 5 || str_len($v['message']) > 5000) {
        $errors[] = 'Message must be between 5 and 5000 characters.';
    }
    if (!$errors) {
        if ($v['audience'] === 'custom') {
            $targets = [$v['to']];
        } elseif ($v['audience'] === 'staff') {
            $targets = array_column(db_all('SELECT email FROM users WHERE status = 1 ORDER BY id LIMIT 200'), 'email');
        } else {
            $targets = array_column(db_all('SELECT email FROM stud_students WHERE status = 1 ORDER BY id LIMIT 200'), 'email');
        }
        if (!$targets) {
            $errors[] = 'There are no active recipients for that audience.';
        } else {
            $ok = 0;
            $fail = 0;
            $lastErr = '';
            foreach ($targets as $t) {
                [$sent, $msg] = send_mail($t, $v['subject'], $v['message'], (int)$user['id'], 'manual');
                if ($sent) {
                    $ok++;
                } else {
                    $fail++;
                    $lastErr = $msg;
                }
            }
            flash($fail === 0 ? 'success' : ($ok > 0 ? 'warning' : 'error'), "E-mails sent: $ok, failed: $fail." . ($fail ? ' ' . $lastErr : ''));
            redirect('admin/email.php');
        }
    }
}
$logs = db_all('SELECT * FROM email_logs ORDER BY sent_at DESC, id DESC LIMIT 25');
render_header('E-mail', 'admin', 'email', $user);
?>
<div class="page-head"><h1>E-mail</h1></div>
<?php if (!$configured): ?>
    <div class="alert alert-warning"><strong>E-mail is not configured.</strong> Copy <code>.env.example</code> to <code>.env</code> and fill in the <code>SMTP_*</code> values (for Gmail use an App Password). The rest of the portal works without it.</div>
<?php endif; ?>
<div class="two-col">
<section class="card">
    <h2>Send a message</h2>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" data-confirm="Send this e-mail now?">
        <?= csrf_field() ?>
        <label>Send to<select name="audience">
            <option value="custom"<?= selected($v['audience'], 'custom') ?>>A specific e-mail address</option>
            <option value="staff"<?= selected($v['audience'], 'staff') ?>>All active staff</option>
            <option value="students"<?= selected($v['audience'], 'students') ?>>All active students (max 200)</option></select></label>
        <label>Recipient address (for a specific address)<input type="email" name="to" value="<?= e($v['to']) ?>" maxlength="100"></label>
        <label>Subject<input type="text" name="subject" value="<?= e($v['subject']) ?>" maxlength="200" required></label>
        <label>Message<textarea name="message" rows="6" maxlength="5000" required><?= e($v['message']) ?></textarea></label>
        <button class="btn" type="submit"<?= $configured ? '' : ' disabled' ?>>Send e-mail</button>
    </form>
</section>
<section class="card">
    <h2>Recent e-mail log</h2>
    <?php if (!$logs): ?><p class="muted">Nothing has been sent yet.</p><?php else: ?>
    <div class="table-wrap"><table class="responsive"><thead><tr><th>When</th><th>To</th><th>Subject</th><th>Result</th></tr></thead><tbody>
        <?php foreach ($logs as $l): ?>
            <tr><td data-label="When"><?= e(fmt_dt($l['sent_at'])) ?></td><td data-label="To"><?= e($l['recipient_email']) ?></td><td data-label="Subject"><?= e($l['subject']) ?></td>
                <td data-label="Result"><?= $l['status'] === 'success' ? '<span class="badge badge-resolved">Sent</span>' : '<span class="badge badge-off" title="' . e($l['error_message']) . '">Failed</span>' ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
</div>
<?php render_footer();
