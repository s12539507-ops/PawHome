# 🐾 PawHome — Pet Adoption Management System

PawHome is a small web application that helps people find pets that need a home and apply to adopt them, while giving an administrator a simple dashboard to manage pets and review adoption requests.

> **Team members:** Monia Mashaqi, Zain Mahmoud, Arwa Abdullah
> **Course / Project:** _(add course name and instructor)_

---

## Features

**Visitor (no account)**
- Browse all pets with live **search** (name / breed) and **filter** by type (Dog / Cat / Bird)
- View a pet's full details

**Registered user**
- Register and log in (password hashing, 8+ character passwords, validation messages)
- Apply to adopt an available pet with a short message
- Cannot send a duplicate request for the same pet while one is pending
- **My Applications:** see every request with its status (Pending / Approved / Rejected / Cancelled) and cancel pending ones

**Admin**
- Add new pets
- See all adoption requests and **Approve** or **Reject** them
- Approving a request automatically marks the pet as *Adopted* and rejects the other pending requests for that pet (done in one database transaction)

**Security & quality**
- All output is HTML-escaped (protects against XSS)
- All SQL uses prepared statements (protects against SQL injection)
- Role-based access: users cannot open the admin page, admins cannot apply for adoption
- Session expires after 30 minutes of inactivity

---

## Tools and technologies

| Layer      | Technology                                   |
|------------|----------------------------------------------|
| Backend    | PHP 8 (plain PHP, no framework)              |
| Database   | SQLite (single file, created automatically)  |
| Frontend   | HTML5, CSS3, vanilla JavaScript              |
| Server     | PHP built-in web server **or** XAMPP/Apache  |

---

## Project structure

```
PawHome/
├── public/                 # Web root – everything the browser can open
│   ├── index.php           # Page 1: Login & Register
│   ├── browse.php          # Page 2: Browse Pets (search + filter)
│   ├── pet.php             # Page 3: Pet Details + Apply to adopt
│   ├── applications.php    # Page 4: My Applications
│   ├── admin.php           # Page 5: Admin Dashboard
│   ├── logout.php          # Ends the session
│   └── assets/
│       └── style.css       # All styling
├── includes/               # Shared PHP code (not directly accessed)
│   ├── config.php          # Session, database connection, tables, seed data, helpers
│   ├── header.php          # Navigation bar
│   └── footer.php          # Page end
├── data/                   # SQLite database is created here on first run
├── .gitignore
└── README.md
```

---

## Setup and how to run

### Requirements
- **PHP 8.0 or newer** with the `pdo_sqlite` extension (enabled by default in most installs, including XAMPP)
- No database server, no Composer, no npm — nothing else to install

### Option 1 — PHP built-in server (quickest)
1. Open a terminal in the project's root folder (`PawHome/`).
2. Run:
   ```bash
   php -S localhost:8000 -t public
   ```
3. Open **http://localhost:8000** in your browser.

### Option 2 — XAMPP (Windows)
1. Copy the whole `PawHome` folder into `C:\xampp\htdocs\`.
2. Start **Apache** from the XAMPP Control Panel.
3. Open **http://localhost/PawHome/public/**

### First run
The database file `data/pawhome.db` is **created automatically** on the first visit, together with the demo accounts and four sample pets. The `data/` folder must be writable.

To **reset all data**, stop the server and delete `data/pawhome.db`.

---

## How to use

### Demo accounts

| Role  | Email            | Password |
|-------|------------------|----------|
| User  | `user@paws.com`  | `user`   |
| Admin | `admin@paws.com` | `admin`  |

You can also create your own user from the **Register** tab (password must be at least 8 characters).

### Suggested walkthrough
1. **Browse** pets on the home page — try the search box and the Dog / Cat / Bird filters.
2. Click a pet to see its **details**.
3. **Log in as the user** and press **Apply to adopt**, writing a short message.
4. Open **My Applications** to see the request as *Pending* (you can cancel it from here).
5. **Log out**, then **log in as the admin**.
6. In the **Admin Dashboard**, add a new pet, then **Approve** or **Reject** the request.
7. Go back to **Browse Pets** — an approved pet is now marked *Adopted* and can no longer be applied for.

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| `could not find driver` error | Enable SQLite in `php.ini`: remove the `;` before `extension=pdo_sqlite` and `extension=sqlite3`, then restart the server. |
| `unable to open database file` | The `data/` folder must exist and be writable by the web server. |
| `php` command not found | Install PHP 8+ (https://www.php.net/downloads), or with XAMPP run `C:\xampp\php\php.exe -S localhost:8000 -t public`. |
| Port 8000 already in use | Use another port, e.g. `php -S localhost:8080 -t public`. |
| Want a clean start | Stop the server and delete `data/pawhome.db`; it is recreated with the demo data. |

---

## Notes
- Pet photos are optional. If a pet has no image (or the link is broken) an emoji is shown instead.
- This is an educational prototype (MVP): it focuses on the core adoption workflow rather than production features such as email notifications or CSRF tokens.
