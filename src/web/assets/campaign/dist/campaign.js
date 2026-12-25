/**
 * The preview and the test email. Both use the campaign as it is typed right now,
 * so it doesn't have to be saved first.
 */
(function() {
    const byId = (id) => document.getElementById(id);

    const post = (action, data = {}) => Craft.sendActionRequest('POST', `newsletter-plugin/campaigns/${action}`, {
        data: {
            subject: byId('subject').value,
            body: byId('body').value,
            ...data,
        },
    });

    const showError = (error) => Craft.cp.displayError(error.response?.data?.message);

    // Preview
    const container = byId('newsletter-preview-modal');
    const modal = new Garnish.Modal(container, {
        autoShow: false,
    });

    byId('newsletter-preview-button').addEventListener('click', () => {
        post('preview').then(({ data }) => {
            // textContent, not innerHTML, so the subject can never run as HTML.
            container.querySelector('[data-preview-subject]').textContent = data.subject;
            container.querySelector('iframe').srcdoc = data.html;
            modal.show();
        }).catch(showError);
    });

    container.querySelector('[data-preview-close]').addEventListener('click', () => modal.hide());

    // Test email
    const address = byId('newsletter-test-address');
    const testButton = byId('newsletter-test-button');

    testButton.addEventListener('click', () => {
        // One click sends one email, also when the mail server is slow.
        testButton.disabled = true;
        testButton.classList.add('loading');

        post('send-test', { address: address.value })
            .then(({ data }) => Craft.cp.displayNotice(data.message))
            .catch(showError)
            .finally(() => {
                testButton.disabled = false;
                testButton.classList.remove('loading');
            });
    });

    // The field is inside the campaign's form, where Enter would save the campaign.
    address.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            testButton.click();
        }
    });
})();
