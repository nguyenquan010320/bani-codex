export const maxImageBytes = 5 * 1024 * 1024;

class ClipboardImageTooLarge extends Error {}

// Word may expose file:/// locations in HTML but include the corresponding
// PNG/JPEG bytes in RTF. Ignore WMF fallbacks, never read local/remote URLs.
function wordPictures(rtf) {
    return Array.from(rtf.matchAll(/\\(png|jpeg)blip\b/g), match => {
        const start = match.index + match[0].length;
        const header = rtf.slice(start, start + 1024);
        const offset = header.search(match[1] === 'png' ? /89504e470d0a1a0a/i : /ffd8ff/i);
        if (offset < 0) return null;
        const end = rtf.indexOf('}', start + offset);
        if (end < 0) return null;
        if (end - start > maxImageBytes * 2.2) return { oversized: true };
        return { type: 'image/' + match[1], hex: rtf.slice(start + offset, end) };
    });
}

function embeddedFile({ src, word, file }, number) {
    if (file) return file;
    let bytes, type;
    if (word) {
        if (word.oversized) throw new ClipboardImageTooLarge();
        type = word.type;
        const hex = word.hex.replace(/\s/g, '');
        if (hex.length > 2 * maxImageBytes) throw new ClipboardImageTooLarge();
        if (!/^[a-f0-9]+$/i.test(hex) || hex.length % 2) return;
        bytes = new Uint8Array(hex.length / 2);
        for (let i = 0; i < bytes.length; i++) bytes[i] = parseInt(hex.slice(i * 2, i * 2 + 2), 16);
    } else {
        const prefix = src.match(/^data:(image\/(?:png|jpeg|webp));base64,/i);
        if (!prefix) return;
        if (src.length - prefix[0].length > Math.ceil(maxImageBytes / 3) * 4) throw new ClipboardImageTooLarge();
        type = prefix[1].toLowerCase();
        const raw = atob(src.slice(prefix[0].length));
        bytes = Uint8Array.from(raw, ch => ch.charCodeAt(0));
    }
    return new File([bytes], 'anh-bai-viet-' + number + '.' + type.split('/')[1], { type });
}

// Returns the file typed by its actual bytes, or null when it is not a readable
// JPEG, PNG or WebP. Downloads often keep a .jpg/.png name for WebP content.
export async function readableImage(file) {
    if (!file || file.size > maxImageBytes) return null;
    const head = new Uint8Array(await file.slice(0, 12).arrayBuffer());
    const header = String.fromCharCode(...head);
    const mime = header.startsWith('\x89PNG\r\n\x1a\n') ? 'image/png'
        : header.startsWith('\xff\xd8\xff') ? 'image/jpeg'
        : header.startsWith('RIFF') && header.endsWith('WEBP') ? 'image/webp' : null;
    if (!mime) return null;
    const bitmap = await createImageBitmap(file);
    bitmap.close();
    const extension = mime === 'image/jpeg' ? 'jpg' : mime.split('/')[1];
    const validExtension = mime === 'image/jpeg' ? /\.jpe?g$/i.test(file.name) : file.name.toLowerCase().endsWith('.' + extension);
    if (mime === file.type && validExtension) return file;
    const name = (file.name || 'anh').replace(/\.[^.]*$/, '') + '.' + extension;
    return new File([file], name, { type: mime, lastModified: file.lastModified });
}

export function pastedImages(data, library, maxNewImages) {
    const files = Array.from(data.files).filter(file => file.type.startsWith('image/'));
    const pictures = [];
    function placeholder(el) {
        const key = library.reserve();
        const marker = document.createElement('figure');
        marker.dataset.projectImage = key;
        const figure = el?.closest('figure');
        const adjacent = el?.closest('p')?.nextElementSibling;
        const caption = figure?.querySelector('figcaption') ?? (adjacent?.matches('p.MsoCaption') ? adjacent : null);
        if (caption) caption.remove();
        const alt = el?.getAttribute('alt');
        const label = caption?.textContent || el?.getAttribute('title') || (alt?.length <= 255 && alt);
        if (label) marker.dataset.articleCaption = label.trim().slice(0, 255);
        pictures.push({ key, src: el?.getAttribute('src') || '' });
        library.report(key, 'Đang đọc ảnh ' + pictures.length + '…');
        return marker;
    }
    function load() {
        if (!pictures.length) return;
        const rtf = data.getData('text/rtf') || data.getData('application/rtf');
        const sources = pictures.filter(picture => !picture.src.startsWith('data:'));
        const word = rtf && sources.length ? wordPictures(rtf) : [];
        // Only pair by position for an unambiguous, complete set of files.
        if (files.length === pictures.length) pictures.forEach((p, i) => p.file = files[i]);
        else if (word.length === sources.length) sources.forEach((p, i) => p.word = word[i]);
        else if (files.length === sources.length) sources.forEach((p, i) => p.file = files[i]);

        pictures.forEach((picture, index) => {
            setTimeout(async () => {
                const { key } = picture;
                const prefix = 'Chưa tải được ảnh ' + (index + 1) + '. ';
                const next = ' Chọn ảnh từ thư viện hoặc tải ảnh thay thế.';
                if (index >= maxNewImages) {
                    library.report(key, prefix + 'Tối đa ' + maxNewImages + ' ảnh mới mỗi lần lưu.' + next);
                    return;
                }

                let reason = 'Tệp ảnh không phải JPEG, PNG hoặc WebP hợp lệ.';
                try {
                    const candidate = embeddedFile(picture, index + 1);
                    if (!candidate && !picture.src.startsWith('data:')) {
                        reason = picture.src ? 'Clipboard chỉ có đường dẫn, thiếu dữ liệu ảnh.' : 'Clipboard thiếu dữ liệu ảnh.';
                    }
                    if (candidate?.size > maxImageBytes) throw new ClipboardImageTooLarge();
                    const file = await readableImage(candidate);
                    if (file) {
                        library.attach(key, file);
                        return;
                    }
                } catch (error) {
                    if (error instanceof ClipboardImageTooLarge) reason = 'Ảnh vượt dung lượng tối đa 5 MB.';
                }
                library.report(key, prefix + reason + next);
            }, 0);
        });
    }
    return { files, placeholder, load };
}
