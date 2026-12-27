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
 * Public Surveys: classes/docx_importer.php
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_publicsurvey;

defined('MOODLE_INTERNAL') || die();

/**
 * Importe un questionnaire depuis un fichier Word (.docx) et le transforme
 * en structure de sondage (titre, description, sections, questions, choix).
 *
 * Règles de lecture (souples, pensées pour un document Word "normal") :
 *  - Titre du sondage : style Word "Titre", ou ligne "Titre : ...", ou 1re ligne du document.
 *  - Description : ligne "Description : ..." ou texte libre avant la 1re question.
 *  - Section : style "Titre 1" / "Heading 1", ou ligne "Section : ..." / "Partie 2 - ...".
 *  - Question : ligne qui finit par "?" ou ":", ou numérotée (1. / 1) / Q1 :), ou contenant un [type].
 *  - Choix : lignes à puces (Word ou -, •, ☐, o...) ou a) b) c) sous une question,
 *            ou plusieurs choix sur une ligne séparés par des cases ☐.
 *  - Balises facultatives entre crochets à la fin d'une question :
 *      [unique] [multiple] [liste] [note] [texte] [long]
 *      [obligatoire] (ou une * à la fin)  [filtre]  [si Oui]
 */
class docx_importer {

    const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    const WITH_OPTIONS = ['radio', 'checkbox', 'select'];

    // Puces / cases reconnues en début de ligne.
    const MARKER_RE = '/^\s*(?:[\-–—•●○◦▪▫■□☐☑☒❑❒✓✔➢►▶→§\x{F0A7}\x{F0B7}\x{F0D8}\x{F0FC}\x{F06F}\x{F071}]|o(?=\s)|\*(?=\s))\s*/u';
    // Cases utilisées pour séparer plusieurs choix sur une même ligne.
    const BOX_SPLIT_RE = '/\s*[□☐☑☒❑❒○◦▢\x{F06F}\x{F071}\x{F0A8}]\s*/u';

    /**
     * Lit un fichier .docx et retourne la structure du sondage.
     * @throws \RuntimeException si le fichier n'est pas un .docx lisible.
     */
    /**
     * Lit un questionnaire copié-collé (texte brut, depuis Word, un e-mail, un PDF...).
     * Une ligne = un paragraphe. Une ligne en retrait (tabulation ou 2 espaces et plus)
     * placée sous une question est lue comme un choix.
     */
    public static function parse_text(string $text): array {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $paragraphs = [];
        foreach (explode("\n", $text) as $line) {
            $indented = (bool) preg_match('/^(\t| {2,}|\x{00A0}{2,})\S/u', $line);
            $clean = trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $line));
            $paragraphs[] = [
                'text' => $clean,
                'style' => '',
                'list' => $indented ? 'bullet' : null,
                'ilvl' => $indented ? 1 : 0,
                'fmt' => null,
                'numid' => null,
            ];
        }
        return self::parse_paragraphs($paragraphs);
    }

    public static function parse_file(string $path): array {
        if (!class_exists('\ZipArchive')) {
            throw new \RuntimeException(get_string('imp_zip', 'local_publicsurvey'));
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException(get_string('imp_unreadable', 'local_publicsurvey'));
        }
        $docxml = $zip->getFromName('word/document.xml');
        $numxml = $zip->getFromName('word/numbering.xml');
        $zip->close();
        if ($docxml === false) {
            throw new \RuntimeException(get_string('imp_unreadable', 'local_publicsurvey'));
        }
        $paragraphs = self::extract_paragraphs($docxml, $numxml === false ? null : $numxml);
        return self::parse_paragraphs($paragraphs);
    }

    // ------------------------------------------------------------------
    // Lecture du XML Word
    // ------------------------------------------------------------------

    /**
     * Retourne la liste des paragraphes : [text, style, list (null|bullet|number), ilvl].
     */
    public static function extract_paragraphs(string $docxml, ?string $numxml = null): array {
        $numformats = $numxml ? self::read_numbering($numxml) : [];

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($docxml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_use_internal_errors($prev);
        if (!$ok) {
            throw new \RuntimeException(get_string('imp_unreadable', 'local_publicsurvey'));
        }
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', self::NS_W);

        $result = [];
        foreach ($xp->query('//w:body//w:p') as $p) {
            // Texte : uniquement les runs dont le paragraphe le plus proche est $p
            // (évite de doubler le texte des zones de texte imbriquées) et hors suppressions.
            $text = '';
            foreach ($xp->query('.//w:r[not(ancestor::w:del)]', $p) as $r) {
                if (self::closest_paragraph($r) !== $p) {
                    continue;
                }
                foreach ($r->childNodes as $child) {
                    if (!($child instanceof \DOMElement)) {
                        continue;
                    }
                    switch ($child->localName) {
                        case 't':
                            $text .= $child->textContent;
                            break;
                        case 'tab':
                        case 'br':
                        case 'cr':
                            $text .= ' ';
                            break;
                        case 'sym':
                            // Symbole Wingdings/Symbol : presque toujours une case à cocher dans un questionnaire.
                            $text .= ' ☐ ';
                            break;
                        case 'noBreakHyphen':
                            $text .= '-';
                            break;
                    }
                }
            }
            $text = trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text));

            $style = '';
            $stylenode = $xp->query('./w:pPr/w:pStyle', $p)->item(0);
            if ($stylenode) {
                $style = self::norm_style($stylenode->getAttributeNS(self::NS_W, 'val'));
            }

            $list = null;
            $ilvl = 0;
            $fmt = null;
            $numidval = null;
            $numid = $xp->query('./w:pPr/w:numPr/w:numId', $p)->item(0);
            if ($numid && $numid->getAttributeNS(self::NS_W, 'val') !== '0') {
                $lvlnode = $xp->query('./w:pPr/w:numPr/w:ilvl', $p)->item(0);
                $ilvl = $lvlnode ? (int) $lvlnode->getAttributeNS(self::NS_W, 'val') : 0;
                $numidval = $numid->getAttributeNS(self::NS_W, 'val');
                $fmt = $numformats[$numidval][$ilvl] ?? 'bullet';
                $list = ($fmt === 'bullet' || $fmt === 'none') ? 'bullet' : 'number';
            } else if (preg_match('/(bullet|puce)/', $style)) {
                $list = 'bullet';
            } else if (preg_match('/(listnumber|listenum|numero)/', $style)) {
                $list = 'number';
            }

            $result[] = ['text' => $text, 'style' => $style, 'list' => $list, 'ilvl' => $ilvl,
                'fmt' => $fmt, 'numid' => $numidval];
        }
        return $result;
    }

    protected static function closest_paragraph(\DOMNode $node): ?\DOMNode {
        for ($n = $node->parentNode; $n; $n = $n->parentNode) {
            if ($n instanceof \DOMElement && $n->localName === 'p' && $n->namespaceURI === self::NS_W) {
                return $n;
            }
        }
        return null;
    }

    /** numId => [ilvl => numFmt]. */
    protected static function read_numbering(string $numxml): array {
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($numxml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_use_internal_errors($prev);
        if (!$ok) {
            return [];
        }
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', self::NS_W);
        $abstract = [];
        foreach ($xp->query('//w:abstractNum') as $an) {
            $aid = $an->getAttributeNS(self::NS_W, 'abstractNumId');
            foreach ($xp->query('./w:lvl', $an) as $lvl) {
                $fmt = $xp->query('./w:numFmt', $lvl)->item(0);
                $abstract[$aid][(int) $lvl->getAttributeNS(self::NS_W, 'ilvl')] =
                    $fmt ? $fmt->getAttributeNS(self::NS_W, 'val') : 'decimal';
            }
        }
        $map = [];
        foreach ($xp->query('//w:num') as $num) {
            $aidnode = $xp->query('./w:abstractNumId', $num)->item(0);
            if ($aidnode) {
                $map[$num->getAttributeNS(self::NS_W, 'numId')] = $abstract[$aidnode->getAttributeNS(self::NS_W, 'val')] ?? [];
            }
        }
        return $map;
    }

    protected static function norm_style(string $s): string {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ç' => 'c']);
        return preg_replace('/[\s_\-]+/', '', $s);
    }

    // ------------------------------------------------------------------
    // Interprétation des paragraphes
    // ------------------------------------------------------------------

    public static function parse_paragraphs(array $paragraphs): array {
        $title = null;
        $description = [];
        $sections = [];
        $warnings = [];
        $cur = null;          // Question en cours (référence dans $sections).
        $lastoptq = null;     // Dernière question à choix (pour [si ...]).
        $curnumid = null;     // Liste numérotée Word de la question en cours.
        $remerciement = [];   // Message de fin ("Merci pour votre participation...").
        $seenquestion = false;

        $newsection = function(string $titre) use (&$sections, &$cur) {
            $sections[] = ['titre' => self::cut($titre), 'questions' => []];
            $cur = null;
        };

        foreach ($paragraphs as $p) {
            $text = $p['text'];
            // Lignes de réponse "______" ou "......" : on les retire.
            $text = trim(preg_replace('/[_…]{3,}|\.{4,}/u', ' ', $text));
            $text = trim(preg_replace('/\s{2,}/u', ' ', $text));
            if ($text === '' || preg_match('/^[\s☐□○◦:]*$/u', $text)) {
                continue;
            }
            $style = $p['style'];

            // 1. Titre du sondage.
            if (preg_match('/^(?:titre|title)(\s+(?:du\s+)?(sondage|questionnaire|survey))?\s*:\s*(.+)$/iu', $text, $m)) {
                $title = self::cut($m[3]);
                continue;
            }
            if (in_array($style, ['title', 'titre'], true)) {
                if ($title === null) {
                    $title = self::cut($text);
                } else {
                    $newsection($text);
                }
                continue;
            }

            // 1 bis. Message de remerciement (après les questions) ou ligne de fin.
            if (preg_match('/^(message\s+de\s+(fin|remerciement)|remerciements?|thank\s+you\s+message)\s*:\s*(.*)$/iu', $text, $m)) {
                if (trim($m[3]) !== '') {
                    $remerciement[] = trim($m[3]);
                }
                continue;
            }
            if ($seenquestion && !preg_match('/[?？]\s*\*?$/u', $text) && !preg_match('/\[[^\]]+\]/u', $text)
                    && preg_match('/^(merci|thank you|thanks|nous vous remercions|un grand merci|fin du (questionnaire|sondage))\b/iu', $text)) {
                if (!preg_match('/^fin du/iu', $text)) {
                    $remerciement[] = $text;
                }
                $cur = null;
                continue;
            }

            // 2. Description.
            if (preg_match('/^description\s*:\s*(.*)$/iu', $text, $m)) {
                if (trim($m[1]) !== '') {
                    $description[] = trim($m[1]);
                }
                continue;
            }

            // 3. Section.
            if (preg_match('/^(heading|titre)1$/', $style)) {
                $newsection(self::strip_section_prefix($text));
                continue;
            }
            if (preg_match('/^(section|part|partie|rubrique|axe|volet)\s*([0-9]+|[IVXLC]+)?\s*[:\-–—.]\s*(.*)$/iu', $text, $m)) {
                $newsection($m[3] !== '' ? $m[3] : $text);
                continue;
            }

            // 4. Choix ou question ?
            $hasmarker = (bool) preg_match(self::MARKER_RE, $text);
            $isletter = (bool) preg_match('/^[a-hA-H][\)\.]\s+\S/u', $text);
            $questionlike = self::looks_like_question($text);

            $kind = null;
            $numbered = (bool) preg_match('/^(Q(uestion)?\s*\d+|\d{1,3})\s*[\.\)\-–:]\s*\S/iu', $text);
            if ($p['list'] === 'bullet') {
                if ($numbered || ($p['ilvl'] === 0 && preg_match('/[?？]\s*\*?$/u', $text))) {
                    $kind = 'question';
                } else {
                    $kind = ($cur !== null) ? 'option' : ($questionlike ? 'question' : 'skip');
                }
            } else if ($hasmarker) {
                $kind = ($cur !== null) ? 'option' : 'skip';
            } else if ($p['list'] === 'number') {
                $letter = in_array($p['fmt'] ?? '', ['lowerLetter', 'upperLetter', 'lowerRoman'], true);
                if ($cur !== null && ($p['ilvl'] > 0 || $letter
                        || (!$questionlike && ($p['numid'] ?? null) !== $curnumid))) {
                    $kind = 'option';
                } else {
                    $kind = 'question';
                }
            } else if ($isletter && $cur !== null) {
                $kind = 'option';
            } else if ($questionlike) {
                $kind = 'question';
            } else if ($cur !== null && !self::expects_no_options($sections[$cur[0]]['questions'][$cur[1]], $text)) {
                $kind = 'option';   // Ligne simple sous une question ("Oui", "Non"...).
            } else if ($cur !== null) {
                $kind = 'question'; // La question précédente est ouverte : cette ligne est une nouvelle question.
            } else if (!empty($sections)) {
                $kind = 'question'; // Première ligne d'une section : forcément une question.
            } else if ($title === null) {
                $title = self::cut($text);
                continue;
            } else {
                $description[] = $text;
                continue;
            }

            if ($kind === 'skip') {
                $warnings[] = get_string('imp_skipped', 'local_publicsurvey', $text);
                continue;
            }

            if ($kind === 'option') {
                $q =& $sections[count($sections) - 1]['questions'][count($sections[count($sections) - 1]['questions']) - 1];
                foreach (self::split_options($text) as $opt) {
                    if (!in_array($opt, $q['options'], true)) {
                        $q['options'][] = $opt;
                    }
                }
                unset($q);
                continue;
            }

            // Nouvelle question.
            if (empty($sections)) {
                $newsection(get_string('questions', 'local_publicsurvey'));
            }
            // Avant de passer à la suivante, on finalise la précédente (pour [si ...]).
            if ($cur !== null) {
                $prevq = $sections[$cur[0]]['questions'][$cur[1]];
                if (!empty($prevq['options'])) {
                    $lastoptq = $cur;
                }
            }
            $q = self::new_question($text, $warnings);
            if ($q['condition_valeur'] !== null) {
                if ($lastoptq === null) {
                    $warnings[] = get_string('imp_cond', 'local_publicsurvey', $q['question']);
                    $q['condition_valeur'] = null;
                } else {
                    $q['condition_ref'] = $lastoptq;
                }
            }
            $si = count($sections) - 1;
            $sections[$si]['questions'][] = $q;
            $cur = [$si, count($sections[$si]['questions']) - 1];
            $seenquestion = true;
            $curnumid = ($p['list'] === 'number') ? ($p['numid'] ?? null) : null;
        }

        // Finalisation : types, conditions, sections vides.
        $nbq = 0;
        $clean = [];
        $indexmap = [];
        foreach ($sections as $si => $section) {
            if (empty($section['questions'])) {
                $warnings[] = get_string('imp_emptysec', 'local_publicsurvey', $section['titre']);
                continue;
            }
            foreach ($section['questions'] as $qi => &$q) {
                self::finalise_type($q, $warnings);
                $nbq++;
            }
            unset($q);
            $indexmap[$si] = count($clean);
            $clean[] = $section;
        }
        // Résout les conditions : référence => [section, question] dans la structure nettoyée + valeur exacte.
        foreach ($clean as &$section) {
            foreach ($section['questions'] as &$q) {
                if ($q['condition_ref'] === null) {
                    continue;
                }
                [$rs, $rq] = $q['condition_ref'];
                $ref = $sections[$rs]['questions'][$rq] ?? null;
                $match = null;
                foreach ($ref['options'] ?? [] as $opt) {
                    if (self::same($opt, $q['condition_valeur'])) {
                        $match = $opt;
                    }
                }
                if ($ref === null || $match === null || !isset($indexmap[$rs])) {
                    $warnings[] = get_string('imp_cond', 'local_publicsurvey', $q['question']);
                    $q['condition_ref'] = null;
                    $q['condition_valeur'] = null;
                } else {
                    $q['condition_ref'] = [$indexmap[$rs], $rq];
                    $q['condition_valeur'] = $match;
                    $q['condition_texte'] = $ref['question'];
                }
            }
            unset($q);
        }
        unset($section);

        return [
            'titre' => $title,
            'description' => implode("\n", $description),
            'sections' => $clean,
            'nbquestions' => $nbq,
            'remerciement' => implode("\n", $remerciement),
            'warnings' => $warnings,
        ];
    }

    protected static function looks_like_question(string $text): bool {
        $t = trim(preg_replace('/\[[^\]]*\]/u', '', $text));
        $t = rtrim($t, " *");
        return (bool) (preg_match('/[?:？]$/u', $t)
            || preg_match('/^(Q(uestion)?\s*\d+|\d{1,3})\s*[\.\)\-–:]\s*\S/iu', $text)
            || preg_match('/\[[^\]]+\]\s*\*?\s*$/u', $text));
    }

    /**
     * Une ligne simple sous une question est-elle plutôt une nouvelle question ?
     * Oui si la question en cours n'a pas encore de choix et qu'elle est de type ouvert
     * (balise texte/long/note, ou "pourquoi", "précisez"...), ou si la ligne
     * elle-même ressemble à une question de note.
     */
    protected static function expects_no_options(array $q, string $line): bool {
        if (!empty($q['options'])) {
            return false;
        }
        if ($q['type'] !== null && !in_array($q['type'], self::WITH_OPTIONS, true)) {
            return true;
        }
        if ($q['type'] === null && preg_match(
                '/(pourquoi|pr[ée]cisez|commentaire|suggestion|remarque|expliquez|d[ée]crivez|justifiez|comment|suggestion|why|explain|describe|de\s+0\s+[àa]\s+10|sur\s+10\b)/iu',
                $q['question'])) {
            return true;
        }
        return (bool) preg_match('/(de\s+0\s+[àa]\s+10|sur\s+10\b|\/\s*10\b)/iu', $line);
    }

    protected static function new_question(string $text, array &$warnings): array {
        $q = [
            'question' => '', 'type' => null, 'obligatoire' => false, 'is_filter' => false,
            'options' => [], 'condition_valeur' => null, 'condition_ref' => null, 'condition_texte' => null,
            'hint_multiple' => false,
        ];
        // Balises [..].
        if (preg_match_all('/\[([^\]]+)\]/u', $text, $mm)) {
            foreach ($mm[1] as $rawtag) {
                $tag = self::fold(trim($rawtag));
                if (preg_match('/^(?:si|if)\s*[:=]?\s*(.+)$/iu', trim($rawtag), $cm) && preg_match('/^(si|if)\b/', $tag)) {
                    $q['condition_valeur'] = trim($cm[1], " \"'«»");
                } else if (preg_match('/^(obligatoire|requis|required|mandatory)$/', $tag)) {
                    $q['obligatoire'] = true;
                } else if (preg_match('/^(filtre|filter)$/', $tag)) {
                    $q['is_filter'] = true;
                } else if (($type = self::type_from_tag($tag)) !== null) {
                    $q['type'] = $type;
                } else {
                    $warnings[] = get_string('imp_tag', 'local_publicsurvey', $rawtag);
                }
            }
            $text = preg_replace('/\s*\[[^\]]+\]\s*/u', ' ', $text);
        }
        $text = trim($text);
        if (preg_match('/\*+$/u', $text)) {
            $q['obligatoire'] = true;
            $text = rtrim($text, " *");
        }
        // Numérotation manuelle "1.", "1)", "Q1 :", "Question 1 -".
        $text = preg_replace('/^(Q(uestion)?\s*\d+|\d{1,3})\s*[\.\)\-–:]\s*/iu', '', $text);
        $q['question'] = trim($text);
        $q['hint_multiple'] = (bool) preg_match(
            '/plusieurs\s+(r[ée]ponses|choix)|choix\s+multiples?|cochez\s+(tout|toutes|les)|r[ée]ponses?\s+multiples?/iu', $text);
        return $q;
    }

    protected static function type_from_tag(string $tag): ?string {
        $map = [
            'radio' => '/^(unique|choix unique|radio|un seul choix|single|single choice)$/',
            'checkbox' => '/^(multiple|multiples|choix multiples?|plusieurs|cases?( a cocher)?|checkbox|multiple choice)$/',
            'select' => '/^(liste|liste deroulante|deroulante|menu|select|list|dropdown)$/',
            'note' => '/^(note|note ?\/ ?10|0 ?- ?10|echelle|rating|scale)$/',
            'texte' => '/^(texte|texte court|court|reponse courte|text|short|short text)$/',
            'zonetexte' => '/^(long|texte long|paragraphe|zone de texte|commentaire|reponse longue|long text|paragraph|comment)$/',
        ];
        foreach ($map as $type => $re) {
            if (preg_match($re, $tag)) {
                return $type;
            }
        }
        return null;
    }

    protected static function finalise_type(array &$q, array &$warnings) {
        $hasopts = !empty($q['options']);
        $label = $q['question'];
        if ($q['type'] !== null) {
            if (in_array($q['type'], self::WITH_OPTIONS, true) && !$hasopts) {
                $warnings[] = get_string('imp_nochoice', 'local_publicsurvey', $label);
                $q['type'] = 'texte';
            } else if (!in_array($q['type'], self::WITH_OPTIONS, true) && $hasopts) {
                $warnings[] = get_string('imp_ignored', 'local_publicsurvey', $label);
                $q['options'] = [];
            }
        } else if ($hasopts) {
            $q['type'] = $q['hint_multiple'] ? 'checkbox' : 'radio';
        } else if (preg_match('/(de\s+0\s+[àa]\s+10|sur\s+10\b|\/\s*10\b|note\s+de\s+0)/iu', $label)) {
            $q['type'] = 'note';
        } else if (preg_match('/(commentaire|suggestion|remarque|expliquez|d[ée]crivez|justifiez|pourquoi|comment|explain|describe|why)/iu', $label)) {
            $q['type'] = 'zonetexte';
        } else {
            $q['type'] = 'texte';
        }
        unset($q['hint_multiple']);
    }

    protected static function split_options(string $text): array {
        // Plusieurs cases sur une même ligne : "☐ Oui ☐ Non ☐ Ne sait pas".
        if (preg_match_all(self::BOX_SPLIT_RE, $text) >= 2
                || (preg_match_all(self::BOX_SPLIT_RE, $text) === 1 && !preg_match(self::BOX_SPLIT_RE, mb_substr(trim($text), 0, 1)))) {
            $parts = preg_split(self::BOX_SPLIT_RE, $text);
        } else {
            $parts = [$text];
        }
        $out = [];
        foreach ($parts as $part) {
            $part = preg_replace(self::MARKER_RE, '', $part);
            $part = preg_replace('/^[a-hA-H][\)\.]\s+/u', '', $part);
            $part = trim($part, " \t;,");
            if ($part !== '') {
                $out[] = self::cut($part);
            }
        }
        return $out;
    }

    protected static function strip_section_prefix(string $t): string {
        if (preg_match('/^(section|part|partie|rubrique|axe|volet)\s*([0-9]+|[IVXLC]+)?\s*[:\-–—.]\s*(.+)$/iu', $t, $m)) {
            return $m[3];
        }
        return $t;
    }

    protected static function fold(string $s): string {
        $s = mb_strtolower($s, 'UTF-8');
        return strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'û' => 'u']);
    }

    protected static function same(string $a, string $b): bool {
        return self::fold(trim($a)) === self::fold(trim($b));
    }

    protected static function cut(string $s, int $max = 255): string {
        $s = trim($s);
        return mb_strlen($s, 'UTF-8') > $max ? mb_substr($s, 0, $max - 1, 'UTF-8') . '…' : $s;
    }

    // ------------------------------------------------------------------
    // Création du sondage brouillon
    // ------------------------------------------------------------------

    /**
     * Crée la campagne (état brouillon) avec ses sections et questions.
     * @return int id de la campagne
     */
    public static function create_campaign(array $survey): int {
        $campaignid = manager::save_campaign((object) [
            'nom' => $survey['titre'],
            'description' => $survey['description'] ?? '',
            'etat' => 'brouillon',
            'uneparip' => 0,
            'message_fin' => ($survey['remerciement'] ?? '') !== '' ? $survey['remerciement'] : null,
        ]);
        $ids = [];
        foreach ($survey['sections'] as $si => $section) {
            $sectionid = manager::save_section($campaignid, $section['titre']);
            foreach ($section['questions'] as $qi => $q) {
                $condid = null;
                if (!empty($q['condition_ref'])) {
                    $condid = $ids[$q['condition_ref'][0]][$q['condition_ref'][1]] ?? null;
                }
                $ids[$si][$qi] = manager::save_question((object) [
                    'sectionid' => $sectionid,
                    'question' => $q['question'],
                    'type' => $q['type'],
                    'obligatoire' => $q['obligatoire'],
                    'is_filter' => $q['is_filter'],
                    'options' => implode("\n", $q['options']),
                    'condition_questionid' => $condid,
                    'condition_valeur' => $condid ? $q['condition_valeur'] : null,
                ]);
            }
        }
        return $campaignid;
    }
}
