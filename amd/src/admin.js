/**
 * Small behaviours of the survey management pages.
 *
 * @module     local_publicsurvey/admin
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
let ready = false;

export const init = () => {
    if (ready) {
        return;
    }
    ready = true;
    document.addEventListener('click', (e) => {
        const confirmed = e.target.closest('[data-confirm]');
        if (confirmed && !window.confirm(confirmed.dataset.confirm)) {
            e.preventDefault();
            return;
        }
        const copy = e.target.closest('[data-action="ps-copy"]');
        if (copy) {
            const input = document.getElementById('ps-public-link');
            input.select();
            const done = () => {
                const label = copy.textContent;
                copy.textContent = copy.dataset.copied;
                setTimeout(() => {
                    copy.textContent = label;
                }, 2000);
            };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(input.value).then(done).catch(() => null);
            } else if (document.execCommand('copy')) {
                done();
            }
        }
    });
    document.addEventListener('change', (e) => {
        if (e.target.closest('[data-autosubmit]')) {
            e.target.form.submit();
        }
    });
};
