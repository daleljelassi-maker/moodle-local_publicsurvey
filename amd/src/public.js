/**
 * Public survey page: steps, conditional questions, progress and local draft.
 *
 * @module     local_publicsurvey/public
 * @copyright  2026 Dalel Jelassi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
export const init = () => {
    const app = document.getElementById('ps-app');
    const form = document.getElementById('ps-form');
    if (!app || !form) {
        return;
    }
    const byId = (id) => document.getElementById(id);
    const all = (selector, root = form) => Array.from(root.querySelectorAll(selector));
    const sections = all('.ps-section');
    const total = sections.length;
    const storeKey = 'local_publicsurvey_' + app.dataset.token;
    let current = 0;
    let timer = null;

    const valuesOf = (name) => all('[name="' + name + '"], [name="' + name + '[]"]')
        .filter((el) => (el.type === 'radio' || el.type === 'checkbox') ? el.checked : el.value.trim() !== '')
        .map((el) => el.value);
    const isVisible = (q) => !q.classList.contains('is-hidden');

    const refresh = () => {
        all('.ps-q[data-cond-q]').forEach((q) => {
            q.classList.toggle('is-hidden', !valuesOf(q.dataset.condQ).includes(q.dataset.condVal));
        });
        let number = 0;
        const questions = all('.ps-q:not(.ps-captcha)').filter(isVisible);
        let done = 0;
        questions.forEach((q) => {
            q.querySelector('.ps-num').textContent = ++number;
            if (valuesOf(q.dataset.name).length) {
                done++;
                q.classList.remove('has-error');
            }
        });
        const pct = questions.length ? Math.round(done * 100 / questions.length) : 0;
        byId('ps-fill').style.width = pct + '%';
        byId('ps-pct').textContent = pct;
        byId('ps-track').setAttribute('aria-valuenow', pct);
        byId('ps-msg').textContent = app.dataset.left.replace('%', questions.length - done);
    };

    const showSection = (index) => {
        current = index;
        sections.forEach((s, i) => {
            s.hidden = i !== index;
        });
        byId('ps-prev').hidden = index === 0;
        byId('ps-next').hidden = index === total - 1;
        byId('ps-submit').hidden = index !== total - 1;
    };

    const validate = () => {
        let first = null;
        all('.ps-q[data-required]', sections[current]).filter(isVisible).forEach((q) => {
            const ok = valuesOf(q.dataset.name).length > 0;
            q.classList.toggle('has-error', !ok);
            if (!ok && !first) {
                first = q;
            }
        });
        if (first) {
            first.scrollIntoView({block: 'center'});
        }
        return !first;
    };

    const save = () => {
        const data = {step: current, values: {}};
        all('input, select, textarea').forEach((el) => {
            if (!el.name || el.type === 'hidden' || el.name === 'captcha_answer') {
                return;
            }
            if (el.type === 'radio' || el.type === 'checkbox') {
                if (el.checked) {
                    (data.values[el.name] = data.values[el.name] || []).push(el.value);
                }
            } else if (el.value !== '') {
                data.values[el.name] = [el.value];
            }
        });
        try {
            window.localStorage.setItem(storeKey, JSON.stringify(data));
        } catch (e) {
            // Storage unavailable: the draft is simply not kept.
        }
    };

    const restore = () => {
        let data = null;
        try {
            data = JSON.parse(window.localStorage.getItem(storeKey));
        } catch (e) {
            return false;
        }
        if (!data || !data.values) {
            return false;
        }
        let any = false;
        all('input, select, textarea').forEach((el) => {
            const value = data.values[el.name];
            if (!value || el.type === 'hidden') {
                return;
            }
            if (el.type === 'radio' || el.type === 'checkbox') {
                el.checked = value.includes(el.value);
            } else {
                el.value = value[0];
            }
            any = true;
        });
        if (any && data.step > 0 && data.step < total) {
            current = data.step;
        }
        return any;
    };

    const changed = () => {
        refresh();
        clearTimeout(timer);
        timer = setTimeout(save, 300);
    };
    form.addEventListener('change', changed);
    form.addEventListener('input', changed);
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input[type="text"]') && current < total - 1) {
            e.preventDefault();
            byId('ps-next').click();
        }
    });

    byId('ps-start').addEventListener('click', () => {
        byId('ps-hero').classList.add('ps-hero-compact');
        byId('ps-sticky').hidden = false;
        form.hidden = false;
        showSection(current);
    });
    byId('ps-next').addEventListener('click', () => {
        if (validate()) {
            showSection(current + 1);
            save();
            byId('ps-sticky').scrollIntoView();
        }
    });
    byId('ps-prev').addEventListener('click', () => {
        showSection(current - 1);
        save();
    });
    form.addEventListener('submit', (e) => {
        if (!validate()) {
            e.preventDefault();
            return;
        }
        byId('ps-submit').disabled = true;
        byId('ps-submit').textContent = app.dataset.sending;
        try {
            window.localStorage.removeItem(storeKey);
        } catch (err) {
            // Nothing to remove.
        }
    });

    if (restore()) {
        byId('ps-resume').hidden = false;
        byId('ps-start').textContent = app.dataset.resume;
    }
    refresh();
};
