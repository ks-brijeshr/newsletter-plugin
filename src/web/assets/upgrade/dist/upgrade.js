/**
 * Opens the popup with Lite and Pro.
 *
 * "Upgrade plan" in the menu opens it, and any element with a data-upgrade attribute. The
 * attribute's value is the message shown at the top, so each locked feature can explain itself:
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
    const defaultMessage = message.textContent;

    // Garnish.Modal is Craft's own popup. It handles the Esc key and keyboard focus.
    const modal = new Garnish.Modal(container, {
        autoShow: false,
    });

    // One listener on the document also covers buttons added to the page later.
    document.addEventListener('click', (event) => {
        // The second part is "Upgrade plan" in the menu. See Plugin::getCpNavItem().
        const trigger = event.target.closest('[data-upgrade], a[href$="#upgrade-plan"]');

        if (trigger) {
            // The menu item is a link, and the person should stay on their page.
            event.preventDefault();
            // textContent, not innerHTML, so the message can never run as HTML.
            message.textContent = trigger.dataset.upgrade || defaultMessage;
            modal.show();
        }
    });

    container.querySelector('[data-upgrade-close]').addEventListener('click', () => modal.hide());
})();
