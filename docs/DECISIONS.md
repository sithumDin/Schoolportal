# Decisions agreed on top of SPEC.md (2026-12-08)

1. Marks can be recorded as **AB** (absent): not counted as "sat", adds nothing to the total, left out of the average.
2. Both low-achievement reports keep their ranges and add a **"below the range"** section.
3. Grades 6-9 students choose a religion **and** an aesthetic subject.
4. A/L common subjects are left out of total, average and rank. Rank is within the class.
5. Viewers read everything and may edit only where assigned as class or subject teacher.
6. Session cookies are secure on HTTPS and still work over plain HTTP on the LAN.
7. Mid-year class transfers: several dated `class_student` rows, only one active at a time.

## Assumptions
- A locked term is read-only for all teachers; an admin reopens it.
- Grade bands are minimum thresholds (74.5 is a B). Report ranges are inclusive.
- Rank is by total even when marks are missing; the report is flagged incomplete.
- Attendance is for today or earlier. Weeks are Monday-Friday, split at month ends.
- Saturday school days are added by the admin as specific dates.
- Class teachers add/edit their students and mark them as left; they cannot delete them.
- Rejecting a pending account clears its password.

## Later changes

- Sinhala font: the user asked for a simple, modern, clean one. Noto Sans Sinhala stays: Yaldevi and
  Gemunu Libre (as packaged) drop the mark on "ෝ", and Abhaya Libre is a traditional serif.
- Mark approval (user request): marks submitted by anyone but the class teacher or an admin (principal) are
  `pending` until one of those approves them or sends them back with a reason. A later change by
  another teacher makes them pending again. Reports show them, marked provisional.
- Sinhala font (user request, replaces the above where available): Iskoola Pota first. It is a
  Microsoft font, so it is used from the computer and not shipped; Noto Sans Sinhala is the fallback.
- Principal's home (user request): today's registers and attendance charts. A register first marked after
  10:00 is late; later corrections do not change that. The time is `DailyOverview::DEADLINE`.
