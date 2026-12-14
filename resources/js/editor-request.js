export async function postEditorForm(url, body, fallback, fieldLabel = () => '') {
    let response;
    try {
        response = await fetch(url, { method: 'POST', headers: { Accept: 'application/json' }, body });
    } catch {
        throw new Error('Mất kết nối với máy chủ. Kiểm tra mạng rồi thử lại.');
    }
    if ([401, 419].includes(response.status) || response.redirected) {
        throw new Error('Phiên đăng nhập đã hết hạn. Đăng nhập lại ở thẻ mới rồi thử lại tại đây.');
    }

    const result = await response.json().catch(() => ({}));
    if (response.ok) return result;
    if (response.status === 413) throw new Error('Dữ liệu gửi vượt giới hạn máy chủ. Giảm dung lượng ảnh rồi thử lại.');
    if (response.status === 409 && result.message) throw new Error(result.message);
    if (response.status === 422 && result.errors) {
        const messages = Object.entries(result.errors).flatMap(([field, problems]) => {
            const label = fieldLabel(field);
            return problems.map(problem => label ? label + ' — ' + problem : problem);
        });
        throw new Error([...new Set(messages)].join(' '));
    }
    throw new Error(fallback);
}
