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
 * Public Surveys: admin/sections.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:manage', $context);

$campaignid = required_param('campaignid', PARAM_INT);
$campaign = \local_publicsurvey\manager::get_campaign($campaignid);

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

$pageurl = new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $campaignid]);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(format_string($campaign->nom));
$PAGE->set_heading(get_string('pluginname', 'local_publicsurvey'));

// Ajout rapide d'une section.
if (optional_param('addsection', 0, PARAM_INT) && confirm_sesskey()) {
    $titre = required_param('titre', PARAM_TEXT);
    if (trim($titre) !== '') {
        \local_publicsurvey\manager::save_section($campaignid, $titre);
    }
    redirect($pageurl);
}

if ($action === 'setstate' && confirm_sesskey()) {
    $etat = required_param('etat', PARAM_ALPHA);
    if ($etat === 'publie' && \local_publicsurvey\manager::count_questions($campaignid) == 0) {
        redirect($pageurl, get_string('needquestion', 'local_publicsurvey'), null,
            \core\output\notification::NOTIFY_ERROR);
    }
    \local_publicsurvey\manager::set_state($campaignid, $etat);
    $messages = [
        'publie' => get_string('published', 'local_publicsurvey'),
        'ferme' => get_string('closed', 'local_publicsurvey'),
        'brouillon' => get_string('backtodraft', 'local_publicsurvey'),
    ];
    $returns = [
        'report' => new moodle_url('/local/publicsurvey/admin/report.php', ['campaignid' => $campaignid]),
        'settings' => new moodle_url('/local/publicsurvey/admin/campaign_edit.php', ['id' => $campaignid]),
    ];
    $return = optional_param('return', 'questions', PARAM_ALPHA);
    redirect($returns[$return] ?? $pageurl, $messages[$etat] ?? '', null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'deletesection' && $id && confirm_sesskey()) {
    \local_publicsurvey\manager::delete_section($id);
    redirect($pageurl, get_string('secdeleted', 'local_publicsurvey'));
}

if ($action === 'deletequestion' && $id && confirm_sesskey()) {
    \local_publicsurvey\manager::delete_question($id);
    redirect($pageurl, get_string('qdeleted', 'local_publicsurvey'));
}

echo $OUTPUT->header();
echo \local_publicsurvey\ui::admin_nav($campaign, 'questions');

$sections = \local_publicsurvey\manager::get_sections($campaignid);

foreach ($sections as $section) {
    echo html_writer::start_div('card mb-3');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h4', format_string($section->titre));

    $questions = \local_publicsurvey\manager::get_questions($section->id);
    if ($questions) {
        $table = new html_table();
        $table->head = [get_string('question', 'local_publicsurvey'), get_string('type', 'local_publicsurvey'), get_string('isrequired', 'local_publicsurvey'), ''];
        foreach ($questions as $q) {
            $table->data[] = [
                format_string($q->question),
                get_string('type_' . $q->type, 'local_publicsurvey'),
                $q->obligatoire ? get_string('yes') : get_string('no'),
                html_writer::link(new moodle_url('/local/publicsurvey/admin/question_form.php',
                    ['id' => $q->id, 'sectionid' => $section->id]), get_string('edit')) . ' | ' .
                html_writer::link(new moodle_url('/local/publicsurvey/admin/sections.php',
                    ['campaignid' => $campaignid, 'action' => 'deletequestion', 'id' => $q->id, 'sesskey' => sesskey()]),
                    get_string('delete'), ['data-confirm' => get_string('confirmq', 'local_publicsurvey')]),
            ];
        }
        echo html_writer::table($table);
    }

    echo html_writer::link(new moodle_url('/local/publicsurvey/admin/question_form.php', ['sectionid' => $section->id]),
        get_string('addquestion', 'local_publicsurvey'), ['class' => 'btn btn-outline-primary btn-sm']);
    echo ' ';
    echo html_writer::link(new moodle_url('/local/publicsurvey/admin/sections.php',
        ['campaignid' => $campaignid, 'action' => 'deletesection', 'id' => $section->id, 'sesskey' => sesskey()]),
        get_string('delsection', 'local_publicsurvey'), ['class' => 'btn btn-outline-danger btn-sm',
            'data-confirm' => get_string('confirmsec', 'local_publicsurvey')]);

    echo html_writer::end_div();
    echo html_writer::end_div();
}

// Formulaire d'ajout de section.
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false), 'class' => 'form-inline mt-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'addsection', 'value' => '1']);
echo html_writer::empty_tag('input', ['type' => 'text', 'name' => 'titre', 'placeholder' => get_string('newsection', 'local_publicsurvey'), 'class' => 'form-control mr-2', 'style' => 'width:300px']);
echo html_writer::tag('button', get_string('addsection', 'local_publicsurvey'), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
