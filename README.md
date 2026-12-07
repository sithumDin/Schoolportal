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

## Demo school

Load it with `php artisan migrate:fresh --seed`. **This erases everything in the database**, so use it
only on a development machine. The seeder refuses to run when `APP_ENV=production`. All teacher and
student names, marks and attendance are made up.

### Logins

Password for every account: `password123`. Log in with the teacher number or the NIC.

| Teacher no. | NIC | Name | Role | Class teacher of |
|---|---|---|---|---|
| T001 | 198000000001 | එස්. විදුහල්පති | Admin | |
| T002 | 198000000002 | කේ. අංශ ප්‍රධානී | Viewer (read-only) | |
| T003 | 198000000003 | ඒ. බී. පෙරේරා | Teacher | 6-A |
| T004 | 198000000004 | ඩබ්. එම්. සිල්වා | Teacher | 6-B |
| T005 | 198000000005 | ආර්. පී. ජයසිංහ | Teacher | 10-A |
| T006 | 198000000006 | එන්. කේ. බණ්ඩාර | Teacher | 10-B |
| T007 | 198000000007 | ටී. ජී. හේරත් | Teacher | 12-Science |
| T008 | 198000000008 | එම්. ඩී. කුමාර | Teacher | 12-Commerce |
| T009 | 198000000009 | පී. එල්. රත්නායක | Subject teacher | |
| T010 | 198000000010 | යූ. එස්. ගුණවර්ධන | Subject teacher | |
| T011 | 198000000011 | ඩී. අලුත් ගුරු | Waiting for the admin's approval (cannot log in yet) | |
| T012 | 198000000012 | එෆ්. නව ගුරු | No account yet: use **Set up account** | |

T003 to T008 also teach subjects in other classes. Admins see the full list under
**Subject teachers**.

### Classes and students

| Class | Students (admission numbers) | Marks waiting for approval | Taught by | Approve as |
|---|---|---|---|---|
| 6-A | 35 (1001–1035) | Mathematics | T004 | T003 |
| 6-B | 35 (1036–1070) | Mathematics | T005 | T004 |
| 10-A | 35 (1071–1105) | Mathematics | T006 | T005 |
| 10-B | 35 (1106–1140) | Mathematics | T007 | T006 |
| 12-Science | 35 (1141–1175) | Physics | T008 | T007 |
| 12-Commerce | 35 (1176–1210) | Business Studies | T009 | T008 |

There are three terms. Term 1 is locked; terms 2 and 3 are open; term 3 is the current one. In term 3
each class also has one half-entered (draft) subject and one not started, so reports show as
provisional.

### Things to try

| Demo | Log in as | Steps |
|---|---|---|
| Enter marks | T005 | **Enter marks** → 10-A → a subject → type a mark, press Next; **AB** for absent |
| Send marks for approval | T007 | **Enter marks** → 10-A → Home Economics (a draft) → finish it → **Review & Submit** → **Send for approval**; then approve as T005 |
| Approve or send back | T005 | Yellow box on the home screen → **Check** → **Approve**, or **Send back** with a reason |
| Locked term | T005 | **Enter marks** → Term 1: marks can be read but not changed |
| Daily attendance | T005 | **Mark attendance** → tap absent students, or type their admission numbers → **Submit** |
| Attendance summaries | T005 | **Monthly summary** and **Annual summary** |
| Reports and printing | T005 | **Print reports** → mark sheet, progress reports, low-mark lists, office report, register → **Print** or **Excel** |
| Add or edit a student | T005 | **Students of my class** → add or edit |
| Read-only access | T002 | Open any class's reports; there is nothing to change |
| Account setup | not logged in | **Set up account** → NIC `198000000012`, teacher no. `T012` → fill the form |
| Approve an account | T001 | **Teachers** → approve T011 (or T012 after setting it up) |
| Reset a password | T001 | **Teachers** → **Reset password** → note the 8-digit number → log in as that teacher |
| Excel import | T001 | **Excel import** → download a template, fill it, upload, check the preview |
| School settings | T001 | **Settings** → name, logo, pass mark, report ranges |
| Language | anyone | **සිං / EN** at the top of any screen |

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
