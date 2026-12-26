# Dhee website with slot booking

## Run it on your computer (XAMPP)
1. Copy the `dheebusiness` folder into `xampp/htdocs/`. Start Apache and MySQL. PHP 8.1 or newer is needed.
2. In phpMyAdmin create a database named `dhee_booking` (collation `utf8mb4_general_ci`).
3. Check the database details in `includes/config.php`.
4. Open `http://localhost/dheebusiness/install.php`, create the admin, then **delete `install.php`**.
5. Sign in at `http://localhost/dheebusiness/admin/login.php` and add slots. Clients see no times until you do.

Open the site through `http://localhost/...`, not by double-clicking `index.html`.

## Before going live
- Set `OFFICE_ADDRESS` and `MEETING_LINK` in `includes/config.php`.
- Set a real database user and password, and use HTTPS.
- On Apache, `.htaccess` blocks `includes/` and `database/`. On Nginx, block them in the server config.

## How booking works
- A request holds its time at once (status: pending).
- **Approve** confirms it. Use the **WhatsApp** button to send the confirmation; nothing is sent automatically.
- **Reject** (pending) or **Release slot** (approved) frees the time for others.
- **Cancel and close** cancels and also hides the time, for when you are not available.
- **Slots** page: add one or many, remove, reopen, or close a whole day.

## Google Calendar
The **Calendar** button on approved bookings works without setup.

For automatic sync (approve adds the event, release or cancel deletes it):
1. In Google Cloud Console create a project and enable the **Google Calendar API**.
2. Create a **service account**, then create a JSON key for it. Save the file **outside** `htdocs`.
3. In Google Calendar, share your calendar with the service account's email, permission **Make changes to events**.
4. Set `GOOGLE_CALENDAR_ID` and `GOOGLE_KEY_FILE` in `includes/config.php`. PHP needs the `curl` and `openssl` extensions.

Events you create directly in Google Calendar do not block website slots. Remove those slots in the admin.

## Run it with Docker (instead of XAMPP)
1. Install Docker Desktop and start it.
2. In this folder run `docker compose up -d --build`.
3. Open `http://localhost:8080/install.php` once to create the admin. Admin: `http://localhost:8080/admin/login.php`.

Run the same command again after changing any file. `docker compose down` stops it and keeps your bookings. `docker compose down -v` deletes them.
After creating the admin, delete `install.php` and run the command again.
