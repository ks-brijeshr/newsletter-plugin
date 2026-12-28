/**
 * Puts images into the email: from Craft's assets, or uploaded from the computer.
 */
const container = document.getElementById('newsletter-editor-modal');

/** In an email, "/uploads/photo.jpg" leads nowhere. It needs the website's address. */
const toFullUrl = (url) => new URL(url, Craft.baseSiteUrl).href;

/** Shows another file in an image, not wider than the box it is in. */
export const setImage = (image, url) => {
    const element = image.getEl();

    element.addEventListener('load', () => {
        const box = element.closest('td') ?? element.parentElement;
        const { paddingLeft, paddingRight } = box.ownerDocument.defaultView.getComputedStyle(box);
        const boxWidth = box.clientWidth - parseFloat(paddingLeft) - parseFloat(paddingRight);

        image.addStyle({ width: `${Math.round(Math.min(element.naturalWidth, boxWidth))}px`, height: 'auto' });
    }, { once: true });

    // Without its old width, the new file shows its own size first.
    image.removeStyle('width');
    image.removeAttributes('width');
    image.set('src', url);
};

/** Lets people choose an image from Craft's assets. */
export const chooseImage = (editor, image) => {
    const sources = JSON.parse(container.dataset.imageSources);

    if (!sources.length) {
        Craft.cp.displayError(Craft.t('newsletter-plugin', 'Images need an asset volume with public URLs.'));
        return;
    }

    Craft.createElementSelectorModal('craft\\elements\\Asset', {
        sources,
        criteria: { kind: 'image' },
        onSelect: ([asset]) => setImage(image, toFullUrl(asset.url)),
        onHide: () => {
            editor.Assets.close();
            // Craft lets the page behind scroll again, and its scrollbar would cover the editor.
            Garnish.$bod.addClass('no-scroll');
        },
    });
};

/** If this person can upload images. If not, it tells them why. */
export const canUpload = () => {
    const isAllowed = 'canUpload' in container.dataset;

    if (!isAllowed) {
        Craft.cp.displayError(Craft.t('newsletter-plugin', 'You can’t upload images yet. An admin can choose the volume for them in the plugin’s settings, and allow you to upload to it.'));
    }

    return isAllowed;
};

const isImage = (file) => {
    const isAllowed = ['image/gif', 'image/jpeg', 'image/png'].includes(file.type);

    if (!isAllowed) {
        Craft.cp.displayError(Craft.t('newsletter-plugin', 'Only JPG, PNG and GIF images work in emails.'));
    }

    return isAllowed;
};

/** Saves a file from the computer in Craft's assets, and shows it in an image. */
export const uploadImage = async (image, file) => {
    if (!isImage(file)) {
        return;
    }

    const data = new FormData();
    data.append('image', file);

    try {
        const response = await Craft.sendActionRequest('POST', 'newsletter-plugin/images/upload', { data });
        setImage(image, toFullUrl(response.data.url));
    } catch ({ response }) {
        Craft.cp.displayError(response?.data?.message);
    }
};

/** Lets people drop a file from their computer straight into the email. */
export const addDroppedImage = (editor) => {
    let droppedFile;

    // First, GrapesJS asks what to put into the email: an image block, or nothing.
    editor.on('canvas:dragdata', ({ files }, result) => {
        [droppedFile] = files;

        if (droppedFile) {
            result.setContent(canUpload() && isImage(droppedFile) ? editor.Blocks.get('image').get('content') : '');
        }
    });

    // Then the block is in the email, and the file can be uploaded into it.
    editor.on('canvas:drop', (data, block) => {
        if (droppedFile) {
            uploadImage(block.findFirstType('image'), droppedFile);
        }
    });
};

// A file that is dropped next to the email would replace the whole page, and people would lose their work.
['dragover', 'drop'].forEach((name) => container.addEventListener(name, (event) => event.preventDefault()));
