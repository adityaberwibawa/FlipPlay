# FlipPlay Frontend

SPA [SvelteKit](https://svelte.dev/docs/kit) (Svelte 5 runes + TypeScript + Tailwind CSS) untuk REST API FlipPlay di folder `../backend`.

## Menjalankan

```bash
npm install
copy .env.example .env
npm run dev
```

Buka `http://localhost:5173` (gunakan `localhost`, bukan `127.0.0.1`, agar lolos CORS backend).

`.env.example`:

```dotenv
PUBLIC_API_BASE_URL=http://127.0.0.1:8000/api
```

Env publik didefinisikan di `src/env.ts` memakai `defineEnvVars` dari SvelteKit 3 dan diakses lewat `$app/env/public`.

## Scripts

- `npm run dev`: dev server
- `npm run check`: type check (`svelte-check`)
- `npm run build`: build SPA statis ke `build/`
- `npm run preview`: preview hasil build

## Mode SPA

`src/routes/+layout.ts` menonaktifkan SSR (`ssr = false`, `prerender = false`) dan `vite.config.ts` memakai `@sveltejs/adapter-static` dengan `fallback: 'index.html'`, karena token JWT disimpan di `localStorage`. Lihat `../docs/adr/0001-sveltekit-spa-dan-auth-localstorage.md`.

## Rute

| Rute | Akses | Isi |
| --- | --- | --- |
| `/` | Publik | Katalog media, search, filter tipe, pagination (12/halaman) |
| `/login` | Publik | Login (menyimpan token JWT, role, user ke `localStorage`) |
| `/register` | Publik | Registrasi akun baru (role `user`) |
| `/studio` | Role `creator` | Daftar media milik creator + aksi ubah/hapus |
| `/studio/new` | Role `creator` | Form tambah media + upload cover (FormData) |
| `/studio/[id]/edit` | Role `creator` (pemilik media) | Form ubah media + ganti/hapus cover |
| `/media/[id]` | Publik | Detail media; mencatat kunjungan otomatis saat pengguna login |
| `/history` | Login (semua role) | Riwayat kunjungan + hapus per media atau hapus semua |

## Struktur Penting

- `src/lib/api.ts`: fetch wrapper terpusat: base URL dari env, attach `Authorization: Bearer`, normalisasi error 401/403/422, redirect ke login saat 401 protected.
- `src/lib/storage.ts`: penyimpanan `localStorage` (`flipplay.access_token`, `flipplay.role`, `flipplay.user`).
- `src/lib/auth.svelte.ts`: state auth (Svelte 5 runes) + validasi sesi via `GET /api/auth/me`.
- `src/lib/components/MediaForm.svelte`: form tambah/ubah media: metadata dinamis per tipe, upload cover via FormData, error validasi per field, loading state.
- `src/lib/components/`: `Navbar`, `MediaCard`, `Pagination`, `ConfirmDialog`, `ToastContainer`, `Spinner`.
- `src/routes/studio/+layout.ts`: route guard Creator Studio.
- `src/routes/layout.css`: tema gelap + komponen CSS di atas Tailwind CSS v4.

Panduan lengkap (backend, akun demo, dokumentasi endpoint API, Postman) ada di [`../README.md`](../README.md).
