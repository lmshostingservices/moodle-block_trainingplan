# PLUGIN_NOTES: block_trainingplan

Durable, code-adjacent knowledge for whoever (human or Claude) next works on
this plugin. Update this file in the same commit as any fix or release.

## What it does

Sequential training-plan management for one cohort at a time: each cohort is
mapped to an ordered list of "units" (each unit = one Moodle course), and each
enrolled student gets a per-unit outcome (NYS / IP / C / CT / RPL / NA / W)
tracked in a schedule with start/end dates, progress and a signed-off
marksheet. A weekly digest notifies trainers of overdue students; a per-minute
cron keeps outcomes and schedule windows in sync.

**This plugin is Wombat-exclusive.** It is not sold or distributed through
lms-labs.com, the Moodle Marketplace, or Quick Links, and no other LMS Labs
client uses it. Don't run public-distribution release steps (storefront,
Marketplace submission, Quick Links registry, marketing/videos) against it —
see `lms-labs-plugin-release` / `moodle-plugin-live-everywhere` skills for why
that split matters. Only `wombatlms.com.au` runs this plugin.

## Architecture / key files

- `classes/observer.php` — the core state machine. Listens for
  cohort_member_added/removed, cohort_created, enrol_instance_created/
  updated/deleted, course_created, user_enrolled, and
  mod_assign assessable_submitted. Private helpers: `insert_unit_record()`
  (creates a cohort↔course unit mapping), `reconcile_recreated_unit()`
  (re-links preserved outcomes when a unit's course is deleted and
  recreated — added v1.7, see Gotchas below), `backfill_schedule_for_cohort_course()`,
  `ensure_userseq_row()`, `all_assignments_submitted()`.
- `classes/local/helper.php` — query/compute layer: `get_user_cohorts()`,
  `get_cohort_units()`, `get_user_schedule()`, `get_approved_marksheet()`,
  `compute_course_progress()`, `shift_schedule_from_first_unit()`, the
  centralized, audit-logged `set_outcome()` (the only place an outcome should
  ever be written — it guards against clobbering a conclusive outcome with a
  default NYS), `csv_export()`.
- `classes/output/admin_view.php` — cohort-wide grid, sourced from
  `block_trainingplan_schedule` with an `INNER JOIN {course}` — an orphaned
  courseid is silently **excluded** from this view, not shown blank.
- `classes/output/student_view.php` — per-student view; one unit per row,
  looks up `get_course($seq->courseid)` per unit (now guarded, see Gotchas).
- `classes/task/update_trainingplan_status.php` — per-minute cron; the main
  outcome/schedule state machine (manual overrides, approved-marksheet→C,
  W/NA/C/CT/RPL suspend+sync, at-risk notification with cooldown, NYS→IP
  promotion in the active window).
- `classes/task/send_overdue_digest.php` — weekly Monday 07:00 digest to
  trainers only (never learners), gated through `local/notifier` (kill switch
  + test-recipient allowlist).
- `classes/local/bulk.php`, `ajax.php`, `amd/src/bulk.js` — Bulk Update /
  Update Selected admin tool (added 1.6.2).
- Outcome values: `NYS` (not yet started), `IP` (in progress), `C` (complete),
  `CT` (credit transfer), `RPL` (recognition of prior learning), `NA` (not
  applicable), `W` (withdrawn, added 1.6.0). `C`/`CT`/`RPL`/`NA`/`IP`/`W` are
  "conclusive" outcomes that must never be silently deleted.

## Database

- `block_trainingplan_units` — cohortid+courseid mapping, unique on
  (cohortid, courseid). Has a `shortname` column (added v1.7) storing the
  course's shortname at mapping time.
- `block_trainingplan_userseq` — per-student per-unit outcome, unique on
  (userid, cohortid, courseid).
- `block_trainingplan_schedule` — per-student per-unit dates/progress/status,
  unique on (userid, cohortid, courseid).
- `block_trainingplan_outcome_log` — audit log, written only via
  `helper::set_outcome()`.
- `block_trainingplan_unit_history` (added v1.7) — snapshot of a deleted unit
  mapping (cohortid, old courseid, shortname, type/fee/duration/orderindex,
  deletedtime, reconciledtime). Used to re-link preserved outcomes when the
  same unit's course reappears under a new id. `reconciledtime IS NULL` means
  still pending.

## Gotchas / past incidents

- **(v1.7, Dec 2026) BSBMED401 / HLT47321 orphaned-outcome incident.** Root
  cause: a unit's Moodle course was deleted and recreated under a new course
  id. `observer::enrol_instance_deleted()` correctly *preserves*
  userseq/schedule rows carrying a conclusive outcome rather than deleting
  them (by design, to protect against transient cohort-sync churn — see the
  `H1-FIX v1.5.1` comment in the method) — but nothing ever reconnected those
  preserved rows when the course was recreated: `insert_unit_record()` just
  created a fresh blank-NYS mapping, orphaning the old rows forever (pointing
  at a courseid that no longer resolved). 181 students across 3 cohorts were
  affected on wombatlms.com.au; hand-corrected on the data, then root-caused
  and fixed in code. Fix: capture `shortname` at mapping time (course ids
  aren't stable across delete+recreate, shortnames usually are); snapshot a
  deleted mapping into `block_trainingplan_unit_history`; on recreation,
  `reconcile_recreated_unit()` matches by cohortid+shortname and re-points the
  preserved rows, skipping (and logging, never overwriting) any row where the
  student already has a conflicting row at the new courseid.
- **Related crash risk, same incident:** `get_course($courseid)` throws
  `dml_missing_record_exception` (strictness=MUST_EXIST) when the id doesn't
  resolve. This was uncaught in `student_view.php`'s per-unit loop (a single
  orphaned courseid could crash a student's entire Training Plan block) — now
  guarded with try/catch + `continue`. The equivalent crash in
  `update_trainingplan_status.php`'s cron was *already* fixed independently in
  1.6.1 (commit `416565a`, PR "fix/cron-missing-course") via a different
  mechanism: an `INNER JOIN {course}` added to the main query excludes
  orphaned rows before the loop even starts, plus the whole per-row body
  wrapped in try/catch as defense in depth. Don't re-patch that file for this
  same symptom — it's already handled, more robustly, upstream.
- **Version-drift trap (learned the hard way, Dec 2026):** a Replit copy of
  this plugin (inside the "Moodle Home Page" app) had gone stale — it was
  still 1.6.0 while GitHub `main` had already moved to 1.6.2 via two merged
  PRs (Withdrawn outcome 1.6.0, Bulk Update 1.6.2, plus the cron fix in 1.6.1)
  that a blind overwrite from the stale copy would have silently deleted.
  **Always clone from `lmshostingservices/moodle-block_trainingplan` on
  GitHub and read current `version.php`/`CHANGELOG.md`/`git log` before
  touching anything — never trust a zip handed over from Replit or anywhere
  else as the current baseline.**
- **`admin_view.php`'s grid silently excludes orphaned units** (INNER JOIN),
  it does not render them blank. If a client reports a "blank row with an
  outcome", it's more likely `edit.php` / `classes/form/edit_unit_form.php`
  (not yet inspected as of v1.7) than `admin_view.php`.
- Adminer (`wombatlms.com.au/local/adminer/`) does not support bind-parameter
  placeholders — use literal values in ad-hoc SQL run there.

## How to test

- No PHPUnit coverage exists for `observer.php`'s reconciliation logic yet
  (only `tests/privacy/provider_test.php` exists in the repo). As of v1.7 this
  was instead verified with a standalone PHP harness (fake Moodle `$DB`
  implementation, reflection-invoked against the real private methods) that
  reproduces the BSBMED401 scenario end to end — course deleted → outcomes
  preserved → course recreated → outcomes correctly re-pointed, orderindex
  restored, history row marked reconciled — plus a conflict case (student
  already has a row at the new course: left untouched, no data loss/overwrite).
  This is not a substitute for a real Moodle PHPUnit/live-site test, which has
  not yet been run against this fix.
- No dedicated test Moodle instance for this plugin is set up; it was
  installed and verified directly on the live production site
  (wombatlms.com.au) after the above simulation passed and Moodle's own Code
  Checker/PHPDoc Checker (moodle-cs) passed clean. That's a real gap for a
  production-client plugin and worth setting up a proper test site for before
  the next release.
- Client-facing contact for this plugin/site: Selina (Wombat).

## Release quirks

- `$plugin->version` is 10-digit `YYYYMMDDXX`. On 23 Dec 2026 this jumped from
  a planned `2026122301`/`1.6.3` to `2026122302`/`1.7` mid-release: Wombat's
  live Plugins overview was reported to already show exactly
  `2026122301`/1.6.3 before this version had ever been installed there,
  and that was never conclusively explained (most likely the zip's
  `version.php` was being read instead of Moodle's own Plugins overview page,
  but this was never confirmed). The version was bumped clear of it rather
  than resolving the ambiguity, since colliding with an unknown already-"live"
  number risks Moodle silently no-op'ing the upgrade. If this happens again,
  get the exact number from **Site administration → Plugins → Plugins
  overview** (not the zip) before reusing a version number.
- This plugin is installed manually (ZIP upload via Site administration →
  Plugins → Install plugins) directly on wombatlms.com.au — there is no
  automated deploy pipeline for it, unlike LMS Labs' public catalog plugins.
