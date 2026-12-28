/** Adds a menu with the merge tags to the toolbar for text. */
export const addMergeTagMenu = ({ RichTextEditor }) => {
    // The table on the page has every tag that this edition can use. The link to
    // unsubscribe isn't text for people to read, so it is in the settings of a link instead.
    const tags = [...document.querySelectorAll('#newsletter-merge-tags code')]
        .map((code) => code.textContent)
        .filter((tag) => !tag.includes('unsubscribe_url'));

    if (!tags.length) {
        return;
    }

    const menu = document.createElement('select');
    menu.className = 'newsletter-merge-tag-menu';
    menu.add(new Option(Craft.t('newsletter-plugin', 'Merge tag'), ''));
    tags.forEach((tag) => menu.add(new Option(tag)));

    RichTextEditor.add('merge-tag', {
        icon: menu.outerHTML,
        event: 'change',
        result: (toolbar, action) => {
            toolbar.insertHTML(action.btn.firstChild.value);
            // The new tag is selected now, so the next letter that people type would replace it.
            toolbar.selection().collapseToEnd();
        },
        // Back to "Merge tag", so the same tag can be chosen again.
        update: (toolbar, action) => action.btn.firstChild.value = '',
    });
};
