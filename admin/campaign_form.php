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
 * Public Surveys: admin/campaign_form.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once($CFG->libdir . '/formslib.php');

class local_publicsurvey_campaign_form extends moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'nom', get_string('f_title', 'local_publicsurvey'), ['size' => 60]);
        $mform->setType('nom', PARAM_TEXT);
        $mform->addRule('nom', get_string('required', 'local_publicsurvey'), 'required', null, 'client');
        $mform->addElement('static', 'nomhelp', '', get_string('f_titlehelp', 'local_publicsurvey'));

        $mform->addElement('textarea', 'description', get_string('f_description', 'local_publicsurvey'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);

        $mform->addElement('textarea', 'message_fin', get_string('f_thanks', 'local_publicsurvey'), ['rows' => 3, 'cols' => 60,
            'placeholder' => get_string('f_thanksph', 'local_publicsurvey')]);
        $mform->setType('message_fin', PARAM_TEXT);

        $mform->addElement('select', 'etat', get_string('state', 'local_publicsurvey'), [
            'brouillon' => get_string('state_draft_long', 'local_publicsurvey'),
            'publie' => get_string('state_live_long', 'local_publicsurvey'),
            'ferme' => get_string('state_closed_long', 'local_publicsurvey'),
        ]);

        $mform->addElement('date_selector', 'datedebut', get_string('f_start', 'local_publicsurvey'), ['optional' => true]);
        $mform->addElement('date_selector', 'datefin', get_string('f_end', 'local_publicsurvey'), ['optional' => true]);

        $mform->addElement('text', 'temoin_duree', get_string('f_duration', 'local_publicsurvey'), ['size' => 5]);
        $mform->setType('temoin_duree', PARAM_INT);

        $mform->addElement('advcheckbox', 'uneparip', '', get_string('f_onepip', 'local_publicsurvey'));

        $this->add_action_buttons(true, get_string('save', 'local_publicsurvey'));
    }
}
