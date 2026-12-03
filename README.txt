SOAMS - XAMPP + NEW DATABASE SETUP

This package uses the PHP pages you uploaded and connects them to a NEW database named soams_fresh.
It does not delete or modify the previous database named soams.

1. Extract this folder into C:\xampp\htdocs\
   The final path should be C:\xampp\htdocs\SOAMS_XAMPP_NEW\index.php

2. Open XAMPP Control Panel as Administrator.
   Start Apache and MySQL. Both must show Running/green.

3. Open http://localhost/phpmyadmin/
   Click Import, choose SOAMS_XAMPP_NEW\database.sql, then click Go.
   Confirm that the database soams_fresh and its three tables exist.

4. Open includes\config.php.
   Default XAMPP values are host=localhost, database=soams_fresh, user=root, password blank.
   If your MySQL root account has a password, set DB_PASS to that password.

5. Test the database:
   http://localhost/SOAMS_XAMPP_NEW/test_connection.php

6. Open the website:
   http://localhost/SOAMS_XAMPP_NEW/

IMPORTANT:
- Apache and MySQL must be running before localhost can work.
- If Apache/MySQL will not start, fix the XAMPP service/port issue first.
- The login form retains the no-password fields from your supplied PHP. Add password authentication before real deployment.
