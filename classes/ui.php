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
 * Public Surveys: classes/ui.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_publicsurvey;

use html_writer;
use moodle_url;

/**
 * Shared interface elements: public header, messages and survey navigation.
 */
class ui {

    /** @var array Survey states: language key and badge class. */
    const STATES = [
        'brouillon' => ['state_draft', 'ps-badge-draft'],
        'publie' => ['state_live', 'ps-badge-live'],
        'ferme' => ['state_closed', 'ps-badge-closed'],
    ];

    /** Name shown on public pages: the plugin setting, or the site name. */
    public static function organisation(): string {
        global $SITE;
        $name = trim((string) get_config('local_publicsurvey', 'organisation'));
        return $name !== '' ? format_string($name) : format_string($SITE->fullname);
    }

    /** Address of the "back to the site" button. */
    public static function site_url(): string {
        global $CFG;
        return get_config('local_publicsurvey', 'siteurl') ?: $CFG->wwwroot;
    }

    /** Title with highlighting (*word*) and forced line breaks (|). */
    public static function title_html(string $title): string {
        $safe = format_string($title);
        $safe = preg_replace('/\*([^*]+)\*/u', '<span class="ps-hl">$1</span>', $safe);
        return preg_replace('/\s*\|\s*/u', '<br>', $safe);
    }

    /** Title without the formatting marks. */
    public static function title_plain(string $title): string {
        return format_string(trim(preg_replace('/\s*\|\s*/u', ' ', str_replace('*', '', $title))));
    }

    /** Message card for public visitors (closed survey, wrong link...). */
    public static function public_message(string $title, string $text, ?\stdClass $campaign = null): string {
        $hero = html_writer::div(self::organisation(), 'ps-brand') .
            ($campaign ? html_writer::tag('p', self::title_plain($campaign->nom), ['class' => 'ps-kicker']) : '');
        return html_writer::div(
            html_writer::div($hero, 'ps-hero ps-hero-compact') .
            html_writer::div(html_writer::tag('h2', s($title)) . html_writer::tag('p', s($text)) .
                html_writer::link(self::site_url(), get_string('backtosite', 'local_publicsurvey'),
                    ['class' => 'ps-btn ps-btn-ghost']), 'ps-card ps-msg'),
            'publicsurvey-public'
        );
    }

    /** Coloured state label. */
    public static function state_badge(string $state): string {
        [$key, $class] = self::STATES[$state] ?? self::STATES['brouillon'];
        return html_writer::span(get_string($key, 'local_publicsurvey'), 'ps-badge ' . $class);
    }

    /**
     * Navigation shown at the top of the management pages.
     *
     * @param \stdClass|null $campaign null outside a survey (list, import).
     * @param string $active questions|settings|report|import|list|new
     * @return string
     */
    public static function admin_nav(?\stdClass $campaign, string $active): string {
        global $PAGE;
        $PAGE->requires->js_call_amd('local_publicsurvey/admin', 'init');

        $out = html_writer::start_div('ps-admin ps-admin-nav');
        $out .= html_writer::start_div('ps-admin-top');
        if ($active !== 'list') {
            $out .= html_writer::link(new moodle_url('/local/publicsurvey/admin/index.php'),
                get_string('allsurveys', 'local_publicsurvey'), ['class' => 'ps-back']);
        }
        if (!$campaign) {
            return $out . html_writer::end_div() . html_writer::end_div();
        }
        $out .= html_writer::div(html_writer::tag('h2', self::title_plain($campaign->nom), ['class' => 'ps-admin-title']) .
            self::state_badge($campaign->etat), 'ps-admin-heading');
        $out .= html_writer::end_div();

        $id = $campaign->id;
        $tabs = [
            'questions' => new moodle_url('/local/publicsurvey/admin/sections.php', ['campaignid' => $id]),
            'settings' => new moodle_url('/local/publicsurvey/admin/campaign_edit.php', ['id' => $id]),
            'report' => new moodle_url('/local/publicsurvey/admin/report.php', ['campaignid' => $id]),
        ];
        $labels = ['questions' => 'questions', 'settings' => 'settingstab', 'report' => 'statistics'];
        $out .= html_writer::start_div('ps-admin-bar');
        $out .= html_writer::start_tag('nav', ['class' => 'ps-tabs']);
        foreach ($tabs as $key => $url) {
            $out .= html_writer::link($url, get_string($labels[$key], 'local_publicsurvey'),
                ['class' => 'ps-tab' . ($key === $active ? ' active' : '')]);
        }
        $out .= html_writer::end_tag('nav');

        $stateurl = fn($state) => new moodle_url('/local/publicsurvey/admin/sections.php',
            ['campaignid' => $id, 'action' => 'setstate', 'etat' => $state, 'sesskey' => sesskey(), 'return' => $active]);
        $publicurl = new moodle_url('/local/publicsurvey/public.php', ['token' => $campaign->token]);
        $out .= html_writer::start_div('ps-admin-actions');
        $out .= html_writer::link($publicurl, get_string('preview', 'local_publicsurvey'),
            ['class' => 'btn btn-outline-secondary btn-sm', 'target' => '_blank']);
        if ($campaign->etat === 'publie') {
            $out .= html_writer::link($stateurl('ferme'), get_string('closesurvey', 'local_publicsurvey'),
                ['class' => 'btn btn-outline-danger btn-sm', 'data-confirm' => get_string('confirmclose', 'local_publicsurvey')]);
        } else {
            $out .= html_writer::link($stateurl('publie'),
                get_string($campaign->etat === 'ferme' ? 'reopen' : 'publish', 'local_publicsurvey'),
                ['class' => 'btn btn-success btn-sm']);
        }
        $out .= html_writer::end_div();
        $out .= html_writer::end_div();

        $out .= html_writer::div(
            html_writer::span(get_string('publiclink', 'local_publicsurvey'), 'ps-link-label') .
            html_writer::empty_tag('input', ['type' => 'text', 'readonly' => 'readonly', 'class' => 'ps-link-input',
                'value' => $publicurl->out(false), 'id' => 'ps-public-link',
                'aria-label' => get_string('publiclink', 'local_publicsurvey')]) .
            html_writer::tag('button', get_string('copy', 'local_publicsurvey'), ['type' => 'button',
                'class' => 'btn btn-primary btn-sm', 'data-action' => 'ps-copy',
                'data-copied' => get_string('copied', 'local_publicsurvey')]) .
            ($campaign->etat !== 'publie'
                ? html_writer::span(get_string('linkwarn', 'local_publicsurvey'), 'ps-link-warn') : ''),
            'ps-link-row'
        );
        return $out . html_writer::end_div();
    }
}
