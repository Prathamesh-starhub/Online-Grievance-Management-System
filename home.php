<?php
require_once __DIR__ . '/includes/bootstrap.php';
render_header('Home');
?>
<section class="hero">
    <h1>Online Grievance Management System</h1>
    <p>A transparent, secure channel for students to raise concerns and for the college to resolve them.</p>
</section>

<section class="login-cards" aria-label="Login options">
    <a class="login-card card-student" href="<?= e(url('student/login.php')) ?>">
        <svg viewBox="0 0 64 64" aria-hidden="true"><path d="M32 10 4 24l28 14 22-11v16h4V24z" fill="currentColor"/><path d="M14 36v10c0 5 8 10 18 10s18-5 18-10V36L32 46z" fill="currentColor"/></svg>
        <h2>Student Login</h2>
        <p>Register, submit grievances with documents, and track their progress.</p>
        <span class="btn">Student Login</span>
    </a>
    <a class="login-card card-staff" href="<?= e(url('staff/login.php')) ?>">
        <svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="20" r="11" fill="currentColor"/><path d="M10 56c0-13 9-22 22-22s22 9 22 22z" fill="currentColor"/></svg>
        <h2>Staff Login</h2>
        <p>Review and resolve grievances belonging to your department.</p>
        <span class="btn">Staff Login</span>
    </a>
    <a class="login-card card-admin" href="<?= e(url('admin/login.php')) ?>">
        <svg viewBox="0 0 64 64" aria-hidden="true"><path d="M32 4 8 14v16c0 15 10 26 24 30 14-4 24-15 24-30V14z" fill="currentColor"/><path d="m24 32 6 6 11-12" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <h2>Administrator Login</h2>
        <p>Manage staff, monitor every grievance and generate reports.</p>
        <span class="btn">Administrator Login</span>
    </a>
</section>

<section class="features">
    <h2>How it works</h2>
    <div class="feature-grid">
        <div class="card"><h3>1. Submit</h3><p>Describe the problem, pick a category, attach evidence and optionally stay anonymous to staff.</p></div>
        <div class="card"><h3>2. Review</h3><p>The staff member responsible for that category receives and reviews your grievance.</p></div>
        <div class="card"><h3>3. Track</h3><p>Follow status changes, read responses and see the full history of your grievance.</p></div>
        <div class="card"><h3>4. Resolve</h3><p>Grievances are closed with a recorded resolution, and administrators monitor every department.</p></div>
    </div>
</section>
<?php render_footer();
