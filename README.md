# Public Surveys (local_publicsurvey)

Run surveys that anyone can answer from a simple link, without a Moodle account.

## Features
- Secret public link for each survey, open and close dates, draft / published / closed states.
- Sections, six answer types (single choice, multiple choice, list, 0-10 rating, short and long text), conditional questions.
- Import of questions by copy and paste or from a Word (.docx) file, with a preview.
- Statistics with charts and cross filters, CSV and PDF exports.
- English and French.

## Privacy
Responses are not linked to user accounts. No IP address or browser information is stored. When a survey is limited to
one answer per address, a keyed hash of the IP address is kept with the response. No external service is called.

The public pages do not require a login by design. Protection relies on the secret link and a simple arithmetic
question, which stops only basic robots.

## Installation
Copy the folder to `local/publicsurvey`, then visit Site administration > Notifications.
The surveys are managed in Site administration > Plugins > Local plugins > Public Surveys.

## Licence
GNU GPL v3 or later. Copyright 2026 Dalel Jelassi.
