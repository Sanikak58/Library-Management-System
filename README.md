# 📚 Library Management System

A web-based Library Management System developed using **PHP, MySQL, HTML, CSS, and JavaScript** to support library operations, book circulation, QR attendance, library card generation, and image uploads.

## 📌 Project Overview

The Library Management System is designed to help manage library-related activities through a web application. It includes separate sections for administration, students, staff, and librarians.

The project also includes QR-based attendance functionality, library card generation, and image-upload features.

## ✨ Key Features

- **Admin Management:** Administrative pages for managing library operations.
- **Book Management:** Book-related operations and stock management.
- **Book Circulation:** Book issue, return, and renewal functionality.
- **Student Management:** Student-related management pages.
- **Staff Management:** Staff-related management pages.
- **QR Attendance:** QR-code-based attendance functionality.
- **Library Card Generation:** Library card creation functionality.
- **Image Upload:** Image-upload functionality.
- **Database Management:** MySQL database integration.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| MySQL / MariaDB | Database management |
| HTML5 | Page structure |
| CSS3 | Styling |
| JavaScript | Frontend functionality |
| Bootstrap | UI components |
| XAMPP | Local development environment |

## 📂 Project Structure

```text
Library-Management-System/
│
├── admin/          # Admin module
├── student/        # Student module
├── staff/          # Staff module
├── librarian/      # Librarian module
├── card/           # Library card functionality
├── qr/             # QR-related functionality
├── databases/      # SQL database files
├── css/            # Stylesheets
├── images/         # Image resources
├── Private/        # Additional PHP files
│
├── index.php       # Main entry point
├── dbconn.php      # Database connection
├── README.md
└── .gitignore
```

## ⚙️ Requirements

Before running the project, install:

- XAMPP
- Apache server
- MySQL or MariaDB
- PHP with `mysqli` extension
- A web browser

The project README specifies PHP 8.2 as the version used to check the project.

## 🚀 Installation and Setup

### Step 1: Clone the Repository

```bash
git clone https://github.com/Sanikak58/Library-Management-System.git
```

### Step 2: Move the Project

Copy the project folder into your XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\LMS
```

### Step 3: Start XAMPP

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.

### Step 4: Import the Databases

1. Open `http://localhost/phpmyadmin/`.
2. Import the following SQL files:

   - `databases/LMS.sql`
   - `databases/qrcodedb.sql`
   - `databases/id_card.sql`

Each SQL file creates its respective database.

### Step 5: Configure Database Connections

Check and configure the database connection settings in:

- `dbconn.php`
- `qr/db_conn.php`
- `qr/I/db_conn.php`
- `card/dbconn.php`
- `card/config.php`
- `qr/card/config.php`

Use the credentials configured in your local MySQL environment.

### Step 6: Run the Application

Open your browser and visit:

```text
http://localhost/LMS/
```

## 🗄️ Database Information

The project uses three databases:

- `lms`
- `qrcodedb`
- `id_card`

The included SQL exports contain database structures without actual student, user, attendance, or card records.

Refer to the database files for the table definitions.

## 🔐 Security Notes

- The application uses legacy password storage and stores passwords as plain text.
- Use this project only in a local development environment unless its authentication and security mechanisms have been upgraded.
- Never use real passwords or expose sensitive credentials.
- Configure database credentials securely before deployment.
- Do not upload real user or student information.

## 👨‍💻 Developer

**Sanika Kadvekar**

GitHub: [Sanikak58](https://github.com/Sanikak58)

## 📄 Project Information

This project was developed as a web-based Library Management System using PHP and MySQL.

For setup and development, refer to the instructions provided above.


## 📸 Project Screenshots

### 1. Login Page
![Login Page](screenshots/login.png)

### 2. Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

### 3. Book Management
![Book Management](screenshots/book-management.png)

### 5. QR Attendance
![QR Attendance](screenshots/qr-attendance.png)


