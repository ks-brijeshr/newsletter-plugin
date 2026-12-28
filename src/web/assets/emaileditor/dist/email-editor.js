/**
 * The drag & drop editor for a campaign's HTML.
 *
 * It opens what is in the HTML field and writes the result back into it. Nothing else is
 * saved, so the HTML can also be changed by hand, and the two can never be different.
 *
 * GrapesJS does the dragging and the editing. The panel on the right is our own: blocks.js
 * has what people drag in, and settings.js has the settings of the part they click.
 */
import { addBlocks } from './blocks.js';
import { addDroppedImage, chooseImage } from './images.js';
import { addSettings, toHex } from './settings.js';
import { addMergeTagMenu } from './merge-tags.js';

const field = document.getElementById('body');
const container = document.getElementById('newsletter-editor-modal');
const find = (selector) => container.querySelector(selector);

let editor;

/**
 * A complete HTML document, also if only a part was typed. Phones need the viewport
 * to show the email in the right size.
 */
const toDocument = (html, css = '') => {
    const doc = new DOMParser().parseFromString(html, 'text/html');

    if (!doc.querySelector('meta[name="viewport"]')) {
        doc.head.insertAdjacentHTML('afterbegin', '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">');
    }

    if (css) {
        doc.head.append(Object.assign(doc.createElement('style'), { textContent: css }));
    }

    // GrapesJS writes "padding: 10px" as four styles, and the browser turns them back into
    // one. Colors as #62181e work in more mail programs than rgb(98, 24, 30).
    doc.querySelectorAll('[style]').forEach((element) => {
        element.setAttribute('style', element.style.cssText.replace(/rgb\([^)]+\)/g, toHex));
    });

    // Outlook for Windows ignores the width in a style, and would show a photo in its full size.
    doc.querySelectorAll('img').forEach((image) => {
        if (image.style.width.endsWith('px')) {
            image.setAttribute('width', Math.round(parseFloat(image.style.width)));
        }
    });

    return `<!DOCTYPE html>\n${doc.documentElement.outerHTML}`;
};

/**
 * GrapesJS reads its own settings from attributes such as data-gjs-toolbar, and some
 * can run a script in the control panel. An email doesn't need them. The type has only
 * a name, and GrapesJS uses it while people type.
 */
const removeSettings = (node) => {
    Object.keys(node.attributes ?? {})
        .filter((name) => name.startsWith('data-gjs-') && name !== 'data-gjs-type')
        .forEach((name) => delete node.attributes[name]);

    node.childNodes?.forEach(removeSettings);
};

/** Undo, redo, and how the email looks on a computer and on a phone. */
const addTools = (instance) => {
    container.querySelectorAll('[data-command]').forEach((button) => {
        button.onclick = () => instance.runCommand(button.dataset.command);
    });

    const deviceButtons = container.querySelectorAll('[data-device]');

    deviceButtons.forEach((button) => {
        button.onclick = () => instance.setDevice(button.dataset.device);
    });

    instance.on('device:select', (device) => deviceButtons.forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset.device === device.id);
    }));
};

/** Only in the editor, not in the email: what an empty box and an image without a file look like. */
const getCanvasCss = () => `
    td:empty { height: 80px; text-align: center; vertical-align: middle !important; }
    td:empty::before { color: #616e7c; content: ${JSON.stringify(Craft.t('newsletter-plugin', 'Drag a block here'))}; font: 13px/80px Arial, sans-serif; }
    td:empty { outline: 1px dashed #9aa5b1; outline-offset: -4px; }
    img.gjs-plh-image { background-color: #e4e7eb; cursor: pointer; height: 180px !important; object-fit: contain; outline: 0; width: 100% !important; }
    img.gjs-plh-image[alt="${CSS.escape(Craft.t('newsletter-plugin', 'Logo'))}"] { height: 60px !important; width: 160px !important; }
`;

const createEditor = () => grapesjs.init({
    container: find('[data-editor]'),
    height: '100%',
    // Only the email itself. The buttons and the panels around it are our own.
    customUI: true,
    panels: { defaults: [] },
    components: toDocument(field.value.trim() || find('[data-starter]').innerHTML),
    // Mail programs need the styles inside each element, not in a separate style sheet.
    avoidInlineStyle: false,
    forceClass: false,
    // A phone shows the same email. Without this, a change there would be only for phones.
    devicePreviewMode: true,
    deviceManager: {
        default: 'desktop',
        devices: [
            { id: 'desktop', name: Craft.t('newsletter-plugin', 'Desktop'), width: '' },
            { id: 'phone', name: Craft.t('newsletter-plugin', 'Phone'), width: '375px' },
        ],
    },
    // The campaign's form saves the email. With autosave, GrapesJS would also forget
    // that there are changes, and Cancel couldn't ask about them.
    storageManager: { type: '', autoload: false, autosave: false },
    // Otherwise, GrapesJS sends the website's domain to its makers.
    telemetry: false,
    // Don't load an icon font from another server.
    cssIcons: '',
    // Otherwise, GrapesJS also gives every element of the email a box-sizing.
    protectedCss: 'body { margin: 0; }',
    canvasCss: getCanvasCss(),
    parser: { optionsHtml: { detectDocument: true } },
    canvas: {
        // The canvas is a page inside the control panel. This stops scripts in the email from running there.
        frameContent: '<!DOCTYPE html><meta http-equiv="Content-Security-Policy" content="script-src \'none\'">',
    },
    blockManager: { appendTo: find('[data-editor-blocks]') },
    assetManager: {
        // Clicking an image twice also opens the assets.
        custom: { open: ({ options }) => chooseImage(editor, options.target), close() {} },
    },
    richTextEditor: { actions: ['bold', 'italic', 'underline', 'strikethrough', 'link'] },
    plugins: [
        (instance) => instance.on('parse:html:root', ({ root }) => removeSettings(root)),
        addBlocks,
        addDroppedImage,
        addSettings,
        addTools,
        // The toolbar for text is ready only now.
        (instance) => instance.on('load', () => addMergeTagMenu(instance)),
    ],
});

const modal = new Garnish.Modal(container, {
    autoShow: false,
    minGutter: 0,
    // Only the buttons close it, so nobody loses their work by accident.
    hideOnEsc: false,
    hideOnShadeClick: false,
    // GrapesJS measures its canvas, so the popup must be visible first.
    onFadeIn: () => editor ??= createEditor(),
    onFadeOut: () => {
        // Otherwise, the browser would still warn about changes when people save the campaign.
        editor?.clearDirtyCount();
        editor?.destroy();
        editor = null;
    },
});

document.getElementById('newsletter-editor-button').addEventListener('click', () => modal.show());

find('[data-editor-done]').addEventListener('click', async () => {
    // GrapesJS takes over a text only when people stop typing in it.
    await editor.getEditing()?.getView().disableEditing();

    // Nobody chose a file for these, so people would see a broken image in their email.
    editor.getWrapper().findType('image')
        .filter((image) => image.isDefaultSrc())
        .forEach((component) => editor.runCommand('core:component-delete', { component }));

    // The style sheet has only what can't be inside an element, such as the styles for phones.
    field.value = toDocument(editor.getHtml(), editor.Css.getRules().map((rule) => rule.toCSS()).join('\n').trim());
    field.dispatchEvent(new Event('newsletter:design'));
    modal.hide();
    Craft.cp.displayNotice(Craft.t('newsletter-plugin', 'Save the campaign to keep your design.'));
});

find('[data-editor-cancel]').addEventListener('click', async () => {
    // After people typed a text, GrapesJS counts it as a change only a moment later.
    await new Promise((resolve) => setTimeout(resolve, 50));

    const hasChanges = editor?.getDirtyCount() || editor?.getEditing();

    if (!hasChanges || confirm(Craft.t('newsletter-plugin', 'Close the editor and lose your changes?'))) {
        modal.hide();
    }
});
