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
 * Public Surveys: classes/manager.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_publicsurvey;

defined('MOODLE_INTERNAL') || die();

/**
 * Toute la logique metier du plugin de sondages.
 */
class manager {

    // ---------- Campagnes ----------

    public static function get_campaigns() {
        global $DB;
        return $DB->get_records('local_publicsurvey_campaign', null, 'timecreated DESC');
    }

    public static function get_campaign($id) {
        global $DB;
        return $DB->get_record('local_publicsurvey_campaign', ['id' => $id], '*', MUST_EXIST);
    }

    public static function get_campaign_by_token($token) {
        global $DB;
        return $DB->get_record('local_publicsurvey_campaign', ['token' => $token]);
    }

    public static function save_campaign($data) {
        global $DB;
        $now = time();
        $record = new \stdClass();
        $record->nom = $data->nom;
        $record->description = $data->description ?? '';
        $record->datedebut = !empty($data->datedebut) ? $data->datedebut : null;
        $record->datefin = !empty($data->datefin) ? $data->datefin : null;
        $record->etat = $data->etat ?? 'brouillon';
        $record->uneparip = !empty($data->uneparip) ? 1 : 0;
        $record->temoin_duree = !empty($data->temoin_duree) ? (int) $data->temoin_duree : null;
        $record->message_fin = $data->message_fin ?? null;
        $record->datefin = $record->datefin ? usergetmidnight($record->datefin) + DAYSECS - 1 : null;
        $record->timemodified = $now;

        if (!empty($data->id)) {
            $record->id = $data->id;
            $DB->update_record('local_publicsurvey_campaign', $record);
            return $record->id;
        } else {
            $record->token = self::generate_token();
            $record->timecreated = $now;
            return $DB->insert_record('local_publicsurvey_campaign', $record);
        }
    }

    /**
     * Change uniquement l'état d'une campagne (brouillon / publie / ferme).
     */
    public static function set_state($id, $etat) {
        global $DB;
        if (!in_array($etat, ['brouillon', 'publie', 'ferme'], true)) {
            throw new \coding_exception('Etat inconnu');
        }
        $DB->update_record('local_publicsurvey_campaign', (object) ['id' => $id, 'etat' => $etat, 'timemodified' => time()]);
    }

    public static function count_questions($campaignid) {
        global $DB;
        return $DB->count_records_sql("SELECT COUNT(q.id) FROM {local_publicsurvey_question} q
                JOIN {local_publicsurvey_section} s ON s.id = q.sectionid WHERE s.campaignid = ?", [$campaignid]);
    }

    public static function delete_campaign($id) {
        global $DB;
        // Supprime en cascade : reponses/answers, questions/options, sections, campagne.
        $sections = $DB->get_records('local_publicsurvey_section', ['campaignid' => $id]);
        foreach ($sections as $section) {
            $questions = $DB->get_records('local_publicsurvey_question', ['sectionid' => $section->id]);
            foreach ($questions as $q) {
                $DB->delete_records('local_publicsurvey_option', ['questionid' => $q->id]);
                $DB->delete_records('local_publicsurvey_answer', ['questionid' => $q->id]);
            }
            $DB->delete_records('local_publicsurvey_question', ['sectionid' => $section->id]);
        }
        $DB->delete_records('local_publicsurvey_section', ['campaignid' => $id]);
        $responses = $DB->get_records('local_publicsurvey_response', ['campaignid' => $id]);
        foreach ($responses as $r) {
            $DB->delete_records('local_publicsurvey_answer', ['responseid' => $r->id]);
        }
        $DB->delete_records('local_publicsurvey_response', ['campaignid' => $id]);
        $DB->delete_records('local_publicsurvey_campaign', ['id' => $id]);
    }

    protected static function generate_token() {
        return substr(bin2hex(random_bytes(12)), 0, 20);
    }

    // ---------- Sections ----------

    public static function get_sections($campaignid) {
        global $DB;
        return $DB->get_records('local_publicsurvey_section', ['campaignid' => $campaignid], 'ordre ASC');
    }

    public static function save_section($campaignid, $titre, $id = null) {
        global $DB;
        if ($id) {
            $DB->set_field('local_publicsurvey_section', 'titre', $titre, ['id' => $id]);
            return $id;
        }
        $max = $DB->get_field_sql(
            'SELECT MAX(ordre) FROM {local_publicsurvey_section} WHERE campaignid = ?', [$campaignid]);
        $record = (object)['campaignid' => $campaignid, 'titre' => $titre, 'ordre' => ($max ?? 0) + 1];
        return $DB->insert_record('local_publicsurvey_section', $record);
    }

    public static function delete_section($id) {
        global $DB;
        $questions = $DB->get_records('local_publicsurvey_question', ['sectionid' => $id]);
        foreach ($questions as $q) {
            $DB->delete_records('local_publicsurvey_option', ['questionid' => $q->id]);
            $DB->delete_records('local_publicsurvey_answer', ['questionid' => $q->id]);
        }
        $DB->delete_records('local_publicsurvey_question', ['sectionid' => $id]);
        $DB->delete_records('local_publicsurvey_section', ['id' => $id]);
    }

    // ---------- Questions ----------

    public static function get_questions($sectionid) {
        global $DB;
        return $DB->get_records('local_publicsurvey_question', ['sectionid' => $sectionid], 'ordre ASC');
    }

    public static function get_question($id) {
        global $DB;
        return $DB->get_record('local_publicsurvey_question', ['id' => $id], '*', MUST_EXIST);
    }

    public static function get_all_questions_for_campaign($campaignid) {
        global $DB;
        $sql = "SELECT q.* FROM {local_publicsurvey_question} q
                JOIN {local_publicsurvey_section} s ON s.id = q.sectionid
                WHERE s.campaignid = ?
                ORDER BY s.ordre ASC, q.ordre ASC";
        return $DB->get_records_sql($sql, [$campaignid]);
    }

    public static function save_question($data) {
        global $DB;
        $record = new \stdClass();
        $record->sectionid = $data->sectionid;
        $record->question = $data->question;
        $record->type = $data->type;
        $record->obligatoire = !empty($data->obligatoire) ? 1 : 0;
        $record->condition_questionid = !empty($data->condition_questionid) ? $data->condition_questionid : null;
        $record->condition_valeur = $data->condition_valeur ?? null;
        $record->is_filter = !empty($data->is_filter) ? 1 : 0;

        if (!empty($data->id)) {
            $record->id = $data->id;
            $DB->update_record('local_publicsurvey_question', $record);
            $qid = $record->id;
        } else {
            $max = $DB->get_field_sql(
                'SELECT MAX(ordre) FROM {local_publicsurvey_question} WHERE sectionid = ?', [$data->sectionid]);
            $record->ordre = ($max ?? 0) + 1;
            $qid = $DB->insert_record('local_publicsurvey_question', $record);
        }

        // Options (une par ligne, dans $data->options = texte multiligne).
        if (in_array($record->type, ['radio', 'checkbox', 'select']) && isset($data->options)) {
            $DB->delete_records('local_publicsurvey_option', ['questionid' => $qid]);
            $lines = array_filter(array_map('trim', explode("\n", $data->options)));
            $ordre = 0;
            foreach ($lines as $line) {
                $DB->insert_record('local_publicsurvey_option', [
                    'questionid' => $qid, 'texte' => $line, 'ordre' => $ordre++,
                ]);
            }
        }
        return $qid;
    }

    public static function delete_question($id) {
        global $DB;
        $DB->delete_records('local_publicsurvey_option', ['questionid' => $id]);
        $DB->delete_records('local_publicsurvey_answer', ['questionid' => $id]);
        $DB->set_field('local_publicsurvey_question', 'condition_questionid', null, ['condition_questionid' => $id]);
        $DB->delete_records('local_publicsurvey_question', ['id' => $id]);
    }

    public static function get_options($questionid) {
        global $DB;
        return $DB->get_records('local_publicsurvey_option', ['questionid' => $questionid], 'ordre ASC');
    }

    // ---------- Reponses ----------

    /**
     * One way fingerprint of the visitor address, only used by the "one answer per address" option.
     *
     * @param int $campaignid Survey id.
     * @return string
     */
    public static function address_hash(int $campaignid): string {
        return hash_hmac('sha256', $campaignid . '|' . getremoteaddr(), get_site_identifier());
    }

    /** Has this address already answered the survey? */
    public static function has_already_responded(int $campaignid): bool {
        global $DB;
        return $DB->record_exists('local_publicsurvey_response',
            ['campaignid' => $campaignid, 'iphash' => self::address_hash($campaignid)]);
    }

    /** Is the survey published and within its dates? */
    public static function is_open(\stdClass $campaign): bool {
        $now = time();
        return $campaign->etat === 'publie' && (empty($campaign->datedebut) || $campaign->datedebut <= $now)
            && (empty($campaign->datefin) || $campaign->datefin >= $now);
    }

    public static function save_response(\stdClass $campaign, array $answers) {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $responseid = $DB->insert_record('local_publicsurvey_response', (object) [
            'campaignid' => $campaign->id,
            'iphash' => empty($campaign->uneparip) ? null : self::address_hash($campaign->id),
            'timecreated' => time(),
        ]);
        foreach ($answers as $questionid => $valeur) {
            $DB->insert_record('local_publicsurvey_answer', [
                'responseid' => $responseid,
                'questionid' => $questionid,
                'valeur' => is_array($valeur) ? implode("\n", $valeur) : $valeur,
            ]);
        }
        $transaction->allow_commit();
        return $responseid;
    }

    public static function count_responses($campaignid, array $responseids = null) {
        global $DB;
        if ($responseids !== null) {
            return count($responseids);
        }
        return $DB->count_records('local_publicsurvey_response', ['campaignid' => $campaignid]);
    }

    public static function get_responses($campaignid) {
        global $DB;
        return $DB->get_records('local_publicsurvey_response', ['campaignid' => $campaignid], 'timecreated DESC');
    }

    public static function get_answers_for_response($responseid) {
        global $DB;
        return $DB->get_records('local_publicsurvey_answer', ['responseid' => $responseid]);
    }

    /**
     * Questions utilisables comme filtre croise (marquees is_filter) pour une campagne.
     */
    public static function get_filter_questions($campaignid) {
        global $DB;
        $sql = "SELECT q.* FROM {local_publicsurvey_question} q
                JOIN {local_publicsurvey_section} s ON s.id = q.sectionid
                WHERE s.campaignid = ? AND q.is_filter = 1
                ORDER BY s.ordre ASC, q.ordre ASC";
        return $DB->get_records_sql($sql, [$campaignid]);
    }

    /**
     * Retourne les ids de reponses (local_publicsurvey_response.id) qui correspondent
     * a TOUS les filtres donnes. $filters = [questionid => valeur].
     * Retourne null si aucun filtre n'est actif (= pas de restriction).
     */
    public static function get_filtered_response_ids($campaignid, array $filters) {
        global $DB;
        $filters = array_filter($filters, fn($v) => $v !== '' && $v !== null);
        if (empty($filters)) {
            return null;
        }
        $ids = null;
        foreach ($filters as $questionid => $valeur) {
            $matches = [];
            $answers = $DB->get_records_sql("SELECT a.id, a.responseid, a.valeur FROM {local_publicsurvey_answer} a
                    JOIN {local_publicsurvey_response} r ON r.id = a.responseid
                   WHERE r.campaignid = ? AND a.questionid = ?", [$campaignid, $questionid]);
            foreach ($answers as $a) {
                if (in_array($valeur, explode("\n", (string) $a->valeur))) {
                    $matches[] = $a->responseid;
                }
            }
            $ids = ($ids === null) ? $matches : array_intersect($ids, $matches);
        }
        return array_values($ids ?? []);
    }

    /**
     * Repartition des reponses par choix, pour une question a choix.
     * Si $responseids est fourni, ne compte que ces reponses (filtres croises).
     * Retourne un tableau [texte_option => nombre].
     */
    public static function stats_for_question($questionid, array $responseids = null) {
        global $DB;
        $params = [$questionid];
        $sql = "SELECT a.id, a.valeur
                FROM {local_publicsurvey_answer} a";
        if ($responseids !== null) {
            if (empty($responseids)) {
                return [];
            }
            [$insql, $inparams] = $DB->get_in_or_equal($responseids);
            $sql .= " WHERE a.questionid = ? AND a.responseid $insql";
            $params = array_merge($params, $inparams);
        } else {
            $sql .= " WHERE a.questionid = ?";
        }
        $sql .= "";
        $rows = $DB->get_records_sql($sql, $params);
        $stats = [];
        foreach ($rows as $row) {
            // Multiple choice answers hold one value per line.
            foreach (explode("\n", (string) $row->valeur) as $v) {
                if ($v === '') {
                    continue;
                }
                $stats[$v] = ($stats[$v] ?? 0) + 1;
            }
        }
        arsort($stats);
        return $stats;
    }

    public static function average_note($questionid, array $responseids = null) {
        global $DB;
        $params = [$questionid];
        $sql = "SELECT AVG(CAST(a.valeur AS DECIMAL(10,2))) FROM {local_publicsurvey_answer} a";
        if ($responseids !== null) {
            if (empty($responseids)) {
                return null;
            }
            [$insql, $inparams] = $DB->get_in_or_equal($responseids);
            $sql .= " WHERE a.questionid = ? AND a.responseid $insql";
            $params = array_merge($params, $inparams);
        } else {
            $sql .= " WHERE a.questionid = ?";
        }
        $sql .= " AND " . $DB->sql_isnotempty('local_publicsurvey_answer', 'a.valeur', false, false);
        return $DB->get_field_sql($sql, $params);
    }
}
