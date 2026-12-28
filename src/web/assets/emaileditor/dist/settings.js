/**
 * The panel with the settings of the selected part, such as its font size or its link.
 * The fields are in _components/email-editor/settings.twig. Without a selected part, the
 * panel shows the blocks.
 */
import { canUpload, chooseImage, setImage, uploadImage } from './images.js';

const container = document.getElementById('newsletter-editor-modal');
const blocks = container.querySelector('[data-editor-blocks]');
const panel = container.querySelector('[data-editor-settings]');
const fields = [...panel.querySelectorAll('[data-style], [data-field]')];

/** The box around a part, or the box itself. */
const getBox = (part) => part.closest('td') ?? part;

const getComputedStyleOf = (element) => element.ownerDocument.defaultView.getComputedStyle(element);

/** "rgb(98, 24, 30)" as "#62181e", because a color field understands only that. */
export const toHex = (color) => `#${color.match(/\d+/g).slice(0, 3).map((part) => Number(part).toString(16).padStart(2, '0')).join('')}`;

/** The color that people see behind an element. Most elements have none, and show the one around them. */
const getBackgroundColor = (element) => {
    const color = getComputedStyleOf(element).backgroundColor;

    if (!color.endsWith(', 0)')) {
        return color;
    }

    return element.parentElement ? getBackgroundColor(element.parentElement) : 'rgb(255, 255, 255)';
};

/** The style that a part has now, as its field needs it. */
const readStyle = (element, { style, unit }) => {
    const [name] = style.split(' ');
    const computed = getComputedStyleOf(element);
    const value = computed.getPropertyValue(name);

    if (name === 'background-color') {
        return toHex(getBackgroundColor(element));
    }

    if (name === 'color') {
        return toHex(value);
    }

    // The browser gives the line height in pixels.
    if (unit === '%') {
        return Math.round(parseFloat(value) / parseFloat(computed.fontSize) * 100) || '';
    }

    if (unit) {
        return Math.round(parseFloat(value)) || 0;
    }

    return value === 'start' ? 'left' : value;
};

/** The styles that belong to the value of a field. */
const toStyles = ({ dataset, value }) => Object.fromEntries(
    dataset.style.split(' ').map((name) => [name, value + (dataset.unit ?? '')]),
);

/** The link of a part. For an image, that is the link around it. */
const getLink = (part) => part.isInstanceOf('link') ? part : part.closest('a');

/** People often type an address without "https://", and then it wouldn't work. */
const toLinkUrl = (url) => !url || /^([a-z]+:|#|{{)/i.test(url) ? url : `https://${url}`;

/** The fields that change something else than a style. */
const customFields = {
    tag: {
        read: (part) => part.get('tagName'),
        write: (part, value) => part.set('tagName', value),
    },
    src: {
        read: (part) => part.is('image') && !part.isDefaultSrc() ? part.get('src') : '',
        write: (part, value) => value && setImage(part, value),
    },
    alt: {
        read: (part) => part.getAttributes().alt ?? '',
        write: (part, value) => part.addAttributes({ alt: value }),
    },
    href: {
        read: (part) => getLink(part)?.getAttributes().href ?? '',
        write: (part, value, editor) => {
            const href = toLinkUrl(value.trim());
            const link = getLink(part);

            if (link) {
                link.addAttributes({ href });
            } else if (href) {
                const [newLink] = part.parent().append({ type: 'link', attributes: { href } }, { at: part.index() });
                part.move(newLink);
                editor.select(part);
            }
        },
    },
    /** Empty for a website, or the merge tag of the page that the link opens. */
    linkType: {
        read: (part) => {
            const href = customFields.href.read(part);

            return href.startsWith('{{') ? href : '';
        },
        write: (part, value, editor) => customFields.href.write(part, value, editor),
    },
};

export const addSettings = (editor) => {
    const getTarget = (field) => 'onCell' in field.dataset ? getBox(editor.getSelected()) : editor.getSelected();

    /** Shows only the settings that the selected part has. A table, for example, has none. */
    const showSections = (part) => {
        const isInBlock = Boolean(part?.closest('.newsletter-block'));
        const sections = [...panel.querySelectorAll('[data-for]')];

        sections.forEach((section) => {
            section.hidden = !section.dataset.for.split(' ').includes(part?.get('type'))
                && !('inBlock' in section.dataset && isInBlock);
        });

        return sections.some((section) => !section.hidden);
    };

    const fillFields = () => {
        const part = editor.getSelected();

        // The page to unsubscribe has its own address for every person, so there is nothing to type.
        panel.querySelector('[data-field="href"]').closest('label').hidden = customFields.linkType.read(part) !== '';

        fields.filter((field) => !field.closest('[hidden]') && field !== document.activeElement).forEach((field) => {
            const value = field.dataset.field
                ? customFields[field.dataset.field].read(part)
                : readStyle(getTarget(field).getEl(), field.dataset);

            if (field.type === 'radio') {
                field.checked = field.value === value;
            } else {
                field.value = value;
            }
        });
    };

    const update = () => {
        const part = editor.getSelected();
        const hasSettings = showSections(part);

        blocks.hidden = hasSettings;
        panel.hidden = !hasSettings;

        if (hasSettings) {
            panel.querySelector('[data-settings-title]').textContent = part.getName();
            fillFields();
        }
    };

    // While people drag a slider or type, only the canvas changes. That makes it one step for Undo.
    panel.oninput = ({ target }) => {
        if (target.dataset.style) {
            Object.entries(toStyles(target)).forEach(([name, value]) => getTarget(target).getEl().style.setProperty(name, value));
        }
    };

    panel.onchange = ({ target }) => {
        if (target.dataset.style) {
            getTarget(target).addStyle(toStyles(target));
        } else if (target.dataset.field) {
            customFields[target.dataset.field].write(editor.getSelected(), target.value, editor);
        } else if (target.files?.length) {
            uploadImage(editor.getSelected(), target.files[0]);
            // Otherwise, the browser wouldn't notice when people choose the same file again.
            target.value = '';
        }
    };

    panel.querySelector('[data-settings-close]').onclick = () => editor.select();
    panel.querySelector('[data-image-choose]').onclick = () => chooseImage(editor, editor.getSelected());
    panel.querySelector('[data-image-upload]').onclick = () => canUpload() && panel.querySelector('[data-image-file]').click();

    // Several of these come at once, and the canvas must show the change first.
    let timer;
    editor.on('component:toggled component:update undo redo', () => {
        clearTimeout(timer);
        timer = setTimeout(update);
    });
    editor.on('destroy', () => clearTimeout(timer));
    update();
};
