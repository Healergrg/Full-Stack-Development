# Gurung Academy – Week 4

Student learning platform connected to a MySQL database with PHP (PDO).

## Features
- Courses and announcements loaded from the database
- Add, edit and delete courses (CRUD)
- Secure image upload (type check, 2 MB limit, random file names)
- Search by title, filter by level, and pagination

## Files
- `connect.php` – database connection (PDO)
- `index.php` – loads data, search, filter, pagination
- `add.php`, `edit.php`, `delete.php` – CRUD pages
- `header.php`, `main.php`, `footer.php` – page parts

Note: `config.php` (database password) is not uploaded to GitHub.