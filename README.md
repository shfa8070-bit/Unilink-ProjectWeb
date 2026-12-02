# UniLink

UniLink is a student web platform for browsing university study groups, joining groups, and sharing academic resources. It is a course project for Web Programming.

## Features

- Browse universities, colleges, levels, and study groups without signing in.
- Register, sign in, and sign out using database-backed accounts.
- Create, edit, and delete study groups according to user permissions.
- Verify a university email address through a simulated OTP before accessing a group invitation link.
- Publish academic resources and download available PDF materials.
- Manage students, groups, and shared resources through an admin dashboard.

## Technologies

HTML, CSS, JavaScript, PHP, and MySQL/MariaDB.

## How to run the project locally

1. Install XAMPP or WampServer.
2. Copy the `unilink` folder into `C:\xampp\htdocs` (XAMPP) or the WampServer `www` folder (for example, `C:\wamp64\www`).
3. Start Apache and MySQL/MariaDB.
4. Open [phpMyAdmin](http://localhost/phpmyadmin/).
5. Select **Import** and import `unilink_db.sql` to create the database with the sample data. Alternatively, import `database.sql` to start with an empty database. Use only one of these files on a fresh installation. If an existing `unilink_db` contains tables, back it up before replacing it; the sample-data dump is intended for a fresh database.
6. Check the database connection settings in `config.php` if necessary. The defaults are host `localhost`, user `root`, an empty password, and database `unilink_db`.
7. Open [UniLink](http://localhost/unilink/index.html) in your browser. Do not use Live Server to run the PHP application.

## Database files

| File | Description |
| --- | --- |
| `database.sql` | Creates the database and empty tables. |
| `unilink_db.sql` | Creates the database and restores the sample accounts, groups, shares, and verification records. |

## Notes

- The university email verification is a demonstration: the OTP appears on screen rather than being sent by email.
- The PDF download feature uses prepared files in `resources/`. The expected names are `chapter4-html.pdf`, `chapter5-css.pdf`, and `chapter8-php.pdf`. Add the original course files if they are not included, provided you have permission to share them.
- Sample invitation links are for testing only. Use demo credentials provided by the project team, or create a new student account.
- The admin role is stored as `leader` in the `users` table. The admin dashboard is available at `http://localhost/unilink/admin.html` to authorized admin accounts.
- Local databases on different computers are independent. GitHub stores the project files and SQL export, not a live shared database.
