<?php
/* Shared page chrome: header, role navigation, flash messages, footer. */

function nav_items(string $role): array
{
    switch ($role) {
        case 'student':
            return [
                ['dashboard', 'Dashboard', 'student/dashboard.php'],
                ['new', 'New Grievance', 'student/create_grievance.php'],
                ['mine', 'My Grievances', 'student/my_grievances.php'],
                ['notifications', 'Notifications', 'student/notifications.php'],
                ['profile', 'Profile', 'student/profile.php'],
                ['settings', 'Settings', 'student/settings.php'],
            ];
        case 'staff':
            return [
                ['dashboard', 'Dashboard', 'staff/dashboard.php'],
                ['pending', 'Pending', 'staff/grievances.php?status=pending'],
                ['in_progress', 'In Progress', 'staff/grievances.php?status=in_progress'],
                ['resolved', 'Resolved', 'staff/grievances.php?status=resolved'],
                ['history', 'History', 'staff/grievances.php'],
                ['notifications', 'Notifications', 'staff/notifications.php'],
                ['account', 'Account', 'staff/account.php'],
            ];
        case 'admin':
            return [
                ['dashboard', 'Dashboard', 'admin/dashboard.php'],
                ['grievances', 'Grievances', 'admin/grievances.php'],
                ['staff', 'Staff', 'admin/staff.php'],
                ['students', 'Students', 'admin/students.php'],
                ['summary', 'Summary', 'admin/summary.php'],
                ['reports', 'Reports', 'admin/reports.php'],
                ['email', 'Email', 'admin/email.php'],
                ['settings', 'Settings', 'admin/settings.php'],
            ];
    }
    return [];
}

function render_header(string $title, ?string $role = null, string $active = '', ?array $user = null): void
{
    $portal = $role ? ROLE_CONFIG[$role]['label'] . ' Portal' : 'Grievance Portal';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' | ICAN Grievance Portal</title>'
        . '<link rel="icon" href="' . e(asset('img/logo.jpg')) . '">'
        . '<link rel="stylesheet" href="' . e(asset('css/app.css')) . '"></head>';
    echo '<body class="' . ($role ? 'role-' . e($role) : 'role-public') . '">';
    ?>
    <header class="site-header">
        <img class="site-logo" src="<?= e(asset('img/logo.jpg')) ?>" alt="CSMSS Logo">
        <div class="site-title">
            <h2>Chhatrapati Shahu Maharaj Shikshan Sanstha's</h2>
            <h1>COLLEGE OF POLYTECHNIC</h1>
            <p>Kanchanwadi, Paithan Road, Chhatrapati Sambhajinagar, Maharashtra, India - 431011</p>
            <p>[Approved by AICTE &amp; DTE (Govt. of Maharashtra), Affiliated to MSBTE Mumbai.]</p>
        </div>
        <div class="site-codes"><p>DTE Code: 2176</p><p>MSBTE Code: 1152</p></div>
    </header>
    <nav class="navbar" aria-label="Main">
        <a class="brand" href="<?= e(url($role ? ROLE_CONFIG[$role]['home'] : 'home.php')) ?>"><?= e($portal) ?></a>
        <button type="button" class="nav-toggle" aria-label="Toggle menu" aria-expanded="false">&#9776;</button>
        <ul class="nav-links">
            <?php if ($role === null): ?>
                <li><a href="<?= e(url('home.php')) ?>">Home</a></li>
            <?php else:
                $unread = 0;
                if ($user && in_array($role, ['student', 'staff'], true)) {
                    $unread = (int)db_val("SELECT COUNT(*) FROM notifications WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0", [$role, (int)$user['id']]);
                }
                foreach (nav_items($role) as [$key, $label, $path]): ?>
                    <li><a href="<?= e(url($path)) ?>"<?= $key === $active ? ' aria-current="page" class="active"' : '' ?>><?= e($label) ?><?php if ($key === 'notifications' && $unread > 0): ?> <span class="count-badge"><?= $unread ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
        <?php if ($role !== null && $user): ?>
            <div class="nav-user">
                <span class="nav-user-name"><?= e($user['display_name'] ?? '') ?></span>
                <form method="post" action="<?= e(url($role . '/logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-light btn-sm">Logout</button>
                </form>
            </div>
        <?php endif; ?>
    </nav>
    <main class="container">
    <?php
    foreach (consume_flash() as $f) {
        $cls = in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
        echo '<div class="alert alert-' . $cls . '" role="alert">' . e($f['message']) . '</div>';
    }
}

function render_footer(array $scripts = []): void
{
    $links = [
        ['https://msbte.ac.in/', 'msbte.jpg', 'MSBTE'],
        ['https://dtemaharashtra.gov.in/', 'dte.jpg', 'DTE Maharashtra'],
        ['https://www.aicte-india.org/', 'aicte.png', 'AICTE'],
        ['https://www.india.gov.in/', 'india.gov.in.png', 'India.gov.in'],
        ['https://www.education.gov.in/', 'mhrd.jpg', 'Ministry of Education'],
        ['https://www.maharashtra.gov.in/', 'maharastra.gov.in.png', 'Maharashtra Govt.'],
        ['https://mahadbt.maharashtra.gov.in/', 'mahaeschol.jpg', 'MahaDBT'],
    ];
    echo '</main><footer class="site-footer"><h3>Important Links</h3><div class="footer-links">';
    foreach ($links as [$href, $img, $alt]) {
        echo '<a href="' . e($href) . '" target="_blank" rel="noopener noreferrer"><img src="' . e(asset('img/' . $img)) . '" alt="' . e($alt) . '"></a>';
    }
    echo '</div><p class="copy">&copy; ' . date('Y') . ' CSMSS Polytechnic Grievance Portal. All rights reserved.</p></footer>';
    foreach ($scripts as $s) {
        echo '<script src="' . e(asset('js/' . $s)) . '"></script>';
    }
    echo '<script src="' . e(asset('js/app.js')) . '"></script></body></html>';
}
