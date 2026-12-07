# School Marks & Attendance System — පාසල් ලකුණු හා පැමිණීම් පද්ධතිය

Term-test marks, class reports and daily attendance for a Sri Lankan government school.
Sinhala (default) and English. Laravel 13 · Livewire 4 · Tailwind 4 · MySQL.

- Installing on the school server: [DEPLOYMENT.md](DEPLOYMENT.md)
- Guide for teachers (Sinhala): [USER_GUIDE_SI.md](USER_GUIDE_SI.md)
- Requirements: [docs/SPEC.md](docs/SPEC.md) and the agreed [docs/DECISIONS.md](docs/DECISIONS.md)

## Run it on a development machine

Needs PHP 8.3+, Composer, Node 20.19+ and MySQL.

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
scripts/dev-db.sh start          # private MySQL on port 3307 (data in storage/devdb)
```
Set `DB_PORT=3307`, `DB_USERNAME=root` and an empty `DB_PASSWORD` in `.env` to use that private
database, or point `.env` at your own MySQL.

```bash
php artisan migrate:fresh --seed # demo school
npm run build                    # or: npm run dev
php artisan serve                # http://localhost:8000
```

## Demo logins

Password for all: `password123`. Log in with the teacher number.

| Teacher number | Who |
|---|---|
| T001 | Admin |
| T002 | Viewer |
| T003 / T004 | Class teacher 6-A / 6-B |
| T005 / T006 | Class teacher 10-A / 10-B |
| T007 / T008 | Class teacher 12-Science / 12-Commerce |
| T009 / T010 | Subject teachers |
| T011 | Waiting for approval |
| T012 (NIC 198000000012) | Not set up yet: try **Set up account** |

All names are made up. The demo seeder refuses to run when `APP_ENV=production`.

## Tests

```bash
php artisan test
# against MySQL instead of in-memory SQLite:
DB_CONNECTION=mysql DB_DATABASE=school_test DB_PORT=3307 DB_USERNAME=root vendor/bin/pest
```

## Where things are

| Path | What |
|---|---|
| `app/Services/` | All business rules (ranking, statistics, low-mark ranges, attendance, enrolment, import) |
| `app/Policies/SchoolClassPolicy.php` | Who may do what |
| `app/Http/Controllers/` | Marks, attendance, reports, login and account setup |
| `app/Livewire/` | Admin screens and student forms |
| `resources/js/mark-entry.js`, `attendance.js` | Fast entry screens (save queue, retry) |
| `resources/views/reports/`, `resources/css/print.css` | Printable reports |
| `lang/si`, `lang/en` | Every on-screen text |
| `app/Services/OtpVerifier.php` | Plug-in point for SMS/email OTP (off in this version) |

## Known limitations (version 1)

- Reports include marks that still await the class teacher's approval, and say "Provisional" on them.
  The Excel downloads do not carry that note.
- No offline data entry. Typed marks are kept and re-sent if the connection drops; attendance must be
  submitted again by the teacher.
- Moving a student to another class keeps attendance history in both classes. Marks of terms still
  open move with the student; marks of locked terms stay with the old class.
- A term's class list is the list on the term's last day (today, for the running term). A student who
  left during a term is not on that term's reports.
- Grade 11 → 12 promotion needs the new stream classes created first, and subjects chosen per student.
- Password reset is by the admin only.
- Subject codes, audit action names and import column headings are in English.
