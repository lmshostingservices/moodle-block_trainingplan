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
 * Withdraw student action: marks every remaining applicable unit W in one step.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_trainingplan\local;

/**
 * Withdrawal helper.
 *
 * Units already C, RPL, CT, NA or W are never touched.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class withdrawal {
    /** @var string[] Outcomes that a withdrawal leaves alone. */
    const PROTECTED = ['C', 'RPL', 'CT', 'NA', 'W'];

    /**
     * Units a withdrawal would change.
     *
     * @param int $userid
     * @param int $cohortid
     * @return array List of ['courseid', 'coursename', 'outcome'].
     */
    public static function preview(int $userid, int $cohortid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT s.id, s.courseid, s.outcome, c.fullname
               FROM {block_trainingplan_userseq} s
          LEFT JOIN {course} c ON c.id = s.courseid
              WHERE s.userid = :u AND s.cohortid = :c
           ORDER BY s.orderindex, s.id", ['u' => $userid, 'c' => $cohortid]);
        $out = [];
        foreach ($rows as $r) {
            $o = $r->outcome ?: 'NYS';
            if (in_array($o, self::PROTECTED, true)) {
                continue;
            }
            $out[] = ['courseid' => (int)$r->courseid, 'coursename' => format_string($r->fullname ?? ''), 'outcome' => $o];
        }
        return $out;
    }

    /**
     * Mark the remaining applicable units W.
     *
     * @param int $userid
     * @param int $cohortid
     * @param string $reason Why the student is withdrawing.
     * @param int $actorid Staff member.
     * @return int Number of units changed.
     */
    public static function apply(int $userid, int $cohortid, string $reason, int $actorid): int {
        global $DB;
        $units = self::preview($userid, $cohortid);
        if (!$units) {
            return 0;
        }
        $tx = $DB->start_delegated_transaction();
        $saved = [];
        foreach ($units as $u) {
            $row = $DB->get_record('block_trainingplan_userseq', [
                'userid' => $userid, 'cohortid' => $cohortid, 'courseid' => $u['courseid']], '*', MUST_EXIST);
            $saved[] = ['courseid' => $u['courseid'], 'outcome' => $row->outcome ?: 'NYS', 'manualoverride' => (int)$row->manualoverride];
            $row->manualoverride = 1;
            helper::set_outcome($row, 'W', 'withdraw', $actorid);
            self::set_schedule_status($userid, $cohortid, $u['courseid'], 'withdrawn');
        }
        $DB->insert_record('block_trainingplan_withdrawal', (object)[
            'userid' => $userid, 'cohortid' => $cohortid, 'reason' => $reason, 'units' => json_encode($saved),
            'changedby' => $actorid, 'timecreated' => time(), 'undone' => 0,
        ]);
        $tx->allow_commit();
        return count($saved);
    }

    /**
     * The newest withdrawal that has not been undone.
     *
     * @param int $userid
     * @param int $cohortid
     * @return array|null
     */
    public static function last_undoable(int $userid, int $cohortid): ?array {
        global $DB;
        $recs = $DB->get_records('block_trainingplan_withdrawal',
            ['userid' => $userid, 'cohortid' => $cohortid, 'undone' => 0], 'timecreated DESC, id DESC', '*', 0, 1);
        $r = reset($recs);
        if (!$r) {
            return null;
        }
        return ['id' => (int)$r->id, 'reason' => $r->reason, 'when' => userdate($r->timecreated), 'units' => count(json_decode($r->units, true))];
    }

    /**
     * Undo a withdrawal. Units staff have changed since are left as they are.
     *
     * @param int $batchid
     * @param int $actorid
     * @return int Number of units restored.
     */
    public static function undo(int $batchid, int $actorid): int {
        global $DB;
        $b = $DB->get_record('block_trainingplan_withdrawal', ['id' => $batchid, 'undone' => 0], '*', MUST_EXIST);
        $restored = 0;
        $tx = $DB->start_delegated_transaction();
        foreach (json_decode($b->units, true) as $u) {
            $row = $DB->get_record('block_trainingplan_userseq', [
                'userid' => $b->userid, 'cohortid' => $b->cohortid, 'courseid' => $u['courseid']]);
            if (!$row || $row->outcome !== 'W') {
                continue;
            }
            $row->manualoverride = (int)$u['manualoverride'];
            helper::set_outcome($row, $u['outcome'], 'withdraw_undo', $actorid);
            self::set_schedule_status($b->userid, $b->cohortid, $u['courseid'], 'pending');
            $restored++;
        }
        $DB->set_field('block_trainingplan_withdrawal', 'undone', 1, ['id' => $b->id]);
        $DB->set_field('block_trainingplan_withdrawal', 'undoneby', $actorid, ['id' => $b->id]);
        $DB->set_field('block_trainingplan_withdrawal', 'timeundone', time(), ['id' => $b->id]);
        $tx->allow_commit();
        return $restored;
    }

    /**
     * Set the schedule status for a unit if it has a schedule row (the cron recalculates it on its next run).
     *
     * @param int $userid
     * @param int $cohortid
     * @param int $courseid
     * @param string $status
     */
    private static function set_schedule_status(int $userid, int $cohortid, int $courseid, string $status): void {
        global $DB;
        $DB->set_field('block_trainingplan_schedule', 'status', $status,
            ['userid' => $userid, 'cohortid' => $cohortid, 'courseid' => $courseid]);
        $DB->set_field('block_trainingplan_schedule', 'timemodified', time(),
            ['userid' => $userid, 'cohortid' => $cohortid, 'courseid' => $courseid]);
    }
}
