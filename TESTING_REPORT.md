# ICAN Grievance Management System - Testing Report

**Result: 281 of 281 automated checks passed, 0 failed.** Run date: 20 Dec 2026. The checks were executed against the packaged ZIP, extracted into a fresh folder and deployed under Apache at `/ICAN/`.

## Test environment

| Item | Value |
|---|---|
| OS / web server | Ubuntu 24.04, Apache 2.4.58 with mod_php (subfolder `/ICAN/`, `AllowOverride All`, like XAMPP) |
| PHP | 8.3.6 (`mysqli`, `fileinfo`, `mbstring`, `zip`) |
| Database | MariaDB 10.11.14, **strict SQL mode**, fresh database per run |
| Method | Python HTTP test harness (real sessions, cookies, CSRF tokens, multipart uploads) comparing every result against SQL; local SMTP server for e-mail; Chromium (Playwright) for UI |

Nothing below is claimed unless it was executed. Static source inspection is labelled as such.

## Required test summary

| Test | Result | Evidence / Notes |
|---|---|---|
| Student registration | Pass (13/13) | Valid/invalid input, weak password, mismatch, duplicate username / e-mail / enrollment, hashed password, redirect to login |
| Student authentication | Pass (8/8) | Valid + invalid login, SQL-injection attempt, session ID regenerated, passwords containing quotes/backslash, no hard-coded name |
| Student grievance submission | Pass (29/29) | Saved with student_id, reference generated; valid PDF/PNG/DOCX/JPG/DOC accepted; 9 hostile uploads rejected; files random-named and not web accessible |
| Student ownership protection | Pass (15/15) | Second student gets 404 for another student's grievance and attachment; internal notes never shown; status tracking |
| Staff authentication | Pass (9/9) | DB-backed login, old hard-coded credentials dead, set_session.php gone, department taken from database not the form |
| Department restrictions | Pass (26/26) | Cross-department view/attachment/status/response/note all refused; admin-only actions refused for staff; reassignment removes access |
| Administrator authentication | Pass (30/30) | First-admin setup (web + CLI) locks itself; login, bcrypt, session regeneration, cookie flags, password change |
| Administrator permissions | Pass (88/88) | Student/staff sessions and replayed cookies cannot reach admin pages; staff CRUD; grievance filters; reports/CSV equal database |
| Database import | Pass (9/9) | Fresh import + re-import in strict SQL mode, 10 tables, 10 foreign keys, no seeded credentials, constraints enforced |
| PHP syntax validation | Pass (2/2) | php -l on every project PHP file; no PHP warnings/notices in the server log during the whole run |
| Navigation links | Pass (14/14) | Exactly 3 cards in order, all targets exist; crawl of every link/form action reachable from each role |

## Browser test (Chromium, real rendering)

| Check | Result |
|---|---|
| Console errors / Content-Security-Policy violations on all visited pages | 0 |
| Homepage login cards | Student Login, Staff Login, Administrator Login |
| Admin login through the real form lands on | admin/dashboard.php |
| Report charts actually drawn on canvas | 4 of 4 |
| Progress bars sized from data | 5 bars, e.g. 67%, 0%, 0% |
| Confirmation dialog before deactivating staff | "Deactivate this staff account? They will be logged out and unable to sign in." |
| Mobile (390 px): no horizontal scrolling | True |
| Mobile: tables become cards, menu toggle opens | True |

## Not tested / limits of this report

* The target platform (Windows XAMPP), PHP 7.4 and MySQL 5.7/8 were **not** available; testing used Linux, PHP 8.3 and MariaDB 10.11. The code uses only features available since PHP 7.3/7.4.
* Real Gmail delivery was **not** tested (no outside network access, and no credentials are shipped). SMTP sending, HTML escaping, failure logging and opt-out were tested against a local SMTP server; STARTTLS/SSL modes follow the same PHPMailer code path but were not exercised.
* HTTPS-only behaviour (the `Secure` cookie flag) was not tested; the code enables it automatically when HTTPS is detected.
* Only Chromium was used for UI tests; no accessibility audit, cross-browser matrix, load or concurrency testing.
* There is no login throttling/lockout and no self-service password reset (documented limitations).
* The security probes (SQL injection, XSS payloads, CSRF, cookie replay, upload attacks, direct file access, IDOR) are targeted automated checks, **not** a substitute for an independent penetration test.
* The test harness resets the database and is deliberately **not** included in the ZIP.

## Manual re-test checklist (after you install)

1. Import `database.sql`, create the first administrator (README section 3), open `/` and confirm three login cards.
1. Administrator: add a staff member for each category; log in as staff in another browser; confirm only that category is visible.
1. Student: register, submit a grievance with a PDF, then confirm staff sees it, changes the status, and the student sees the update + notification.
1. Try opening `/ICAN/.env`, `/ICAN/database.sql` and an uploaded file URL - all must be refused (403).

## Complete list of automated checks

### Database import (5/5)

| # | Check | Result |
|---|---|---|
| 1 | database.sql imports cleanly into a fresh database (strict SQL mode) | Pass |
| 2 | All 8 required tables exist (admins, stud_students, users, grievances, grievance_comments, grievance_responses, notifications, email_logs) | Pass |
| 3 | Foreign keys created (10) incl. grievances.student_id -> stud_students.id | Pass |
| 4 | No administrator or sample credentials seeded by database.sql | Pass |
| 5 | database.sql can be re-imported without errors | Pass |

### PHP syntax (1/1)

| # | Check | Result |
|---|---|---|
| 1 | php -l passes for all 51 project PHP files (vendor excluded) | Pass |

### Homepage (6/6)

| # | Check | Result |
|---|---|---|
| 1 | Exactly three login cards | Pass |
| 2 | Order: Student, Staff, Administrator | Pass |
| 3 | Card links point to the three login pages | Pass |
| 4 | Every card destination returns HTTP 200 | Pass |
| 5 | No Parent Login / fourth login option | Pass |
| 6 | index.php redirects to home.php | Pass |

### Admin setup (9/9)

| # | Check | Result |
|---|---|---|
| 1 | Web setup page available while no admin exists and token configured | Pass |
| 2 | Wrong setup token rejected | Pass |
| 3 | Weak admin password rejected | Pass |
| 4 | First administrator created through web setup | Pass |
| 5 | Admin password stored as bcrypt hash | Pass |
| 6 | Web setup permanently locked once an admin exists | Pass |
| 7 | CLI create_admin.php creates an administrator | Pass |
| 8 | CLI rejects duplicate administrator | Pass |
| 9 | create_admin.php not reachable through the web | Pass |

### Administrator auth (9/9)

| # | Check | Result |
|---|---|---|
| 1 | Invalid admin credentials rejected | Pass |
| 2 | SQL-injection login attempt rejected | Pass |
| 3 | Valid admin login redirects to dashboard | Pass |
| 4 | Session ID regenerated after login (no fixation) | Pass |
| 5 | Session cookie is HttpOnly, SameSite=Lax and scoped to the app path | Pass |
| 6 | Admin uses its own cookie name (ICAN_ADMIN) | Pass |
| 7 | last_login_at recorded | Pass |
| 8 | Admin dashboard opens | Pass |
| 9 | No-cache headers on protected page | Pass |

### Security headers (3/3)

| # | Check | Result |
|---|---|---|
| 1 | Content-Security-Policy present | Pass |
| 2 | X-Frame-Options present | Pass |
| 3 | X-Content-Type-Options present | Pass |

### Admin staff management (10/10)

| # | Check | Result |
|---|---|---|
| 1 | Weak staff password rejected | Pass |
| 2 | Invalid category rejected | Pass |
| 3 | Administrator creates staff (academic) | Pass |
| 4 | Staff password stored hashed | Pass |
| 5 | Administrator creates staff (infrastructure) | Pass |
| 6 | Duplicate staff username rejected | Pass |
| 7 | Duplicate staff e-mail rejected | Pass |
| 8 | Edit staff details (password left blank keeps old hash) | Pass |
| 9 | Staff list shows both members | Pass |
| 10 | Staff list filter by category | Pass |

### Student registration (13/13)

| # | Check | Result |
|---|---|---|
| 1 | Weak password rejected | Pass |
| 2 | Password confirmation mismatch rejected | Pass |
| 3 | Invalid e-mail rejected | Pass |
| 4 | Invalid course/gender rejected | Pass |
| 5 | Registration succeeds and redirects to Student Login | Pass |
| 6 | Success message shown on login page | Pass |
| 7 | Name with apostrophe stored without escaping artefacts | Pass |
| 8 | Student password stored as bcrypt hash | Pass |
| 9 | Duplicate username rejected | Pass |
| 10 | Duplicate e-mail rejected | Pass |
| 11 | Duplicate enrollment number rejected | Pass |
| 12 | Only one student row exists after duplicate attempts | Pass |
| 13 | Second student registers | Pass |

### CSRF (2/2)

| # | Check | Result |
|---|---|---|
| 1 | POST without CSRF token is refused (HTTP 403) and creates nothing | Pass |
| 2 | Staff status POST without token refused (403) | Pass |

### Student authentication (8/8)

| # | Check | Result |
|---|---|---|
| 1 | Invalid student credentials rejected | Pass |
| 2 | SQL-injection login rejected | Pass |
| 3 | Protected page redirects when not logged in | Pass |
| 4 | Login works with quotes/backslash in password (old escape bug fixed) | Pass |
| 5 | Student session ID regenerated after login | Pass |
| 6 | Second student logs in | Pass |
| 7 | Dashboard greets the authenticated student (no hard-coded name) | Pass |
| 8 | Dashboard statistics start at zero | Pass |

### Student grievances (15/15)

| # | Check | Result |
|---|---|---|
| 1 | Too-short title rejected | Pass |
| 2 | Invalid category rejected | Pass |
| 3 | Too-short description rejected | Pass |
| 4 | Nothing saved for invalid submissions | Pass |
| 5 | Grievance with valid PDF attachment submitted | Pass |
| 6 | Grievance stored against the authenticated student_id | Pass |
| 7 | New grievance status is pending; reference generated | Pass |
| 8 | Stored attachment name is random (not the client filename) | Pass |
| 9 | Attachment file exists in protected storage | Pass |
| 10 | Stored file has restrictive permissions (not world-writable/executable) | Pass |
| 11 | Direct web access to uploaded file is blocked | Pass |
| 12 | Owner downloads attachment through authorized endpoint | Pass |
| 13 | Anonymous grievance with PNG submitted | Pass |
| 14 | DOCX attachment accepted (validated by structure) | Pass |
| 15 | Grievances with hostile titles stored verbatim (escaped on output) | Pass |

### Upload security (14/14)

| # | Check | Result |
|---|---|---|
| 1 | Rejected: PHP script upload (.php) | Pass |
| 2 | Rejected: PHP code disguised as .jpg | Pass |
| 3 | Rejected: Executable (.exe) | Pass |
| 4 | Rejected: .phtml extension | Pass |
| 5 | Rejected: .htaccess upload | Pass |
| 6 | Rejected: Text file renamed to .pdf | Pass |
| 7 | Rejected: Zip renamed to .docx (no word/document.xml) | Pass |
| 8 | Rejected: Oversized file (3 MB PDF) | Pass |
| 9 | Rejected: Empty file | Pass |
| 10 | No file stored and no grievance created by rejected uploads | Pass |
| 11 | Double-extension image stored under a random .png name | Pass |
| 12 | Valid JPG attachment accepted (upper-case extension) | Pass |
| 13 | JPG downloads with image/jpeg content type | Pass |
| 14 | Valid legacy .doc (OLE) attachment accepted | Pass |

### Student ownership (10/10)

| # | Check | Result |
|---|---|---|
| 1 | My Grievances lists only own grievances | Pass |
| 2 | Second student sees only their own list | Pass |
| 3 | Another student cannot open someone's grievance (404) | Pass |
| 4 | Another student cannot download someone's attachment (404) | Pass |
| 5 | Owner-only: first student cannot open second student's grievance | Pass |
| 6 | SQL-injection in id parameter rejected | Pass |
| 7 | SQL-injection in search/filter is harmless | Pass |
| 8 | Owner can open grievance details | Pass |
| 9 | Status filter works (none resolved yet) | Pass |
| 10 | Dashboard totals reflect database (alice: 3 pending) | Pass |

### Staff authentication (9/9)

| # | Check | Result |
|---|---|---|
| 1 | Invalid staff credentials rejected | Pass |
| 2 | Old hard-coded credentials (manager/manager123) no longer work | Pass |
| 3 | Staff dashboard requires login | Pass |
| 4 | Staff login succeeds (extra category/role form fields ignored) | Pass |
| 5 | Second staff (infrastructure) logs in | Pass |
| 6 | Department comes from the database, not the form (shows Academic) | Pass |
| 7 | Dashboard counts = academic grievances only (g1,g3,g5 pending) | Pass |
| 8 | set_session.php bypass endpoint does not exist | Pass |
| 9 | Staff received in-app notifications for new academic grievances | Pass |

### Staff department restrictions (13/13)

| # | Check | Result |
|---|---|---|
| 1 | List contains only own-category grievances | Pass |
| 2 | Anonymous submitter identity hidden from staff list (row masked) | Pass |
| 3 | Anonymous grievance detail hides identity | Pass |
| 4 | Non-anonymous detail shows submitter to staff | Pass |
| 5 | Other category (infrastructure) grievance not viewable by academic staff (404) | Pass |
| 6 | Other category (faculty) grievance not viewable by academic staff (404) | Pass |
| 7 | Other category (other) grievance not viewable by academic staff (404) | Pass |
| 8 | Other department's attachment not downloadable (404) | Pass |
| 9 | Cross-department POST update_status refused (404) | Pass |
| 10 | Cross-department POST add_response refused (404) | Pass |
| 11 | Cross-department POST add_note refused (404) | Pass |
| 12 | Other department data unchanged after attack attempts | Pass |
| 13 | Infrastructure staff CAN open infrastructure grievance | Pass |

### Staff grievance management (13/13)

| # | Check | Result |
|---|---|---|
| 1 | Invalid status value refused | Pass |
| 2 | Staff changes status to in_progress | Pass |
| 3 | Status change recorded in history | Pass |
| 4 | Optional status message stored as response | Pass |
| 5 | Staff adds a public response | Pass |
| 6 | Staff adds an internal note | Pass |
| 7 | Staff sees responses, notes and history | Pass |
| 8 | Staff resolves grievance; resolved_at set | Pass |
| 9 | Re-opening clears resolved_at | Pass |
| 10 | Dashboard statistics match database after updates | Pass |
| 11 | Resolved list filter | Pass |
| 12 | In-progress list filter | Pass |
| 13 | Search wildcard characters are escaped | Pass |

### Student status tracking (5/5)

| # | Check | Result |
|---|---|---|
| 1 | Student sees updated status, staff responses and history | Pass |
| 2 | Internal staff notes NEVER visible to student | Pass |
| 3 | Student received notifications about updates | Pass |
| 4 | Student dashboard reflects status change | Pass |
| 5 | Mark all notifications as read | Pass |

### Admin grievance administration (20/20)

| # | Check | Result |
|---|---|---|
| 1 | Admin sees ALL grievances across departments | Pass |
| 2 | Filter by category matches database | Pass |
| 3 | Filter by status matches database | Pass |
| 4 | Combined category+status filter matches database | Pass |
| 5 | Search by student name (admin sees anonymous identities too) | Pass |
| 6 | Search by reference number | Pass |
| 7 | SQL-injection in admin filters is harmless | Pass |
| 8 | Admin detail shows submitter identity even when anonymous to staff | Pass |
| 9 | Admin sees staff responses, internal notes and history | Pass |
| 10 | Admin can download any attachment | Pass |
| 11 | Admin changes status; history records administrator | Pass |
| 12 | Admin adds internal note | Pass |
| 13 | Admin reassigns grievance to another category | Pass |
| 14 | Newly assigned department staff can now open it; staff were notified | Pass |
| 15 | After reassigning away, former department loses access (404) | Pass |
| 16 | Invalid reassign category refused | Pass |
| 17 | Pre-delete: file exists | Pass |
| 18 | Admin deletes grievance: row, history and attachment file removed | Pass |
| 19 | Staff cannot perform admin-only "delete" action | Pass |
| 20 | Staff cannot perform admin-only "reassign" action | Pass |

### Admin dashboard & reports (18/18)

| # | Check | Result |
|---|---|---|
| 1 | Dashboard grievance totals equal database | Pass |
| 2 | Dashboard shows student and staff counts from database | Pass |
| 3 | Category-wise statistics table equals database for every category | Pass |
| 4 | Report totals equal database (no filter) | Pass |
| 5 | Report with category+status filter equals database | Pass |
| 6 | Date filter (today..today) includes today's grievances | Pass |
| 7 | Date filter for an empty range reports zero | Pass |
| 8 | Invalid filter values are ignored safely | Pass |
| 9 | Chart datasets are built from real records (category counts) | Pass |
| 10 | Chart datasets: status counts | Pass |
| 11 | Chart.js is bundled locally and loads | Pass |
| 12 | CSV export contains one row per grievance | Pass |
| 13 | CSV neutralises spreadsheet formulas (=1+1 → '=1+1) | Pass |
| 14 | CSV masks anonymous submitters | Pass |
| 15 | Filtered CSV matches filtered database count | Pass |
| 16 | All-time summary page equals database | Pass |
| 17 | Resolution-rate figure is calculated from database | Pass |
| 18 | Staff and students cannot download the CSV report | Pass |

### Admin members & accounts (9/9)

| # | Check | Result |
|---|---|---|
| 1 | Admin deactivates a staff account | Pass |
| 2 | Existing session of deactivated staff is rejected immediately | Pass |
| 3 | Deactivated staff cannot log in | Pass |
| 4 | Re-activated staff can log in again | Pass |
| 5 | Student list shows registered students | Pass |
| 6 | Admin deactivates a student | Pass |
| 7 | Deactivated student session is rejected immediately | Pass |
| 8 | Deactivated student cannot log in | Pass |
| 9 | Re-activated student logs in again | Pass |

### Admin settings (12/12)

| # | Check | Result |
|---|---|---|
| 1 | Invalid upload limit rejected | Pass |
| 2 | Invalid contact e-mail rejected | Pass |
| 3 | Settings persisted in database | Pass |
| 4 | Registration can be closed by the administrator | Pass |
| 5 | POST to closed registration creates no account | Pass |
| 6 | Configured max attachment size (1 MB) is enforced | Pass |
| 7 | Registration re-opened | Pass |
| 8 | Password change needs the correct current password | Pass |
| 9 | Weak new admin password rejected | Pass |
| 10 | Admin password changed | Pass |
| 11 | Old admin password no longer works | Pass |
| 12 | New admin password works | Pass |

### E-mail (13/13)

| # | Check | Result |
|---|---|---|
| 1 | Unconfigured SMTP shows a clear message and disables sending | Pass |
| 2 | Sending without configuration is refused gracefully (no crash, nothing logged) | Pass |
| 3 | Application still fully works without any e-mail configuration | Pass |
| 4 | Configured SMTP detected (send button enabled) | Pass |
| 5 | Admin e-mail delivered through SMTP | Pass |
| 6 | Message body is HTML-escaped before sending | Pass |
| 7 | Bulk e-mail to all active staff | Pass |
| 8 | Header-injection attempt in subject rejected | Pass |
| 9 | Student e-mail notification sent on status change (enabled + opted in) | Pass |
| 10 | No e-mail for students who opted out | Pass |
| 11 | SMTP failure is reported gracefully and logged as failed | Pass |
| 12 | Status update succeeds even when the mail server is unreachable | Pass |
| 13 | No SMTP password is stored in application source/database | Pass |

### Session isolation (19/19)

| # | Check | Result |
|---|---|---|
| 1 | Student session cannot open the administrator dashboard | Pass |
| 2 | Student session cannot open admin staff management | Pass |
| 3 | Student session cannot open the staff dashboard | Pass |
| 4 | Staff session cannot open the administrator dashboard | Pass |
| 5 | Staff session cannot open the student dashboard | Pass |
| 6 | Administrator session cannot be used as a student | Pass |
| 7 | Student cannot create staff by POSTing to the admin endpoint | Pass |
| 8 | Staff cannot create staff by POSTing to the admin endpoint | Pass |
| 9 | Replaying a student session ID as the admin cookie is refused | Pass |
| 10 | Replaying a student session ID as the staff cookie is refused | Pass |
| 11 | Replaying a staff session ID as the admin cookie is refused | Pass |
| 12 | Replaying a staff session ID as the student cookie is refused | Pass |
| 13 | Replaying a administrator session ID as the staff cookie is refused | Pass |
| 14 | Replaying a administrator session ID as the student cookie is refused | Pass |
| 15 | Forged/unknown session ID is refused | Pass |
| 16 | Three roles hold independent sessions at the same time | Pass |
| 17 | Idle session expires after the timeout | Pass |
| 18 | Login page explains the expiry | Pass |
| 19 | Login message parameter is whitelisted (no reflected text) | Pass |

### Logout (8/8)

| # | Check | Result |
|---|---|---|
| 1 | GET request to logout does not log the user out (CSRF-safe) | Pass |
| 2 | Student logout (POST + token) redirects to login | Pass |
| 3 | Logout expires the session cookie | Pass |
| 4 | Protected student page cannot be reopened after logout | Pass |
| 5 | Old session ID is dead after logout (replay refused) | Pass |
| 6 | Other protected student pages redirect after logout | Pass |
| 7 | Staff logout | Pass |
| 8 | Administrator logout | Pass |

### Navigation & links (8/8)

| # | Check | Result |
|---|---|---|
| 1 | Every reachable student link/form target resolves (crawled 10 URLs, 2 downloads) | Pass |
| 2 | Every reachable staff link/form target resolves (crawled 12 URLs, 2 downloads) | Pass |
| 3 | Every reachable administrator link/form target resolves (crawled 26 URLs, 4 downloads) | Pass |
| 4 | Public page home.php loads | Pass |
| 5 | Public page student/login.php loads | Pass |
| 6 | Public page student/signup.php loads | Pass |
| 7 | Public page staff/login.php loads | Pass |
| 8 | Public page admin/login.php loads | Pass |

### Deployment hardening (14/14)

| # | Check | Result |
|---|---|---|
| 1 | /.env is not downloadable | Pass |
| 2 | /.env.example is not downloadable | Pass |
| 3 | /.gitignore is not downloadable | Pass |
| 4 | /README.md is not downloadable | Pass |
| 5 | /TESTING_REPORT.md is not downloadable | Pass |
| 6 | /database.sql is not downloadable | Pass |
| 7 | /composer.json is not downloadable | Pass |
| 8 | /includes/db.php is not downloadable | Pass |
| 9 | /includes/bootstrap.php is not downloadable | Pass |
| 10 | /vendor/autoload.php is not downloadable | Pass |
| 11 | /storage/ is not downloadable | Pass |
| 12 | /storage/uploads/ is not downloadable | Pass |
| 13 | /scripts/create_admin.php is not downloadable | Pass |
| 14 | Directory listing disabled | Pass |

### Database integrity (4/4)

| # | Check | Result |
|---|---|---|
| 1 | All stored passwords (admins, staff, students) are bcrypt hashes | Pass |
| 2 | Every grievance has an owner (student_id), a reference and a submission history row | Pass |
| 3 | Foreign key blocks a grievance for a non-existent student | Pass |
| 4 | Status ENUM rejects values outside pending/in_progress/resolved | Pass |

### Static security scan (10/10)

| # | Check | Result |
|---|---|---|
| 1 | The leaked Gmail app password does not appear anywhere in the new project | Pass |
| 2 | No hard-coded sample credentials in project source | Pass |
| 3 | No session-forging endpoint in project source | Pass |
| 4 | No manual escaping in project source | Pass |
| 5 | No extract()/eval() in project source | Pass |
| 6 | No browser-side auth state in project source | Pass |
| 7 | No raw (non-prepared) SQL execution except the fixed time-zone statement | Pass |
| 8 | No user input concatenated into SQL strings | Pass |
| 9 | SMTP password is only read from the environment | Pass |
| 10 | No personal documents / debug files in project tree | Pass |

### Runtime health (1/1)

| # | Check | Result |
|---|---|---|
| 1 | No PHP warnings, notices, deprecations or fatal errors logged during the whole test run | Pass |
