/**
 * Opens the "Upgrade to Pro" popup.
 *
 * Any element with a data-upgrade attribute opens it. The attribute's value is
 * the message shown at the top, so each locked feature can explain itself:
 *
 *     <button type="button" data-upgrade="CSV export is a Pro feature.">Upgrade</button>
 */
(function() {
    const container = document.getElementById('newsletter-upgrade-modal');

    // The popup is not on the page when the site already has Pro.
    if (!container) {
        return;
    }

    const message = container.querySelector('[data-upgrade-message]');

    // Garnish.Modal is Craft's own popup. It handles the Esc key and keyboard focus.
    const modal = new Garnish.Modal(container, {
        autoShow: false,
    });

    // One listener on the document also covers buttons added to the page later.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-upgrade]');

        if (trigger) {
            // textContent, not innerHTML, so the message can never run as HTML.
            message.textContent = trigger.dataset.upgrade;
            modal.show();
        }
    });

    container.querySelector('[data-upgrade-close]').addEventListener('click', () => modal.hide());
})();
