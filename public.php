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
 * Public Surveys: public.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Public survey page. No login on purpose: access is given by the secret token in the link.

// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_publicsurvey\manager;
use local_publicsurvey\ui;

$token = required_param('token', PARAM_ALPHANUM);
$campaign = manager::get_campaign_by_token($token);

$PAGE->set_url(new moodle_url('/local/publicsurvey/public.php', ['token' => $token]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('embedded');
$PAGE->set_title($campaign ? ui::title_plain($campaign->nom) : get_string('pluginname', 'local_publicsurvey'));
$PAGE->add_body_class('ps-public-page');

$str = function(string $key, $a = null) {
    return get_string($key, 'local_publicsurvey', $a);
};
$stop = function(string $title, string $text) use ($OUTPUT, $campaign) {
    echo $OUTPUT->header();
    echo ui::public_message(get_string($title, 'local_publicsurvey'), get_string($text, 'local_publicsurvey'),
        $campaign ?: null);
    echo $OUTPUT->footer();
    exit;
};

if (!$campaign) {
    $stop('notfound', 'notfound_help');
}
if (!manager::is_open($campaign)) {
    if ($campaign->etat === 'ferme' || (!empty($campaign->datefin) && $campaign->datefin < time())) {
        $stop('isclosed', 'isclosed_help');
    }
    $stop('notyet', 'notyet_help');
}
if (!empty($campaign->uneparip) && manager::has_already_responded($campaign->id)) {
    $stop('already', 'already_help');
}

$sections = [];
$nbq = 0;
foreach (manager::get_sections($campaign->id) as $section) {
    $questions = manager::get_questions($section->id);
    if ($questions) {
        $sections[] = ['title' => format_string($section->titre), 'questions' => $questions];
        $nbq += count($questions);
    }
}
if (!$sections) {
    $stop('empty', 'empty_help');
}
$total = count($sections);
$duration = !empty($campaign->temoin_duree) ? (int) $campaign->temoin_duree : max(1, (int) ceil($nbq * 0.35));

// Simple anti spam question, no external service.
$a = random_int(1, 9);
$b = random_int(1, 9);
$SESSION->local_publicsurvey_captcha[$campaign->id] = $a + $b;

$PAGE->requires->js_call_amd('local_publicsurvey/public', 'init');

echo $OUTPUT->header();
echo html_writer::start_div('publicsurvey-public', ['id' => 'ps-app', 'data-token' => $token,
    'data-left' => $str('left'), 'data-resume' => $str('resumesurvey'), 'data-sending' => $str('sending')]);

// Header.
echo html_writer::start_tag('header', ['class' => 'ps-hero', 'id' => 'ps-hero']);
echo html_writer::div(ui::organisation(), 'ps-brand');
echo html_writer::tag('h1', ui::title_html($campaign->nom), ['class' => 'ps-title']);
if (trim((string) $campaign->description) !== '') {
    echo html_writer::div(format_text($campaign->description, FORMAT_PLAIN), 'ps-desc');
}
echo html_writer::alist([$str('chipminutes', $duration), $str('chipquestions', $nbq), $str('chipnoaccount')],
    ['class' => 'ps-chips']);
echo html_writer::tag('button', $str('start'), ['type' => 'button', 'id' => 'ps-start', 'class' => 'ps-btn ps-btn-primary']);
echo html_writer::tag('p', $str('restored'), ['class' => 'ps-resume', 'id' => 'ps-resume', 'hidden' => 'hidden']);
echo html_writer::end_tag('header');

// Progress bar.
echo html_writer::start_div('ps-sticky', ['id' => 'ps-sticky', 'hidden' => 'hidden']);
echo html_writer::div(html_writer::span(ui::title_plain($campaign->nom)) .
    html_writer::span(html_writer::tag('strong', '0', ['id' => 'ps-pct']) . ' %'), 'ps-sticky-top');
echo html_writer::div(html_writer::div('', 'ps-track-fill', ['id' => 'ps-fill']), 'ps-track',
    ['id' => 'ps-track', 'role' => 'progressbar', 'aria-valuemin' => 0, 'aria-valuemax' => 100, 'aria-valuenow' => 0]);
echo html_writer::tag('p', '', ['class' => 'ps-sticky-msg', 'id' => 'ps-msg', 'aria-live' => 'polite']);
echo html_writer::end_div();

// Questions.
echo html_writer::start_tag('form', ['id' => 'ps-form', 'class' => 'ps-form', 'method' => 'post', 'hidden' => 'hidden',
    'novalidate' => 'novalidate', 'action' => (new moodle_url('/local/publicsurvey/submit.php'))->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'token', 'value' => $token]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

$num = 0;
foreach ($sections as $i => $section) {
    echo html_writer::start_tag('section', ['class' => 'ps-section'] + ($i ? ['hidden' => 'hidden'] : []));
    if ($total > 1) {
        echo html_writer::div($str('step', (object) ['n' => $i + 1, 'total' => $total]), 'ps-step');
    }
    echo html_writer::tag('h2', $section['title']);

    foreach ($section['questions'] as $q) {
        $num++;
        $name = 'q' . $q->id;
        $options = array_values(array_map(fn($o) => $o->texte, manager::get_options($q->id)));
        $attrs = ['class' => 'ps-q', 'data-name' => $name];
        if ($q->obligatoire) {
            $attrs['data-required'] = 1;
        }
        if ($q->condition_questionid) {
            $attrs['data-cond-q'] = 'q' . $q->condition_questionid;
            $attrs['data-cond-val'] = (string) $q->condition_valeur;
        }
        echo html_writer::start_div('', $attrs);
        $label = html_writer::span($num, 'ps-num') . ' ' . format_string($q->question);
        if ($q->obligatoire) {
            $label .= ' ' . html_writer::span($str('isrequired'), 'ps-req');
        }
        if ($q->type === 'checkbox') {
            $label .= html_writer::span($str('severalanswers'), 'ps-hint');
        }
        echo html_writer::div($label, 'ps-q-text', ['id' => 'ps-qt-' . $q->id]);
        echo html_writer::start_div('ps-q-body', ['role' => 'group', 'aria-labelledby' => 'ps-qt-' . $q->id]);

        if ($q->type === 'radio' || $q->type === 'checkbox') {
            foreach ($options as $option) {
                echo html_writer::tag('label', html_writer::empty_tag('input', ['type' => $q->type,
                    'name' => $name . ($q->type === 'checkbox' ? '[]' : ''), 'value' => $option]) .
                    html_writer::span(s($option)), ['class' => 'ps-opt']);
            }
        } else if ($q->type === 'note') {
            echo html_writer::start_div('ps-scale');
            for ($n = 0; $n <= 10; $n++) {
                echo html_writer::tag('label', html_writer::empty_tag('input',
                    ['type' => 'radio', 'name' => $name, 'value' => $n]) . html_writer::span($n));
            }
            echo html_writer::end_div();
            echo html_writer::div(html_writer::span($str('notatall')) . html_writer::span($str('completely')), 'ps-legend');
        } else if ($q->type === 'select') {
            echo html_writer::start_tag('select', ['name' => $name, 'class' => 'ps-input']);
            echo html_writer::tag('option', $str('choose'), ['value' => '']);
            foreach ($options as $option) {
                echo html_writer::tag('option', s($option), ['value' => $option]);
            }
            echo html_writer::end_tag('select');
        } else if ($q->type === 'zonetexte') {
            echo html_writer::tag('textarea', '', ['name' => $name, 'rows' => 4, 'maxlength' => 5000,
                'class' => 'ps-input', 'placeholder' => $str('youranswer')]);
        } else {
            echo html_writer::empty_tag('input', ['type' => 'text', 'name' => $name, 'maxlength' => 500,
                'class' => 'ps-input', 'placeholder' => $str('youranswer')]);
        }
        echo html_writer::end_div();
        echo html_writer::tag('p', $str('pleaseanswer'), ['class' => 'ps-q-error', 'role' => 'alert']);
        echo html_writer::end_div();
    }

    if ($i === $total - 1) {
        echo html_writer::start_div('ps-q ps-captcha', ['data-name' => 'captcha_answer', 'data-required' => 1]);
        echo html_writer::tag('label', $str('captcha', (object) ['a' => $a, 'b' => $b]),
            ['class' => 'ps-q-text', 'for' => 'ps-captcha-input']);
        echo html_writer::empty_tag('input', ['type' => 'text', 'name' => 'captcha_answer', 'id' => 'ps-captcha-input',
            'inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => 3, 'class' => 'ps-input ps-input-short']);
        echo html_writer::tag('p', $str('pleaseanswer'), ['class' => 'ps-q-error', 'role' => 'alert']);
        echo html_writer::end_div();
    }
    echo html_writer::end_tag('section');
}

echo html_writer::div(
    html_writer::tag('button', $str('previous'), ['type' => 'button', 'id' => 'ps-prev', 'class' => 'ps-btn ps-btn-ghost',
        'hidden' => 'hidden']) .
    html_writer::span('', 'ps-spacer') .
    html_writer::tag('button', $str('continue_'), ['type' => 'button', 'id' => 'ps-next', 'class' => 'ps-btn ps-btn-primary']) .
    html_writer::tag('button', $str('send'), ['type' => 'submit', 'id' => 'ps-submit', 'class' => 'ps-btn ps-btn-primary',
        'hidden' => 'hidden']),
    'ps-nav');
echo html_writer::tag('p', $str('autosave'), ['class' => 'ps-autosave']);
echo html_writer::end_tag('form');
echo html_writer::end_div();
echo $OUTPUT->footer();
