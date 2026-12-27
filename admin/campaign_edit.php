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
 * Public Surveys: admin/campaign_edit.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/campaign_form.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:manage', $context);

$id = optional_param('id', 0, PARAM_INT);

$PAGE->set_url(new moodle_url('/local/publicsurvey/admin/campaign_edit.php', ['id' => $id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_publicsurvey'));
$PAGE->set_heading(get_string('pluginname', 'local_publicsurvey'));

$returnurl = new moodle_url('/local/publicsurvey/admin/index.php');

$form = new local_publicsurvey_campaign_form();

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    $campaignid = \local_publicsurvey\manager::save_campaign($data);
    if (empty($data->id)) {
        redirect(new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $campaignid]),
            get_string('created', 'local_publicsurvey'));
    } else {
        redirect(new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $data->id]), get_string('settingssaved', 'local_publicsurvey'));
    }
}

if ($id) {
    $campaign = \local_publicsurvey\manager::get_campaign($id);
    $campaign->description = $campaign->description ?? '';
    $form->set_data($campaign);
}

echo $OUTPUT->header();
if ($id) {
    echo \local_publicsurvey\ui::admin_nav($campaign, 'settings');
} else {
    echo \local_publicsurvey\ui::admin_nav(null, 'new');
    echo html_writer::tag('h3', get_string('newsurvey', 'local_publicsurvey'));
}
$form->display();
echo $OUTPUT->footer();
