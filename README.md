# Library Management System

A PHP and MySQL library management project with circulation, QR attendance, library-card generation, and image-upload pages.

## Requirements

- XAMPP (Apache, MySQL/MariaDB, and PHP with `mysqli` enabled)
- PHP 8.2 has been used to check the project

## Local setup

1. Copy or clone the project into XAMPP's `htdocs` directory, for example `C:\xampp\htdocs\LMS`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Import these SQL files in phpMyAdmin, in any order. Each file creates its database:
   - `databases/LMS.sql`
   - `databases/qrcodedb.sql`
   - `databases/id_card.sql`
4. If your MySQL username or password differs from the XAMPP defaults, update the connection settings in `dbconn.php`, `qr/db_conn.php`, `qr/I/db_conn.php`, `card/dbconn.php`, `card/config.php`, and `qr/card/config.php`.
5. Open [http://localhost/LMS/](http://localhost/LMS/) in your browser.

The database imports intentionally contain no user, student, attendance, or card records. To create the first administrator, replace the example values below with your own local details and run this query in phpMyAdmin:

```sql
INSERT INTO `lms`.`user`
    (`RollNo`, `Name`, `Type`, `Category`, `Department`, `EmailId`, `MobNo`, `Password`)
VALUES
    ('admin', 'Library Administrator', 'Admin', 'admin', 'Administration',
     'admin@example.invalid', 0, 'REPLACE_WITH_A_LOCAL_PASSWORD');
```

This is a legacy project and stores passwords as plain text. Use only for local development; do not reuse real passwords or expose the application to the public internet.

## Uploads

Uploaded images are runtime data and are not included in the repository. The application needs write access to its upload directories, including `card/assets/uploads/`, `qr/card/assets/uploads/`, `qr/I/uploads/`, and `qr/uploads/`.
