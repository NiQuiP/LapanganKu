import { test, expect } from '@playwright/test';

async function expectViewportFit(page) {
    const width = page.viewportSize().width;
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
}

test('mobile guest keeps slot selection through login and receives a manually verified ticket', async ({ page, browser }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 360, height: 800 });
    await page.goto('/');
    await page.getByRole('navigation', { name: 'Navigasi bawah' }).getByRole('link', { name: 'Cari', exact: true }).click();
    await page.getByRole('link', { name: 'Lihat Arena Futsal Senayan' }).click();
    await expectViewportFit(page);
    await page.getByRole('link', { name: 'Pilih jadwal' }).click();
    const available = page.locator('label.slot:has(input:enabled) span');
    for (let daysAhead = 1; daysAhead <= 7; daysAhead++) {
        const date = new Date(Date.now() + daysAhead * 86_400_000).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
        await page.getByLabel('Tanggal', { exact: true }).fill(date);
        await page.getByRole('button', { name: 'Lihat jadwal' }).click();
        await expect(page).toHaveURL(new RegExp('date=' + date));
        if (await available.count()) break;
    }
    await expectViewportFit(page);
    await expect(available.first()).toBeVisible();
    await available.first().click();
    await page.getByRole('button', { name: 'Masuk untuk booking' }).click();
    await expectViewportFit(page);
    await page.getByLabel('Email aktif').fill('customer@lapanganku.test');
    await page.getByLabel('Kata sandi').fill('LapanganKu-Demo!');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await expect(page.locator('input[name="slotIds[]"]:checked')).toHaveCount(1);
    await page.getByRole('button', { name: 'Lanjut ke ringkasan booking' }).click();
    await expect(page).toHaveURL(/checkout/);
    await expectViewportFit(page);
    await page.getByRole('link', { name: 'Lanjut pembayaran' }).click();
    await expect(page.getByRole('heading', { name: 'Metode pembayaran' })).toBeVisible();
    await page.getByRole('radio', { name: 'Transfer Bank' }).check();
    await page.getByRole('button', { name: 'Lanjutkan pembayaran' }).click();
    await expectViewportFit(page);
    await expect(page.getByText('Menunggu admin menyiapkan instruksi')).toBeVisible();
    const reference = await page.getByText('Referensi booking').locator('strong').textContent();

    const adminContext = await browser.newContext({ baseURL: new URL(page.url()).origin });
    try {
        const adminPage = await adminContext.newPage();
        await adminPage.goto('/login');
        await adminPage.getByLabel('Email aktif').fill('admin@lapanganku.test');
        await adminPage.getByLabel('Kata sandi').fill('LapanganKu-Demo!');
        await adminPage.getByRole('button', { name: 'Masuk', exact: true }).click();
        await adminPage.goto('/admin/transaksi');
        const row = adminPage.locator('.data-row').filter({ hasText: reference });
        await row.getByLabel('Instruksi pembayaran').fill('Rekening contoh untuk pengujian lokal');
        await row.getByRole('button', { name: 'Kirim instruksi' }).click();

        await page.reload();
        const reportReference = 'LOCAL-' + Date.now();
        await page.getByLabel('Referensi pembayaran').fill(reportReference);
        await page.getByRole('button', { name: 'Laporkan pembayaran' }).click();
        await adminPage.reload();
        await row.getByLabel('Referensi dari mutasi merchant').fill(reportReference);
        await row.getByRole('button', { name: 'Konfirmasi lunas' }).click();
    } finally {
        await adminContext.close();
    }

    await page.reload();
    await expect(page.getByRole('heading', { name: 'E-ticket LapanganKu' })).toBeVisible();
    await expectViewportFit(page);
    await expect(page.locator('.ticket')).toContainText('LK-');
    await page.getByRole('link', { name: 'Kembali ke riwayat' }).click();
    await expect(page.getByRole('heading', { name: 'Riwayat booking' })).toBeVisible();
    await expectViewportFit(page);
});

for (const width of [360, 390, 1440]) {
    test('homepage fits viewport ' + width, async ({ page }) => {
        await page.setViewportSize({ width, height: 1024 });
        await page.goto('/');
        await expect(page.getByRole('heading', { name: /Main kapan saja, di mana saja/ })).toBeVisible();
        await expectViewportFit(page);
        expect(await page.locator('.court-photo img').evaluateAll((images) => images.every((image) => image.complete && image.naturalWidth > 0))).toBe(true);
        const heroImage = await page.locator('.hero').evaluate((hero) => {
            const background = getComputedStyle(hero, '::before').backgroundImage;
            return background.match(/url\("([^"]+)"\)/)?.[1];
        });
        expect(heroImage).toBeTruthy();
        if (width > 640) {
            expect((await page.request.get(heroImage)).ok()).toBe(true);
        } else {
            await expect(page.getByRole('navigation', { name: 'Navigasi bawah' })).toBeInViewport();
            await page.getByRole('button', { name: 'Buka menu' }).click();
            await expect(page.getByRole('navigation', { name: 'Navigasi utama' }).getByRole('link', { name: 'Open Mabar' })).toBeVisible();
            await page.getByRole('button', { name: 'Tutup menu' }).click();
        }
        await page.screenshot({ path: 'storage/verification/home-' + width + '.png' });
    });
}

test('mobile account navigation stays available across settings', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/login');
    await page.getByLabel('Email aktif').fill('customer@lapanganku.test');
    await page.getByLabel('Kata sandi').fill('LapanganKu-Demo!');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.getByRole('navigation', { name: 'Navigasi bawah' }).getByRole('link', { name: 'Profil' }).click();
    await expect(page.getByRole('heading', { name: 'Pengaturan Akun Customer' })).toBeVisible();
    await page.getByRole('link', { name: /Profil Saya/ }).click();

    const menu = page.getByRole('navigation', { name: 'Menu pengaturan' });
    for (const [label, heading] of [
        ['Keamanan', 'Keamanan Akun'],
        ['Notifikasi', 'Notifikasi'],
        ['Privasi & Bantuan', 'Privasi dan Data'],
        ['Profil Akun', 'Edit profil'],
        ['Favorit', 'Lapangan Favorit'],
    ]) {
        await menu.getByRole('link', { name: label }).click();
        await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
        await expect(menu.getByRole('link', { name: label })).toHaveAttribute('aria-current', 'page');
        await expectViewportFit(page);
    }

    await page.getByRole('link', { name: 'Kembali ke LapanganKu' }).last().click();
    await expect(page.getByRole('navigation', { name: 'Navigasi bawah' }).getByRole('link', { name: 'Beranda' })).toHaveAttribute('aria-current', 'page');
});


test('a navigation button sets an accessible loading state before leaving the page', async ({ page }) => {
    await page.goto('/');
    const button = page.locator('.hero a.button');
    await button.evaluate((link) => {
        window.addEventListener('click', () => {
            sessionStorage.setItem('loading-test', JSON.stringify({
                busy: link.getAttribute('aria-busy'),
                animation: getComputedStyle(link, '::after').animationName,
            }));
        }, { once: true });
    });
    await button.click();
    await expect(page).toHaveURL(/lapangan$/);
    const loading = await page.evaluate(() => JSON.parse(sessionStorage.getItem('loading-test')));
    expect(loading).toEqual({ busy: 'true', animation: 'button-spin' });
});
