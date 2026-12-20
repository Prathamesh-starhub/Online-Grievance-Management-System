## Screenshots

<img width="950" height="539" alt="home" src="https://github.com/user-attachments/assets/cba39168-0e88-4d2d-8352-17803d0d9503" />

<img width="948" height="539" alt="Screenshot 2026-12-20 164518" src="https://github.com/user-attachments/assets/955bfd31-c8c5-4416-9b4d-d59330460436" />

<img width="950" height="539" alt="Screenshot 2026-12-20 164658" src="https://github.com/user-attachments/assets/365f9b44-e75b-4f72-8bed-aeb82e9b4392" />

<img width="949" height="539" alt="Screenshot 2026-12-20 170253" src="https://github.com/user-attachments/assets/4f8eb2a2-e79c-4376-9cf6-9f86b13a9ff0" />


# Online Grievance Management System (ICAN)

**Diploma Project** | PHP + MySQL | XAMPP + phpMyAdmin

A web application where students can submit complaints (grievances), staff can solve them, and the administrator can manage the whole system.

## Table of Contents

1. About the Project
2. Objectives
3. Features
4. Technologies Used
5. System Requirements
6. Installation (XAMPP + phpMyAdmin)
7. Create the First Administrator
8. Login Links
9. How to Use
10. Database Tables
11. Folder Structure
12. Security Features
13. E-mail Setup (Optional)
14. Testing
15. Common Problems
16. Limitations
17. Future Scope
18. Conclusion
19. Author

## 1. About the Project

In many colleges, students have to give complaints on paper, and they never know what happened to them.
This project solves that problem. A student submits a grievance online, the correct staff member receives it,
and the student can see the status and replies at any time. The administrator can see all grievances and reports.

The home page has exactly **three logins**: Student, Staff and Administrator.

## 2. Objectives

- To replace paper complaints with an online system
- To send each grievance to the correct department (category)
- To let students track the status of their grievance
- To allow anonymous complaints
- To give the administrator full control and reports
- To keep the data secure

## 3. Features

### Student Module
- Register and log in
- Dashboard showing total, pending, in-progress and resolved grievances
- Submit a grievance (title, category, description, optional file)
- Anonymous submission option
- View own grievances, status, staff replies and history
- Notifications, profile edit and change password

### Staff Module
- Log in with the account created by the administrator
- See only the grievances of the assigned category
- View pending, in-progress and resolved grievances
- Change status and reply to the student
- Add private notes (students cannot see them)
- Dashboard with counts and recent activity

### Administrator Module
- Dashboard with live counts and category-wise table
- View, search and filter all grievances
- Change category, add notes, delete a grievance
- Add, edit, activate and deactivate staff
- View student list
- Summary and reports with charts, download as CSV
- Settings (open/close registration, upload size)
- Send e-mail and view e-mail log

## 4. Technologies Used

| Part | Technology |
|---|---|
| Backend | PHP |
| Database | MySQL / MariaDB (phpMyAdmin) |
| Frontend | HTML, CSS, JavaScript |
| Charts | Chart.js |
| E-mail | PHPMailer |
| Server | XAMPP (Apache) |

## 5. System Requirements

- Windows PC with **XAMPP** installed (PHP 7.4 or higher)
- Web browser (Chrome, Edge or Firefox)
- Internet is **not** required (only for e-mail)

## 6. Installation (XAMPP + phpMyAdmin)

1. Install **XAMPP**.
2. Copy this project folder to `C:\xampp\htdocs\` and name it **ICAN**.
   The file `home.php` must be directly inside `C:\xampp\htdocs\ICAN`.
3. Open **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
4. Open `http://localhost/phpmyadmin` in the browser.
5. Click the **Import** tab, choose the file `database.sql`, and click **Go**.
   The database `onlinegrievancesystem` is created automatically with all tables.
6. Create the first administrator (next section).
7. Open `http://localhost/ICAN/` in the browser.

If your MySQL has a password, copy `.env.example` to `.env` and write it in the `DB_PASS` line.
On default XAMPP no change is needed.

## 7. Create the First Administrator

There is no default admin username or password. You create your own.

**Alternative: command prompt**

1. Open `C:\xampp\htdocs\ICAN` in File Explorer.
2. Click the address bar at the top of the window, type `cmd` and press Enter. A black Command Prompt window opens.
3. Type this and press Enter:

```
C:\xampp\php\php.exe scripts\create_admin.php
```

4. Answer the prompts for username, e-mail and password.

Note: Type this command in Command Prompt, **not** in the browser address bar.
The password must have at least 10 characters with letters and numbers.

**Another way (in the browser)**

1. Copy `.env.example` and rename the copy to `.env`.
2. Open `.env` in Notepad and write: `SETUP_TOKEN=anyRandomText12345` (at least 16 characters).
3. Open `http://localhost/ICAN/setup_admin.php`, enter the token and your admin details.
4. After that, delete the `SETUP_TOKEN` line from `.env`.

## 8. Login Links

| Module | Link |
|---|---|
| Home Page | http://localhost/ICAN/ |
| Student Login | http://localhost/ICAN/student/login.php |
| Staff Login | http://localhost/ICAN/staff/login.php |
| Administrator Login | http://localhost/ICAN/admin/login.php |

- Students create their own account from the **Sign Up** page.
- Staff accounts are created only by the administrator.

## 9. How to Use

1. Log in as **Administrator**.
2. Go to **Staff > Add staff member**. Create one staff member for each category and select the category.
3. Open the site in another browser and register as a **Student**.
4. Submit a grievance.
5. Log in as the **Staff** member of that category. Open the grievance, change the status and write a reply.
6. Log in again as the student and check the new status, reply and notification.
7. As administrator, open **Reports** to see charts and download the CSV file.

Grievance categories: Academic, Infrastructure, Faculty, Administrative, Other.
Status values: Pending, In Progress, Resolved.

## 10. Database Tables

Database name: `onlinegrievancesystem`

| Table | Use |
|---|---|
| admins | Administrator accounts |
| stud_students | Student accounts |
| users | Staff accounts (each has one category) |
| grievances | All grievances (linked to the student by `student_id`) |
| grievance_responses | Replies to students |
| grievance_comments | Private notes for staff and admin |
| grievance_history | Status history of each grievance |
| notifications | Notifications for students and staff |
| email_logs | Record of sent e-mails |
| app_settings | Admin settings |

## 11. Folder Structure

```
ICAN/
  home.php            Home page (3 login cards)
  database.sql        Database file (import in phpMyAdmin)
  setup_admin.php     First admin setup page
  .env.example        Sample settings file
  student/            Student module
  staff/              Staff module
  admin/              Administrator module
  includes/           Common PHP code
  assets/             CSS, JavaScript, images
  storage/uploads/    Uploaded files
  scripts/            create_admin.php
  vendor/             PHPMailer library
  docs/screenshots/   Screenshots for this README
```

## 12. Security Features

- Passwords are stored in hashed form (never as plain text)
- Prepared statements to stop SQL injection
- Separate login sessions for student, staff and administrator
- A student can open only his or her own grievances
- Staff can open only grievances of their own category
- CSRF token on every form
- Only PDF, DOC, DOCX, JPG and PNG files can be uploaded; files are renamed and kept in a protected folder
- Passwords and e-mail settings are kept in the `.env` file, not in the code

## 13. E-mail Setup (Optional)

The project works without e-mail. To use it, copy `.env.example` to `.env` and fill these lines:

```
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_SECURE=tls
SMTP_USER=yourname@gmail.com
SMTP_PASS="your-gmail-app-password"
SMTP_FROM=yourname@gmail.com
```

Use a Gmail **App Password**, not your normal password.
**Never upload your `.env` file or any password to GitHub.**

## 14. Testing

The project was tested with 281 automated checks and all of them passed. These covered:

- Student registration and login (valid and invalid)
- Grievance submission and file upload (valid and harmful files)
- A student trying to open another student's grievance
- Staff trying to open another category's grievance
- Student or staff trying to open admin pages
- Reports compared with database values
- Logout and session expiry
- All links and the database import

Full details are in `TESTING_REPORT.md`.
Testing was done on Linux with PHP 8.3 and MariaDB. Real Gmail sending was not tested.

## 15. Common Problems

| Problem | Solution |
|---|---|
| Cannot connect to database | Start MySQL in XAMPP and import `database.sql` |
| Page not found (404) | Folder must be `C:\xampp\htdocs\ICAN` with `home.php` inside it |
| `ERR_FILE_NOT_FOUND` when running the php command | Run it in Command Prompt, not in the browser |
| "Web setup is disabled" | `.env` is missing or `SETUP_TOKEN` is shorter than 16 characters |
| File upload fails | Use PDF, DOC, DOCX, JPG or PNG and check the file size |
| Forgot admin password | Create a new admin using `scripts\create_admin.php` |
| Blank page | Set `APP_DEBUG=true` in `.env` to see the error, then set it back to `false` |

## 16. Limitations

- No "Forgot Password" option for students and staff
- No limit on wrong login attempts
- E-mail needs an internet connection and an SMTP account
- Works in English only

## 17. Future Scope

- SMS and WhatsApp notifications
- Forgot password with e-mail OTP
- Mobile application
- Multi-language support
- Feedback and rating after a grievance is resolved

## 18. Conclusion

This project replaces paper complaints with a simple online system. Students get a clear way to raise problems
and see the progress, staff handle only their own category, and the administrator gets live reports.
It is built with common tools (PHP, MySQL, XAMPP), so it is easy to install and understand.

