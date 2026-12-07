# Project Prompt — School Marks & Attendance System (පාසල් ලකුණු හා පැමිණීම් පද්ධතිය)

You are building a production-ready web application for a Sri Lankan government school. Read this whole document before writing any code. Then follow **"How to work"** at the end.

---

## 1. Goal

Build a web app that teachers use every day on **mobile phones and desktop computers** to:

1. Enter and edit term-test marks (subject teachers and class teachers).
2. View, analyse and **print** class mark reports (class teachers).
3. Record daily attendance and view **monthly and annual attendance summaries** (class teachers).

The app is hosted **on the school's own server** with a **local database**. It must work **inside the school LAN** and **over the internet** (teachers at home on their phones).

The UI is **bilingual: Sinhala (default) and English**, switchable at any time.

Users are school teachers, many of them **not tech-savvy**, so the UX must be extremely simple, clear and forgiving.

---

## 2. Tech stack (fixed — do not change without asking)

| Layer | Choice |
|---|---|
| Backend | **Laravel** (latest stable), PHP 8.3+ |
| Frontend | Blade + **Livewire** (latest stable) + Alpine.js + **Tailwind CSS**, built with Vite |
| Database | **MySQL 8** (MariaDB 10.6+ compatible) |
| Excel import/export | `maatwebsite/excel` (or OpenSpout if version conflicts) |
| Tests | Pest |
| Fonts | **Noto Sans Sinhala** + Inter, **self-hosted** (no Google Fonts CDN) |

Hard rules:
- **No CDN dependencies at runtime.** Bundle all JS, CSS and fonts locally with Vite. The app must work on the school LAN when the internet is down.
- **PDF and printing:** DomPDF/mPDF do **not** render Sinhala correctly (no complex-script shaping). Build every report as a **print-optimised HTML page** (`@media print`, A4, page breaks, header repeated on each page). Teachers then print or "Save as PDF" from the browser. Keep the print code isolated so a Chromium-based generator (e.g. Browsershot) can be added later.
- Timezone `Asia/Colombo`. Date display format `YYYY-MM-DD`.
- Keep the code simple and conventional so a local IT teacher or junior developer can maintain it. Avoid unnecessary packages and abstractions.

---

## 3. Users & roles

| Role | Who | Can do |
|---|---|---|
| **Admin** (පරිපාලක) | Principal / IT teacher | Everything: manage academic years, terms, classes, subjects, teachers and students; approve teacher accounts; assign class and subject teachers; Excel import; settings; reset passwords; view the audit log |
| **Viewer** (නිරීක්ෂක) | Principal / sectional head | **Read-only** access to all classes' marks, reports and attendance; can print |
| **Teacher** (ගුරු) | Any teacher | Is a **subject teacher (විෂය භාර)** for assigned class+subject pairs and/or the **class teacher (පන්ති භාර)** of one class |

One teacher can be the class teacher of one class **and** a subject teacher of several class+subject pairs at the same time.

Permission rules (enforce with Laravel Policies, **server-side**, never only in the UI):
- **Subject teacher:** enter and edit marks **only** for their assigned class+subject pairs.
- **Class teacher:** for **their own class only**:
  - enter and edit marks for **any subject**
  - view and print every report
  - take attendance and view attendance summaries
  - **add and edit students**
- **Viewer:** read-only everywhere.
- **Admin:** full access.

---

## 4. Account setup & login flow (ගිණුම සැකසීම)

There is **no OTP in this version**. Design an `OtpVerifier` interface (SMS/email) with a no-op implementation so OTP can be plugged in later (e.g. Notify.lk / Text.lk SMS, SMTP email) without rewriting the flow.

### First-time account setup
1. Screen **"ගිණුම සකසන්න / Set up account"** asks for **NIC (ජා.හැ.අංකය)** and **Teacher number (ගුරු අංකය)**, then **Next (ඊළඟ)**.
2. The system looks for a teacher record (pre-created by the admin) where **both** NIC and teacher number match.
   - **No match** → show a clear message: **"ඔබ මෙම සේවයේ සාමාජිකයෙක් නොවේ"** / "You are not a member of this service". Tell the teacher to contact the school admin.
   - **Match, account already active** → tell them to log in instead.
   - **Match, not yet active** → show **"ඔබ මෙම සේවයේ සාමාජිකයෙකි"** / "You are a member of this service" and a form to confirm or enter:
     - **Name with initials (මුලකුරු සමඟ නම)**
     - **Phone number (දුරකථන අංකය)** — Sri Lankan mobile format `07XXXXXXXX`
     - **Email (විද්‍යුත් තැපෑල)**
     - **Password** + confirm (min 8 characters)
3. Submitting sets the account to **Pending approval (අනුමැතිය බලාපොරොත්තුවෙන්)**. The admin sees pending accounts on the dashboard and approves or rejects them. Only approved teachers can log in.

### Login
- The teacher logs in with **NIC or teacher number** plus password.
- Add a "Remember me" option.
- Rate-limit login attempts.
- Forgot password: the admin resets it and gives the teacher a temporary password, which the teacher must change at next login. Email reset can come later.

### Validation
- **NIC:** accept the old format (9 digits + `V`/`X`, case-insensitive) and the new format (12 digits). Normalise to uppercase and strip spaces.
- **Teacher number:** free text, trimmed, unique.

---

## 5. Data model (database)

Create migrations, models, factories and seeders. Every table has timestamps. Add foreign keys and unique indexes as noted.

### 5.1 Teachers — `teachers` (ගුරු දත්ත පාදකය)
- `name` — full name (ගුරුවරයාගේ නම)
- `name_with_initials`
- `nic` (unique)
- `teacher_no` (unique)
- `phone` (TP No)
- `email` (nullable, unique)
- `password` (nullable until the account is set up)
- `role` (`admin` | `viewer` | `teacher`)
- `status` (`not_registered` | `pending` | `active` | `disabled`)
- `must_change_password` (bool)
- `locale` (`si` | `en`)

The class in charge (භාර පන්තිය) and the subjects taught (විෂය) are **relations**, not text columns. See 5.4.

### 5.2 Academic structure
- **`academic_years`**: `name` (e.g. "2027"), `start_date`, `end_date`, `is_current`. Do not hard-code January–December; Sri Lankan school-year dates can shift.
- **`terms`**: `academic_year_id`, `number` (1, 2 or 3), `name_si`, `name_en`, `start_date`, `end_date`, `is_open_for_marks` (bool; the admin can lock a term).
- **`grades`**: 6–13. Grades 10–11 are **O/L**; grades 12–13 are **A/L**.
- **`classes`**: `academic_year_id`, `grade`, `division` (e.g. "A", "B", or a name like "Science"), `display_name` (e.g. "10-A"), `class_teacher_id` (nullable FK to teachers). One class teacher per class per year.

### 5.3 Subjects
`subjects` table:
- `code`, `name_si`, `name_en`
- `type`: `core` | `basket` | `al_subject`
- `basket_group`: nullable 1, 2 or 3 — the O/L basket groups (කාණ්ඩ විෂය)
- `applicable_grades`: JSON array or a pivot table
- `display_order`

How subjects apply to students:
- **Grades 6–9:** all core subjects apply to every student in the grade. Allow a religion subject chosen per student.
- **O/L (10–11):** core subjects apply to everyone. Each student chooses **one subject from each basket group**, plus a religion subject.
- **A/L (12–13):** each student has their own set of subjects (usually 3), plus optional common subjects (General English, GIT, Common General Test).

Implement this with a **`student_subjects`** pivot (student, subject, academic year) for every non-core subject. A student's subject list = applicable core subjects + their pivot subjects.

Seed realistic Sri Lankan subjects in Sinhala and English, e.g.:
- Grades 6–11 core: සිංහල, ගණිතය, විද්‍යාව, ඉංග්‍රීසි, ඉතිහාසය.
- Religions: බුද්ධ ධර්මය, etc.
- Typical O/L basket groups.
- Common A/L subjects.

The admin can edit all of these.

### 5.4 Teaching assignments
`class_subject_teacher`: `class_id`, `subject_id`, `teacher_id` (unique on class + subject). This defines who is the subject teacher (විෂය භාර) for what.

### 5.5 Students — `students` (ශිෂ්‍ය දත්ත පාදකය)
- `admission_no` — ඇතුළත්වීමේ අංකය; unique school-wide
- `name`, `name_with_initials`
- `gender` — `M` / `F`; label ස්ත්‍රී/පුරුෂ
- `date_of_birth` — උපන් දිනය
- `address` — ලිපිනය
- `phone` — දුරකථන අංකය
- `guardian_name` — භාරකරුගේ නම
- `religion` — ආගම
- `status` — `active` | `left`
- basket / A/L subjects (කාණ්ඩ විෂය) → via the `student_subjects` pivot

**`class_student`** (enrolment per year, ඇතුළත් කළ පන්තිය): `class_id`, `student_id`, `index_in_class` (optional). Unique on student + academic year.

### 5.6 Marks — `marks`
- `student_id`, `subject_id`, `class_id`, `term_id`
- `mark`: decimal(5,2), nullable, range **0–100**; blank = not entered
- `entered_by`, `updated_by` (FKs to teachers)
- Unique on student + subject + term.

**`mark_submissions`**: `class_id`, `subject_id`, `term_id`, `status` (`draft` | `submitted`), `submitted_by`, `submitted_at`. This drives the "Entered by" label (ලකුණු ඇතුළත් කළේ) and the per-subject progress shown to the class teacher.

### 5.7 Attendance
- **`attendance_days`**: `class_id`, `date`, `submitted_by`, `submitted_at`. Unique on class + date. **A date with a submitted attendance record counts as a school day (පාසල පැවති දිනයක්) for that class.**
- **`attendance_absences`**: `attendance_day_id`, `student_id`. Store **only absent students**; everyone else enrolled is present. This keeps data small and matches how teachers work.
- **`holidays`** (admin-managed): `date`, `name`. Holidays and weekends cannot be selected for attendance. The admin can allow weekend days if the school runs on a Saturday.

### 5.8 Other tables
- `settings` (key/value): school name (si/en), school address, logo, report ranges (see 8.3), pass mark (default 35), grade bands (see 8.4).
- `audit_logs`: who, what, model, old/new values, IP, time. Log mark edits, attendance edits, student/teacher changes and approvals.

---

## 6. Main menu (මෙනුව)

After login, show a **dashboard** with large, clear cards. Only show cards the user's role allows.

**Subject teacher (විෂය භාර)**
- ලකුණු ඇතුළත් කිරීම — Enter marks
- ලකුණු නැවත සැකසීම — Edit marks

**Class teacher (පන්ති භාර)** — for their class
- ලකුණු ඇතුළත් කිරීම — Enter marks (any subject)
- ලකුණු නැවත සැකසීම — Edit marks
- ලකුණු බැලීම — View marks
- ලකුණු ලේඛන මුද්‍රණය — Print reports
- පැමිණීම ලකුණු කිරීම — Mark attendance
  - මාසික සාරාංශය — Monthly summary
  - වාර්ෂික සාරාංශය — Annual summary
- ශිෂ්‍යයින් — Students of my class (add/edit)

**Admin:** setup and management screens, pending approvals and Excel import.
**Viewer:** class picker → read-only views of all of the above.

Also show a small status panel on the dashboard:
- the current term
- "Marks entered: 7 / 9 subjects" for the teacher's class
- whether today's attendance has been submitted

---

## 7. Marks entry (ලකුණු ඇතුළත් කිරීම)

Subject teachers and class teachers use the same flow. The only difference is which class+subject pairs are offered.

1. **Select term** (defaults to the current open term).
2. **Select class (පන්තිය තෝරන්න):** only classes the user is allowed to use.
3. **Select subject (විෂය තෝරන්න):**
   - Subject teachers see only their assigned subjects.
   - Class teachers see all subjects of their class.
   - Each subject shows its status: *Not started / Draft / Submitted by <name> on <date>*.
4. **One-by-one entry mode** (default, best on mobile):
   - Students who take that subject appear **one at a time, ordered by admission number (ඇතුළත්වීමේ අංකය)**.
   - Show the admission number and name clearly, with a **large mark input**:
     - `inputmode="decimal"`
     - autofocus
     - accepts 0–100 only
     - shows an instant inline error otherwise
   - **Next (ඊළඟ)** saves the mark (autosave as draft) and moves to the next student. The **Enter key** = Next. Include a Previous button.
   - Show progress: "12 / 40" with a progress bar.
   - Include a **jump list** to go straight to any student. Unentered students are highlighted.
5. **Table mode** (toggle; best on desktop): all students in one table with mark inputs. Keyboard: Enter/↓ moves to the next row. Autosave.
6. **Review & Submit (ඉදිරිපත් කරන්න):**
   - Show a summary table: missing marks highlighted, count entered, and the subject average.
   - Ask for confirmation if any marks are missing.
   - On submit, record `submitted_by` and `submitted_at`.
7. **Edit (නැවත සැකසීම):** submitted marks can be edited later while the term is open.
   - Every edit records `updated_by` and writes an audit log entry.
   - Show "**Entered by:** <name with initials>" (ලකුණු ඇතුළත් කළේ) and "**Last edited by:** <name>, <time>" for each class+subject.
8. Drafts are never lost. If the connection drops, show a clear "Not saved — retrying" state. Never fail silently.

---

## 8. Class reports — view & print (class teacher, viewer, admin)

Every report:
- has a **class + term selector**
- shows on screen with **"Print (මුද්‍රණය කරන්න)"** and **"Download Excel"** buttons
- has a clean **A4 print layout** with the school name, class, term, year, class teacher name, and a generated-on date
- has signature lines where relevant
- uses the user's chosen language for all labels

### 8.1 Class mark sheet — ලකුණු පත්‍රය (main "View marks" screen)
- One row per student (ordered by admission number).
- Columns: admission number, name, **one column per subject** (blank cell for subjects the student does not take), **Total (එකතුව)**, **Average (සාමාන්‍යය)**, **Rank (ස්ථානය / වෙනිය)**.
- **Average** = total ÷ number of subjects the student has marks for. Show 2 decimal places.
- **Rank**: by total within the class, competition ranking — **ties share the same rank**, e.g. 1, 2, 2, 4.
- Footer rows per subject: class average, highest, lowest, number of students entered.
- Sortable by rank or admission number on screen.

### 8.2 Term progress report — වාර්තා ලේඛනය (one A4 page per student)
Print all students in the class or select one. Each page includes:
- the school header
- student details (name, admission number, class, term)
- a subject/mark table
- total, average, and **rank / number of students** (e.g. 5 / 38)
- the class average
- attendance for the term (days present / school days)
- a blank "Class teacher's remarks" box
- signature lines: class teacher, principal, parent/guardian

### 8.3 20–30 report and 20–40 report — ලේඛනය (low-achievement analysis)
The purpose is to identify students who need extra support.
- For each subject, list the students whose mark is **within the range** (inclusive): **20–30** for one report, **20–40** for the other.
- Columns: subject, admission number, name, mark.
- Each subject section shows its count.
- A summary table at the top: subject → number of students in range → % of class.
- A second view **per student**: students who fall in the range in **2 or more subjects**, listing those subjects.
- **Both ranges must be configurable in Settings** (min/max for each report). The school may adjust the meaning later, so keep this logic in one service class that is easy to change.

### 8.4 Office report — Office ලේඛනය (class summary for the school office)
One or two A4 pages per class per term:
- Class info: class, class teacher, number of students (**boys / girls / total**).
- Per-subject table:
  - number sat
  - class average
  - highest and lowest
  - **pass count and pass %** (pass mark from settings, default 35)
  - **grade distribution A / B / C / S / W**, using default Sri Lankan bands configurable in settings: A ≥ 75, B 65–74, C 50–64, S 35–49, W < 35
- **Top 3 students** (name, total, average).
- Overall class average.
- Term attendance %: total, boys and girls.
- Signature lines: class teacher, sectional head, principal.

### 8.5 Name register — නාමලේඛනය
Class list with:
- admission number, name, gender, date of birth, address, phone
- guardian name, religion, basket/A/L subjects

Totals at the bottom: boys, girls, total.

---

## 9. Attendance (පැමිණීම ලකුණු කිරීම — class teacher)

### 9.1 Daily attendance (දෛනික පැමිණීම ඇතුළත් කිරීම)
1. The date **defaults to today**. The teacher can pick another date (past dates only, not holidays or weekends).
2. **Everyone is present by default.** The teacher only marks absent students:
   - **Quick entry:** type the **admission numbers of absent students** (the "0" students) separated by spaces or commas.
     - Each number is validated immediately and shows the student's name as a chip.
     - Unknown numbers are flagged.
   - **Tap mode** (mobile): a list of all students with large toggle buttons, present ✓ / absent ✗.
3. Show a live count: "Present 36 / 40 — Boys 18, Girls 18".
4. **Submit (ඉදිරිපත් කරන්න).** Submitting marks the date as a school day for that class.
5. **Edit (නැවත සැකසීම):** any submitted day can be reopened and changed. Audit-log each change.
6. Show a small calendar for the month with submitted days marked, so missing days are obvious.

### 9.2 Monthly summary — මාසික සාරාංශය
Select class + month.

**Grid:** rows = students; columns = each school day (✓ / ✗).

**Weekly columns:**
- each student's days present per week
- a **total for each week for the whole class** (එක් එක් සතියේ ළමුන්ගේ පැමිණීමේ එකතුව)

**Per student:** days present in the month (මාසයේ එක් එක් ළමයාගේ පැමිණීම් එකතුව).

**Footer:**
- **Girls total (ගැහැනු එකතුව)** — sum of girls' attendance days in the month
- **Boys total (පිරිමි එකතුව)**
- **School days in the month (පාසල පැවති දින ගණන)**
- **Girls average (ගැහැනු සාමාන්‍යය)** = girls total ÷ school days (average daily girls present). Show 2 decimals.
- **Boys average (පිරිමි සාමාන්‍යය)** — same formula for boys
- also the overall total and average

Printable in **A4 landscape**, with Excel export.

### 9.3 Annual summary — වාර්ෂික සාරාංශය
Select class + academic year.
- **Grid:** rows = students; columns = months; cells = days present that month; plus a yearly total and attendance %.
- Per-month rows for the whole class: weekly totals collapsed into a monthly total, girls total, boys total, school days, girls average, boys average.
- A yearly total for each of these.
- Printable in A4 landscape, with Excel export.

Students who joined or left mid-year count only for the days they were enrolled. Handle this cleanly. If that is too complex for v1, note it as a known limitation.

---

## 10. Admin panel

- **Academic years & terms:**
  - create a year
  - set the current year
  - open or lock terms for mark entry
  - **"Promote students to next year"** wizard: copy classes, move students up a grade with mapping; grade 11 → 12 needs manual stream mapping
- **Classes:** CRUD; assign a class teacher.
- **Subjects:** CRUD, including basket groups and the applicable grades.
- **Teachers:**
  - CRUD
  - set role
  - approve/reject pending accounts
  - disable accounts
  - reset passwords
  - assign class+subject teaching (a simple matrix screen: class rows × subject columns → teacher dropdown)
- **Students:**
  - CRUD
  - enrol in a class
  - set basket/A/L subjects
  - mark as left
- **Excel/CSV import:**
  - downloadable **template files** for teachers, students (with class and subjects) and class assignments
  - upload → **preview with row-by-row validation errors** → confirm import
  - support Sinhala text (UTF-8)
- **Holidays.**
- **Settings:**
  - school name (si/en), address, logo
  - pass mark, grade bands
  - 20–30 / 20–40 ranges
- **Audit log viewer** with filters.

---

## 11. Bilingual UI — Sinhala / English

- Use Laravel localisation files: `lang/si/*.php` and `lang/en/*.php`. **No hard-coded UI strings** in views.
- **Sinhala is the default.**
- A language switch (සිං / EN) sits in the header on every page, including the login and account-setup pages. The choice is saved to the user profile (and to the session before login).
- Subject names come from `name_si` / `name_en` according to the current locale.
- Use **Noto Sans Sinhala** (self-hosted). Make sure Sinhala text renders correctly everywhere, including on print pages and in Excel exports.
- Use correct Sinhala Unicode with ZWJ-dependent conjuncts: ශ්‍රී, ප්‍ර, ක්‍ර. Never use legacy-font (FM Abhaya) encodings.

**Core glossary** (use these exact terms):

| English | Sinhala |
|---|---|
| Set up account | ගිණුම සකසන්න |
| Log in / Log out | පිවිසෙන්න / ඉවත් වන්න |
| NIC | ජා.හැ.අංකය |
| Teacher number | ගුරු අංකය |
| Next / Previous | ඊළඟ / පෙර |
| Submit | ඉදිරිපත් කරන්න |
| Save | සුරකින්න |
| Edit (re-set) | නැවත සකසන්න |
| You are not a member of this service | ඔබ මෙම සේවයේ සාමාජිකයෙක් නොවේ |
| You are a member of this service | ඔබ මෙම සේවයේ සාමාජිකයෙකි |
| Name with initials | මුලකුරු සමඟ නම |
| Phone number | දුරකථන අංකය |
| Email | විද්‍යුත් තැපෑල |
| Menu | මෙනුව |
| Subject teacher | විෂය භාර ගුරු |
| Class teacher | පන්ති භාර ගුරු |
| Enter marks | ලකුණු ඇතුළත් කිරීම |
| Edit marks | ලකුණු නැවත සැකසීම |
| View marks | ලකුණු බැලීම |
| Print reports | ලකුණු ලේඛන මුද්‍රණය |
| Mark attendance | පැමිණීම ලකුණු කිරීම |
| Daily attendance | දෛනික පැමිණීම |
| Monthly summary | මාසික සාරාංශය |
| Annual summary | වාර්ෂික සාරාංශය |
| Select class | පන්තිය තෝරන්න |
| Select subject | විෂය තෝරන්න |
| Admission number | ඇතුළත්වීමේ අංකය |
| Total | එකතුව |
| Average | සාමාන්‍යය |
| Rank | ස්ථානය |
| Term | වාරය |
| Term report | වාර්තා ලේඛනය |
| Office report | Office ලේඛනය |
| Name register | නාමලේඛනය |
| Boys / Girls | පිරිමි / ගැහැනු |
| School days held | පාසල පැවති දින ගණන |
| Present / Absent | පැමිණි / නොපැමිණි |
| Gender (Female/Male) | ස්ත්‍රී/පුරුෂ |
| Date of birth | උපන් දිනය |
| Address | ලිපිනය |
| Guardian's name | භාරකරුගේ නම |
| Basket subject | කාණ්ඩ විෂය |
| Religion | ආගම |
| Entered by | ලකුණු ඇතුළත් කළේ |
| Print | මුද්‍රණය කරන්න |

---

## 12. UI / UX design

The style is **clean, basic, modern and very clear**, like a well-made government or banking app. It is not flashy.

- **Mobile-first and responsive**:
  - phones: 360 px and up, with a **bottom navigation bar** (Home, Marks, Attendance, Reports, Menu)
  - tablets
  - desktop: **left sidebar**
- **Colours:**
  - white / very light grey background (`#F8FAFC`)
  - one primary colour: deep blue `#1E40AF` (or similar)
  - green for success / submitted
  - amber for draft / pending
  - red for errors / absent
  - meet **WCAG AA contrast**
- **Typography:** base font size **16 px minimum** (Sinhala needs room). Line height 1.6. Clear headings.
- **Touch targets at least 44 px.** Large, obvious primary buttons. One primary action per screen.
- **Cards and simple tables.** On mobile, wide tables scroll horizontally with a **sticky first column** (name).
- Always show **where you are**:
  - breadcrumb / page title, e.g. "10-A › ගණිතය › 1 වන වාරය"
  - a clear back button
- **Instant feedback:**
  - toasts for "සුරකින ලදී / Saved"
  - inline validation
  - loading states
  - disable a button while it submits to prevent double submits
- **Confirmation dialogs** for submit and for destructive actions, written in plain language.
- **Empty states** that tell teachers what to do next, e.g. "No students in this class yet — ask the admin to import them."
- Teachers must be able to finish **daily attendance in under 30 seconds** and **marks for one student in under 5 seconds**.
- Optional dark mode is **not** needed.
- Make the app installable as a **PWA** (manifest + icons; the service worker caches static assets only — no offline data entry in v1).

---

## 13. Hosting & deployment (school server)

Write **`DEPLOYMENT.md`** with step-by-step instructions for a non-expert. Cover:

1. **Recommended:** Ubuntu Server 24.04 LTS + Nginx + PHP-FPM 8.3 + MySQL 8. Give exact commands.
2. **Alternative:** a Windows PC with **Laragon or XAMPP** (for schools without Linux skills).
3. **LAN access:** fixed local IP, and how teachers open it on school Wi-Fi.
4. **Internet access without a static IP or opening router ports:** **Cloudflare Tunnel** to a domain or subdomain, with HTTPS. Mention the alternative of port-forwarding with Let's Encrypt.
5. **`.env` production settings:** `APP_DEBUG=false`, secure cookies, `APP_URL`.
6. **Backups:**
   - a **daily automatic `mysqldump`** script (cron or Windows Task Scheduler)
   - keep 30 days
   - copy to an external drive or a second location
   - a restore procedure
7. **Updating the app:** `git pull`, `composer install --no-dev`, `php artisan migrate --force`, `npm run build`, cache commands.
8. **First-run setup:** an artisan command `php artisan school:install` that creates the first admin (asks for name, NIC, teacher number and password) and the school settings.

Also write **`USER_GUIDE_SI.md`**: a short Sinhala guide for teachers covering account setup, marks entry, attendance and printing.

---

## 14. Security & quality requirements

- Laravel Policies and Gates for every action. Test that a teacher **cannot** access another class's data by changing IDs in the URL.
- Laravel's built-in CSRF protection, validation, Eloquent (no raw SQL with user input), hashed passwords, rate-limited login, session timeout (e.g. 2 hours idle).
- No public self-registration beyond the NIC + teacher number matching flow. Do not reveal whether a NIC exists to unauthenticated users beyond the required member / not-member message. Rate-limit the account-setup endpoint.
- Audit log for marks, attendance, students, teachers and approvals.
- **Pest tests** for:
  - rank calculation with ties (1, 2, 2, 4)
  - averages
  - 20–30 / 20–40 filtering
  - monthly and annual attendance totals and averages
  - permissions
  - the account-setup flow
  - Excel import validation
- **Seeders with demo data:**
  - 1 academic year, 3 terms
  - grades 6, 10 and 12 with 2 classes each
  - about 35 students per class with Sinhala names
  - teachers, subjects with basket groups
  - random marks and 2 months of attendance

  So the whole app can be clicked through immediately. Demo logins go in the README.
- Use eager loading and indexes so the report pages stay fast for about 3,000 students.

---

## 15. How to work (instructions for you, Claude)

1. **Before coding**, read this whole document. Reply with:
   - a short summary of your understanding
   - **any questions or conflicts you find**
   - the assumptions you will make
   - the database schema (tables + key columns)

   **Wait for my confirmation.**
2. Then build in **phases**. After each phase, run migrations and tests, fix errors, and give me a short summary plus how to test it in the browser. Then continue.
   - **Phase 1:** Project setup — Laravel, Livewire, Tailwind, Vite, self-hosted fonts, layout (header, sidebar, bottom nav), language switch, `lang/si` + `lang/en`.
   - **Phase 2:** Database — migrations, models, relationships, factories, seeders with demo data.
   - **Phase 3:** Auth — account-setup flow (NIC + teacher number), pending approval, login, password change, roles and policies, `school:install` command.
   - **Phase 4:** Admin panel — CRUD, teaching-assignment matrix, approvals, settings, holidays, Excel import with preview.
   - **Phase 5:** Marks entry — one-by-one mode, table mode, autosave, review & submit, edit, entered-by tracking.
   - **Phase 6:** Reports — mark sheet, term progress report, 20–30, 20–40, Office report, name register; print layouts and Excel export.
   - **Phase 7:** Attendance — daily entry (quick entry + tap mode), calendar, monthly summary, annual summary; print and export.
   - **Phase 8:** Dashboard status panels, PWA manifest, audit log viewer, final tests, `README.md`, `DEPLOYMENT.md`, `USER_GUIDE_SI.md`, backup script.
3. Keep business logic in **service classes**: `RankingService`, `MarkStatisticsService`, `RangeReportService`, `AttendanceSummaryService`. Keep it out of Livewire components and views.
4. Write clean, commented, conventional Laravel code. Use migrations only — never edit the database by hand.
5. Test every screen at **mobile width (375 px)** and **desktop (1366 px)**.
6. If something in this spec is unclear or seems wrong for a Sri Lankan school, **ask me** rather than guessing silently.
