# FitZone Fitness Center

A gym management web application built with PHP and MySQL. Members can join, pick a membership plan, book classes and personal-training sessions; trainers manage their own classes; and an admin runs the whole centre from a dashboard.

Built as a coursework project for my HND in Computing & Software Engineering (April 2025).

## The problem

A small gym usually runs on a paper register, a WhatsApp group and a spreadsheet. Members cannot see the timetable or book for themselves, staff re-enter the same details in several places, and the owner has no single view of who is active, what is booked and which enquiries are still unanswered.

FitZone puts that into one system with a separate view for each kind of user.

## Features

**Visitors**
- Browse classes, trainers, membership plans and blog posts
- Send an enquiry through the contact form
- Register for an account

**Members**
- Personal dashboard showing the current membership, upcoming classes and upcoming trainer sessions
- Book and cancel class places
- Book a one-to-one session with a trainer
- Choose or change a membership plan (the old plan is expired and the new one dated automatically)
- Edit profile details and change password

**Staff (trainers)**
- Dashboard of their own upcoming classes
- Create, edit and delete their classes
- Maintain their trainer profile (specialisation, experience, certification)

**Admin**
- Dashboard with live counts: total members, active memberships, upcoming classes, pending bookings
- Manage members, classes, trainers, membership plans and blog posts
- Read contact enquiries and mark them as responded

## Tech stack

| Layer | Technology |
|---|---|
| Back end | PHP 8 (no framework) |
| Database | MySQL / MariaDB, accessed through PDO |
| Front end | HTML5, CSS3 (custom properties, Flexbox, Grid), vanilla JavaScript |
| Icons | Font Awesome 6 (CDN) |
| Local server | XAMPP (Apache + MySQL) |

## How it is built

- **Three roles, one login.** A single `users` table holds a `role` of `admin`, `staff` or `customer`. After login the user is redirected to the right area, and every page under `admin/` and `staff/` checks the session role before doing anything.
- **Passwords are never stored in plain text.** Registration uses `password_hash()` and login uses `password_verify()`.
- **Every query that takes user input is a prepared statement** (PDO with bound parameters), which protects against SQL injection.
- **Text from the database is escaped** with `htmlspecialchars()` before it is printed to the page.
- **Nine related tables** linked with foreign keys.

### Database

```
users ──┬── trainers ───── trainer_sessions
        ├── classes ────── class_registrations
        ├── user_memberships ── memberships
        ├── blog_posts
        └── contact_queries
```

| Table | Purpose |
|---|---|
| `users` | Every account, with its role |
| `trainers` | Extra profile for staff who are trainers |
| `classes` | Scheduled group classes, each with an instructor, capacity and price |
| `class_registrations` | Which member booked which class |
| `trainer_sessions` | One-to-one bookings between a member and a trainer |
| `memberships` | The plans on sale (Basic, Premium, Elite) |
| `user_memberships` | Which member holds which plan, with start and end dates |
| `blog_posts` | Articles, with category and draft/published status |
| `contact_queries` | Messages from the contact form |

## Screenshots

| Member dashboard | Admin dashboard |
|---|---|
| ![Member dashboard](docs/screenshots/member-dashboard.png) | ![Admin dashboard](docs/screenshots/admin-dashboard.png) |

![Membership plans](docs/screenshots/membership.png)

## Running it on your computer

You need [XAMPP](https://www.apachefriends.org/) (or any PHP 8 + MySQL setup).

1. Copy this folder into `C:\xampp\htdocs\` and name it `fitzone`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Go to `http://localhost/phpmyadmin`, open the **Import** tab and import `database/database.sql`. This creates the `fitzone_db` database, its tables, the admin account and three membership plans.
4. Import `database/sample_data.sql` the same way to add demo members, trainers, classes and bookings (optional but recommended).
5. Open `http://localhost/fitzone/` in your browser.

The database connection is in `config/database.php`. It uses the XAMPP defaults (user `root`, no password). Change it there if your setup is different.

### Demo accounts

All demo accounts use the password `password`.

| Role | Username |
|---|---|
| Admin | `admin` |
| Staff / trainer | `mike_trainer`, `lisa_trainer` |
| Member | `john_doe`, `sarah_smith` |

These are for local testing only. Change them before using the project anywhere real.

## Project structure

```
fitzone-fitness-center/
├── index.php            Home page
├── classes.php          Class list and booking
├── trainers.php         Trainer list and session booking
├── membership.php       Membership plans
├── blog.php             Blog
├── contact.php          Contact form
├── login.php            Login (redirects by role)
├── register.php         Sign-up
├── logout.php
├── admin/               Admin area (dashboard, members, classes, trainers, memberships, blog, enquiries)
├── staff/               Trainer area (dashboard, classes, profile)
├── member/              Member area (dashboard, profile)
├── config/              Database connection and session helpers
├── database/            database.sql (schema) and sample_data.sql (demo data)
├── img/                 Site images
└── docs/screenshots/    Images used in this README
```

## Known limitations and what I would do next

This is a learning project, and these are the gaps I am aware of:

- **No class capacity check.** A class stores a capacity, but bookings are not yet refused when it is full, and the same member can book the same class twice. Fix: a unique key on `(user_id, class_id)` and a count check before inserting.
- **The class filter is not connected yet.** The Category / Instructor / Date form on the classes page is laid out, but the page does not filter by it.
- **One unescaped value.** The instructor dropdown on the classes page prints names without `htmlspecialchars()`.
- **No CSRF protection** on forms. Fix: a per-session token checked on every POST.
- **No payments.** Changing a membership takes effect immediately; there is no checkout step.
- **CSS is repeated in each page.** The styles should move into one shared stylesheet, with a shared header and footer include.
- **Database credentials are in the code.** They should be read from an environment file that is not committed.
- **Reporting.** The admin dashboard shows counts only. Monthly sign-ups, class attendance rates and revenue per plan would make it far more useful.

## Author

J.D.S.M. Sithuruwan
