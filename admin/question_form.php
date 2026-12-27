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
 * Public Surveys: admin/question_form.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/question_form_class.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:manage', $context);

$id = optional_param('id', 0, PARAM_INT);
$sectionid = optional_param('sectionid', 0, PARAM_INT);

if ($id) {
    $question = \local_publicsurvey\manager::get_question($id);
    $sectionid = $question->sectionid;
}

$section = $DB->get_record('local_publicsurvey_section', ['id' => $sectionid], '*', MUST_EXIST);
$campaignid = $section->campaignid;

$PAGE->set_url(new moodle_url('/local/publicsurvey/admin/question_form.php', ['id' => $id, 'sectionid' => $sectionid]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('question', 'local_publicsurvey'));
$PAGE->set_heading(format_string($section->titre));

$returnurl = new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $campaignid]);

// Questions existantes de la campagne, pour les conditions d'affichage.
$existingquestions = [];
foreach (\local_publicsurvey\manager::get_all_questions_for_campaign($campaignid) as $q) {
    if (!$id || $q->id != $id) {
        $existingquestions[$q->id] = shorten_text(format_string($q->question), 60);
    }
}

$form = new local_publicsurvey_question_form(null, ['sectionid' => $sectionid, 'existingquestions' => $existingquestions]);

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    \local_publicsurvey\manager::save_question($data);
    redirect($returnurl, get_string('qsaved', 'local_publicsurvey'));
}

if ($id) {
    $question->options = '';
    $opts = \local_publicsurvey\manager::get_options($id);
    if ($opts) {
        $question->options = implode("\n", array_map(fn($o) => $o->texte, $opts));
    }
    $form->set_data($question);
}

echo $OUTPUT->header();
echo \local_publicsurvey\ui::admin_nav(\local_publicsurvey\manager::get_campaign($campaignid), 'questions');
echo html_writer::tag('h4', get_string($id ? 'editquestion' : 'newquestion', 'local_publicsurvey') . ' - ' . format_string($section->titre));
$form->display();
echo $OUTPUT->footer();
