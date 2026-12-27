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
 * Public Surveys: admin/index.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:manage', $context);

$PAGE->set_url(new moodle_url('/local/publicsurvey/admin/index.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_publicsurvey'));
$PAGE->set_heading(get_string('yoursurveys', 'local_publicsurvey'));

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

if ($action === 'delete' && $id && confirm_sesskey()) {
    \local_publicsurvey\manager::delete_campaign($id);
    redirect(new moodle_url('/local/publicsurvey/admin/index.php'), get_string('sdeleted', 'local_publicsurvey'));
}

echo $OUTPUT->header();
echo html_writer::start_div('ps-admin');

echo html_writer::start_div('d-flex flex-wrap align-items-center mb-4', ['style' => 'gap:10px']);
echo html_writer::link(new moodle_url('/local/publicsurvey/admin/campaign_edit.php'), get_string('create', 'local_publicsurvey'),
    ['class' => 'btn btn-primary']);
echo html_writer::link(new moodle_url('/local/publicsurvey/admin/import.php'),
    get_string('importbtn', 'local_publicsurvey'), ['class' => 'btn btn-outline-primary']);
if (has_capability('moodle/site:config', $context)) {
    echo html_writer::link(new moodle_url('/admin/settings.php', ['section' => 'local_publicsurvey_settings']),
        get_string('settings'), ['class' => 'btn btn-link']);
}
echo html_writer::end_div();

$campaigns = \local_publicsurvey\manager::get_campaigns();

if (empty($campaigns)) {
    echo html_writer::div(html_writer::tag('h4', get_string('nosurvey', 'local_publicsurvey')) .
        html_writer::tag('p', get_string('nosurveyhelp', 'local_publicsurvey')),
        'alert alert-info');
} else {
    $table = new html_table();
    $table->head = [get_string('survey', 'local_publicsurvey'), get_string('state', 'local_publicsurvey'), get_string('questions', 'local_publicsurvey'), get_string('answers', 'local_publicsurvey'), get_string('actions')];
    $table->attributes['class'] = 'generaltable';
    foreach ($campaigns as $c) {
        $publicurl = new moodle_url('/local/publicsurvey/public.php', ['token' => $c->token]);
        $actions = [
            html_writer::link(new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $c->id]), get_string('questions', 'local_publicsurvey'),
                ['class' => 'btn btn-sm btn-outline-primary']),
            html_writer::link(new moodle_url('/local/publicsurvey/admin/report.php', ['campaignid' => $c->id]), get_string('statistics', 'local_publicsurvey'),
                ['class' => 'btn btn-sm btn-outline-secondary']),
            html_writer::link($publicurl, get_string('open', 'local_publicsurvey'), ['target' => '_blank', 'class' => 'btn btn-sm btn-link']),
            html_writer::link(
                new moodle_url('/local/publicsurvey/admin/index.php', ['action' => 'delete', 'id' => $c->id, 'sesskey' => sesskey()]),
                get_string('delete'),
                ['class' => 'btn btn-sm btn-link text-danger',
                 'data-confirm' => get_string('confirms', 'local_publicsurvey')]
            ),
        ];
        $table->data[] = [
            html_writer::link(new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $c->id]),
                html_writer::tag('strong', \local_publicsurvey\ui::title_plain($c->nom))) .
                html_writer::div(get_string('createdon', 'local_publicsurvey', userdate($c->timecreated, get_string('strftimedatefullshort', 'langconfig'))), 'small text-muted'),
            \local_publicsurvey\ui::state_badge($c->etat),
            \local_publicsurvey\manager::count_questions($c->id),
            \local_publicsurvey\manager::count_responses($c->id),
            implode(' ', $actions),
        ];
    }
    echo html_writer::table($table);
}

echo html_writer::end_div();
echo $OUTPUT->footer();
