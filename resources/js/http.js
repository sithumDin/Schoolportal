/** POST JSON with the page's CSRF token. Network failures reject. */
export function postJson(url, body) {
    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(body),
    });
}

export const toast = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: { message } }));
