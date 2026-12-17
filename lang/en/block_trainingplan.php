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
$string['bulk_allunits'] = 'All units';
$string['bulk_applied'] = 'Done. Updated {$a->records} record(s) for {$a->students} student(s) across {$a->units} unit(s). Protected or skipped: {$a->locked} locked, {$a->competent} competent, {$a->dates} with dates that do not work.';
$string['bulk_applyto'] = 'Apply to';
$string['bulk_button'] = 'Bulk Update';
$string['bulk_confirm'] = 'Confirm & apply';
$string['bulk_enddate'] = 'End date';
$string['bulk_filtered'] = 'Everyone matching the filter ({$a} students)';
$string['bulk_lock'] = 'Lock these units (Manual Override) so later bulk updates skip them';
$string['bulk_nochange'] = 'Choose a start date, end date or outcome to change.';
$string['bulk_nochangeopt'] = '(leave unchanged)';
$string['bulk_nostudents'] = 'No students were chosen.';
$string['bulk_nounits'] = 'Choose at least one unit, or tick All units.';
$string['bulk_outcome'] = 'Outcome';
$string['bulk_preview'] = 'Preview';
$string['bulk_previewresult'] = 'This will update {$a->records} record(s) for {$a->students} student(s) across {$a->units} unit(s). Protected or skipped: {$a->locked} locked, {$a->competent} competent, {$a->dates} with dates that do not work.';
$string['bulk_selectunits'] = 'Tick the units to update first.';
$string['bulk_specific'] = 'Specific units';
$string['bulk_startdate'] = 'Start date';
$string['bulk_ticked'] = 'The {$a} student(s) I ticked';
$string['bulk_title'] = 'Bulk Update';
$string['bulk_units'] = 'Units to update';
$string['bulk_updateselected'] = 'Update Selected';
$string['bulk_wholefinish'] = 'Finish the whole plan on';
$string['bulk_wholehelp'] = 'Shifts each plan so it starts or finishes on this date, keeping the normal length of every unit. Locked, competent and N/A units keep their dates.';
$string['bulk_wholeplan'] = 'Whole plan';
$string['bulk_wholestart'] = 'Start the whole plan on';
$string['bulk_working'] = 'Working...';
$string['clear'] = 'Clear';
$string['cohort'] = 'Cohort';
$string['col_order'] = 'Order';
$string['col_outcome'] = 'Outcome';
$string['col_type'] = 'Type';
$string['completed'] = 'Completed';
$string['completiondate'] = 'Completion date';
$string['core'] = 'Core';
$string['course'] = 'Course';
$string['cron_send_overdue_digest'] = 'Send overdue training plan digest to trainers';
$string['cron_update_trainingplan_status'] = 'Update training plan status';
$string['csv_enddate'] = 'End date';
$string['csv_overdue'] = 'Overdue';
$string['csv_progress'] = 'Progress %';
$string['csv_signature'] = 'Signature';
$string['csv_startdate'] = 'Start date';
$string['csv_student'] = 'Student';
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
$string['drawsignature'] = 'Please draw your signature below:';
$string['duedate'] = 'Due date';
$string['durationdays'] = 'Duration (days)';
$string['editheading'] = 'Edit training plan for {$a}';
$string['edittitle'] = 'Edit training plan - {$a}';
$string['elective'] = 'Elective';
$string['enddate'] = 'End date';
$string['error_ajax'] = 'The server could not be reached. Please try again.';
$string['error_invaliddata'] = 'Invalid data. Please check your inputs.';
$string['error_invaliddate'] = 'Invalid date';
$string['error_invaliddates'] = 'End date must be later than the start date. Please correct the dates.';
$string['error_invalidorder'] = 'Invalid order data';
$string['error_nosequence'] = 'No existing sequence';
$string['error_savefailed'] = 'Failed to save training plan. Please try again.';
$string['error_server'] = 'The server returned an error.';
$string['error_unexpected'] = 'An unexpected error occurred while saving.';
$string['excludedrecipients'] = 'Never send digests to (user IDs)';
$string['excludedrecipients_desc'] = 'Comma-separated user IDs that will never receive the overdue digest, regardless of what role they hold. Useful for test accounts that have been given a teacher role, or for staff who should not be chased. Leave empty to send to every eligible trainer.';
$string['exportcsv'] = 'Export CSV';
$string['exportfullpdf'] = 'Export full training plan (PDF)';
$string['exportselectedpdf'] = 'Export selected training plan (PDF)';
$string['fee'] = 'Fee';
$string['invalidjson'] = 'Invalid JSON from server.';
$string['invalidresponse'] = 'Server returned invalid response.';
$string['manual'] = 'Manual';
$string['marksheet'] = 'marksheet';
$string['messageprovider:overduedigest'] = 'Training plan overdue digest (trainers)';
$string['messageprovider:reminder'] = 'Training plan reminders';
$string['messageprovider:risknotification'] = 'Training plan at-risk alerts';
$string['movedown'] = 'Move down';
$string['moveup'] = 'Move up';
$string['no'] = 'No';
$string['nocohort'] = 'No cohort selected.';
$string['nocontent'] = 'No training plan content available.';
$string['nocourses'] = 'No courses found for this cohort.';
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
$string['pdffooter'] = 'Generated by Training Plan';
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
$string['reminder_empty'] = 'Please enter a message.';
$string['reminder_intro'] = 'This message will be sent to {$a} selected learner(s) via Moodle messaging.';
$string['reminderplaceholder'] = 'Enter reminder message...';
$string['reminders_sent'] = 'Reminders sent to {$a} learner(s).';
$string['remindersubject'] = 'Training Plan Reminder';
$string['risk_message'] = 'You are at risk of not completing your course: {$a->course}.
Please complete it by {$a->date} to avoid suspension.';
$string['risk_subject'] = 'Training plan alert: at risk';
$string['save'] = 'Save';
$string['save_failed'] = 'Save failed';
$string['savesignature'] = 'Save signature';
$string['searchplaceholder'] = 'Search by name or email...';
$string['searchuser'] = 'Search user';
$string['send'] = 'Send';
$string['send_failed'] = 'Send failed: {$a}';
$string['sendcompletionemails'] = 'Send course completion emails';
$string['sendcompletionemails_desc'] = 'When enabled, training plan completions marked by the scheduled task may send Moodle course completion emails. When disabled, the task suppresses those emails.';
$string['sending'] = 'Sending...';
$string['sendreminder'] = 'Send reminder';
$string['sendreminderselected'] = 'Send reminder to selected';
$string['signaccept'] = 'Sign & Accept Training Plan';
$string['signature'] = 'Signature';
$string['signdesc'] = 'By clicking Confirm, you acknowledge and accept your Training Plan schedule.';
$string['signed'] = 'Signed';
$string['signedon'] = 'Training plan signed on';
$string['signplan'] = 'Sign plan';
$string['signtrainingplan'] = 'Sign training plan';
$string['startdate'] = 'Start date';
$string['startdate_updated'] = 'Start date updated';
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
$string['unit_core'] = 'Core';
$string['unit_elective'] = 'Elective';
$string['unitname'] = 'Unit name';
$string['unknowncourse'] = 'Course {$a}';
$string['unknownuser'] = 'User {$a}';
$string['versionrepair_done'] = 'Recorded version corrected from {$a->from} to {$a->to}. Moodle can now upgrade this plugin normally.';
$string['versionrepair_gotonotifications'] = 'Go to Notifications';
$string['versionrepair_next'] = 'Now go to Site administration → Notifications and run the upgrade. It will bring the plugin up to the version of the files already installed, and apply anything this site had missed.';
$string['versionrepair_notneeded'] = 'Nothing to repair — the recorded version already matches the installed files.';
$string['versionrepair_title'] = 'Repair recorded plugin version';
$string['yes'] = 'Yes';
