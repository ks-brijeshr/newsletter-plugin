/**
 * The "View" menu of a table: which columns it shows, and in which order.
 *
 * The page gives getColumns() to the table, and sets onChange to hear about every change.
 * The choice is saved in the browser, so everyone has their own.
 */
window.NewsletterColumnMenu = class {
    onChange = () => {};

    constructor(storageKey) {
        const menu = document.getElementById('newsletter-column-menu');

        this.storageKey = storageKey;
        this.container = menu.querySelector('[data-columns]');
        this.defaults = this.getState();
        this.setState(Craft.getLocalStorage(storageKey, this.defaults));

        new Garnish.DragSort(this.container.children, {
            axis: 'y',
            handle: '.move',
            onSortChange: () => this.save(),
        });

        this.container.addEventListener('change', () => this.save());

        menu.querySelector('[data-show-all]').addEventListener('click', () => {
            this.getCheckboxes().forEach((checkbox) => {
                checkbox.checked = true;
            });
            this.save();
        });

        menu.querySelector('[data-reset]').addEventListener('click', () => {
            this.setState(this.defaults);
            this.save();
        });
    }

    /** The chosen columns, as Craft.VueAdminTable needs them. */
    getColumns() {
        return this.getCheckboxes()
            .filter((checkbox) => checkbox.checked)
            .map((checkbox) => ({ name: checkbox.value, title: checkbox.labels[0].textContent.trim() }));
    }

    save() {
        Craft.setLocalStorage(this.storageKey, this.getState());
        this.onChange(this.getColumns());
    }

    getCheckboxes() {
        return [...this.container.querySelectorAll('input[type="checkbox"]')];
    }

    getState() {
        return this.getCheckboxes().map((checkbox) => ({ name: checkbox.value, isShown: checkbox.checked }));
    }

    setState(state) {
        const checkboxes = this.getCheckboxes();

        state.forEach(({ name, isShown }) => {
            const checkbox = checkboxes.find((item) => item.value === name);

            // A saved choice can have a column that a newer version of the plugin removed.
            if (checkbox) {
                checkbox.checked = isShown;
                this.container.append(checkbox.closest('.element-index-view-menu-table-column'));
            }
        });
    }
};
