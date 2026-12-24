## Screenshots

<img width="950" height="539" alt="home" src="https://github.com/user-attachments/assets/cba39168-0e88-4d2d-8352-17803d0d9503" />

<img width="948" height="539" alt="Screenshot 2026-12-20 164518" src="https://github.com/user-attachments/assets/955bfd31-c8c5-4416-9b4d-d59330460436" />

<img width="950" height="539" alt="Screenshot 2026-12-20 164658" src="https://github.com/user-attachments/assets/365f9b44-e75b-4f72-8bed-aeb82e9b4392" />

<img width="949" height="539" alt="Screenshot 2026-12-20 170253" src="https://github.com/user-attachments/assets/4f8eb2a2-e79c-4376-9cf6-9f86b13a9ff0" />

# Online Grievance Management System (ICAN)

A web application where students submit complaints (grievances), staff solve them, and the administrator manages everything.
Diploma project built with **PHP, MySQL, HTML, CSS and JavaScript** on **XAMPP** and **phpMyAdmin**.


## Features

- **Student:** register, log in, submit a grievance with an optional file, submit anonymously, track status and replies
- **Staff:** see only the grievances of their own category, change status, reply to students
- **Administrator:** view all grievances, manage staff, see reports and charts, download CSV

## Technologies Used

PHP, MySQL (phpMyAdmin), HTML, CSS, JavaScript, Chart.js, PHPMailer, XAMPP

## Installation

1. Install **XAMPP**.
2. Copy this project to `C:\xampp\htdocs\` and name the folder **ICAN**
   (`home.php` must be directly inside it).
3. Open XAMPP Control Panel and start **Apache** and **MySQL**.
4. Open `http://localhost/phpmyadmin`, click **Import**, choose `database.sql`, and click **Go**.
5. Create the first administrator (see below).
6. Open `http://localhost/ICAN/` in the browser.

## Create the First Administrator

There is no default username or password. You create your own.

**Alternative: command prompt**

1. Open `C:\xampp\htdocs\ICAN` in File Explorer.
2. Click the address bar at the top of the window, type `cmd` and press Enter. A black Command Prompt window opens.
3. Type this and press Enter:

```
C:\xampp\php\php.exe scripts\create_admin.php
```

4. Answer the prompts for username, e-mail and password.

Note: Type this command in Command Prompt, not in the browser address bar.
The password must have at least 10 characters with letters and numbers.

## Login Links

| Module | Link |
|---|---|
| Student Login | http://localhost/ICAN/student/login.php |
| Staff Login | http://localhost/ICAN/staff/login.php |
| Administrator Login | http://localhost/ICAN/admin/login.php |

Students register themselves. Staff accounts are created by the administrator (Staff > Add staff member).

## Project Structure

```
ICAN/
  home.php          Home page
  database.sql      Database file
  student/          Student module
  staff/            Staff module
  admin/            Administrator module
  includes/         Common PHP code
  assets/           CSS, JavaScript, images
  storage/uploads/  Uploaded files
  scripts/          create_admin.php
```

## Security

- Passwords are stored in hashed form
- Prepared statements stop SQL injection
- Separate login for student, staff and admin
- Safe file upload checks
- Do not upload your `.env` file or passwords to GitHub

## Use of AI Tool

This project was developed with the help of an AI tool (Claude by Anthropic) for code generation, debugging and documentation.
The author tested the project and is responsible for the final submission.