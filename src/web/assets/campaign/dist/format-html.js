/**
 * Writes HTML with one part on each line, so people can read it. The email looks the same after it.
 *
 * It adds line breaks only where a browser ignores them, next to blocks such as tables and
 * headings. Next to anything else, such as a link or an image, a line break shows as a space.
 */

/** A browser ignores spaces and line breaks before and after these. */
const BLOCKS = new Set(('html head body meta link base table caption colgroup col thead tbody tfoot tr th td '
    + 'div p h1 h2 h3 h4 h5 h6 ul ol li dl dt dd hr center blockquote address article section header footer main nav').split(' '));

/** These have no closing tag. */
const EMPTY_BLOCKS = new Set(['meta', 'link', 'base', 'col', 'hr']);

/** Comments, parts to keep as they are, tags and text. A ">" inside an attribute doesn't end a tag. */
const TOKENS = /<!--[^]*?-->|<(style|script|title|pre)\b[^]*?<\/\1\s*>|<!doctype[^>]*>|<\/?[a-z](?:"[^"]*"|'[^']*'|[^"'>])*>|[^<]+|</gi;

// Not trim(), because it also removes the "non-breaking" spaces that give an empty box its height.
const trimStart = (text) => text.replace(/^[ \t\r\n\f]+/, '');
const trimEnd = (text) => text.replace(/[ \t\r\n\f]+$/, '');

const isKeptAsItIs = (token) => /^<(style|script|title|pre|!doctype)\b/i.test(token);

export const formatHtml = (html) => {
    // Every space counts in these emails.
    if (/white-space:\s*(pre|break-spaces)/i.test(html)) {
        return html;
    }

    const lines = [];
    /** The blocks around the current line, from the outside to the inside. */
    const openBlocks = [];
    let line = '';
    let indent = '';

    const add = (text) => {
        if (line === '') {
            indent = '  '.repeat(openBlocks.length);
            text = trimStart(text);
        }

        line += text;
    };

    const endLine = () => {
        if (line !== '') {
            lines.push(indent + trimEnd(line));
        }

        line = '';
    };

    (html.match(TOKENS) ?? []).forEach((token) => {
        if (isKeptAsItIs(token)) {
            endLine();
            add(token);
            endLine();
            return;
        }

        const [, slash, tag] = token.match(/^<(\/?)([a-z][a-z0-9]*)/i) ?? [];
        const name = tag?.toLowerCase();

        if (!BLOCKS.has(name)) {
            // Text, a comment, or a tag inside a text.
            add(token.startsWith('<') ? token : token.replace(/[ \t\r\n\f]+/g, ' '));
            return;
        }

        if (!slash) {
            // Some emails put blocks next to each other like words. A space between them would move them.
            const isInline = /display:\s*inline/i.test(token);

            if (!isInline) {
                endLine();
            }

            add(token);

            if (EMPTY_BLOCKS.has(name)) {
                endLine();
            } else {
                openBlocks.push({ name, isInline, line: lines.length });
            }

            return;
        }

        const index = openBlocks.findLastIndex((block) => block.name === name);
        const [block] = index < 0 ? [] : openBlocks.splice(index);

        // A block with only text in it stays on one line.
        if (block?.line === lines.length) {
            line = trimEnd(line);
        } else {
            endLine();
        }

        add(token);

        if (!block?.isInline) {
            endLine();
        }
    });

    endLine();

    return lines.join('\n');
};
