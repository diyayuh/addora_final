'use strict';

window.lucide?.createIcons();

const toast = document.querySelector('#toast');
let toastTimer;
function notify(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 5500);
}
if (toast && !toast.hidden) notify(toast.textContent);

document.querySelectorAll('.password-toggle').forEach(button => {
    button.addEventListener('click', () => {
        const input = button.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

const cart = document.querySelector('[data-cart]');
const formatter = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
function refreshCart() {
    if (!cart) return;
    const choices = [...cart.querySelectorAll('[name="items[]"]:enabled')];
    const selected = choices.filter(choice => choice.checked);
    let count = 0;
    let total = 0;
    for (const choice of selected) {
        const row = choice.closest('[data-cart-row]');
        const quantity = Number(row.querySelector('[data-subtotal]').dataset.quantity);
        count += quantity;
        total += quantity * Number(row.dataset.unit);
    }
    cart.querySelector('[data-selected-count]').textContent = String(count);
    cart.querySelector('[data-selected-total]').textContent = formatter.format(total / 100);
    const all = cart.querySelector('[data-toggle-all]');
    all.checked = choices.length > 0 && choices.length === selected.length;
    all.indeterminate = selected.length > 0 && selected.length < choices.length;
    all.disabled = choices.length === 0;
    cart.querySelector('#checkout-select button').disabled = selected.length === 0;
}
if (cart) {
    cart.addEventListener('change', event => {
        if (event.target.matches('[data-toggle-all]')) {
            cart.querySelectorAll('[name="items[]"]:enabled').forEach(choice => {
                choice.checked = event.target.checked;
            });
        }
        refreshCart();
    });
    refreshCart();
}

const dialog = document.querySelector('#confirm-dialog');
const confirmed = new WeakSet();
document.addEventListener('submit', async event => {
    const form = event.target;
    const button = event.submitter;
    if (form.dataset.confirm && !confirmed.has(form)) {
        event.preventDefault();
        if (dialog?.showModal) {
            dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            dialog.returnValue = 'cancel';
            dialog.addEventListener('close', () => {
                if (dialog.returnValue === 'confirm') {
                    confirmed.add(form);
                    form.requestSubmit(button || undefined);
                }
            }, { once: true });
            dialog.showModal();
        } else if (window.confirm(form.dataset.confirm)) {
            confirmed.add(form);
            form.requestSubmit(button || undefined);
        }
        return;
    }
    confirmed.delete(form);
    if (!form.matches('[data-fetch]') || button?.hasAttribute('data-native')) {
        if (form.matches('[data-busy]') && button) {
            setTimeout(() => { button.disabled = true; button.textContent = 'Please wait…'; }, 0);
        }
        return;
    }
    event.preventDefault();
    if (form.dataset.pending) return;
    const data = new FormData(form);
    if (button?.name) data.set(button.name, button.value);
    else if (form.matches('[data-cart-update]')) data.set('action','update');
    else return;
    form.dataset.pending = 'true';
    if (button) button.disabled = true;
    form.setAttribute('aria-busy','true');
    try {
        const response = await fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST', body: data, headers: { 'X-Addora-Fetch': '1' }
        });
        const result = await response.json();
        if (result.redirect) {
            window.location.assign(result.redirect);
            return;
        }
        if (!response.ok) throw new Error(result.message);
        document.querySelectorAll('[data-cart-count]').forEach(counter => {
            counter.textContent = result.count;
        });
        if (form.matches('[data-cart-remove]')) {
            form.closest('[data-cart-row]').remove();
            if (!cart.querySelector('[data-cart-row]')) {
                window.location.reload();
                return;
            }
        }
        if (form.matches('[data-cart-update]')) {
            const row = form.closest('[data-cart-row]');
            const subtotal = row.querySelector('[data-subtotal]');
            const quantity = Number(data.get('quantity'));
            subtotal.dataset.quantity = String(quantity);
            subtotal.textContent = formatter.format(Number(row.dataset.unit) * quantity / 100);
            const choice = row.querySelector('[name="items[]"]');
            if (choice.disabled) {
                choice.disabled = false;
                choice.checked = true;
                row.querySelector('.error')?.remove();
            }
        }
        refreshCart();
        notify(result.message);
    } catch (error) {
        notify(error instanceof SyntaxError ? 'The request could not be completed. Try again.' : error.message);
    } finally {
        delete form.dataset.pending;
        form.removeAttribute('aria-busy');
        if (button) button.disabled = false;
    }
});

const pictureInput = document.querySelector('[data-image-input]');
const picturePreview = document.querySelector('[data-image-preview]');
let previewUrl;
pictureInput?.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = pictureInput.files[0];
    if (file && picturePreview) {
        previewUrl = URL.createObjectURL(file);
        picturePreview.src = previewUrl;
    }
});
document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement && !event.target.getAttribute('src')?.endsWith('logo.svg')) {
        event.target.src = 'assets/icons/logo.svg';
    }
}, true);
