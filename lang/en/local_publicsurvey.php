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

$string['addquestion'] = '+ Add a question';
$string['addsection'] = '+ Add a section';
$string['all'] = 'All';
$string['allsurveys'] = 'All surveys';
$string['already'] = 'You have already answered';
$string['already_help'] = 'Your answers have been recorded. Thank you!';
$string['analyse'] = 'Analyse';
$string['anstable'] = 'Responses table';
$string['answer'] = 'Answer';
$string['answers'] = 'Responses';
$string['answersfiltered'] = 'Responses (filtered)';
$string['autosave'] = 'Your answers are kept on this device until you send them.';
$string['average'] = 'Average rating / 10';
$string['backtodraft'] = 'Survey set back to draft.';
$string['backtosite'] = 'Back to the site';
$string['basedon'] = 'Based on {$a} response(s)';
$string['cancel_'] = 'Cancel';
$string['captcha'] = 'Anti spam check: what is {$a->a} + {$a->b}?';
$string['captchawrong'] = 'Wrong answer to the anti spam question, please try again.';
$string['chipminutes'] = 'About {$a} min';
$string['chipnoaccount'] = 'No account needed';
$string['chipquestions'] = '{$a} question(s)';
$string['choices'] = 'Choices';
$string['choose'] = 'Choose an answer';
$string['closed'] = 'Survey closed: no more answers are accepted. Statistics remain available.';
$string['closesurvey'] = 'Close the survey';
$string['completely'] = 'Completely';
$string['confirmclose'] = 'Close the survey? No more answers will be accepted.';
$string['confirmq'] = 'Delete this question and its answers?';
$string['confirms'] = 'Permanently delete this survey and all its responses?';
$string['confirmsec'] = 'Delete this section with all its questions and answers?';
$string['continue_'] = 'Continue';
$string['copied'] = 'Copied';
$string['copy'] = 'Copy';
$string['counts'] = '{$a->s} section(s), {$a->q} question(s).';
$string['create'] = '+ Create a survey';
$string['created'] = 'Survey created. Now add your sections and questions.';
$string['createdon'] = 'Created on {$a}';
$string['createdraft'] = 'Create the draft survey';
$string['delsection'] = 'Delete the section';
$string['dlcsv'] = 'Excel / CSV';
$string['editquestion'] = 'Edit the question';
$string['empty'] = 'Survey in preparation';
$string['empty_help'] = 'This survey has no question yet.';
$string['err_import'] = 'Paste your questions here, or add a Word file below.';
$string['excerpt'] = 'Free text answers (10 at most):';
$string['f_choices'] = 'Choices (one per line)';
$string['f_cond'] = 'Only show if another question has a given answer';
$string['f_condvalue'] = 'Expected answer to show this question';
$string['f_description'] = 'Description';
$string['f_duration'] = 'Estimated duration (minutes)';
$string['f_end'] = 'End date';
$string['f_filter'] = 'Use this question as a cross filter in the statistics (e.g. department, role...)';
$string['f_nocond'] = 'None (always shown)';
$string['f_onepip'] = 'Limit to one answer per IP address';
$string['f_required'] = 'Required question';
$string['f_start'] = 'Start date';
$string['f_thanks'] = 'Thank you message';
$string['f_thanksph'] = 'Thank you for taking part and for your valuable feedback.';
$string['f_title'] = 'Survey title';
$string['f_titlehelp'] = 'Tip: put part of the title between asterisks to highlight it, and use <code>|</code> to force a line break.';
$string['f_type'] = 'Answer type';
$string['filter'] = 'Filter';
$string['filterby'] = 'Filter:';
$string['freecount'] = '{$a} free text answer(s):';
$string['fulltable'] = 'The complete table (all columns and rows) is available in the Excel / CSV export.';
$string['imp_cond'] = 'Condition ignored for: {$a}';
$string['imp_emptysec'] = 'Empty section ignored: {$a}';
$string['imp_ignored'] = 'Choices ignored for this answer type: {$a}';
$string['imp_nochoice'] = 'No choice found, converted to short text: {$a}';
$string['imp_skipped'] = 'Line ignored (choice without a question above): {$a}';
$string['imp_tag'] = 'Unknown tag ignored: {$a}';
$string['imp_unreadable'] = 'Unreadable file: a Word (.docx) document is expected.';
$string['imp_zip'] = 'The PHP zip extension is required to read Word files.';
$string['importbtn'] = 'Import questions (paste or Word file)';
$string['imported'] = 'Draft survey created with {$a} question(s). Check it, then publish it.';
$string['importedname'] = 'Imported survey';
$string['importexample'] = 'Title: My survey

Part 1: Profile
1. Your department? *
   HR
   Finance

Part 2: Opinion
2. Are you satisfied?
   Yes
   No
3. Why? [if No]
4. Your suggestions [long]';
$string['importfail'] = 'Import failed: {$a}';
$string['importhelp'] = '<p>Paste your questions <strong>or</strong> add a Word file. You will see a preview before anything is created.</p><ul><li><strong>Title</strong>: a "Title: ..." line or the first line.</li><li><strong>Sections</strong>: "Heading 1" style, or "Section: ..." / "Part 2 - ...".</li><li><strong>Questions</strong>: end with <code>?</code> or <code>:</code>, or are numbered.</li><li><strong>Choices</strong>: bullets, boxes or indented lines under the question.</li><li><strong>Optional tags</strong>: <code>[single]</code> <code>[multiple]</code> <code>[list]</code> <code>[rating]</code> <code>[text]</code> <code>[long]</code> <code>[filter]</code> <code>[if Yes]</code>, and <code>*</code> for a required question.</li></ul>';
$string['importtitle'] = 'Survey title';
$string['importtitle_help'] = 'Leave empty to use the title found in the text or the Word document.';
$string['isclosed'] = 'This survey is over';
$string['isclosed_help'] = 'Thank you for your interest: answers are no longer accepted.';
$string['isrequired'] = 'Required';
$string['lastanswer'] = 'Last response';
$string['left'] = 'Questions left to answer: %';
$string['linkwarn'] = 'The link only works once the survey is published.';
$string['missinganswer'] = 'A required question has no answer.';
$string['multinote'] = 'Multiple choice: percentages are based on the number of respondents (the total may exceed 100 %).';
$string['needquestion'] = 'Add at least one question before publishing the survey.';
$string['newquestion'] = 'New question';
$string['newsection'] = 'Title of the new section';
$string['newsurvey'] = 'New survey';
$string['noanswer'] = 'No response.';
$string['noanswersfilter'] = 'No response matches these filters.';
$string['noanswersyet'] = 'No response yet. Publish the survey and share its link.';
$string['noimport'] = 'No pending import: please start again.';
$string['noquestionfound'] = 'No question was recognised. Each question must end with "?" or ":", or be numbered.';
$string['nosurvey'] = 'No survey yet';
$string['nosurveyhelp'] = 'Create your first survey, or import questions you already wrote (paste or Word file).';
$string['notatall'] = 'Not at all';
$string['notfound'] = 'Survey not found';
$string['notfound_help'] = 'This survey does not exist or the link is incomplete.';
$string['notitle'] = 'No title found: "{$a}" is used, change it below.';
$string['notyet'] = 'This survey is not open yet';
$string['notyet_help'] = 'It will be available soon.';
$string['number'] = 'Number';
$string['open'] = 'Open';
$string['opt_paste'] = 'Option 1: paste your questions';
$string['opt_title'] = 'Survey title (optional)';
$string['opt_word'] = 'Option 2: Word file (.docx)';
$string['options'] = 'Options';
$string['organisation'] = 'Organisation name';
$string['organisation_desc'] = 'Shown at the top of public pages. Leave empty to use the site name.';
$string['perquestion'] = 'Results per question';
$string['pleaseanswer'] = 'Please answer this question.';
$string['pluginname'] = 'Public Surveys';
$string['preview'] = 'Preview';
$string['previewnote'] = 'Preview: nothing is saved yet. Check the result, then create the draft survey.';
$string['previous'] = 'Previous';
$string['privacy:metadata:answer'] = 'Answers to the questions of a response.';
$string['privacy:metadata:answer:valeur'] = 'The answer, which may contain whatever the visitor typed.';
$string['privacy:metadata:response'] = 'Survey responses. They are not linked to any user account.';
$string['privacy:metadata:response:iphash'] = 'Keyed hash of the visitor IP address, stored only when the survey is limited to one answer per address.';
$string['privacy:metadata:response:timecreated'] = 'Date of the response.';
$string['publiclink'] = 'Public link';
$string['publicpages'] = 'Public pages';
$string['publicsurvey:manage'] = 'Manage public surveys';
$string['publicsurvey:viewreports'] = 'View public survey results';
$string['publish'] = 'Publish the survey';
$string['published'] = 'Survey published: the public link is now available. Copy it and share it.';
$string['qdeleted'] = 'Question deleted.';
$string['qsaved'] = 'Question saved.';
$string['question'] = 'Question';
$string['questions'] = 'Questions';
$string['recorded'] = 'Your answers have been recorded.';
$string['reopen'] = 'Reopen the survey';
$string['reportdate'] = 'Report generated on {$a}';
$string['required'] = 'Required field';
$string['reset'] = 'Reset';
$string['respondents'] = 'Respondents';
$string['restart'] = 'Start again';
$string['restored'] = 'Your earlier answers were found: you continue where you stopped.';
$string['resumesurvey'] = 'Resume the survey';
$string['save'] = 'Save';
$string['sdeleted'] = 'Survey deleted.';
$string['secdeleted'] = 'Section deleted.';
$string['send'] = 'Send my answers';
$string['sending'] = 'Sending...';
$string['settingssaved'] = 'Settings saved.';
$string['settingstab'] = 'Settings';
$string['severalanswers'] = 'Several answers possible';
$string['siteurl'] = '"Back to the site" address';
$string['siteurl_desc'] = 'Leave empty to use the address of this Moodle site.';
$string['start'] = 'Start the survey';
$string['state'] = 'Status';
$string['state_closed'] = 'Closed';
$string['state_closed_long'] = 'Closed (read only)';
$string['state_draft'] = 'Draft';
$string['state_draft_long'] = 'Draft (not accessible)';
$string['state_live'] = 'Published';
$string['state_live_long'] = 'Published (available through the public link)';
$string['statistics'] = 'Statistics';
$string['step'] = 'Step {$a->n} of {$a->total}';
$string['survey'] = 'Survey';
$string['thankyou'] = 'Thank you for taking part!';
$string['tocheck'] = 'Please check:';
$string['type'] = 'Type';
$string['type_checkbox'] = 'Multiple choice (checkboxes)';
$string['type_note'] = 'Rating from 0 to 10';
$string['type_radio'] = 'Single choice (radio buttons)';
$string['type_select'] = 'Drop-down list';
$string['type_texte'] = 'Short text';
$string['type_zonetexte'] = 'Long text';
$string['youranswer'] = 'Your answer';
$string['yourquestions'] = 'Your questions';
$string['yoursurveys'] = 'Your surveys';
