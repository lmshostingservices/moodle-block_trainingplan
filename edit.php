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

require_once(__DIR__ . '/../../config.php');
require_login();
$sysctx = context_system::instance();
require_capability('block/trainingplan:manage', $sysctx);

$userid = required_param('userid', PARAM_INT);
$user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

// Page setup.
$PAGE->set_context($sysctx);
$PAGE->set_url(new moodle_url('/blocks/trainingplan/edit.php', ['userid' => $userid]));
$PAGE->set_title(get_string('edittitle', 'block_trainingplan', fullname($user)));
$PAGE->requires->js_call_amd('block_trainingplan/edit', 'init', [sesskey(), $userid]);
$PAGE->requires->js_call_amd('block_trainingplan/bulk', 'init', [
    'student', (new moodle_url('/blocks/trainingplan/ajax.php'))->out(false), sesskey(), $userid,
]);

echo $OUTPUT->header();

// Fetch all cohorts for this user.
$cohorts = $DB->get_records_sql("
    SELECT c.id, c.name
    FROM {cohort} c
    JOIN {cohort_members} m ON m.cohortid = c.id
    WHERE m.userid = ?", [$userid]);

echo html_writer::start_div('block_trainingplan-edit');
echo html_writer::tag('h1', get_string('editheading', 'block_trainingplan', fullname($user)), ['class' => 'mb-3']);

// Cohort selector.
$options = [];
foreach ($cohorts as $c) {
    $options[$c->id] = $c->name;
}
echo html_writer::select($options, 'tp-cohort', key($options), false, ['id' => 'tp-cohort', 'class' => 'form-select mb-3']);
echo html_writer::tag(
    'a',
    get_string('exportfullpdf', 'block_trainingplan'),
    [
        'href'  => new moodle_url('/blocks/trainingplan/exportpdf.php', ['userid' => $userid]),
        'class' => 'btn btn-secondary mb-3',
        'target' => '_blank',
    ]
);
echo html_writer::tag(
    'a',
    get_string('exportselectedpdf', 'block_trainingplan'),
    [
        'href'  => new moodle_url('/blocks/trainingplan/exportpdf_single.php', [
            'userid'   => $userid,
            'cohortid' => key($options), // Default cohort.
        ]),
        'class' => 'btn btn-secondary mb-3 ms-2',
        'id'    => 'tp-export-single',
        'target' => '_blank',
    ]
);

// Table container.
echo '<table id="tp-edit-table" class="table table-striped table-sm align-middle">';
echo '<thead><tr>
        <th>' . get_string('col_order', 'block_trainingplan') . '</th>
        <th>' . get_string('course') . '</th>
        <th>' . get_string('col_type', 'block_trainingplan') . '</th>
        <th>' . get_string('csv_startdate', 'block_trainingplan') . '</th>
        <th>' . get_string('csv_enddate', 'block_trainingplan') . '</th>
        <th>' . get_string('col_outcome', 'block_trainingplan') . '</th>
        <th>' . get_string('actions') . '</th>
      </tr></thead><tbody></tbody></table>
      <button id="tp-save-order" class="btn btn-primary mb-3 d-none">Save Order</button>
';

// Withdraw student: one step that sets W on every remaining applicable unit (never C, RPL, CT, NA or W).
echo '<div class="mb-3">
        <button type="button" id="tp-withdraw-open" class="btn btn-outline-danger">Withdraw student</button>
        <button type="button" id="tp-withdraw-undo" class="btn btn-outline-secondary ms-2 d-none"></button>
      </div>
      <div id="tp-withdraw-panel" class="card card-body mb-3 d-none">
        <h5 class="mb-2">Withdraw student from this Training Plan</h5>
        <p class="mb-2">These units will be set to <strong>W (Withdrawn)</strong>. Units already C, RPL, CT, N/A or W are not changed.</p>
        <ul id="tp-withdraw-units" class="mb-2"></ul>
        <label for="tp-withdraw-reason" class="form-label">Reason (required)</label>
        <textarea id="tp-withdraw-reason" class="form-control mb-2" rows="2"></textarea>
        <div class="form-check mb-2">
          <input type="checkbox" class="form-check-input" id="tp-withdraw-confirm">
          <label class="form-check-label" for="tp-withdraw-confirm">I confirm this student is withdrawing from the units listed.</label>
        </div>
        <div>
          <button type="button" id="tp-withdraw-apply" class="btn btn-danger" disabled>Withdraw student</button>
          <button type="button" id="tp-withdraw-cancel" class="btn btn-link">Cancel</button>
        </div>
        <div id="tp-withdraw-msg" class="mt-2"></div>
      </div>
';

echo html_writer::end_div();

echo $OUTPUT->footer();
