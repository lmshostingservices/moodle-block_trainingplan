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
 * Bulk Update (many students) and Update Selected (one student, many units) for the Training Plan.
 *
 * @module     block_trainingplan/bulk
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/str'], function($, Str) {
    const KEYS = ['bulk_allunits', 'bulk_applied', 'bulk_applyto', 'bulk_button', 'bulk_confirm', 'bulk_enddate',
        'bulk_filtered', 'bulk_lock', 'bulk_nochangeopt', 'bulk_outcome', 'bulk_preview', 'bulk_previewresult',
        'bulk_selectunits', 'bulk_specific', 'bulk_startdate', 'bulk_ticked', 'bulk_title', 'bulk_units',
        'bulk_updateselected', 'bulk_wholefinish', 'bulk_wholehelp', 'bulk_wholeplan', 'bulk_wholestart',
        'bulk_working'];
    const OUTCOMES = ['NYS', 'IP', 'RPL', 'CT', 'NA'];
    const LOCKING = ['RPL', 'CT', 'NA'];
    const S = {};
    let ajaxurl = '';
    let sesskey = '';

    /**
     * Escape text for HTML.
     *
     * @param {String} v
     * @return {String}
     */
    const esc = v => String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    /**
     * Fill a language string template such as "{$a->records}".
     *
     * @param {String} tpl
     * @param {Object|Number} a
     * @return {String}
     */
    const fill = (tpl, a) => {
        if (typeof a !== 'object') {
            return tpl.replace('{$a}', a);
        }
        return tpl.replace(/\{\$a->(\w+)\}/g, (m, k) => (a[k] === undefined ? m : a[k]));
    };

    /**
     * Call the plugin AJAX endpoint.
     *
     * @param {Object} data
     * @return {Promise}
     */
    const call = data => $.ajax({url: ajaxurl, method: 'POST', dataType: 'json', data: Object.assign({sesskey: sesskey}, data)});

    /**
     * Build and open the modal.
     *
     * @param {Object} cfg Options: title, scope ('admin'|'student'), ctx (who), onDone.
     */
    function openModal(cfg) {
        $('#tp-bulk-modal').remove();
        const admin = cfg.scope === 'admin';
        const outcomeOpts = '<option value="">' + esc(S.bulk_nochangeopt) + '</option>' +
            OUTCOMES.map(o => '<option value="' + o + '">' + (o === 'NA' ? 'N/A' : o) + '</option>').join('');
        const html = '<div id="tp-bulk-modal" style="position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:2000;' +
            'display:flex;align-items:flex-start;justify-content:center;overflow:auto;padding:24px;">' +
            '<div class="card card-body" style="max-width:720px;width:100%;">' +
            '<h4 class="mb-3">' + esc(cfg.title) + '</h4>' +
            (admin ? '<div class="mb-3"><label class="fw-bold d-block">' + esc(S.bulk_applyto) + '</label>' +
                '<div class="form-check"><input class="form-check-input" type="radio" name="tp-b-mode" id="tp-b-m-sel" value="selected">' +
                '<label class="form-check-label" for="tp-b-m-sel" id="tp-b-m-sel-l"></label></div>' +
                '<div class="form-check"><input class="form-check-input" type="radio" name="tp-b-mode" id="tp-b-m-fil" value="filter">' +
                '<label class="form-check-label" for="tp-b-m-fil" id="tp-b-m-fil-l"></label></div></div>' +
                '<div class="mb-3"><label class="fw-bold d-block">What to update</label>' +
                '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="tp-b-what" id="tp-b-w-units" value="units" checked>' +
                '<label class="form-check-label" for="tp-b-w-units">' + esc(S.bulk_specific) + '</label></div>' +
                '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="tp-b-what" id="tp-b-w-whole" value="whole">' +
                '<label class="form-check-label" for="tp-b-w-whole">' + esc(S.bulk_wholeplan) + '</label></div></div>' : '') +
            '<div id="tp-b-units-box" class="mb-3"><label class="fw-bold d-block">' + esc(S.bulk_units) + '</label>' +
            '<div class="form-check"><input class="form-check-input" type="checkbox" id="tp-b-allunits">' +
            '<label class="form-check-label" for="tp-b-allunits">' + esc(S.bulk_allunits) + '</label></div>' +
            '<div id="tp-b-unitlist" class="border rounded p-2" style="max-height:200px;overflow:auto;"></div></div>' +
            '<div id="tp-b-fields">' +
            '<div class="row g-2 mb-2"><div class="col"><label class="form-label">' + esc(S.bulk_startdate) + '</label>' +
            '<input type="date" id="tp-b-start" class="form-control"></div>' +
            '<div class="col"><label class="form-label">' + esc(S.bulk_enddate) + '</label>' +
            '<input type="date" id="tp-b-end" class="form-control"></div>' +
            '<div class="col"><label class="form-label">' + esc(S.bulk_outcome) + '</label>' +
            '<select id="tp-b-outcome" class="form-select">' + outcomeOpts + '</select></div></div>' +
            '<div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="tp-b-lock">' +
            '<label class="form-check-label" for="tp-b-lock">' + esc(S.bulk_lock) + '</label></div></div>' +
            (admin ? '<div id="tp-b-whole" class="mb-3 d-none"><select id="tp-b-wholemode" class="form-select mb-2">' +
                '<option value="start">' + esc(S.bulk_wholestart) + '</option>' +
                '<option value="finish">' + esc(S.bulk_wholefinish) + '</option></select>' +
                '<input type="date" id="tp-b-wholedate" class="form-control mb-1">' +
                '<div class="small text-muted">' + esc(S.bulk_wholehelp) + '</div></div>' : '') +
            '<div id="tp-b-msg" class="alert alert-info d-none"></div>' +
            '<div class="d-flex gap-2">' +
            (admin ? '<button type="button" class="btn btn-outline-primary" id="tp-b-preview">' + esc(S.bulk_preview) + '</button>' : '') +
            '<button type="button" class="btn btn-primary" id="tp-b-apply"' + (admin ? ' disabled' : '') + '>' +
            esc(admin ? S.bulk_confirm : cfg.title) + '</button>' +
            '<button type="button" class="btn btn-link" id="tp-b-cancel">' + esc(S.cancel) + '</button>' +
            '</div></div></div>';
        $('body').append(html);
        const $m = $('#tp-bulk-modal');
        const msg = (text, cls) => $('#tp-b-msg').removeClass('d-none alert-info alert-danger alert-success')
            .addClass(cls || 'alert-info').text(text);
        const isWhole = () => admin && $('input[name=tp-b-what]:checked').val() === 'whole';

        /**
         * Everything the server needs to know about who and what.
         *
         * @return {Object}
         */
        const payload = () => {
            const d = {};
            if (admin) {
                const mode = $('input[name=tp-b-mode]:checked').val() || 'selected';
                d.mode = mode;
                if (mode === 'selected') {
                    d.pairs = cfg.ctx.pairs;
                } else {
                    d.cohortid = cfg.ctx.cohortid;
                    d.search = cfg.ctx.search;
                }
            } else {
                d.userid = cfg.ctx.userid;
                d.cohortid = cfg.ctx.cohortid;
            }
            if (isWhole()) {
                d.wholeplan = $('#tp-b-wholemode').val();
                d.wholedate = $('#tp-b-wholedate').val();
            } else {
                d.startdate = $('#tp-b-start').val();
                d.enddate = $('#tp-b-end').val();
                d.outcome = $('#tp-b-outcome').val();
                d.lock = $('#tp-b-lock').is(':checked') ? 1 : 0;
                if (admin) {
                    if ($('#tp-b-allunits').is(':checked')) {
                        d.allunits = 1;
                    } else {
                        d.courseids = $('#tp-b-unitlist input:checked').map((i, e) => e.value).get();
                    }
                } else {
                    d.courseids = cfg.ctx.courseids;
                }
            }
            return d;
        };

        const resetPreview = () => {
            if (admin) {
                $('#tp-b-apply').prop('disabled', true);
                $('#tp-b-msg').addClass('d-none');
            }
        };

        const loadUnits = () => {
            if (!admin) {
                $('#tp-b-units-box').addClass('d-none');
                return;
            }
            const d = payload();
            d.action = 'bulk_units';
            $('#tp-b-unitlist').text(S.bulk_working);
            call(d).done(res => {
                const list = (res.units || []).map(u => '<div class="form-check"><input class="form-check-input" type="checkbox" ' +
                    'id="tp-b-u' + u.courseid + '" value="' + u.courseid + '"><label class="form-check-label" for="tp-b-u' +
                    u.courseid + '">' + esc(u.name) + '</label></div>').join('');
                $('#tp-b-unitlist').html(list);
                if (d.mode === 'filter') {
                    $('#tp-b-m-fil-l').text(fill(S.bulk_filtered, res.students));
                }
            });
        };

        if (admin) {
            $('#tp-b-m-sel-l').text(fill(S.bulk_ticked, cfg.ctx.pairs.length));
            $('#tp-b-m-fil-l').text(fill(S.bulk_filtered, '…'));
            const hasTicked = cfg.ctx.pairs.length > 0;
            $('#tp-b-m-sel').prop('disabled', !hasTicked).prop('checked', hasTicked);
            $('#tp-b-m-fil').prop('checked', !hasTicked);
            // Count of everyone matching the filter.
            call({action: 'bulk_units', mode: 'filter', cohortid: cfg.ctx.cohortid, search: cfg.ctx.search}).done(res => {
                $('#tp-b-m-fil-l').text(fill(S.bulk_filtered, res.students));
            });
            loadUnits();
            $m.on('change', 'input[name=tp-b-mode]', () => {
                resetPreview();
                loadUnits();
            });
            $m.on('change', 'input[name=tp-b-what]', () => {
                const whole = isWhole();
                $('#tp-b-whole').toggleClass('d-none', !whole);
                $('#tp-b-units-box, #tp-b-fields').toggleClass('d-none', whole);
                resetPreview();
            });
        }
        $m.on('change input', 'input, select', () => {
            resetPreview();
        });
        $m.on('change', '#tp-b-outcome', function() {
            $('#tp-b-lock').prop('checked', LOCKING.indexOf($(this).val()) !== -1);
        });
        $m.on('change', '#tp-b-allunits', function() {
            $('#tp-b-unitlist input').prop('disabled', $(this).is(':checked'));
        });
        $('#tp-b-cancel').on('click', () => $m.remove());

        $('#tp-b-preview').on('click', () => {
            const d = payload();
            d.action = 'bulk_preview';
            msg(S.bulk_working);
            call(d).done(res => {
                if (res.status !== 'ok') {
                    msg(res.message || 'Error', 'alert-danger');
                    return;
                }
                msg(fill(S.bulk_previewresult, {records: res.records, students: res.students, units: res.units,
                    locked: res.skippedlocked, competent: res.skippedcompetent, dates: res.skippeddates}),
                    res.records ? 'alert-info' : 'alert-danger');
                $('#tp-b-apply').prop('disabled', !res.records);
            }).fail(() => msg('Error', 'alert-danger'));
        });

        $('#tp-b-apply').on('click', () => {
            const d = payload();
            d.action = admin ? 'bulk_apply' : 'update_selected';
            msg(S.bulk_working);
            $('#tp-b-apply').prop('disabled', true);
            call(d).done(res => {
                if (res.status !== 'ok') {
                    msg(res.message || 'Error', 'alert-danger');
                    $('#tp-b-apply').prop('disabled', false);
                    return;
                }
                msg(fill(S.bulk_applied, {records: res.records, students: res.students, units: res.units,
                    locked: res.skippedlocked, competent: res.skippedcompetent, dates: res.skippeddates}), 'alert-success');
                setTimeout(() => {
                    $m.remove();
                    if (cfg.onDone) {
                        cfg.onDone(res);
                    }
                }, 2500);
            }).fail(() => {
                msg('Error', 'alert-danger');
                $('#tp-b-apply').prop('disabled', false);
            });
        });
    }

    /**
     * Add the Bulk Update button to the main Training Plan screen.
     */
    function initAdmin() {
        const $btn = $('<button type="button" id="tp-bulk-btn" class="btn btn-sm btn-primary">' + esc(S.bulk_button) + '</button>');
        $('#tp-send-reminder-btn').before($btn);
        $btn.on('click', () => {
            const pairs = $('#tp-table tbody tr').has('.tp-select-row:checked').map((i, tr) =>
                $(tr).data('userid') + ':' + $(tr).data('cohortid')).get();
            openModal({
                title: S.bulk_title,
                scope: 'admin',
                ctx: {pairs: pairs, cohortid: parseInt($('#tp-cohort').val() || 0, 10), search: ($('#tp-search').val() || '').trim()},
                onDone: () => $('#tp-refresh').trigger('click')
            });
        });
    }

    /**
     * Add checkboxes and the Update Selected button to one student's Training Plan.
     *
     * @param {Number} userid
     */
    function initStudent(userid) {
        const $table = $('#tp-edit-table');
        const $btn = $('<button type="button" id="tp-update-selected" class="btn btn-primary mb-2">' +
            esc(S.bulk_updateselected) + '</button>');
        $table.before($btn);
        const decorate = () => {
            const $head = $table.find('thead tr');
            if (!$head.find('.tp-sel-head').length) {
                $head.prepend('<th class="tp-sel-head"><input type="checkbox" id="tp-sel-all" title="Select all"></th>');
            }
            $table.find('tbody tr[data-courseid]').each(function() {
                if (!$(this).find('.tp-sel').length) {
                    $(this).prepend('<td class="tp-sel"><input type="checkbox" class="tp-sel-row"></td>');
                }
            });
        };
        new MutationObserver(decorate).observe($table.find('tbody')[0], {childList: true});
        decorate();
        $table.on('change', '#tp-sel-all', function() {
            $table.find('.tp-sel-row').prop('checked', $(this).is(':checked'));
        });
        $btn.on('click', () => {
            const courseids = $table.find('tbody tr').has('.tp-sel-row:checked').map((i, tr) => $(tr).data('courseid')).get();
            if (!courseids.length) {
                window.alert(S.bulk_selectunits);
                return;
            }
            openModal({
                title: S.bulk_updateselected,
                scope: 'student',
                ctx: {userid: userid, cohortid: parseInt($('#tp-cohort').val(), 10), courseids: courseids},
                onDone: () => window.location.reload()
            });
        });
    }

    return {
        /**
         * Start the right screen.
         *
         * @param {String} scope 'admin' or 'student'.
         * @param {String} url AJAX endpoint.
         * @param {String} key Session key.
         * @param {Number} userid Student (student screen only).
         */
        init: function(scope, url, key, userid) {
            ajaxurl = url;
            sesskey = key;
            Str.get_strings(KEYS.map(k => ({key: k, component: 'block_trainingplan'}))
                .concat([{key: 'cancel', component: 'moodle'}])).then(strings => {
                KEYS.forEach((k, i) => {
                    S[k] = strings[i];
                });
                S.cancel = strings[KEYS.length];
                if (scope === 'admin') {
                    initAdmin();
                } else {
                    initStudent(userid);
                }
                return true;
            }).catch(() => false);
        }
    };
});
