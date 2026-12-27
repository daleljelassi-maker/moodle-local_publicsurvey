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
 * Public Surveys: settings.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_publicsurvey_cat', get_string('pluginname', 'local_publicsurvey')));

    $ADMIN->add('local_publicsurvey_cat', new admin_externalpage('local_publicsurvey',
        get_string('yoursurveys', 'local_publicsurvey'),
        new moodle_url('/local/publicsurvey/admin/index.php'), 'local/publicsurvey:manage'));

    $settings = new admin_settingpage('local_publicsurvey_settings', get_string('publicpages', 'local_publicsurvey'));
    $settings->add(new admin_setting_configtext('local_publicsurvey/organisation',
        get_string('organisation', 'local_publicsurvey'), get_string('organisation_desc', 'local_publicsurvey'), '', PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_publicsurvey/siteurl',
        get_string('siteurl', 'local_publicsurvey'), get_string('siteurl_desc', 'local_publicsurvey'), '', PARAM_URL));
    $ADMIN->add('local_publicsurvey_cat', $settings);
}
