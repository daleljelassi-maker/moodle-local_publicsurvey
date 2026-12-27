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
 * Public Surveys: admin/import_form.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

class local_publicsurvey_import_form extends moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'h_source', get_string('yourquestions', 'local_publicsurvey'));
        $mform->setExpanded('h_source');

        $mform->addElement('textarea', 'texte', get_string('opt_paste', 'local_publicsurvey'),
            ['rows' => 16, 'cols' => 80, 'class' => 'ps-import-text',
             'placeholder' => get_string('importexample', 'local_publicsurvey')]);
        $mform->setType('texte', PARAM_RAW);

        $mform->addElement('filepicker', 'fichier', get_string('opt_word', 'local_publicsurvey'), null,
            ['accepted_types' => ['.docx'], 'maxbytes' => 10 * 1024 * 1024]);

        $mform->addElement('text', 'nom', get_string('opt_title', 'local_publicsurvey'), ['size' => 60]);
        $mform->setType('nom', PARAM_TEXT);
        $mform->addHelpButton('nom', 'importtitle', 'local_publicsurvey');

        $this->add_action_buttons(true, get_string('analyse', 'local_publicsurvey'));
    }

    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);
        $hastext = trim($data['texte'] ?? '') !== '';
        $hasfile = false;
        if (!empty($data['fichier'])) {
            $fs = get_file_storage();
            $usercontext = context_user::instance($USER->id);
            $hasfile = !empty($fs->get_area_files($usercontext->id, 'user', 'draft', $data['fichier'], 'id', false));
        }
        if (!$hastext && !$hasfile) {
            $errors['texte'] = get_string('err_import', 'local_publicsurvey');
        }
        return $errors;
    }
}
