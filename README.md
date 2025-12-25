# Bien Bang Quang Cao (Advertising Boards) - Minimal PHP App + Frontend Preview

This repository contains a minimal PHP scaffold (database dump and backend hints) and a small static frontend preview for an advertising boards website.

Backend (existing)

- Import the SQL dump into MySQL (example):

```powershell
mysql -u root -p bien_bang_quang_cao < sql/dump.sql
```

- Configure DB connection in your PHP app (`src/config.php`) and run the PHP server for the backend:

```powershell
php -S localhost:8000 -t public
```

Frontend (preview)

- A lightweight static frontend is available at frontend/index.html. It demonstrates the requested layout: Header, Banner (hero), Dịch vụ (Services), Dự án (Projects), and a CTA (Gọi ngay) with the color palette red / yellow / xanh đậm and fonts Roboto / Inter.
- To preview the frontend, open frontend/index.html directly in your browser, or serve it with a simple static server. Example using Python 3 from the repository root:

```powershell
cd frontend
python -m http.server 8001
# then open http://localhost:8001 in your browser
```

Design notes

- Color palette: red (`--red`), yellow (`--yellow`), dark blue (`--dark`) for a strong industrial look.
- Fonts: Inter and Roboto loaded from Google Fonts.
- Style: bold, uppercase headings, solid buttons and subtle shadows for a mechanical / construction aesthetic.

Next steps (optional)

- Convert the frontend into templates integrated with the PHP backend and wire banner/project data to the DB.
- Add example project images and CMS for managing banners from the admin.
# Bien Bang Quang Cao (Advertising Boards) - Minimal PHP App

This is a minimal PHP application scaffold to manage advertising banners using the provided MySQL schema.

Quick setup

1. Create a MySQL database (e.g. `bien_bang_quang_cao`) and import the SQL dump at `sql/dump.sql`:

```powershell
mysql -u root -p bien_bang_quang_cao < sql/dump.sql
```

2. Edit `/project/src/config.php` and set your DB credentials.

3. Ensure `public/uploads/` is writable by the web server.

4. Run the built-in PHP server (for quick testing):

```powershell
php -S localhost:8000 -t public
```

5. Open `http://localhost:8000`.

Default admin user (from dump):
- username: `admin`
- password: the one you created when inserting the user; if unknown, update the `users` table password using PHP's `password_hash()`.

Files of interest

- `/project/sql/dump.sql` - the SQL dump you provided.
- `/project/src/config.php` - DB config (edit before running).
- `/project/src/db.php` - PDO connection helper.
- `/project/public/login.php` - admin login.
- `/project/public/logout.php` - logout.
- `/project/public/admin_banners.php` - admin banners CRUD.
- `/project/public/banners.php` - public banner display.

Notes

- This scaffold is intentionally minimal. Add CSRF protection, better validation, and stronger role checks before using in production.
