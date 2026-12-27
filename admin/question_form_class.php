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
 * Public Surveys: admin/question_form_class.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once($CFG->libdir . '/formslib.php');

class local_publicsurvey_question_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $sectionid = $this->_customdata['sectionid'];
        $existingquestions = $this->_customdata['existingquestions']; // [id => texte]

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'sectionid', $sectionid);
        $mform->setType('sectionid', PARAM_INT);

        $mform->addElement('textarea', 'question', get_string('question', 'local_publicsurvey'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('question', PARAM_TEXT);
        $mform->addRule('question', get_string('required', 'local_publicsurvey'), 'required', null, 'client');

        $mform->addElement('select', 'type', get_string('f_type', 'local_publicsurvey'), [
            'radio' => get_string('type_radio', 'local_publicsurvey'),
            'checkbox' => get_string('type_checkbox', 'local_publicsurvey'),
            'select' => get_string('type_select', 'local_publicsurvey'),
            'note' => get_string('type_note', 'local_publicsurvey'),
            'texte' => get_string('type_texte', 'local_publicsurvey'),
            'zonetexte' => get_string('type_zonetexte', 'local_publicsurvey'),
        ]);

        $mform->addElement('textarea', 'options', get_string('f_choices', 'local_publicsurvey'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('options', PARAM_TEXT);
        $mform->hideIf('options', 'type', 'in', ['note', 'texte', 'zonetexte']);
        $mform->addElement('advcheckbox', 'obligatoire', '', get_string('f_required', 'local_publicsurvey'));

        $mform->addElement('advcheckbox', 'is_filter', '', get_string('f_filter', 'local_publicsurvey'));

        $condoptions = ['' => get_string('f_nocond', 'local_publicsurvey')] + $existingquestions;
        $mform->addElement('select', 'condition_questionid', get_string('f_cond', 'local_publicsurvey'), $condoptions);
        $mform->addElement('text', 'condition_valeur', get_string('f_condvalue', 'local_publicsurvey'));
        $mform->setType('condition_valeur', PARAM_TEXT);

        $this->add_action_buttons(true, get_string('save', 'local_publicsurvey'));
    }
}
