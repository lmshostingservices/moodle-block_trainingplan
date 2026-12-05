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

namespace block_trainingplan\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the Training Plan privacy provider.
 *
 * @package    block_trainingplan
 * @category   test
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_trainingplan\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Add plan rows for a student.
     *
     * @param int $userid Student.
     * @param int $changedby Who changed the outcome.
     */
    private function add_rows(int $userid, int $changedby = 0): void {
        global $DB;
        $now = time();
        $DB->insert_record('block_trainingplan_schedule', (object) [
            'userid' => $userid, 'cohortid' => 1, 'courseid' => 2, 'startdate' => $now, 'enddate' => $now + 86400,
            'progress' => 0.5, 'status' => 'pending', 'signdate' => $now, 'signature' => 'sig', 'timemodified' => $now,
        ]);
        $DB->insert_record('block_trainingplan_userseq', (object) [
            'userid' => $userid, 'cohortid' => 1, 'courseid' => 2, 'orderindex' => 0, 'outcome' => 'C',
            'manualoverride' => 0, 'timemodified' => $now,
        ]);
        $DB->insert_record('block_trainingplan_outcome_log', (object) [
            'userid' => $userid, 'courseid' => 2, 'cohortid' => 1, 'oldoutcome' => 'NYS', 'newoutcome' => 'C',
            'source' => 'manual_ui', 'changedby' => $changedby, 'timecreated' => $now,
        ]);
    }

    /**
     * Every metadata item and field has a language string.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('block_trainingplan'));
        $sm = get_string_manager();
        $this->assertCount(3, $collection->get_collection());
        foreach ($collection->get_collection() as $item) {
            $this->assertTrue($sm->string_exists($item->get_summary(), 'block_trainingplan'));
            foreach ($item->get_privacy_fields() as $identifier) {
                $this->assertTrue($sm->string_exists($identifier, 'block_trainingplan'), $identifier);
            }
        }
    }

    /**
     * Contexts, users, export and delete for one student; a teacher who changed an outcome is anonymised.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_user();
        $this->add_rows($student->id, $teacher->id);
        $this->add_rows($other->id);
        $context = \context_user::instance($student->id);

        $contextlist = provider::get_contexts_for_userid($student->id);
        $this->assertEquals([$context->id], $contextlist->get_contextids());
        $this->assertCount(1, provider::get_contexts_for_userid($teacher->id));

        $userlist = new userlist($context, 'block_trainingplan');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$student->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($student, 'block_trainingplan', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'block_trainingplan')]);
        $this->assertCount(1, $data->schedule);
        $this->assertCount(1, $data->sequence);
        $this->assertCount(1, $data->outcomelog);

        provider::delete_data_for_user(new approved_contextlist($student, 'block_trainingplan', [$context->id]));
        $this->assertFalse($DB->record_exists('block_trainingplan_schedule', ['userid' => $student->id]));
        $this->assertFalse($DB->record_exists('block_trainingplan_userseq', ['userid' => $student->id]));
        $this->assertFalse($DB->record_exists('block_trainingplan_outcome_log', ['userid' => $student->id]));
        $this->assertTrue($DB->record_exists('block_trainingplan_schedule', ['userid' => $other->id]));

        // The teacher's name is removed from logs about other students.
        $teachercontext = \context_user::instance($teacher->id);
        $DB->insert_record('block_trainingplan_outcome_log', (object) [
            'userid' => $other->id, 'courseid' => 2, 'cohortid' => 1, 'oldoutcome' => 'C', 'newoutcome' => 'NYC',
            'source' => 'manual_ui', 'changedby' => $teacher->id, 'timecreated' => time(),
        ]);
        provider::delete_data_for_users(new approved_userlist($teachercontext, 'block_trainingplan', [$teacher->id]));
        $this->assertFalse($DB->record_exists('block_trainingplan_outcome_log', ['changedby' => $teacher->id]));
        $this->assertEquals(2, $DB->count_records('block_trainingplan_outcome_log', ['userid' => $other->id]));

        provider::delete_data_for_all_users_in_context(\context_user::instance($other->id));
        $this->assertFalse($DB->record_exists('block_trainingplan_outcome_log', ['userid' => $other->id]));
    }
}
