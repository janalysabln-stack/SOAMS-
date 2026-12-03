# SOAMS 24/7 Cloud Deployment Guide (Permanent Non-Expiring Link)

Your SOAMS project is now **100% ready for 24/7 cloud hosting**! Follow these quick steps on **InfinityFree** (Free PHP + MySQL, no credit card needed) or **AlwaysData / Railway** so your website stays online **even when your laptop is off**.

---

## Option A: Free Hosting on InfinityFree (Easiest, No Credit Card)

1. **Create a Free Account & Website:**
   - Go to [https://www.infinityfree.com/](https://www.infinityfree.com/) and sign up.
   - Click **Create Account** -> choose a free subdomain (e.g., `soams-cvsu.infinityfreeapp.com`).
2. **Create the MySQL Database:**
   - Open your Control Panel / Client Area -> **MySQL Databases** -> **Create Database** (e.g., `soams`).
   - Note down your 4 credentials:
     - **MySQL Hostname** (e.g. `sql123.infinityfree.com`)
     - **MySQL Database Name** (e.g. `if0_12345678_soams`)
     - **MySQL Username** (e.g. `if0_12345678`)
     - **MySQL Password** (your hosting account password)
3. **Import Your Database:**
   - In your InfinityFree MySQL section, click **phpMyAdmin** next to your new database.
   - Click the **Import** tab -> Choose File -> select:
     `c:\xampp\htdocs\SOAMS_XAMPP_NEW\database\soams_cloud_import.sql`
   - Click **Import** (Go). All your users, officers, appointments, inquiries, and settings are now in the cloud!
4. **Upload Your Website Files:**
   - Open **File Manager** -> go into the `htdocs/` folder.
   - Upload and extract `c:\xampp\htdocs\SOAMS_XAMPP_NEW\deploy\SOAMS_CLOUD_DEPLOY.zip` directly inside `htdocs/` (so `dashboard.php`, `admin.php`, `index.php`, `app/`, `assets/` sit directly inside `htdocs/`).
5. **Enter Your Cloud DB Credentials:**
   - Inside `htdocs/app/`, rename `config.local.example.php` to `config.local.php`.
   - Edit `htdocs/app/config.local.php` and paste your 4 InfinityFree MySQL details (`host`, `database`, `username`, `password`).
6. **Done!**
   - Open `https://your-subdomain.infinityfreeapp.com/` from ANY phone, tablet, or computer — **it stays online 24/7 forever!**

---

## Option B: Docker Cloud Hosting (Railway / Render / Fly.io)
A production `Dockerfile` (`php:8.3-apache` with `pdo_mysql`, `mysqli`, `mod_rewrite`, `mod_headers`) is included in the project root.
Simply attach a MySQL database service, import `database/soams_cloud_import.sql`, and set these environment variables:
- `DB_HOST` (or `MYSQLHOST`)
- `DB_PORT` (or `MYSQLPORT`)
- `DB_NAME` (or `MYSQLDATABASE`)
- `DB_USER` (or `MYSQLUSER`)
- `DB_PASS` (or `MYSQLPASSWORD`)
