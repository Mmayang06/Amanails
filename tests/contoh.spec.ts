import { test, expect } from '@playwright/test';

test.beforeEach(async ({ page }) => {
  await page.goto('http://localhost:8000/login');
});

test('menampilkan formulir login Amanails', async ({ page }) => {
  await expect(page).toHaveTitle(/Masuk.*Amanails Nail Bar/);
  await expect(page.getByRole('heading', { name: 'Masuk ke Akun' })).toBeVisible();
  await expect(page.getByLabel(/Alamat Email/)).toBeVisible();
  await expect(page.getByLabel(/Kata Sandi/)).toBeVisible();
});

test('menampilkan pesan saat kredensial login salah', async ({ page }) => {
  await page.getByLabel(/Alamat Email/).fill('tidak-ada@example.com');
  await page.getByLabel(/Kata Sandi/).fill('password-salah');
  await page.getByRole('button', { name: 'Masuk' }).click();

  await expect(page.getByText('Email atau password yang Anda masukkan salah.')).toBeVisible();
});

// test('get started link', async ({ page }) => {
//   await page.goto('https://playwright.dev/');

//   // Click the get started link.
//   await page.getByRole('link', { name: 'Get started' }).click();

//   // Expects page to have a heading with the name of Installation.
//   await expect(page.getByRole('heading', { name: 'Installation' })).toBeVisible();
// });