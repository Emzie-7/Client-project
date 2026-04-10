VIP FARM Database Setup

Files in this folder
- database_full_setup.sql

What each file is for
- database_full_setup.sql:
  Use this to create all tables and insert the default login accounts in one import.

How to set up the database in phpMyAdmin
1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin in your browser:
   http://localhost/phpmyadmin
3. Click New.
4. Create a database named:
   broiler_farm
5. Click the broiler_farm database in the left sidebar.
6. Open the Import tab.
7. Click Choose File.
8. Select:
   database_full_setup.sql
9. Click Go.

What this import will do
- Create all required tables.
- Insert the initial admin account.

Initial login account
- Admin
  Email: admin@vipfarm.local
  Password: admin123

Important notes
- Keep the project folder structure unchanged after copying it.
- Make sure the project is placed inside XAMPP htdocs.
- Make sure the database name is exactly:
  broiler_farm
- If the project is moved to another machine, also copy the full project folder, not only the PHP files.
- If Apache uses a virtual host with DocumentRoot set to this project folder, access pages from `http://localhost/...` or the configured domain instead of `http://localhost/Adama_project_file/...`.

Project styling note
- The project uses local CSS files inside the project folder.
- Bootstrap styling will still work offline because bootstrap.min.css is stored locally in the project.



