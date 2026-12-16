const pending = new Map();
let submitting = new WeakSet();
const selector = 'button, a.button, [role="button"]';

export function showButtonLoading(button, duration) {
    if (!button || pending.has(button)) return;

    const previousBusy = button.getAttribute('aria-busy');
    button.setAttribute('aria-busy', 'true');
    button.dataset.buttonLoading = '';

    const timer = duration === undefined ? null : window.setTimeout(() => clearButtonLoading(button), duration);
    pending.set(button, { previousBusy, timer });
}

function clearButtonLoading(button) {
    const state = pending.get(button);
    if (!state) return;

    window.clearTimeout(state.timer);
    pending.delete(button);
    delete button.dataset.buttonLoading;
    if (state.previousBusy === null) button.removeAttribute('aria-busy');
    else button.setAttribute('aria-busy', state.previousBusy);
}

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest(selector) : null;
    if (button && pending.has(button) && pending.get(button).timer === null) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest(selector) : null;
    if (!button || button.matches(':disabled,[aria-disabled="true"],[data-password-toggle]')) return;
    if (button instanceof HTMLButtonElement && button.type === 'submit' && button.form) return;

    if (button instanceof HTMLAnchorElement) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
            || button.hasAttribute('download') || (button.target && button.target !== '_self')) return;
        const destination = new URL(button.href);
        const fragmentOnly = destination.origin === location.origin && destination.pathname === location.pathname
            && destination.search === location.search && destination.hash;
        showButtonLoading(button, fragmentOnly ? 250 : undefined);
        return;
    }

    showButtonLoading(button, 250);
});

document.addEventListener('submit', (event) => {
    const submitter = event.submitter;
    const form = event.target;
    if (submitting.has(form)) {
        event.preventDefault();
        return;
    }

    queueMicrotask(() => {
        if (!event.defaultPrevented) {
            submitting.add(form);
            showButtonLoading(submitter ?? form.querySelector('button[type="submit"], button:not([type])'));
        }
    });
});

window.addEventListener('pageshow', () => {
    submitting = new WeakSet();
    for (const button of pending.keys()) clearButtonLoading(button);
});
