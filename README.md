# Manager

Plain PHP 8.1+ and MySQL. Nothing to build or install.

## Run on this computer

1. Start Apache and MySQL in UniServer.
2. Open phpMyAdmin, choose the `momo_manage` database and import `sql/schema.sql` (once, into an empty database).
3. Check the database details in `config/db.php`.
4. Open `http://localhost/manag/` and log in: mobile **8198907329**, PIN **2580**.

On your phone (same Wi-Fi): find the computer's IP with `ipconfig` and open `http://YOUR-IP/manag/`. If it does not open, allow Apache in Windows Firewall.

Without Apache (MySQL must be running), open a terminal in this folder:

```
D:\UniServerZ\core\php83\php.exe -c D:\UniServerZ\core\php83\php-cli.ini -S localhost:8000
```

Then open `http://localhost:8000`. Use this only on your own computer: it ignores `.htaccess`.

## First things to do

1. **Profile → Users**: change your PIN.
2. **Profile → Rehdi**: set the rehdi name, start date and opening cash. Add the worker's mobile and PIN there too, if a worker will use the app.

## App icon on a phone

Send the link of your website. A popup asks the person to add the app. The same button is on the login page and in Profile. This needs the live `https://` website.

## Put it on Hostinger

1. In hPanel set the PHP version to 8.3 and turn on SSL for the domain.
2. In hPanel → Databases, create a MySQL database. Write down the database name, username and password.
3. Open that database in phpMyAdmin and import `sql/schema.sql`.
   To take the entries from this computer with you, export `momo_manage` from phpMyAdmin here and import that file **instead**.
4. Upload these to `public_html` (or a folder inside it): `index.php`, `.htaccess`, `api`, `assets`, `config`, `includes`, `pages`.
   `.htaccess` is a hidden file and it protects the private folders, so do not miss it. Keep `sql` and `README.md` on your computer.
5. On the server, edit the five values in `config/db.php`:

   | Value now | Change it to |
   |---|---|
   | `"127.0.0.1"` | `"localhost"` |
   | `"root"` | your Hostinger database username |
   | the password | your Hostinger database password |
   | `"momo_manage"` | your Hostinger database name |
   | `3306` | leave it |

6. Open your website with `https://`, log in and change the PIN at once (Profile → Users).
7. Check the protection: `https://YOUR-SITE/config/db.php` must show "403 Forbidden" or an empty page.

If you see "Database connection failed", a value in `config/db.php` is wrong.

Other cPanel hosting works the same way.

## Backup

In phpMyAdmin choose the database, then Export. Do this every week and keep the file somewhere safe.

## Folders

- `api/` all database queries: `data.php` reads, the other files save
- `config/` `db.php` (database details), `app.php` (4 AM day start, login lock)
- `includes/` `calculations.php` has all money rules, `auth.php` has login and role checks
- `pages/` screens, only HTML
- `sql/schema.sql` all tables and starting data
