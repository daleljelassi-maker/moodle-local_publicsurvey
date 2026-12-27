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
 * Public Surveys: admin/export.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');

use local_publicsurvey\manager;

require_login();
require_capability('local/publicsurvey:viewreports', context_system::instance());

$campaignid = required_param('campaignid', PARAM_INT);
$campaign = manager::get_campaign($campaignid);
$questions = manager::get_all_questions_for_campaign($campaignid);

// Answers come from anonymous visitors: stop spreadsheets from reading them as formulas.
$safe = function(string $value): string {
    $value = str_replace("\n", ', ', $value);
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
};

$csv = new csv_export_writer('semicolon');
$csv->set_filename(clean_filename($campaign->nom));
$header = [get_string('date')];
foreach ($questions as $q) {
    $header[] = $safe(format_string($q->question));
}
$csv->add_data($header);
foreach (manager::get_responses($campaignid) as $r) {
    $byquestion = [];
    foreach (manager::get_answers_for_response($r->id) as $a) {
        $byquestion[$a->questionid] = (string) $a->valeur;
    }
    $row = [userdate($r->timecreated, get_string('strftimedatetimeshort', 'langconfig'))];
    foreach ($questions as $q) {
        $row[] = $safe($byquestion[$q->id] ?? '');
    }
    $csv->add_data($row);
}
$csv->download_file();
