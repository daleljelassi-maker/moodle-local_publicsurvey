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
 * Public Surveys: admin/report.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_publicsurvey\manager;

require_login();
$context = context_system::instance();
require_capability('local/publicsurvey:viewreports', $context);

$campaignid = required_param('campaignid', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 25;
$campaign = manager::get_campaign($campaignid);

$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('statistics', 'local_publicsurvey') . ' - ' . \local_publicsurvey\ui::title_plain($campaign->nom));
$PAGE->set_heading(get_string('pluginname', 'local_publicsurvey'));

// ---------- Filtres croisés ----------
$filterquestions = manager::get_filter_questions($campaignid);
$activefilters = [];
foreach ($filterquestions as $fq) {
    $val = optional_param('filtre_' . $fq->id, '', PARAM_TEXT);
    if ($val !== '') {
        $activefilters[$fq->id] = $val;
    }
}
$urlparams = ['campaignid' => $campaignid];
foreach ($activefilters as $qid => $val) {
    $urlparams['filtre_' . $qid] = $val;
}
$PAGE->set_url(new moodle_url('/local/publicsurvey/admin/report.php', $urlparams + ($page ? ['page' => $page] : [])));
$responseids = manager::get_filtered_response_ids($campaignid, $activefilters);
$nb = manager::count_responses($campaignid, $responseids);
$questions = manager::get_all_questions_for_campaign($campaignid);

$PAGE->requires->js_call_amd('local_publicsurvey/admin', 'init');
echo $OUTPUT->header();
if (has_capability('local/publicsurvey:manage', $context)) {
    echo \local_publicsurvey\ui::admin_nav($campaign, 'report');
} else {
    echo html_writer::tag('h2', \local_publicsurvey\ui::title_plain($campaign->nom));
}
echo html_writer::start_div('ps-admin ps-report');

// ---------- Barre filtres + exports ----------
echo html_writer::start_div('ps-report-toolbar');
if (!empty($filterquestions)) {
    echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'ps-filters', 'action' => (new moodle_url('/local/publicsurvey/admin/report.php'))->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'campaignid', 'value' => $campaignid]);
    echo html_writer::span(get_string('filterby', 'local_publicsurvey'), 'ps-filters-label');
    foreach ($filterquestions as $fq) {
        $options = manager::get_options($fq->id);
        echo html_writer::start_tag('label', ['class' => 'ps-filter']);
        echo html_writer::span(shorten_text(format_string($fq->question), 40));
        echo html_writer::start_tag('select', ['name' => 'filtre_' . $fq->id, 'class' => 'custom-select custom-select-sm',
            'data-autosubmit' => 1]);
        echo html_writer::tag('option', get_string('all', 'local_publicsurvey'), ['value' => '']);
        foreach ($options as $opt) {
            $sel = (isset($activefilters[$fq->id]) && $activefilters[$fq->id] === $opt->texte) ? ['selected' => 'selected'] : [];
            echo html_writer::tag('option', s($opt->texte), ['value' => $opt->texte] + $sel);
        }
        echo html_writer::end_tag('select');
        echo html_writer::end_tag('label');
    }
    if (!empty($activefilters)) {
        echo html_writer::link(new moodle_url('/local/publicsurvey/admin/report.php', ['campaignid' => $campaignid]),
            get_string('reset', 'local_publicsurvey'), ['class' => 'btn btn-sm btn-link']);
    }
    echo html_writer::tag('noscript', html_writer::tag('button', get_string('filter', 'local_publicsurvey'), ['type' => 'submit', 'class' => 'btn btn-sm btn-primary']));
    echo html_writer::end_tag('form');
}
echo html_writer::start_div('ps-exports');
echo html_writer::link(new moodle_url('/local/publicsurvey/admin/export.php', ['campaignid' => $campaignid]),
    get_string('dlcsv', 'local_publicsurvey'), ['class' => 'btn btn-sm btn-outline-success']);
echo html_writer::link(new moodle_url('/local/publicsurvey/admin/export_pdf.php', $urlparams),
    'PDF', ['class' => 'btn btn-sm btn-outline-danger']);
echo html_writer::end_div();
echo html_writer::end_div();

// ---------- Chiffres clés ----------
$last = null;
$all = manager::get_responses($campaignid);
if ($responseids !== null) {
    $all = array_filter($all, fn($r) => in_array($r->id, $responseids));
}
if ($all) {
    $last = reset($all)->timecreated;
}
$kpis = [
    [get_string(empty($activefilters) ? 'answers' : 'answersfiltered', 'local_publicsurvey'), $nb, 'a'],
    [get_string('questions', 'local_publicsurvey'), count($questions), 'b'],
    [get_string('lastanswer', 'local_publicsurvey'), $last ? userdate($last, get_string('strftimedatetimeshort', 'langconfig')) : '-', 'c'],
];
echo html_writer::start_div('ps-kpis');
foreach ($kpis as [$label, $value, $color]) {
    echo html_writer::div(html_writer::div(s($value), 'ps-kpi-value') . html_writer::div($label, 'ps-kpi-label'),
        'ps-kpi ps-kpi-' . $color);
}
echo html_writer::end_div();

if ($nb == 0) {
    echo $OUTPUT->notification(get_string(empty($activefilters) ? 'noanswersyet' : 'noanswersfilter', 'local_publicsurvey'), 'notifymessage');
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    exit;
}

// =====================================================================
// 1. Tableau des réponses (une ligne par répondant)
// =====================================================================
echo html_writer::tag('h3', get_string('anstable', 'local_publicsurvey'), ['class' => 'ps-report-h']);
$pageresponses = array_slice(array_values($all), $page * $perpage, $perpage);
$answersbyresponse = [];
if ($pageresponses) {
    [$insql, $inparams] = $DB->get_in_or_equal(array_map(fn($r) => $r->id, $pageresponses));
    foreach ($DB->get_records_select('local_publicsurvey_answer', "responseid $insql", $inparams) as $a) {
        $answersbyresponse[$a->responseid][$a->questionid] = $a->valeur;
    }
}
$table = new html_table();
$table->attributes['class'] = 'generaltable ps-resp-table';
$table->head = ['#', get_string('date')];
$qn = 0;
foreach ($questions as $q) {
    $qn++;
    $table->head[] = html_writer::span('Q' . $qn, 'ps-qcode') . ' ' .
        html_writer::span(shorten_text(format_string($q->question), 60), 'ps-qhead', ['title' => $q->question]);
}
$rank = $nb - $page * $perpage;
foreach ($pageresponses as $r) {
    $row = [$rank--, userdate($r->timecreated, get_string('strftimedatetimeshort', 'langconfig'))];
    foreach ($questions as $q) {
        $v = str_replace("\n", ', ', (string) ($answersbyresponse[$r->id][$q->id] ?? ''));
        $row[] = $v === '' ? html_writer::span('—', 'text-muted')
            : html_writer::span(s(shorten_text($v, 120)), '', ['title' => $v]);
    }
    $table->data[] = $row;
}
echo html_writer::div(html_writer::table($table), 'ps-table-scroll');
echo $OUTPUT->paging_bar($nb, $page, $perpage, $PAGE->url);
echo html_writer::tag('p', get_string('fulltable', 'local_publicsurvey'),
    ['class' => 'small text-muted']);

// =====================================================================
// 2. Résultats par question : tableau de synthèse + graphique
// =====================================================================
echo html_writer::tag('h3', get_string('perquestion', 'local_publicsurvey'), ['class' => 'ps-report-h']);
$palette = ['#5b21b6', '#0f766e', '#d97706', '#2563eb', '#be185d', '#65a30d', '#0891b2', '#9333ea', '#64748b'];

$qn = 0;
foreach ($questions as $q) {
    $qn++;
    echo html_writer::start_div('ps-qcard');
    echo html_writer::tag('h4', html_writer::span('Q' . $qn, 'ps-qcode') . ' ' . format_string($q->question));

    if (in_array($q->type, ['radio', 'checkbox', 'select'])) {
        $stats = manager::stats_for_question($q->id, $responseids);
        $total = array_sum($stats);
        // Les choix jamais sélectionnés apparaissent aussi (à 0), dans l'ordre défini.
        $ordered = [];
        foreach (manager::get_options($q->id) as $opt) {
            $ordered[$opt->texte] = $stats[$opt->texte] ?? 0;
        }
        foreach ($stats as $k => $v) {
            if (!isset($ordered[$k])) {
                $ordered[$k] = $v;
            }
        }
        if ($total == 0) {
            echo html_writer::tag('p', get_string('noanswer', 'local_publicsurvey'), ['class' => 'text-muted']);
        } else {
            $answered = $DB->count_records_select('local_publicsurvey_answer', 'questionid = ?' .
                ($responseids !== null ? ' AND responseid IN (' . implode(',', array_map('intval', $responseids ?: [0])) . ')' : ''), [$q->id]);
            echo html_writer::start_div('ps-qgrid');

            // Tableau de synthèse.
            $t = new html_table();
            $t->attributes['class'] = 'generaltable ps-sum-table';
            $t->head = [get_string('answer', 'local_publicsurvey'), get_string('number', 'local_publicsurvey'), '%'];
            $i = 0;
            foreach ($ordered as $texte => $count) {
                $pct = $answered ? round($count * 100 / ($q->type === 'checkbox' ? $answered : $total)) : 0;
                $color = $palette[$i++ % count($palette)];
                $t->data[] = [
                    html_writer::span('', 'ps-swatch', ['style' => 'background:' . $color]) . s($texte),
                    $count,
                    html_writer::div(html_writer::div('', 'ps-minibar-fill', ['style' => "width:{$pct}%;background:{$color}"]),
                        'ps-minibar') . html_writer::span($pct . ' %', 'ps-pct'),
                ];
            }
            $t->data[] = [html_writer::tag('strong', get_string('respondents', 'local_publicsurvey')), html_writer::tag('strong', $answered), ''];
            echo html_writer::div(html_writer::table($t), 'ps-qtable');

            // Graphique.
            if ($q->type === 'checkbox' || count($ordered) > 6) {
                $chart = new \core\chart_bar();
                if (count($ordered) > 6) {
                    $chart->set_horizontal(true);
                }
            } else {
                $chart = new \core\chart_pie();
                $chart->set_doughnut(true);
            }
            $chart->set_labels(array_map('strval', array_keys($ordered)));
            $series = new \core\chart_series(get_string('answers', 'local_publicsurvey'), array_values($ordered));
            $series->set_colors(array_slice(array_merge($palette, $palette, $palette), 0, count($ordered)));
            $chart->add_series($series);
            $chart->set_legend_options(['display' => $chart instanceof \core\chart_pie, 'position' => 'bottom']);
            echo html_writer::div($OUTPUT->render($chart), 'ps-qchart');

            echo html_writer::end_div();
            if ($q->type === 'checkbox') {
                echo html_writer::tag('p', get_string('multinote', 'local_publicsurvey'),
                    ['class' => 'small text-muted']);
            }
        }
    } else if ($q->type === 'note') {
        $stats = manager::stats_for_question($q->id, $responseids);
        $avg = manager::average_note($q->id, $responseids);
        $dist = [];
        for ($n = 0; $n <= 10; $n++) {
            $dist[(string) $n] = $stats[(string) $n] ?? 0;
        }
        echo html_writer::start_div('ps-qgrid');
        echo html_writer::div(
            html_writer::div($avg !== null ? round($avg, 1) : '—', 'ps-kpi-value') .
            html_writer::div(get_string('average', 'local_publicsurvey'), 'ps-kpi-label') .
            html_writer::div(get_string('basedon', 'local_publicsurvey', array_sum($dist)), 'small text-muted'),
            'ps-kpi ps-note-kpi');
        $chart = new \core\chart_bar();
        $chart->set_labels(array_keys($dist));
        $series = new \core\chart_series(get_string('answers', 'local_publicsurvey'), array_values($dist));
        $colors = [];
        for ($n = 0; $n <= 10; $n++) {
            $colors[] = $n <= 4 ? '#be185d' : ($n <= 6 ? '#d97706' : ($n <= 8 ? '#0891b2' : '#0f766e'));
        }
        $series->set_colors($colors);
        $chart->add_series($series);
        $chart->set_legend_options(['display' => false]);
        echo html_writer::div($OUTPUT->render($chart), 'ps-qchart');
        echo html_writer::end_div();
    } else {
        // Réponses libres : liste déroulable de toutes les réponses.
        $params = ['questionid' => $q->id];
        $sql = "SELECT id, valeur FROM {local_publicsurvey_answer} WHERE questionid = :questionid";
        if ($responseids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($responseids ?: [0], SQL_PARAMS_NAMED);
            $sql .= " AND responseid $insql";
            $params = array_merge($params, $inparams);
        }
        $answers = $DB->get_records_sql($sql . ' ORDER BY id DESC', $params);
        if (!$answers) {
            echo html_writer::tag('p', get_string('noanswer', 'local_publicsurvey'), ['class' => 'text-muted']);
        } else {
            echo html_writer::tag('p', get_string('freecount', 'local_publicsurvey', count($answers)), ['class' => 'small text-muted']);
            $items = '';
            foreach ($answers as $a) {
                $items .= html_writer::tag('li', s($a->valeur));
            }
            echo html_writer::tag('ul', $items, ['class' => 'ps-free']);
        }
    }
    echo html_writer::end_div();
}

echo html_writer::end_div();
echo $OUTPUT->footer();
