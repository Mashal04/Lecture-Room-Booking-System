# Lecture Room Booking (Computer Engineering)

Three roles: **CR** requests a room, **Professor** confirms, **Coordination Office** approves or denies.

Status flow: `pending_professor -> pending_office -> approved | denied`
(also `professor_rejected` and `cancelled`).

Stack: HTML/CSS/JS + Bootstrap 5 (CDN), PHP 8 (PDO), PostgreSQL, XAMPP (Apache).

## Setup on XAMPP (Windows)

1. Install PostgreSQL (the XAMPP bundle has MySQL, not PostgreSQL).
2. Enable the PHP driver: open `C:\xampp\php\php.ini`, remove the `;` before
   `extension=pdo_pgsql` and `extension=pgsql`, then restart Apache.
3. Copy the `room_booking` folder to `C:\xampp\htdocs\`.
4. Create the database and load the schema (use pgAdmin's Query Tool, or psql):
   ```
   createdb -U postgres room_booking
   psql -U postgres -d room_booking -f sql/schema.sql
   psql -U postgres -d room_booking -f sql/seed.sql
   ```
   The schema needs the `btree_gist` extension, so run it as a superuser (`postgres`).
5. Edit `includes/config.php` with your PostgreSQL password.
6. Open http://localhost/room_booking/

## Demo accounts (password `password123`)

| Role | Email |
|------|-------|
| CR | cr@demo.edu |
| Professor | prof@demo.edu, prof2@demo.edu |
| Office | office@demo.edu |

## Try it

1. Log in as the CR, send a request.
2. Log in as the chosen professor, confirm it.
3. Log in as the office, approve it, then check **Room schedule**.

## Notes

- Passwords use `password_hash()`; every form has a CSRF token; queries use PDO prepared statements.
- Double bookings are blocked twice: a check in `actions.php` and a PostgreSQL exclusion constraint
  (`no_overlap_approved`) on approved bookings.
- All status changes live in `actions.php`.
