import { pastedImages } from './clipboard-images.js';
import { DOMParser as ProseParser, Fragment, Slice } from '@tiptap/pm/model';

const blocks = /^(p|h[1-6]|ul|ol|li|blockquote|table|thead|tbody|tr|th|td|div)$/;
const skip = /^(script|style|link|meta|head|title|xml|svg|math|object|iframe|embed|video|audio|template|form|input|button|o:p)$/;

export function hexColor(value) {
    const rgb = value?.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/i);
    return rgb ? '#' + rgb.slice(1).map(n => Number(n).toString(16).padStart(2, '0')).join('') : value?.toLowerCase();
}

export function fontName(value) {
    return value?.split(',')[0].trim().replace(/['"]/g, '');
}

function formatting(el, inherited, limits) {
    const style = el.style;
    const marks = { ...inherited };
    // Docs wraps the whole clipboard in <b style="font-weight:normal">.
    if (style.fontWeight) marks.bold = style.fontWeight === 'bold' || Number(style.fontWeight) >= 600;
    else if (el.matches('strong,b')) marks.bold = true;
    if (style.fontStyle) marks.italic = /italic|oblique/.test(style.fontStyle);
    else if (el.matches('i,em')) marks.italic = true;
    if (style.textDecorationLine) marks.underline = style.textDecorationLine.includes('underline');
    else if (el.matches('u')) marks.underline = true;
    if (style.fontFamily) {
        const font = fontName(style.fontFamily).toLowerCase();
        marks.fontFamily = limits.fonts.find(name => name.toLowerCase() === font);
    }
    if (style.fontSize) {
        const size = style.fontSize.match(/^([\d.]+)(px|pt)$/);
        const pt = size && Math.round(Number(size[1]) * (size[2] === 'px' ? .75 : 1));
        marks.fontSize = pt >= limits.min && pt <= limits.max ? pt + 'pt' : null;
    }
    if (style.color) {
        const color = hexColor(style.color);
        marks.color = limits.colors.includes(color) ? color : null;
    }
    if (style.whiteSpace) marks.pre = style.whiteSpace.startsWith('pre');
    return marks;
}

function appendText(target, value, marks) {
    if (!value.trim() && (target.nodeName === 'DIV' || /[\r\n]/.test(value)) && !marks.pre) return;
    const lines = marks.pre ? value.split(/\r\n?|\n|\u000b|\u2028/) : [value.replace(/[\r\n\t]+/g, ' ')];
    lines.forEach((line, index) => {
        if (index) target.append(document.createElement('br'));
        if (!line) return;
        let node = document.createTextNode(line);
        for (const [mark, tag] of [['underline','u'], ['italic','em'], ['bold','strong']]) {
            if (!marks[mark]) continue;
            const el = document.createElement(tag);
            el.append(node);
            node = el;
        }
        if (marks.fontFamily || marks.fontSize || marks.color) {
            const span = document.createElement('span');
            for (const key of ['fontFamily', 'fontSize', 'color']) {
                if (marks[key]) span.style[key] = marks[key];
            }
            span.append(node);
            node = span;
        }
        target.append(node);
    });
}

// Only copy known elements and values out of the inert template. No external
// images, Office metadata, controls, event handlers or internal media IDs.
function cleanClipboard(html, limits, images) {
    const input = document.createElement('template');
    input.innerHTML = html;
    const root = document.createElement('div');
    function visit(parent, target, inherited = {}) {
        for (const el of Array.from(parent.childNodes)) {
            if (!el.parentNode) continue;
            if (el.nodeType === Node.TEXT_NODE) {
                const value = !inherited.pre && el.previousSibling?.nodeName === 'BR'
                    ? el.nodeValue.replace(/^\s*\n\s*/, '') : el.nodeValue;
                appendText(target, value, inherited);
                continue;
            }
            if (el.nodeType !== Node.ELEMENT_NODE || skip.test(el.localName) || !el.style || el.style.display === 'none') continue;
            if (el.localName === 'img') {
                target.append(images.placeholder(el));
                continue;
            }
            if (el.localName === 'br') {
                if (el.classList.contains('Apple-interchange-newline')) continue;
                const spacer = target === root && (blocks.test(el.previousElementSibling?.localName) || blocks.test(el.nextElementSibling?.localName));
                target.append(document.createElement(spacer ? 'p' : 'br'));
                continue;
            }
            const marks = formatting(el, inherited, limits);
            let tag = el.localName;
            const level = el.className.match?.(/\bMsoHeading([1-6])\b/i)?.[1];
            if (level && tag === 'p') tag = 'h' + level;
            if (tag === 'div' && !el.querySelector('div,p,h1,h2,h3,h4,h5,h6,ul,ol,table,blockquote')) tag = 'p';
            if (tag === 'a' && /^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(el.getAttribute('href') ?? '')) {
                const link = document.createElement('a');
                link.setAttribute('href', el.getAttribute('href'));
                target.append(link);
                visit(el, link, marks);
            } else if (blocks.test(tag) && tag !== 'div') {
                const block = document.createElement(tag);
                if (/^(p|h[1-6])$/.test(tag)) {
                    const align = el.style.textAlign || el.getAttribute('align')?.trim().toLowerCase();
                    if (limits.alignments.includes(align)) block.style.textAlign = align;
                }
                visit(el, block, marks);
                if (tag === 'p' && block.childNodes.length === 1 && block.firstChild.nodeName === 'BR') block.replaceChildren();
                if (/^(p|h[1-6])$/.test(tag) && block.querySelector('figure')) {
                    // Images are block nodes. Split their wrapper without moving the text on either side.
                    let part = block.cloneNode(false);
                    for (const child of [...block.childNodes]) {
                        if (child.nodeName === 'FIGURE') {
                            if (part.hasChildNodes()) target.append(part);
                            target.append(child);
                            part = block.cloneNode(false);
                        } else part.append(child);
                    }
                    if (part.hasChildNodes()) target.append(part);
                } else target.append(block);
            } else {
                visit(el, target, marks);
            }
        }
    }
    visit(input.content, root);
    return root;
}

function plainText(view, text) {
    const { schema, storedMarks, selection } = view.state;
    const marks = storedMarks ?? selection.$from.marks();
    // One newline is a soft break. A blank line starts a separate paragraph.
    const paragraphs = text.replace(/\r\n?|\u000b|\u2028/g, '\n').split('\n\n').map(part => {
        const lines = [];
        part.split('\n').forEach((line, i) => {
            if (i) lines.push(schema.nodes.hardBreak.create());
            if (line) lines.push(schema.text(line, marks));
        });
        return schema.nodes.paragraph.create(null, lines);
    });
    return new Slice(Fragment.fromArray(paragraphs), 1, 1);
}

export function articlePaste(limits, library) {
    return (view, event) => {
        const data = event.clipboardData;
        if (!data || !view.editable) return false;
        event.preventDefault();
        const html = data.getData('text/html');
        const text = data.getData('text/plain');
        const images = pastedImages(data, library, limits.maxNewImages);
        let slice;
        if (html) {
            const root = cleanClipboard(html, limits, images);
            if (root.hasChildNodes()) {
                const doc = ProseParser.fromSchema(view.state.schema).parse(root, { preserveWhitespace: true });
                // Merge paragraph edges at the caret, but don't flatten a leading heading into the current paragraph.
                slice = new Slice(doc.content, Number(doc.firstChild?.type.name === 'paragraph'),
                    Number(doc.lastChild?.type.name === 'paragraph'));
            }
        }
        if (!slice && images.files.length) {
            const nodes = images.files.map(() => view.state.schema.nodes.articleImage.create({ key: images.placeholder().dataset.projectImage }));
            slice = new Slice(Fragment.fromArray(nodes), 0, 0);
        }
        images.load();
        if (!slice && text) slice = plainText(view, text);
        if (slice) view.dispatch(view.state.tr.replaceSelection(slice).setMeta('paste', true).setMeta('uiEvent', 'paste').scrollIntoView());
        return true;
    };
}
