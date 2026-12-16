const form = document.querySelector('[data-snap-checkout]');

if (form) {
    const pay = form.querySelector('[type="submit"]');
    const sync = form.querySelector('[data-snap-sync]');
    const message = form.querySelector('[data-snap-message]');
    const request = async (url) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': form.elements._token.value,
            },
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Permintaan pembayaran gagal.');
        return result;
    };

    const checkStatus = async () => {
        sync.disabled = true;
        try {
            const result = await request(form.dataset.sync);
            if (result.status !== 'PENDING') {
                location.assign(form.dataset.ticket);
                return;
            }
            message.textContent = result.payment_status === 'FAILED'
                ? 'Pembayaran gagal. Kamu dapat mencoba lagi sebelum batas waktu.'
                : 'Midtrans masih menunggu pembayaran.';
        } catch (error) {
            message.textContent = error.message;
        } finally {
            sync.disabled = false;
            if (pay) pay.disabled = false;
        }
    };

    sync.addEventListener('click', checkStatus);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!pay || pay.disabled) return;
        if (!window.snap) {
            message.textContent = 'Snap belum dimuat. Muat ulang halaman dan coba lagi.';
            return;
        }

        pay.disabled = true;
        message.textContent = 'Membuka Midtrans Sandbox…';
        try {
            const { token } = await request(form.action);
            message.textContent = '';
            window.snap.pay(token, {
                onSuccess: checkStatus,
                onPending: checkStatus,
                onError: checkStatus,
                onClose: checkStatus,
            });
        } catch (error) {
            message.textContent = error.message;
            pay.disabled = false;
        }
    });
}
