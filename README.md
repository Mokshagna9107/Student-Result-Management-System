# Student Result Management System

A PHP and MySQL web application for managing students, subjects, marks, automatic result processing, result cards, dashboard statistics, topper list, and printable result reports.

## Features

- Admin login, logout, and session management
- Student CRUD with unique roll number, mobile number, email, and department validation
- Subject CRUD with unique subject code and maximum marks
- Marks entry and update with numeric, non-negative, maximum-mark validation
- Automatic total marks, percentage, grade, and pass/fail calculation
- Result card search by roll number
- Dashboard cards for total students, total subjects, pass students, fail students, and average percentage
- Top 5 topper list
- Print-friendly result card
- AJAX roll-number availability check

## Setup

1. Copy this folder into your PHP server root, such as `htdocs/SRMS` in XAMPP.
2. Create/import the database by running `database.sql` in phpMyAdmin or MySQL.
3. Update database credentials in `config/db.php` if your MySQL user is not `root` with an empty password.
4. Start Apache and MySQL.
5. Open `http://localhost/SRMS/`.

## Default Admin

- Username: `admin`
- Password: `admin123`

The SQL file stores the seeded password as plain text for simple import. On the first successful login, the application automatically replaces it with a secure PHP password hash.

## Result Logic

- Total marks are calculated by summing all entered subject marks.
- Percentage is calculated as `(total obtained marks / total maximum marks) * 100`.
- Grades are assigned as:
  - `A`: 80 and above
  - `B`: 70 to 79
  - `C`: 60 to 69
  - `D`: 50 to 59
  - `F`: below 50
- Pass mark per subject is `35`.
- If any subject mark is below `35`, or if a subject mark has not been entered, the result status is `FAIL`.

## Main Files

- `database.sql`: database schema and seed data
- `config/db.php`: database connection
- `login.php`: admin authentication
- `dashboard.php`: dashboard and topper list
- `students.php`: student management
- `subjects.php`: subject management
- `marks.php`: marks entry
- `result.php`: result search and printable result card
