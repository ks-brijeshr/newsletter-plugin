/**
 * The field with the campaign's HTML. It shows how the email looks, or its code.
 */
import { formatHtml } from './format-html.js';

const container = document.getElementById('newsletter-html-field');
const code = document.getElementById('body');
const preview = container.querySelector('iframe');
const emptyMessage = container.querySelector('[data-empty]');
const buttons = [...container.querySelectorAll('[data-view]')];

const showView = (view) => {
    const isPreview = view === 'preview';
    const isEmpty = code.value.trim() === '';

    buttons.forEach((button) => {
        const isActive = button.dataset.view === view;
        button.classList.toggle('active', isActive);
        button.setAttribute('aria-pressed', isActive);
    });

    code.hidden = isPreview;
    preview.hidden = !isPreview || isEmpty;
    emptyMessage.hidden = !isPreview || !isEmpty;

    if (!isPreview) {
        code.value = formatHtml(code.value);
    } else if (!isEmpty) {
        // The server puts the names in, the same way as in the email.
        Craft.sendActionRequest('POST', 'newsletter-plugin/campaigns/preview', { data: { body: code.value } })
            // The preview can't open new windows, so with this, clicking a link does nothing.
            .then(({ data }) => preview.srcdoc = `${data.html}<base target="_blank">`)
            .catch(({ response }) => Craft.cp.displayError(response?.data?.message));
    }
};

buttons.forEach((button) => button.addEventListener('click', () => showView(button.dataset.view)));

// The drag & drop editor has written a new design.
code.addEventListener('newsletter:design', () => showView('preview'));

// Before Craft remembers what is in the form. Otherwise, only looking at the code would count as a change.
code.value = formatHtml(code.value);
showView('preview');
