import { test, expect } from '@playwright/test';

test('guest keeps slot selection through login and receives a paid ticket', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Cari Lapangan' }).last().click();
    await page.getByRole('link', { name: 'Lihat Arena Futsal Senayan' }).click();
    const tomorrow = new Date(Date.now() + 86_400_000).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
    await page.getByLabel('Tanggal').fill(tomorrow);
    await page.getByRole('button', { name: 'Lihat jadwal' }).click();
    await page.locator('label.slot:has(input:enabled) span').first().click();
    await page.getByRole('button', { name: 'Masuk untuk booking' }).click();
    await page.getByLabel('Email aktif').fill('customer@lapanganku.test');
    await page.getByLabel('Kata sandi').fill('LapanganKu-Demo!');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await expect(page.locator('input[name="slotIds[]"]:checked')).toHaveCount(1);
    await page.getByRole('button', { name: 'Lanjut ke ringkasan booking' }).click();
    await page.getByRole('radio', { name: 'QRIS' }).check();
    await page.getByRole('button', { name: 'Lanjutkan pembayaran' }).click();
    await page.getByRole('button', { name: 'Simulasikan berhasil' }).click();
    await expect(page.getByRole('heading', { name: 'E-ticket LapanganKu' })).toBeVisible();
    await expect(page.locator('.ticket')).toContainText('LK-');
    await page.getByRole('link', { name: 'Kembali ke riwayat' }).click();
    await expect(page.getByRole('heading', { name: 'Riwayat booking' })).toBeVisible();
});

for (const width of [360, 1440]) {
    test('homepage fits viewport ' + width, async ({ page }) => {
        await page.setViewportSize({ width, height: 1024 });
        await page.goto('/');
        await expect(page.getByRole('heading', { name: 'Main kapan saja, di mana saja' })).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
        expect(await page.locator('.court-photo img').evaluateAll((images) => images.every((image) => image.complete && image.naturalWidth > 0))).toBe(true);
        await page.screenshot({ path: 'storage/verification/home-' + width + '.png' });
    });
}