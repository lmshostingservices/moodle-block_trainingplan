<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Bulk updates to Training Plan lines.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_trainingplan\local;

/**
 * Preview and apply a start date, end date and/or outcome to many Training Plan lines at once.
 *
 * Locked lines (manual override) and competent lines (outcome C, or an approved Marking Sheet) are never changed.
 */
class bulk {
    /** @var string[] Outcomes that can be applied in bulk. Competent (C) is awarded through the Marking Sheet only. */
    const OUTCOMES = ['NYS', 'IP', 'RPL', 'CT', 'NA'];

    /** @var string[] Outcomes that lock the line by default. */
    const LOCKING = ['RPL', 'CT', 'NA'];

    /**
     * Distinct student and cohort pairs matching the admin screen filters.
     *
     * @param int $cohortid 0 for all cohorts.
     * @param string $search Name or email text.
     * @return array of [userid, cohortid] pairs.
     */
    public static function pairs_from_filter(int $cohortid, string $search): array {
        global $DB;
        $where = [];
        $params = [];
        if ($cohortid) {
            $where[] = 's.cohortid = :cid';
            $params['cid'] = $cohortid;
        }
        if ($search !== '') {
            $where[] = $DB->sql_like($DB->sql_concat('u.firstname', "' '", 'u.lastname', "' '", 'u.email'), ':search', false);
            $params['search'] = '%' . $DB->sql_like_escape($search) . '%';
        }
        $sql = "SELECT s.userid, s.cohortid
                  FROM {block_trainingplan_schedule} s
                  JOIN {user} u ON u.id = s.userid
                  JOIN {cohort} c ON c.id = s.cohortid
                  JOIN {course} cr ON cr.id = s.courseid " .
                ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
              GROUP BY s.userid, s.cohortid
              ORDER BY s.cohortid, s.userid";
        $pairs = [];
        foreach ($DB->get_records_sql($sql, $params) as $r) {
            $pairs[] = [(int)$r->userid, (int)$r->cohortid];
        }
        return $pairs;
    }

    /**
     * Units (courses) that appear in the given students' plans, for the unit picker.
     *
     * @param array $pairs [userid, cohortid] pairs.
     * @return array courseid => name
     */
    public static function units_for_pairs(array $pairs): array {
        global $DB;
        if (!$pairs) {
            return [];
        }
        $cohortids = array_values(array_unique(array_map(fn($p) => (int)$p[1], $pairs)));
        [$insql, $params] = $DB->get_in_or_equal($cohortids, SQL_PARAMS_NAMED);
        $sql = "SELECT cr.id, cr.fullname, MIN(u.orderindex) AS ord
                  FROM {block_trainingplan_units} u
                  JOIN {course} cr ON cr.id = u.courseid
                 WHERE u.cohortid $insql
              GROUP BY cr.id, cr.fullname
              ORDER BY MIN(u.orderindex), cr.fullname";
        $units = [];
        foreach ($DB->get_records_sql($sql, $params) as $r) {
            $units[(int)$r->id] = format_string($r->fullname);
        }
        return $units;
    }

    /**
     * Preview or apply changes.
     *
     * @param array $pairs [userid, cohortid] pairs.
     * @param int[] $courseids Units to change; empty means all units.
     * @param array $changes Keys: start (int|null), end (int|null), outcome (string|''), lock (bool),
     *                       wholeplan ('', 'start' or 'finish') with wholedate (int).
     * @param bool $apply false to only count.
     * @param int $by User making the change.
     * @return array Counts and a message for the caller.
     */
    public static function run(array $pairs, array $courseids, array $changes, bool $apply, int $by): array {
        global $DB;
        $result = ['students' => 0, 'units' => 0, 'records' => 0, 'skippedlocked' => 0,
            'skippedcompetent' => 0, 'skippeddates' => 0, 'applied' => $apply];
        $outcome = (string)($changes['outcome'] ?? '');
        $start = isset($changes['start']) && $changes['start'] ? (int)$changes['start'] : null;
        $end = isset($changes['end']) && $changes['end'] ? (int)$changes['end'] : null;
        $lock = !empty($changes['lock']);
        $whole = (string)($changes['wholeplan'] ?? '');
        $wholedate = (int)($changes['wholedate'] ?? 0);
        if ($outcome !== '' && !in_array($outcome, self::OUTCOMES, true)) {
            throw new \moodle_exception('invalidparameter', 'debug');
        }
        if (!in_array($whole, ['', 'start', 'finish'], true) || ($whole !== '' && !$wholedate)) {
            throw new \moodle_exception('invalidparameter', 'debug');
        }
        if ($whole === '' && $outcome === '' && !$start && !$end) {
            throw new \moodle_exception('invalidparameter', 'debug');
        }

        $courseids = array_map('intval', $courseids);
        $touchedstudents = [];
        $touchedunits = [];
        $transaction = $apply ? $DB->start_delegated_transaction() : null;

        foreach ($pairs as [$userid, $cohortid]) {
            $rows = $DB->get_records('block_trainingplan_userseq',
                ['userid' => (int)$userid, 'cohortid' => (int)$cohortid], 'orderindex ASC, id ASC');
            if (!$rows) {
                continue;
            }
            // Dates for the whole plan are worked out first, keeping each unit's own length.
            $planned = $whole !== '' ? self::plan_whole($rows, $whole, $wholedate) : [];

            foreach ($rows as $row) {
                if ($whole === '' && $courseids && !in_array((int)$row->courseid, $courseids, true)) {
                    continue;
                }
                if ($whole !== '' && !array_key_exists((int)$row->id, $planned) && $outcome === '') {
                    continue;
                }
                if (self::is_competent($row)) {
                    $result['skippedcompetent']++;
                    continue;
                }
                if (!empty($row->manualoverride)) {
                    $result['skippedlocked']++;
                    continue;
                }

                $newstart = $row->startdate;
                $newend = $row->enddate;
                $datechange = false;
                if ($whole !== '') {
                    if (isset($planned[(int)$row->id])) {
                        [$newstart, $newend] = $planned[(int)$row->id];
                        $datechange = true;
                    }
                } else if ($start || $end) {
                    $newstart = $start ?: $row->startdate;
                    $newend = $end ?: $row->enddate;
                    $datechange = true;
                }
                if ($outcome === 'NA') {
                    $newstart = null;
                    $newend = null;
                    $datechange = true;
                } else if ($datechange && (!$newstart || !$newend || $newend < $newstart)) {
                    // A unit cannot end before it starts; the same day is fine.
                    $result['skippeddates']++;
                    continue;
                }

                $result['records']++;
                $touchedstudents[$userid . '-' . $cohortid] = true;
                $touchedunits[(int)$row->courseid] = true;
                if (!$apply) {
                    continue;
                }
                self::write($row, $newstart, $newend, $datechange, $outcome, $lock, $by);
            }
        }

        if ($transaction) {
            $transaction->allow_commit();
        }
        $result['students'] = count($touchedstudents);
        $result['units'] = count($touchedunits);
        return $result;
    }

    /**
     * New dates for a student's whole plan, so it starts or finishes on a date and keeps each unit's length.
     *
     * Units that are locked, competent or N/A keep their own dates and are left out of the shift.
     *
     * @param array $rows The student's userseq rows in order.
     * @param string $mode 'start' or 'finish'.
     * @param int $date Timestamp.
     * @return array row id => [start, end]
     */
    protected static function plan_whole(array $rows, string $mode, int $date): array {
        $movable = array_values(array_filter($rows, fn($r) => $r->outcome !== 'NA' && empty($r->manualoverride)
            && !self::is_competent($r)));
        $planned = [];
        if ($mode === 'start') {
            $cursor = $date;
            foreach ($movable as $r) {
                $len = ($r->startdate && $r->enddate && $r->enddate > $r->startdate) ? $r->enddate - $r->startdate : 30 * DAYSECS;
                $planned[(int)$r->id] = [$cursor, $cursor + $len];
                $cursor += $len;
            }
        } else {
            $cursor = $date;
            foreach (array_reverse($movable) as $r) {
                $len = ($r->startdate && $r->enddate && $r->enddate > $r->startdate) ? $r->enddate - $r->startdate : 30 * DAYSECS;
                $planned[(int)$r->id] = [$cursor - $len, $cursor];
                $cursor -= $len;
            }
        }
        return $planned;
    }

    /**
     * Competent lines are never changed in bulk: outcome C or an approved Marking Sheet.
     *
     * @param \stdClass $row A userseq row.
     * @return bool
     */
    protected static function is_competent(\stdClass $row): bool {
        if ($row->outcome === 'C') {
            return true;
        }
        $state = helper::get_marksheet_state((int)$row->userid, (int)$row->courseid);
        return ($state['marksheetstatus'] ?? '') === 'approved';
    }

    /**
     * Save one line and keep the schedule and the outcome log in step.
     *
     * @param \stdClass $row Userseq row.
     * @param int|null $start New start.
     * @param int|null $end New end.
     * @param bool $datechange Whether dates are being written.
     * @param string $outcome New outcome or ''.
     * @param bool $lock Lock the line (manual override).
     * @param int $by User id.
     */
    protected static function write(\stdClass $row, ?int $start, ?int $end, bool $datechange, string $outcome,
            bool $lock, int $by): void {
        global $DB;
        $now = time();
        if ($datechange) {
            $row->startdate = $start;
            $row->enddate = $end;
        }
        if ($lock) {
            $row->manualoverride = 1;
        }
        $row->timemodified = $now;
        $DB->update_record('block_trainingplan_userseq', $row);
        if ($outcome !== '') {
            helper::set_outcome($row, $outcome, 'bulk_update', $by);
        }

        $sched = $DB->get_record('block_trainingplan_schedule', [
            'userid' => $row->userid, 'cohortid' => $row->cohortid, 'courseid' => $row->courseid]);
        if ($sched) {
            if ($outcome === 'NA') {
                $sched->startdate = 0;
                $sched->enddate = 0;
                $sched->status = 'na';
            } else {
                if ($datechange) {
                    $sched->startdate = (int)$start;
                    $sched->enddate = (int)$end;
                }
                if ($outcome !== '' && $sched->status === 'na') {
                    $sched->status = 'pending';
                }
            }
            $sched->timemodified = $now;
            $DB->update_record('block_trainingplan_schedule', $sched);
        }
    }
}
