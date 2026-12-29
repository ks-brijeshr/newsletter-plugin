/**
 * The conditions in the segment form: adds and removes rows, and shows the field that
 * fits the chosen condition, such as a date or a list.
 */
(function() {
    const container = document.getElementById('newsletter-conditions');
    const template = document.getElementById('newsletter-condition-template');
    const addButton = document.getElementById('newsletter-add-condition');

    // Only goes up, so a new row never gets the number of another one.
    let nextIndex = container.children.length;

    const showValueField = (row) => {
        const { kind } = row.querySelector('select').selectedOptions[0].dataset;

        row.querySelectorAll('[data-value-kind]').forEach((element) => {
            const isNeeded = element.dataset.valueKind === kind;

            element.hidden = !isNeeded;
            // The browser doesn't send disabled fields, so only the right value arrives.
            element.querySelector('input, select').disabled = !isNeeded;
        });
    };

    [...container.children].forEach(showValueField);

    addButton.addEventListener('click', () => {
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
        showValueField(container.lastElementChild);
        container.lastElementChild.querySelector('select').focus();
    });

    container.addEventListener('change', (event) => showValueField(event.target.closest('.newsletter-condition')));

    container.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-condition]');

        if (removeButton) {
            removeButton.closest('.newsletter-condition').remove();
            addButton.focus();
        }
    });
})();
