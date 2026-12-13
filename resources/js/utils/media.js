/**
 * Turn a stored image value into a usable src.
 * Uploaded files are saved as paths on the public disk ("events/abc.jpg");
 * full addresses ("https://…", "/images/…", data URIs) are used as they are.
 */
export function mediaUrl(value) {
    if (!value) return null;
    const path = String(value).trim();
    if (/^(https?:)?\/\//i.test(path) || path.startsWith('/') || path.startsWith('data:') || path.startsWith('blob:')) {
        return path;
    }
    return `/storage/${path.replace(/^\/+/, '')}`;
}
