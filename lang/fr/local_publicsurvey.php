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
 * Language strings.
 *
 * @package    local_publicsurvey
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addquestion'] = '+ Ajouter une question';
$string['addsection'] = '+ Ajouter une section';
$string['all'] = 'Tous';
$string['allsurveys'] = 'Tous les sondages';
$string['already'] = 'Vous avez déjà répondu';
$string['already_help'] = 'Vos réponses ont bien été enregistrées. Merci !';
$string['analyse'] = 'Analyser';
$string['anstable'] = 'Tableau des réponses';
$string['answer'] = 'Réponse';
$string['answers'] = 'Réponses';
$string['answersfiltered'] = 'Réponses (filtrées)';
$string['autosave'] = 'Vos réponses sont gardées sur cet appareil jusqu\'à l\'envoi.';
$string['average'] = 'Note moyenne / 10';
$string['backtodraft'] = 'Sondage repassé en brouillon.';
$string['backtosite'] = 'Retour au site';
$string['basedon'] = 'Sur {$a} réponse(s)';
$string['cancel_'] = 'Annuler';
$string['captcha'] = 'Vérification anti-spam : combien font {$a->a} + {$a->b} ?';
$string['captchawrong'] = 'Réponse anti-spam incorrecte, merci de recommencer.';
$string['chipminutes'] = 'Environ {$a} min';
$string['chipnoaccount'] = 'Sans compte';
$string['chipquestions'] = '{$a} question(s)';
$string['choices'] = 'Choix';
$string['choose'] = 'Choisissez une réponse';
$string['closed'] = 'Sondage fermé : plus aucune réponse n\'est acceptée. Les statistiques restent consultables.';
$string['closesurvey'] = 'Fermer le sondage';
$string['completely'] = 'Tout à fait';
$string['confirmclose'] = 'Fermer le sondage ? Plus aucune réponse ne sera acceptée.';
$string['confirmq'] = 'Supprimer cette question et ses réponses ?';
$string['confirms'] = 'Supprimer définitivement ce sondage et toutes ses réponses ?';
$string['confirmsec'] = 'Supprimer cette section avec toutes ses questions et réponses ?';
$string['continue_'] = 'Continuer';
$string['copied'] = 'Copié';
$string['copy'] = 'Copier';
$string['counts'] = '{$a->s} section(s), {$a->q} question(s).';
$string['create'] = '+ Créer un sondage';
$string['created'] = 'Sondage créé. Ajoutez maintenant vos sections et questions.';
$string['createdon'] = 'Créé le {$a}';
$string['createdraft'] = 'Créer le sondage (brouillon)';
$string['delsection'] = 'Supprimer la section';
$string['dlcsv'] = 'Excel / CSV';
$string['editquestion'] = 'Modifier la question';
$string['empty'] = 'Sondage en préparation';
$string['empty_help'] = 'Ce sondage ne contient pas encore de questions.';
$string['err_import'] = 'Collez vos questions ici, ou déposez un fichier Word ci-dessous.';
$string['excerpt'] = 'Extrait des réponses libres (10 max) :';
$string['f_choices'] = 'Choix possibles (un par ligne)';
$string['f_cond'] = 'N\'afficher que si une autre question a une réponse précise';
$string['f_condvalue'] = 'Valeur attendue pour afficher cette question';
$string['f_description'] = 'Description';
$string['f_duration'] = 'Durée estimée (minutes)';
$string['f_end'] = 'Date de fin';
$string['f_filter'] = 'Utiliser cette question comme filtre croisé dans les statistiques (ex : direction, fonction, région...)';
$string['f_nocond'] = 'Aucune (toujours affichée)';
$string['f_onepip'] = 'Limiter à une réponse par adresse IP';
$string['f_required'] = 'Question obligatoire';
$string['f_start'] = 'Date de début';
$string['f_thanks'] = 'Message de remerciement';
$string['f_thanksph'] = 'Merci pour votre participation et pour vos précieux retours.';
$string['f_title'] = 'Titre du sondage';
$string['f_titlehelp'] = 'Astuce : entourez une partie du titre d\'astérisques pour la mettre en évidence, et placez un <code>|</code> pour choisir un retour à la ligne.';
$string['f_type'] = 'Type de réponse';
$string['filter'] = 'Filtrer';
$string['filterby'] = 'Filtrer :';
$string['freecount'] = '{$a} réponse(s) libre(s) :';
$string['fulltable'] = 'Le tableau complet (toutes les colonnes, toutes les lignes) est disponible dans l\'export Excel / CSV.';
$string['imp_cond'] = 'Condition ignorée pour : {$a}';
$string['imp_emptysec'] = 'Section vide ignorée : {$a}';
$string['imp_ignored'] = 'Choix ignorés pour ce type de réponse : {$a}';
$string['imp_nochoice'] = 'Aucun choix trouvé, converti en texte court : {$a}';
$string['imp_skipped'] = 'Ligne ignorée (choix sans question au-dessus) : {$a}';
$string['imp_tag'] = 'Balise inconnue ignorée : {$a}';
$string['imp_unreadable'] = 'Fichier illisible : un document Word (.docx) est attendu.';
$string['imp_zip'] = 'L\'extension PHP zip est requise pour lire les fichiers Word.';
$string['importbtn'] = '⇪ Importer des questions (copier-coller ou Word)';
$string['imported'] = 'Sondage brouillon créé avec {$a} question(s). Relisez-le puis publiez-le.';
$string['importedname'] = 'Sondage importé';
$string['importexample'] = 'Titre : Mon sondage

Partie 1 : Profil
1. Votre service ? *
   RH
   Finances

Partie 2 : Avis
2. Êtes-vous satisfait ?
   Oui
   Non
3. Pourquoi ? [si Non]
4. Vos suggestions [long]';
$string['importfail'] = 'Import impossible : {$a}';
$string['importhelp'] = '<p>Collez vos questions <strong>ou</strong> déposez un fichier Word. Un aperçu est montré avant toute création.</p><ul><li><strong>Titre</strong> : une ligne « Titre : … » ou la première ligne.</li><li><strong>Sections</strong> : style « Titre 1 », ou « Section : … » / « Partie 2 - … ».</li><li><strong>Questions</strong> : finissent par <code>?</code> ou <code>:</code>, ou sont numérotées.</li><li><strong>Choix</strong> : puces, cases ou lignes en retrait sous la question.</li><li><strong>Balises facultatives</strong> : <code>[unique]</code> <code>[multiple]</code> <code>[liste]</code> <code>[note]</code> <code>[texte]</code> <code>[long]</code> <code>[filtre]</code> <code>[si Oui]</code>, et <code>*</code> pour une question obligatoire.</li></ul>';
$string['importtitle'] = 'Titre du sondage';
$string['importtitle_help'] = 'Laissez vide pour reprendre le titre trouvé dans le texte ou le document Word.';
$string['isclosed'] = 'Ce sondage est terminé';
$string['isclosed_help'] = 'Merci de votre intérêt : la période de réponse est close.';
$string['isrequired'] = 'Obligatoire';
$string['lastanswer'] = 'Dernière réponse';
$string['left'] = 'Questions restantes : %';
$string['linkwarn'] = 'Le lien ne fonctionne qu\'une fois le sondage publié.';
$string['missinganswer'] = 'Une question obligatoire n\'a pas de réponse.';
$string['multinote'] = 'Choix multiple : % calculé sur le nombre de répondants à la question (le total peut dépasser 100 %).';
$string['needquestion'] = 'Ajoutez au moins une question avant de publier le sondage.';
$string['newquestion'] = 'Nouvelle question';
$string['newsection'] = 'Titre de la nouvelle section';
$string['newsurvey'] = 'Nouveau sondage';
$string['noanswer'] = 'Aucune réponse.';
$string['noanswersfilter'] = 'Aucune réponse avec ces filtres.';
$string['noanswersyet'] = 'Aucune réponse pour le moment. Publiez le sondage et diffusez son lien.';
$string['noimport'] = 'Aucun import en attente : recommencez.';
$string['noquestionfound'] = 'Aucune question reconnue. Chaque question doit finir par « ? » ou « : », ou être numérotée.';
$string['nosurvey'] = 'Aucun sondage pour l\'instant';
$string['nosurveyhelp'] = 'Créez votre premier sondage, ou importez des questions déjà rédigées (copier-coller ou fichier Word).';
$string['notatall'] = 'Pas du tout';
$string['notfound'] = 'Sondage introuvable';
$string['notfound_help'] = 'Ce sondage n\'existe pas ou le lien est incomplet.';
$string['notitle'] = 'Aucun titre trouvé : « {$a} » est utilisé, modifiez-le ci-dessous.';
$string['notyet'] = 'Ce sondage n\'est pas encore ouvert';
$string['notyet_help'] = 'Il sera bientôt accessible.';
$string['number'] = 'Nombre';
$string['open'] = 'Ouvrir ↗';
$string['opt_paste'] = 'Option 1 : copier-coller les questions';
$string['opt_title'] = 'Titre du sondage (facultatif)';
$string['opt_word'] = 'Option 2 : fichier Word (.docx)';
$string['options'] = 'Options';
$string['organisation'] = 'Nom de l\'établissement';
$string['organisation_desc'] = 'Affiché en haut des pages publiques. Laissez vide pour utiliser le nom du site.';
$string['perquestion'] = 'Résultats par question';
$string['pleaseanswer'] = 'Merci de répondre à cette question.';
$string['pluginname'] = 'Sondages publics';
$string['preview'] = 'Aperçu';
$string['previewnote'] = 'Aperçu : rien n\'est encore enregistré. Vérifiez le résultat puis créez le sondage.';
$string['previous'] = 'Précédent';
$string['privacy:metadata:answer'] = 'Réponses aux questions.';
$string['privacy:metadata:answer:valeur'] = 'La réponse, qui peut contenir tout ce que le visiteur a saisi.';
$string['privacy:metadata:response'] = 'Réponses aux sondages. Elles ne sont liées à aucun compte utilisateur.';
$string['privacy:metadata:response:iphash'] = 'Empreinte à clé de l\'adresse IP, enregistrée seulement si le sondage est limité à une réponse par adresse.';
$string['privacy:metadata:response:timecreated'] = 'Date de la réponse.';
$string['publiclink'] = 'Lien public';
$string['publicpages'] = 'Pages publiques';
$string['publicsurvey:manage'] = 'Gérer les sondages publics';
$string['publicsurvey:viewreports'] = 'Consulter les résultats des sondages publics';
$string['publish'] = 'Publier le sondage';
$string['published'] = 'Sondage publié : le lien public est maintenant accessible. Copiez-le et diffusez-le.';
$string['qdeleted'] = 'Question supprimée.';
$string['qsaved'] = 'Question enregistrée.';
$string['question'] = 'Question';
$string['questions'] = 'Questions';
$string['recorded'] = 'Vos réponses ont bien été enregistrées.';
$string['reopen'] = 'Rouvrir le sondage';
$string['reportdate'] = 'Rapport généré le {$a}';
$string['required'] = 'Champ requis';
$string['reset'] = 'Réinitialiser';
$string['respondents'] = 'Répondants';
$string['restart'] = 'Recommencer';
$string['restored'] = 'Vos réponses précédentes ont été retrouvées : vous reprenez là où vous en étiez.';
$string['resumesurvey'] = 'Reprendre le sondage';
$string['save'] = 'Enregistrer';
$string['sdeleted'] = 'Sondage supprimé.';
$string['secdeleted'] = 'Section supprimée.';
$string['send'] = 'Envoyer mes réponses';
$string['sending'] = 'Envoi en cours...';
$string['settingssaved'] = 'Paramètres enregistrés.';
$string['settingstab'] = 'Paramètres';
$string['severalanswers'] = 'Plusieurs réponses possibles';
$string['siteurl'] = 'Adresse « Retour au site »';
$string['siteurl_desc'] = 'Laissez vide pour utiliser l\'adresse de ce site Moodle.';
$string['start'] = 'Commencer le sondage';
$string['state'] = 'État';
$string['state_closed'] = 'Fermé';
$string['state_closed_long'] = 'Fermé (lecture seule)';
$string['state_draft'] = 'Brouillon';
$string['state_draft_long'] = 'Brouillon (non accessible)';
$string['state_live'] = 'Publié';
$string['state_live_long'] = 'Publié (accessible via le lien public)';
$string['statistics'] = 'Statistiques';
$string['step'] = 'Étape {$a->n} sur {$a->total}';
$string['survey'] = 'Sondage';
$string['thankyou'] = 'Merci pour votre participation !';
$string['tocheck'] = 'Points à vérifier :';
$string['type'] = 'Type';
$string['type_checkbox'] = 'Choix multiple (cases à cocher)';
$string['type_note'] = 'Note de 0 à 10';
$string['type_radio'] = 'Choix unique (boutons radio)';
$string['type_select'] = 'Liste déroulante';
$string['type_texte'] = 'Texte court';
$string['type_zonetexte'] = 'Texte long';
$string['youranswer'] = 'Votre réponse';
$string['yourquestions'] = 'Vos questions';
$string['yoursurveys'] = 'Vos sondages';
