import Alpine from 'alpinejs';
import { createIcons, ChevronRight, LayoutDashboard, SearchX, Ticket } from 'lucide';

window.Alpine = Alpine;
Alpine.start();
createIcons({ icons: { ChevronRight, LayoutDashboard, SearchX, Ticket } });

const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

for (const picker of document.querySelectorAll('[data-schedule]')) {
    const form = picker.querySelector('[data-slot-form]');
    const fields = [...form.querySelectorAll('input[type="checkbox"]:enabled')];
    const total = picker.querySelector('[data-slot-total]');
    const error = picker.querySelector('[data-slot-error]');
    const key = 'lapanganku-slots:' + picker.dataset.schedule;
    const restored = (sessionStorage.getItem(key) ?? '').split(',');
    const selected = () => fields.filter((field) => field.checked);
    const refresh = () => {
        total.textContent = 'Rp ' + rupiah.format(selected().reduce((sum, field) => sum + Number(field.dataset.price), 0));
        error.textContent = '';
    };

    for (const field of fields) {
        if (restored.includes(field.value)) field.checked = true;
        field.addEventListener('change', refresh);
    }
    refresh();

    form.addEventListener('submit', (event) => {
        const slots = selected();
        if (!slots.length || slots.length > 6 || slots.some((slot, index) => index > 0 && Number(slot.dataset.start) - Number(slots[index - 1].dataset.start) !== 3600)) {
            event.preventDefault();
            error.textContent = 'Pilih 1 sampai 6 jam yang berurutan.';
            fields[0]?.focus();
            return;
        }
        if (form.dataset.login) {
            event.preventDefault();
            sessionStorage.setItem(key, slots.map((slot) => slot.value).join(','));
            location.assign(form.dataset.login);
        } else {
            sessionStorage.removeItem(key);
        }
    });
}

for (const countdown of document.querySelectorAll('[data-expiry]')) {
    const ends = Number(countdown.dataset.expiry) * 1000;
    const tick = () => {
        const remaining = Math.max(0, Math.ceil((ends - Date.now()) / 1000));
        countdown.textContent = remaining
            ? String(Math.floor(remaining / 60)).padStart(2,'0') + ':' + String(remaining % 60).padStart(2,'0')
            : 'Waktu habis';
        return remaining;
    };
    if (tick()) {
        const timer = setInterval(() => {
            if (!tick()) clearInterval(timer);
        }, 1000);
    }
}

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

const status = document.querySelector('[data-booking-status]');
if (status) {
    const poll = setInterval(async () => {
        try {
            const response = await fetch(status.dataset.bookingStatus, { headers: { Accept: 'application/json' } });
            if (response.status === 401 || response.status === 403) clearInterval(poll);
            if (!response.ok) return;
            const booking = await response.json();
            if (booking.status !== 'PENDING') {
                clearInterval(poll);
                location.assign(status.dataset.ticket);
            }
        } catch {
            // A subsequent poll can recover from a transient network failure.
        }
    }, 8000);
}
