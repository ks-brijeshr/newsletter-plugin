/**
 * The blocks that people drag into the email. Their HTML is in _components/email-editor/blocks.twig.
 */
const BLOCK_CLASS = 'newsletter-block';

/** The only thing in a box, or null. An image with a link around it counts as the image. */
const getOnlyPart = (box) => {
    const parts = box.components();
    const part = parts.length === 1 ? parts.at(0) : null;

    return part?.is('link') ? getOnlyPart(part) ?? part : part;
};

/**
 * What to move, copy or delete together with a part: its whole row if nothing else is in it.
 * One of several social icons is only itself, with its link.
 */
const getRow = (part) => {
    const box = part.closest('td');
    const link = part.closest('a') ?? part;

    return box?.closest(`.${BLOCK_CLASS}`) && getOnlyPart(box) ? box.closest(`.${BLOCK_CLASS}`) : link;
};

/**
 * What to delete when people delete a row or a cell of a table. Without its last cell, a
 * table is a box that nothing can be dropped into, so then the whole table goes.
 */
const getTablePart = (part) => {
    const table = part.closest('table');
    const otherCells = table.find('td, th').filter((cell) => cell !== part && !part.contains(cell));

    return otherCells.length ? part : table;
};

/** Teaches GrapesJS the parts of an email. It recognizes them in any HTML. */
const addTypes = ({ Components }) => {
    const t = (name) => Craft.t('newsletter-plugin', name);
    const delegate = { move: getRow, copy: getRow, remove: getRow };

    ['row', 'cell'].forEach((type) => Components.addType(type, {
        model: { defaults: { name: t('Section'), delegate: { remove: getTablePart } } },
    }));

    Components.addType('text', {
        model: { defaults: { name: t('Text'), delegate } },
        view: {
            events: { click: 'onTextClick', dblclick: 'onActive', input: 'onInput' },
            /** One click is enough to type. A link inside a text is only selected, to change its URL. */
            onTextClick(event) {
                if (event.target.closest('a, [data-gjs-type="text"], [data-gjs-type="heading"]') === this.el) {
                    this.em.setSelected(this.model);
                    this.onActive(event);
                }
            },
        },
    });

    Components.addType('heading', {
        extend: 'text',
        isComponent: (element) => /^H[1-6]$/.test(element.tagName),
        model: { defaults: { name: t('Heading'), delegate } },
    });

    Components.addType('link', { model: { defaults: { name: t('Link'), delegate } } });

    Components.addType('button', {
        extend: 'link',
        isComponent: (element) => element.tagName === 'A' && element.style.backgroundColor !== '',
        model: { defaults: { name: t('Button'), delegate } },
    });

    Components.addType('image', {
        // Resizing an image keeps "height: auto". With a fixed height, phones would distort it.
        model: { defaults: { name: t('Image'), delegate, resizable: { ratioDefault: true, keepAutoHeight: true } } },
    });

    Components.addType('divider', {
        isComponent: (element) => element.getAttribute?.('role') === 'separator',
        model: { defaults: { name: t('Divider'), delegate, droppable: false } },
    });

    // The table around a part. People see the two as one: clicking next to the part selects
    // it, and other blocks can be dropped above or below, but not inside.
    Components.addType('block', {
        extend: 'table',
        isComponent: (element) => element.classList?.contains(BLOCK_CLASS),
        model: {
            defaults: { name: t('Block') },
            init() {
                const box = this.findFirstType('cell');
                const getRowOfBlock = () => this;

                [this, ...this.findType('tbody'), ...this.findType('row'), box].filter(Boolean).forEach((part) => part.set({
                    droppable: false,
                    hoverable: false,
                    delegate: {
                        select: () => getOnlyPart(box) ?? box,
                        move: getRowOfBlock,
                        copy: getRowOfBlock,
                        remove: getRowOfBlock,
                    },
                }));
            },
        },
    });
};

/** The arrow in the toolbar goes to the box around a part. Rows and tables have no settings. */
const addSelectParent = (editor) => editor.Commands.add('core:component-exit', () => {
    const part = editor.getSelected();
    const outside = part?.closest(`.${BLOCK_CLASS}`) ?? part;
    const box = outside?.closestType((parent) => parent.is('cell') || parent.is('wrapper'));

    if (box) {
        editor.select(box);
    }
});

export const addBlocks = (editor) => {
    addTypes(editor);
    addSelectParent(editor);

    document.querySelectorAll('#newsletter-editor-modal [data-block]').forEach((template) => {
        const { block, label, icon } = template.dataset;

        editor.Blocks.add(block, {
            label,
            media: `<svg viewBox="0 0 24 24"><path d="${icon}"/></svg>`,
            content: template.innerHTML.trim(),
            // People change a new text or button first. In new columns, they drop other blocks.
            select: !block.startsWith('columns'),
        });
    });
};
