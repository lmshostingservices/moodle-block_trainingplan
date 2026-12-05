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
 * Privacy Subsystem implementation for block_trainingplan.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_trainingplan\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for block_trainingplan.
 *
 * Each student's schedule, ordered plan and outcome history are personal data. They are
 * reported, exported and deleted in the student's user context.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Tables keyed by student userid. */
    private const USERTABLES = [
        'block_trainingplan_schedule',
        'block_trainingplan_userseq',
        'block_trainingplan_outcome_log',
    ];

    /**
     * Describe the personal data stored by this plugin.
     *
     * @param collection $collection The collection to add items to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('block_trainingplan_schedule', [
            'userid' => 'privacy:metadata:schedule:userid',
            'cohortid' => 'privacy:metadata:schedule:cohortid',
            'courseid' => 'privacy:metadata:schedule:courseid',
            'startdate' => 'privacy:metadata:schedule:startdate',
            'enddate' => 'privacy:metadata:schedule:enddate',
            'progress' => 'privacy:metadata:schedule:progress',
            'status' => 'privacy:metadata:schedule:status',
            'signdate' => 'privacy:metadata:schedule:signdate',
            'signature' => 'privacy:metadata:schedule:signature',
            'lastrisknotif' => 'privacy:metadata:schedule:lastrisknotif',
            'timemodified' => 'privacy:metadata:schedule:timemodified',
        ], 'privacy:metadata:schedule');

        $collection->add_database_table('block_trainingplan_userseq', [
            'userid' => 'privacy:metadata:userseq:userid',
            'cohortid' => 'privacy:metadata:userseq:cohortid',
            'courseid' => 'privacy:metadata:userseq:courseid',
            'orderindex' => 'privacy:metadata:userseq:orderindex',
            'startdate' => 'privacy:metadata:userseq:startdate',
            'enddate' => 'privacy:metadata:userseq:enddate',
            'outcome' => 'privacy:metadata:userseq:outcome',
            'manualoverride' => 'privacy:metadata:userseq:manualoverride',
            'timemodified' => 'privacy:metadata:userseq:timemodified',
        ], 'privacy:metadata:userseq');

        $collection->add_database_table('block_trainingplan_outcome_log', [
            'userid' => 'privacy:metadata:outcomelog:userid',
            'courseid' => 'privacy:metadata:outcomelog:courseid',
            'cohortid' => 'privacy:metadata:outcomelog:cohortid',
            'oldoutcome' => 'privacy:metadata:outcomelog:oldoutcome',
            'newoutcome' => 'privacy:metadata:outcomelog:newoutcome',
            'source' => 'privacy:metadata:outcomelog:source',
            'changedby' => 'privacy:metadata:outcomelog:changedby',
            'timecreated' => 'privacy:metadata:outcomelog:timecreated',
        ], 'privacy:metadata:outcomelog');

        return $collection;
    }

    /**
     * Whether the user has any data in this plugin.
     *
     * @param int $userid The user ID.
     * @return bool
     */
    private static function user_has_data(int $userid): bool {
        global $DB;
        foreach (self::USERTABLES as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                return true;
            }
        }
        return $DB->record_exists('block_trainingplan_outcome_log', ['changedby' => $userid]);
    }

    /**
     * Get the contexts that hold data for a user: their own user context.
     *
     * @param int $userid The user ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (self::user_has_data($userid)) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * Get the users who have data in a context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_USER && self::user_has_data((int) $context->instanceid)) {
            $userlist->add_user((int) $context->instanceid);
        }
    }

    /**
     * Export the user's training plan data.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_USER || (int) $context->instanceid !== $userid) {
                continue;
            }
            $base = [get_string('pluginname', 'block_trainingplan')];

            $schedule = [];
            foreach ($DB->get_records('block_trainingplan_schedule', ['userid' => $userid], 'id') as $r) {
                $schedule[] = (object) [
                    'cohortid' => $r->cohortid,
                    'courseid' => $r->courseid,
                    'startdate' => transform::datetime($r->startdate),
                    'enddate' => transform::datetime($r->enddate),
                    'progress' => $r->progress,
                    'status' => $r->status,
                    'signdate' => $r->signdate ? transform::datetime($r->signdate) : null,
                    'signature' => $r->signature,
                    'timemodified' => transform::datetime($r->timemodified),
                ];
            }

            $sequence = [];
            foreach ($DB->get_records('block_trainingplan_userseq', ['userid' => $userid], 'cohortid, orderindex') as $r) {
                $sequence[] = (object) [
                    'cohortid' => $r->cohortid,
                    'courseid' => $r->courseid,
                    'orderindex' => $r->orderindex,
                    'startdate' => $r->startdate ? transform::datetime($r->startdate) : null,
                    'enddate' => $r->enddate ? transform::datetime($r->enddate) : null,
                    'outcome' => $r->outcome,
                    'manualoverride' => transform::yesno($r->manualoverride),
                ];
            }

            $log = [];
            $select = 'userid = :userid OR changedby = :changedby';
            $params = ['userid' => $userid, 'changedby' => $userid];
            foreach ($DB->get_records_select('block_trainingplan_outcome_log', $select, $params, 'timecreated, id') as $r) {
                $log[] = (object) [
                    'aboutyou' => transform::yesno((int) $r->userid === $userid),
                    'changedbyyou' => transform::yesno((int) $r->changedby === $userid),
                    'courseid' => $r->courseid,
                    'cohortid' => $r->cohortid,
                    'oldoutcome' => $r->oldoutcome,
                    'newoutcome' => $r->newoutcome,
                    'source' => $r->source,
                    'timecreated' => transform::datetime($r->timecreated),
                ];
            }

            writer::with_context($context)->export_data($base, (object) [
                'schedule' => $schedule,
                'sequence' => $sequence,
                'outcomelog' => $log,
            ]);
        }
    }

    /**
     * Delete a user's data. Their own rows are removed; where they changed another
     * student's outcome, the log keeps the change but no longer names them.
     *
     * @param int $userid The user ID.
     */
    private static function delete_user(int $userid): void {
        global $DB;
        foreach (self::USERTABLES as $table) {
            $DB->delete_records($table, ['userid' => $userid]);
        }
        $DB->set_field('block_trainingplan_outcome_log', 'changedby', 0, ['changedby' => $userid]);
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel == CONTEXT_USER) {
            self::delete_user((int) $context->instanceid);
        }
    }

    /**
     * Delete data for one user in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && (int) $context->instanceid === $userid) {
                self::delete_user($userid);
            }
        }
    }

    /**
     * Delete data for the approved users in a context.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            if ((int) $userid === (int) $context->instanceid) {
                self::delete_user((int) $userid);
            }
        }
    }
}
