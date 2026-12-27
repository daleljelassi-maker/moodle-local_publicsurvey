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
 * Public Surveys: admin/export_pdf.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/pdflib.php');

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:viewreports', $context);

$campaignid = required_param('campaignid', PARAM_INT);
$campaign = \local_publicsurvey\manager::get_campaign($campaignid);

$filterquestions = \local_publicsurvey\manager::get_filter_questions($campaignid);
$activefilters = [];
foreach ($filterquestions as $fq) {
    $val = optional_param('filtre_' . $fq->id, '', PARAM_TEXT);
    if ($val !== '') {
        $activefilters[$fq->id] = $val;
    }
}
$responseids = \local_publicsurvey\manager::get_filtered_response_ids($campaignid, $activefilters);
$nb = \local_publicsurvey\manager::count_responses($campaignid, $responseids);

$doc = new pdf();
$doc->SetCreator(get_string('pluginname', 'local_publicsurvey'));
$doc->SetTitle(trim(str_replace(["*", "|"], ["", " "], $campaign->nom)));
$doc->SetMargins(15, 15, 15);
$doc->SetAutoPageBreak(true, 15);
$doc->AddPage();

$doc->SetFont('freesans', 'B', 16);
$doc->MultiCell(0, 10, trim(str_replace(["*", "|"], ["", " "], $campaign->nom)), 0, 'L');
$doc->SetFont('freesans', '', 10);
$doc->MultiCell(0, 6, get_string('reportdate', 'local_publicsurvey', userdate(time(), get_string('strftimedatetimeshort', 'langconfig'))), 0, 'L');
if (!empty($activefilters)) {
    $labels = [];
    foreach ($filterquestions as $fq) {
        if (isset($activefilters[$fq->id])) {
            $labels[] = format_string($fq->question) . ' = ' . $activefilters[$fq->id];
        }
    }
    $doc->MultiCell(0, 6, get_string('filterby', 'local_publicsurvey') . ' ' . implode(' | ', $labels), 0, 'L');
}
$doc->Ln(2);
$doc->SetFont('freesans', 'B', 12);
$doc->MultiCell(0, 8, get_string('answers', 'local_publicsurvey') . ' : ' . $nb, 0, 'L');
$doc->Ln(4);

if ($nb > 0) {
    $questions = \local_publicsurvey\manager::get_all_questions_for_campaign($campaignid);
    foreach ($questions as $q) {
        $doc->SetFont('freesans', 'B', 11);
        $doc->MultiCell(0, 7, format_string($q->question), 0, 'L');
        $doc->SetFont('freesans', '', 10);

        if (in_array($q->type, ['radio', 'checkbox', 'select'])) {
            $stats = \local_publicsurvey\manager::stats_for_question($q->id, $responseids);
            $total = array_sum($stats);
            // Multiple choice: percentages are based on the number of respondents, as on screen.
            $base = $total;
            if ($q->type === 'checkbox') {
                $ids = $DB->get_fieldset_select('local_publicsurvey_answer', 'responseid', 'questionid = ?', [$q->id]);
                $base = count($responseids === null ? $ids : array_intersect($ids, $responseids));
            }
            if ($total == 0) {
                $doc->MultiCell(0, 6, get_string('noanswer', 'local_publicsurvey'), 0, 'L');
            } else {
                foreach ($stats as $texte => $count) {
                    $pct = round(($count / $base) * 100);
                    $doc->MultiCell(0, 6, "- {$texte} : {$count} ({$pct}%)", 0, 'L');
                }
            }
        } else if ($q->type === 'note') {
            $avg = \local_publicsurvey\manager::average_note($q->id, $responseids);
            $doc->MultiCell(0, 6, get_string('average', 'local_publicsurvey') . ' : ' . ($avg !== null ? round($avg, 2) : '-'), 0, 'L');
        } else {
            global $DB;
            $params = ['questionid' => $q->id];
            $sql = "SELECT id, valeur FROM {local_publicsurvey_answer} WHERE questionid = :questionid";
            if ($responseids !== null) {
                if (!empty($responseids)) {
                    [$insql, $inparams] = $DB->get_in_or_equal($responseids, SQL_PARAMS_NAMED);
                    $sql .= " AND responseid $insql";
                    $params = array_merge($params, $inparams);
                } else {
                    $sql .= " AND 1=0";
                }
            }
            $sql .= " ORDER BY id DESC";
            $answers = $DB->get_records_sql($sql, $params, 0, 10);
            if (empty($answers)) {
                $doc->MultiCell(0, 6, get_string('noanswer', 'local_publicsurvey'), 0, 'L');
            } else {
                $doc->MultiCell(0, 6, get_string('excerpt', 'local_publicsurvey'), 0, 'L');
                foreach ($answers as $a) {
                    $doc->MultiCell(0, 6, '- ' . $a->valeur, 0, 'L');
                }
            }
        }
        $doc->Ln(3);
    }
} else {
    $doc->SetFont('freesans', '', 10);
    $doc->MultiCell(0, 6, get_string('noanswer', 'local_publicsurvey'), 0, 'L');
}

$doc->Output(clean_filename($campaign->nom) . '.pdf', 'D');
