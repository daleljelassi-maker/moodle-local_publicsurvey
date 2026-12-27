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
 * Public Surveys: submit.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Receives the answers of the public survey page. No login on purpose.

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_publicsurvey\manager;

$token = required_param('token', PARAM_ALPHANUM);
$formurl = new moodle_url('/local/publicsurvey/public.php', ['token' => $token]);
$thanksurl = new moodle_url('/local/publicsurvey/thankyou.php', ['token' => $token]);
if (!data_submitted() || !confirm_sesskey()) {
    redirect($formurl);
}

$campaign = manager::get_campaign_by_token($token);
if (!$campaign || !manager::is_open($campaign) || (!empty($campaign->uneparip) && manager::has_already_responded($campaign->id))) {
    // The public page explains why.
    redirect($formurl);
}

$expected = $SESSION->local_publicsurvey_captcha[$campaign->id] ?? null;
if ($expected === null || (int) trim(optional_param('captcha_answer', '', PARAM_ALPHANUM)) !== (int) $expected) {
    redirect($formurl, get_string('captchawrong', 'local_publicsurvey'), null, \core\output\notification::NOTIFY_ERROR);
}

$answers = [];
$values = [];
foreach (manager::get_all_questions_for_campaign($campaign->id) as $q) {
    // A conditional question only counts when the expected answer was given.
    if ($q->condition_questionid && !in_array((string) $q->condition_valeur, $values[$q->condition_questionid] ?? [], true)) {
        continue;
    }
    $field = 'q' . $q->id;
    $options = array_values(array_map(fn($o) => $o->texte, manager::get_options($q->id)));
    if ($q->type === 'checkbox') {
        $given = optional_param_array($field, [], PARAM_RAW_TRIMMED);
        $given = array_values(array_intersect($options, $given));
    } else {
        $value = trim(optional_param($field, '', PARAM_RAW_TRIMMED));
        if ($q->type === 'radio' || $q->type === 'select') {
            $valid = in_array($value, $options, true);
        } else if ($q->type === 'note') {
            $valid = ctype_digit($value) && (int) $value <= 10;
        } else {
            $value = core_text::substr(clean_param($value, PARAM_TEXT), 0, $q->type === 'zonetexte' ? 5000 : 500);
            $valid = $value !== '';
        }
        $given = $valid ? [$value] : [];
    }
    if (!$given) {
        if ($q->obligatoire) {
            redirect($formurl, get_string('missinganswer', 'local_publicsurvey'), null,
                \core\output\notification::NOTIFY_ERROR);
        }
        continue;
    }
    $values[$q->id] = $given;
    $answers[$q->id] = $given;
}

unset($SESSION->local_publicsurvey_captcha[$campaign->id]);
manager::save_response($campaign, $answers);
redirect($thanksurl);
