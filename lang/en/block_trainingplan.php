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
 * block_trainingplan file.
 *
 * @package    block_trainingplan
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['active'] = 'Active';
$string['admininlinetip'] = 'Tip: Use filters, then export CSV or send reminders via the actions menu.';
$string['allcohorts'] = 'All cohorts';
$string['blockname'] = 'Training Plan';
$string['cohort'] = 'Cohort';
$string['completed'] = 'Completed';
$string['completiondate'] = 'Completion date';
$string['core'] = 'Core';
$string['course'] = 'Course';
$string['cron_send_overdue_digest'] = 'Send overdue training plan digest to trainers';
$string['cron_update_trainingplan_status'] = 'Update training plan status';
$string['defaultduration'] = 'Default duration (days)';
$string['defaultduration_desc'] = 'Duration automatically assigned to new training plan units.';
$string['defaultfee'] = 'Default fee';
$string['defaultfee_desc'] = 'Fee assigned automatically when new cohort sync enrolment is detected.';
$string['digestcol_behind'] = 'Courses behind';
$string['digestcol_blocker'] = 'Stuck on';
$string['digestcol_days'] = 'Days behind';
$string['digestcol_due'] = 'Was due';
$string['digestcol_learner'] = 'Learner';
$string['digestintro'] = '{$a} learner(s) on your courses have a training plan that has fallen behind schedule. Each is listed against the course they are currently stuck on.';
$string['digestmore'] = '...and {$a} more not shown. See the Training Plan admin view for the full list.';
$string['digestsubject'] = 'Training plans behind schedule: {$a} learner(s)';
$string['duedate'] = 'Due date';
$string['durationdays'] = 'Duration (days)';
$string['elective'] = 'Elective';
$string['enddate'] = 'End date';
$string['excludedrecipients'] = 'Never send digests to (user IDs)';
$string['excludedrecipients_desc'] = 'Comma-separated user IDs that will never receive the overdue digest, regardless of what role they hold. Useful for test accounts that have been given a teacher role, or for staff who should not be chased. Leave empty to send to every eligible trainer.';
$string['exportcsv'] = 'Export CSV';
$string['fee'] = 'Fee';
$string['marksheet'] = 'marksheet';
$string['messageprovider:overduedigest'] = 'Training plan overdue digest (trainers)';
$string['messageprovider:reminder'] = 'Training plan reminders';
$string['messageprovider:risknotification'] = 'Training plan at-risk alerts';
$string['no'] = 'No';
$string['noplans'] = 'No training plans found.';
$string['notapplicable'] = 'Not applicable';
$string['notificationheading'] = 'Notification safety controls';
$string['notificationheading_desc'] = 'These settings control whether this plugin is allowed to send any message at all. They fail closed: if notifications are disabled, nothing is sent, and every suppressed send is written to the cron log so you can see who would have been notified.';
$string['notificationsenabled'] = 'Enable notifications';
$string['notificationsenabled_desc'] = 'Master switch. Untick this to immediately stop the plugin sending any notification, email or message to anyone - suppressed sends are still written to the cron log, so you can see what would have gone out. This is the emergency stop.';
$string['notsigned'] = 'Not yet signed';
$string['notyet'] = 'Not yet started';
$string['outcome_c'] = 'C = Competency Achieved';
$string['outcome_ct'] = 'CT = Credit Transfer';
$string['outcome_ip'] = 'IP = In Progress';
$string['outcome_nys'] = 'NYS = Not Yet Started';
$string['outcome_rpl'] = 'RPL = Recognition of Prior Learning';
$string['outcomelegend'] = 'Outcome legend';
$string['overduecutoff'] = 'Ignore plans overdue before (date)';
$string['overduecutoff_desc'] = 'Plans whose blocking course fell due BEFORE this date are treated as pre-existing backlog and are never included in the digest. Format <code>YYYY-MM-DD</code>. This is set to the install date automatically, so any backlog that already existed when you installed the plugin is not chased. Anything that falls behind AFTER this date is chased, and stays in the digest until it is resolved. Clear this field to include the full backlog - on a mature site that can mean a large number of emails at once.';
$string['pdf_hide_na'] = 'Exclude N/A units from PDF export';
$string['pdf_hide_na_desc'] = 'When enabled, units with an N/A outcome are omitted from the exported training plan PDF. Off by default — omitting units from a signed compliance document should be a deliberate, approved choice.';
$string['pending'] = 'Pending';
$string['pluginname'] = 'Training Plan';
$string['privacy:metadata:outcomelog'] = 'A log of every change to a student\'s unit outcome.';
$string['privacy:metadata:outcomelog:changedby'] = 'The user who made the change (0 for automatic changes).';
$string['privacy:metadata:outcomelog:cohortid'] = 'The cohort the plan belongs to.';
$string['privacy:metadata:outcomelog:courseid'] = 'The course (unit) whose outcome changed.';
$string['privacy:metadata:outcomelog:newoutcome'] = 'The new outcome.';
$string['privacy:metadata:outcomelog:oldoutcome'] = 'The previous outcome.';
$string['privacy:metadata:outcomelog:source'] = 'What made the change, such as a teacher or the scheduled task.';
$string['privacy:metadata:outcomelog:timecreated'] = 'When the change was made.';
$string['privacy:metadata:outcomelog:userid'] = 'The student whose outcome changed.';
$string['privacy:metadata:schedule'] = 'Each student\'s training plan schedule, progress and sign-off.';
$string['privacy:metadata:schedule:cohortid'] = 'The cohort the plan belongs to.';
$string['privacy:metadata:schedule:courseid'] = 'The course (unit) in the plan.';
$string['privacy:metadata:schedule:enddate'] = 'When the student is due to finish the unit.';
$string['privacy:metadata:schedule:lastrisknotif'] = 'When the student was last notified that they are at risk of falling behind.';
$string['privacy:metadata:schedule:progress'] = 'The student\'s progress in the unit.';
$string['privacy:metadata:schedule:signature'] = 'The student\'s signature on the training plan.';
$string['privacy:metadata:schedule:signdate'] = 'When the student signed the training plan.';
$string['privacy:metadata:schedule:startdate'] = 'When the student is due to start the unit.';
$string['privacy:metadata:schedule:status'] = 'The status of the unit for the student.';
$string['privacy:metadata:schedule:timemodified'] = 'When the record was last changed.';
$string['privacy:metadata:schedule:userid'] = 'The student the schedule belongs to.';
$string['privacy:metadata:userseq'] = 'Each student\'s own order of units in the training plan, with their outcomes.';
$string['privacy:metadata:userseq:cohortid'] = 'The cohort the plan belongs to.';
$string['privacy:metadata:userseq:courseid'] = 'The course (unit) in the plan.';
$string['privacy:metadata:userseq:enddate'] = 'When the student is due to finish the unit.';
$string['privacy:metadata:userseq:manualoverride'] = 'Whether a teacher set the outcome by hand.';
$string['privacy:metadata:userseq:orderindex'] = 'The unit\'s position in the student\'s plan.';
$string['privacy:metadata:userseq:outcome'] = 'The student\'s outcome for the unit.';
$string['privacy:metadata:userseq:startdate'] = 'When the student is due to start the unit.';
$string['privacy:metadata:userseq:timemodified'] = 'When the record was last changed.';
$string['privacy:metadata:userseq:userid'] = 'The student the plan belongs to.';
$string['progress'] = 'Progress';
$string['remindersubject'] = 'Training Plan Reminder';
$string['searchuser'] = 'Search user';
$string['sendcompletionemails'] = 'Send course completion emails';
$string['sendcompletionemails_desc'] = 'When enabled, training plan completions marked by the scheduled task may send Moodle course completion emails. When disabled, the task suppresses those emails.';
$string['signaccept'] = 'Sign & Accept Training Plan';
$string['signature'] = 'Signature';
$string['signdesc'] = 'By clicking Confirm, you acknowledge and accept your Training Plan schedule.';
$string['signed'] = 'Signed';
$string['signedon'] = 'Training plan signed on';
$string['startdate'] = 'Start date';
$string['status'] = 'Status';
$string['student'] = 'Student';
$string['task_activate_units'] = 'Activate scheduled training plan units';
$string['testrecipients'] = 'Test recipients (user IDs)';
$string['testrecipients_desc'] = 'Comma-separated list of Moodle user IDs, for example <code>2, 145</code>. If this field is not empty, ONLY these users can receive a message; every other recipient is skipped and logged. Use this to test safely on a live site. Clear this field to send to all intended recipients.';
$string['trainingplan'] = 'Training Plan';
$string['trainingplan:addinstance'] = 'Add a new Training Plan block';
$string['trainingplan:manage'] = 'Manage training plan settings';
$string['trainingplan:myaddinstance'] = 'Add a new Training Plan block to the Dashboard';
$string['trainingplan:receiveoverduedigest'] = 'Receive the overdue training plan digest';
$string['trainingplan:view'] = 'View the training plan block';
$string['trainingplansigned'] = 'Signed Training Plans';
$string['type'] = 'Type';
$string['unitname'] = 'Unit name';
$string['versionrepair_done'] = 'Recorded version corrected from {$a->from} to {$a->to}. Moodle can now upgrade this plugin normally.';
$string['versionrepair_gotonotifications'] = 'Go to Notifications';
$string['versionrepair_next'] = 'Now go to Site administration → Notifications and run the upgrade. It will bring the plugin up to the version of the files already installed, and apply anything this site had missed.';
$string['versionrepair_notneeded'] = 'Nothing to repair — the recorded version already matches the installed files.';
$string['versionrepair_title'] = 'Repair recorded plugin version';
$string['yes'] = 'Yes';
