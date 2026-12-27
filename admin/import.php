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
 * Public Surveys: admin/import.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Import d'un questionnaire Word (.docx) => sondage à l'état brouillon.
require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/import_form.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:manage', $context);

$pageurl = new moodle_url('/local/publicsurvey/admin/import.php');
$returnurl = new moodle_url('/local/publicsurvey/admin/index.php');

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('importbtn', 'local_publicsurvey'));
$PAGE->set_heading(get_string('importbtn', 'local_publicsurvey'));

use local_publicsurvey\docx_importer;

// ---------- Étape 3 : création du brouillon ----------
if (optional_param('create', 0, PARAM_BOOL)) {
    require_sesskey();
    if (optional_param('cancel', '', PARAM_RAW) !== '') {
        unset($SESSION->local_publicsurvey_import);
        redirect($returnurl);
    }
    $survey = $SESSION->local_publicsurvey_import ?? null;
    if (empty($survey) || empty($survey['sections'])) {
        redirect($pageurl, get_string('noimport', 'local_publicsurvey'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $titre = trim(optional_param('nom', '', PARAM_TEXT));
    if ($titre !== '') {
        $survey['titre'] = core_text::substr($titre, 0, 255);
    }
    $campaignid = docx_importer::create_campaign($survey);
    unset($SESSION->local_publicsurvey_import);
    redirect(
        new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $campaignid]),
        get_string('imported', 'local_publicsurvey', $survey['nbquestions']),
        null, \core\output\notification::NOTIFY_SUCCESS
    );
}

$form = new local_publicsurvey_import_form();

if ($form->is_cancelled()) {
    unset($SESSION->local_publicsurvey_import);
    redirect($returnurl);
}

// ---------- Étape 2 : analyse et aperçu ----------
if ($data = $form->get_data()) {
    $tmp = $form->save_temp_file('fichier');
    $filename = $tmp ? $form->get_new_filename('fichier') : '';
    try {
        if ($tmp) {
            // Un fichier Word a été déposé : il est prioritaire sur le texte collé.
            $survey = docx_importer::parse_file($tmp);
        } else {
            $survey = docx_importer::parse_text((string) $data->texte);
        }
    } catch (\Throwable $e) {
        if ($tmp) {
            @unlink($tmp);
        }
        redirect($pageurl, get_string('importfail', 'local_publicsurvey', $e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($tmp) {
        @unlink($tmp);
    }

    if (trim($data->nom ?? '') !== '') {
        $survey['titre'] = trim($data->nom);
    }
    if (empty($survey['titre'])) {
        $survey['titre'] = preg_replace('/\.docx$/i', '', (string) $filename) ?: get_string('importedname', 'local_publicsurvey');
        $survey['warnings'][] = get_string('notitle', 'local_publicsurvey', $survey['titre']);
    }
    $SESSION->local_publicsurvey_import = $survey;

    echo $OUTPUT->header();
    echo \local_publicsurvey\ui::admin_nav(null, 'import');

    if (empty($survey['sections'])) {
        echo $OUTPUT->notification(get_string('noquestionfound', 'local_publicsurvey'), 'notifyproblem');
        echo $OUTPUT->single_button($pageurl, get_string('restart', 'local_publicsurvey'), 'get');
        echo $OUTPUT->footer();
        exit;
    }

    echo $OUTPUT->notification(get_string('previewnote', 'local_publicsurvey'), 'notifymessage');

    if (!empty($survey['warnings'])) {
        $items = array_map(fn($w) => html_writer::tag('li', s($w)), $survey['warnings']);
        echo $OUTPUT->notification(get_string('tocheck', 'local_publicsurvey') . html_writer::tag('ul', implode('', $items)), 'notifywarning');
    }

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'create', 'value' => 1]);

    echo html_writer::start_div('form-group mb-3');
    echo html_writer::tag('label', html_writer::tag('strong', get_string('f_title', 'local_publicsurvey')), ['for' => 'ps-import-nom']);
    echo html_writer::empty_tag('input', ['type' => 'text', 'name' => 'nom', 'id' => 'ps-import-nom',
        'value' => $survey['titre'], 'class' => 'form-control', 'maxlength' => 255]);
    echo html_writer::end_div();

    if ($survey['description'] !== '') {
        echo html_writer::tag('p', html_writer::tag('strong', get_string('f_description', 'local_publicsurvey') . ' : ') . nl2br(s($survey['description'])));
    }
    if (($survey['remerciement'] ?? '') !== '') {
        echo html_writer::tag('p', html_writer::tag('strong', get_string('f_thanks', 'local_publicsurvey') . ' : ') . nl2br(s($survey['remerciement'])));
    }
    echo html_writer::tag('p', get_string('counts', 'local_publicsurvey', (object) ['s' => count($survey['sections']), 'q' => $survey['nbquestions']]));

    foreach ($survey['sections'] as $section) {
        echo html_writer::start_div('card mb-3');
        echo html_writer::start_div('card-body');
        echo html_writer::tag('h4', s($section['titre']));
        $table = new html_table();
        $table->head = ['#', get_string('question', 'local_publicsurvey'), get_string('type', 'local_publicsurvey'), get_string('choices', 'local_publicsurvey'), get_string('options', 'local_publicsurvey')];
        $table->attributes['class'] = 'generaltable table-sm';
        foreach ($section['questions'] as $i => $q) {
            $flags = [];
            if ($q['obligatoire']) {
                $flags[] = get_string('isrequired', 'local_publicsurvey');
            }
            if ($q['is_filter']) {
                $flags[] = get_string('filter', 'local_publicsurvey');
            }
            if (!empty($q['condition_valeur'])) {
                $flags[] = s(shorten_text($q['condition_texte'], 40)) . ' = ' . s($q['condition_valeur']);
            }
            $choix = $q['type'] === 'note' ? '0 - 10' : implode('<br>', array_map('s', $q['options']));
            $table->data[] = [
                $i + 1,
                s($q['question']),
                get_string('type_' . $q['type'], 'local_publicsurvey'),
                $choix,
                implode('<br>', $flags),
            ];
        }
        echo html_writer::table($table);
        echo html_writer::end_div();
        echo html_writer::end_div();
    }

    echo html_writer::tag('button', get_string('createdraft', 'local_publicsurvey'), ['type' => 'submit', 'class' => 'btn btn-primary']);
    echo ' ';
    echo html_writer::tag('button', get_string('cancel_', 'local_publicsurvey'), ['type' => 'submit', 'name' => 'cancel', 'value' => 1, 'class' => 'btn btn-secondary']);
    echo html_writer::end_tag('form');

    echo $OUTPUT->footer();
    exit;
}

// ---------- Étape 1 : dépôt du fichier ----------
echo $OUTPUT->header();
echo \local_publicsurvey\ui::admin_nav(null, 'import');

echo html_writer::div(get_string('importhelp', 'local_publicsurvey'), 'alert alert-info');

$form->display();
echo $OUTPUT->footer();
