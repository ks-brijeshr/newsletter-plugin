/**
 * Shows the campaign in a popup, as it is typed right now. It doesn't have to be saved first.
 */
(function() {
    const container = document.getElementById('newsletter-preview-modal');
    const modal = new Garnish.Modal(container, {
        autoShow: false,
    });

    document.getElementById('newsletter-preview-button').addEventListener('click', () => {
        // textContent, not innerHTML, so the subject can never run as HTML.
        container.querySelector('[data-preview-subject]').textContent = document.getElementById('subject').value;
        container.querySelector('iframe').srcdoc = document.getElementById('body').value;
        modal.show();
    });

    container.querySelector('[data-preview-close]').addEventListener('click', () => modal.hide());
})();
