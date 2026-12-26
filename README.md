# dhee-business

## Setup (Docker)

1. Install Docker Desktop and start it.
2. Clone the repository, open its folder and run:
 ```bash
git clone https://github.com/nishikasingh31/dhee-business.git
cd dhee-business
docker compose up -d --build
   ```

4. Open `http://localhost:8080/install.php` once to create the admin.
5. Delete `install.php` and run the command from step 2 again.
6. Sign in at `http://localhost:8080/admin/login.php` to manage bookings and slots.

Open the site:

Website: http://localhost:8080
Admin: http://localhost:8080/admin/login.php

Slots open automatically for Monday to Friday, 10:00 to 19:00, up to 90 days ahead. Change this in `includes/db.php`.

Run the same command again after changing any file.

- `docker compose down` stops the site and keeps your bookings.
- `docker compose down -v` stops it and **deletes** your bookings.

## How booking works

- A request holds its time at once (status: pending).
- **Approve** confirms it. Use the WhatsApp button to send the confirmation, as nothing is sent automatically.
- **Reject** (pending) or **Release slot** (approved) frees the time for others.
- **Cancel and close** cancels the booking and hides the time, for when you are not available.
- On the Slots page you can add one or many slots, remove or reopen them, or close a whole day.


