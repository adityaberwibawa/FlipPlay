# FlipPlay: Katalog Media (Laravel API + SvelteKit Frontend)

Lanjutan API FlipPlay dari Demo Modul 5: REST API Laravel dengan JWT, role (`user`/`creator`), Creator Studio, upload cover, dan koleksi pengguna, ditambah frontend SvelteKit yang terintegrasi penuh dengan API tersebut.

Struktur folder:

| Path | Isi |
| --- | --- |
| `backend/` | REST API Laravel 12 (JWT, role, media CRUD, cover upload, koleksi, CORS) |
| `frontend/` | SPA SvelteKit (Svelte 5 + TypeScript + Tailwind CSS) |
| `docs/adr/` | Architecture Decision Record |
| `GLOSSARY.md` | Istilah domain (Media, Creator Studio, Pengguna, Creator, Paket, dll.) |

## Fitur Frontend

- Halaman register dan login; token JWT, role, dan user disimpan di `localStorage`.
- Token `Authorization: Bearer <token>` dilampirkan otomatis pada request ke endpoint protected.
- Logout memanggil `POST /api/auth/logout`, lalu menghapus token dan data sesi lokal.
- Navbar menyesuaikan role: menu **Creator Studio** hanya tampil untuk role `creator`.
- Route guard `/studio`: tanpa login → `/login?reason=login_required`, role `user` → `/login?reason=creator_only`.
- Respons 401 pada endpoint protected → sesi lokal dihapus dan pengguna dikembalikan ke `/login` dengan pesan sesi berakhir. Respons 403/422/404/500 ditampilkan sebagai pesan error yang jelas (bukan halaman crash).
- Home menampilkan katalog media dari API lengkap dengan cover (`cover_url`), pencarian (`search`), filter tipe (`anime`, `drama`, `manga`, `light_novel`), dan pagination 12 item per halaman.
- Creator Studio: daftar media milik creator, tambah konten (metadata dinamis sesuai tipe), ubah konten, hapus konten dengan konfirmasi, serta unggah/ganti/hapus cover memakai `FormData` (field `cover`).
- Error validasi 422 ditampilkan per field (termasuk `metadata.*` dan `cover`); semua aksi async menampilkan loading dan menonaktifkan tombol submit.
- Cover yang berhasil diunggah ditampilkan melalui URL `cover_url` dari API.
- Kartu katalog membuka halaman detail media (`/media/[id]`); saat pengguna login, membuka halaman detail otomatis mencatat kunjungan ke riwayat.
- Halaman `/history` menampilkan riwayat kunjungan (satu entri per media, urut kunjungan terbaru) beserta waktu kunjungan terakhir, dengan aksi hapus per media dan hapus semua riwayat.

## Prasyarat

- PHP ≥ 8.2 (disarankan 8.3) + Composer
- MySQL (mis. Laragon) yang sedang berjalan
- Node.js ≥ 20 + npm (diuji dengan Node 24)

## Menjalankan dari Root (Monorepo)

Repo ini adalah monorepo: satu repo git di root berisi `backend/` dan `frontend/`. Setelah backend dan frontend disiapkan (lihat dua bagian berikut), perintah bisa dijalankan dari root:

```bash
npm install   # sekali, untuk concurrently
npm run dev   # API + frontend sekaligus (Ctrl+C menghentikan keduanya)
```

| Script root | Fungsi |
| --- | --- |
| `npm run dev` | Jalankan backend (`php artisan serve`) dan frontend sekaligus |
| `npm run dev:api` | Jalankan backend saja |
| `npm run dev:web` | Jalankan frontend saja |
| `npm run check` | Type check frontend (`svelte-check`) |
| `npm run test:api` | Feature test backend (PHPUnit) |
| `npm run build` | Build SPA frontend |

## Menjalankan Backend

1. Pastikan MySQL berjalan, lalu buat database jika belum ada:

   ```sql
   CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Dari folder `backend/`:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

3. Isi `.env` (contoh sesuai `.env.example`):

   ```dotenv
   APP_URL=http://localhost:8000
   JWT_SECRET=< hasil: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;" >
   JWT_TTL=120
   JWT_ISSUER=http://localhost:8000
   JWT_LEEWAY=30
   CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flipplay
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Jalankan migration + seeder, storage link, lalu server:

   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```

5. Backend berjalan di `http://127.0.0.1:8000`, base URL API `http://127.0.0.1:8000/api`.
   Dokumentasi OpenAPI (Scramble) tersedia di `http://127.0.0.1:8000/docs/api` dan spec JSON di `/docs/api.json` (butuh MySQL aktif karena `SESSION_DRIVER=database`).

Untuk reset data demo kapan saja: `php artisan migrate:fresh --seed`.

## Menjalankan Frontend

1. Dari folder `frontend/`:

   ```bash
   npm install
   copy .env.example .env
   ```

2. Pastikan `frontend/.env` berisi base URL API (konfigurasi terpusat lewat `src/env.ts` → `$app/env/public`):

   ```dotenv
   PUBLIC_API_BASE_URL=http://127.0.0.1:8000/api
   ```

3. Jalankan dev server:

   ```bash
   npm run dev
   ```

   Buka **`http://localhost:5173`** (gunakan `localhost`, bukan `127.0.0.1:5173`, agar sesuai `CORS_ALLOWED_ORIGINS` backend).

Script lain di `frontend/`:

| Script | Fungsi |
| --- | --- |
| `npm run check` | Type check + `svelte-check` |
| `npm run build` | Build SPA statis ke `frontend/build` |
| `npm run preview` | Preview hasil build |

Catatan: SvelteKit versi ini (v3) memakai `src/env.ts` (`defineEnvVars`) untuk env publik dengan prefix `PUBLIC_`, diakses lewat `$app/env/public`. Aplikasi berjalan sebagai SPA (`ssr = false`, `@sveltejs/adapter-static` dengan fallback `index.html`) karena auth menggunakan JWT di `localStorage`. Lihat `docs/adr/0001-sveltekit-spa-dan-auth-localstorage.md`.

## Akun Demo

Semua akun memakai password **`password`** (dari `UserSeeder`).

| Pengguna | Email | Password | Role | Paket |
| --- | --- | --- | --- | --- |
| Adit | `adit@flipmail.id` | `password` | `user` | Gratis |
| Bowo | `bowo@flipmail.id` | `password` | `creator` | Gratis |

Registrasi dari halaman frontend selalu membuat akun role `user`; akun `creator` hanya tersedia lewat seeder.

## Alur Uji yang Diharapkan

1. Daftar akun baru di `/register` → diarahkan ke `/login` dengan pesan sukses.
2. Login sebagai `user` (mis. `adit@flipmail.id` / `password`) → token tersimpan, halaman utama menampilkan konten dari API, menu Creator Studio tidak muncul.
3. Buka `/studio` langsung sebagai `user` atau tanpa login → dialihkan ke `/login` dengan pesan jelas.
4. Login sebagai `bowo@flipmail.id` / `password` → menu Creator Studio muncul.
5. Di Creator Studio, tambah konten dengan data tidak valid → error per field tampil; isi valid → media tersimpan.
6. Pilih file cover (JPG/PNG/WEBP, maks 2 MB) → dikirim via `FormData` ke `POST /api/media/{id}/cover`, URL cover dari API tampil di form/daftar/beranda.
7. Konten baru tampil di halaman utama; ubah dan hapus konten dapat diuji dari Creator Studio.
8. Hapus token di DevTools (localStorage key `flippplay.access_token`) lalu coba aksi protected → kembali ke `/login` dengan pesan "Sesi Anda telah berakhir...".
9. Login kembali lalu logout → token dihapus dan endpoint logout dipanggil; aksi protected setelah logout ditolak.

## Dokumentasi Endpoint API

Base URL: `http://127.0.0.1:8000`. Semua endpoint di bawah prefix `/api`.

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| GET | `/api` | Tidak | Semua | Info API dan daftar endpoint |
| POST | `/api/auth/register` | Tidak | Semua | Registrasi pengguna baru (selalu role `user`), mengembalikan token JWT |
| POST | `/api/auth/login` | Tidak | Semua | Login email + password, mengembalikan `access_token` dan `user` (termasuk `role`) |
| GET | `/api/auth/me` | Bearer JWT | Semua (login) | Profil pengguna yang sedang login |
| POST | `/api/auth/logout` | Bearer JWT | Semua (login) | Mencabut token JWT yang sedang dipakai |
| GET | `/api/media` | Tidak | Semua | Daftar katalog media; filter `search`, `type`, `premium`, `creator_id`, `include`, `per_page`, `page` |
| GET | `/api/media/{media}` | Tidak | Semua | Detail satu media |
| POST | `/api/media` | Bearer JWT | `creator` | Menambah media baru (metadata wajib sesuai tipe) |
| PUT, PATCH | `/api/media/{media}` | Bearer JWT | `creator` (pemilik media) | Mengubah data media |
| DELETE | `/api/media/{media}` | Bearer JWT | `creator` (pemilik media) | Menghapus media beserta cover-nya |
| POST | `/api/media/{media}/cover` | Bearer JWT | `creator` (pemilik media) | Unggah cover via `multipart/form-data` field `cover` (jpg/jpeg/png/webp, maks 2 MB) |
| DELETE | `/api/media/{media}/cover` | Bearer JWT | `creator` (pemilik media) | Menghapus cover media |
| GET | `/api/users` | Tidak | Semua | Daftar pengguna |
| GET | `/api/users/{user}` | Tidak | Semua | Detail pengguna beserta media di koleksinya |
| GET | `/api/users/{user}/collection` | Tidak | Semua | Koleksi media milik pengguna |
| POST | `/api/users/{user}/collection` | Bearer JWT | `user`, `creator` (pemilik `{user}`) | Menambah media ke koleksi sendiri |
| DELETE | `/api/users/{user}/collection/{media}` | Bearer JWT | `user`, `creator` (pemilik `{user}`) | Menghapus media dari koleksi sendiri |
| GET | `/api/users/{user}/history` | Bearer JWT | Pemilik `{user}` | Riwayat kunjungan media pengguna (terbaru ke lama, menyertakan `visited_at`) |
| POST | `/api/users/{user}/history` | Bearer JWT | Pemilik `{user}` | Mencatat kunjungan media (`media_id`); kunjungan ulang memperbarui waktu |
| DELETE | `/api/users/{user}/history/{media}` | Bearer JWT | Pemilik `{user}` | Menghapus satu media dari riwayat kunjungan |
| DELETE | `/api/users/{user}/history` | Bearer JWT | Pemilik `{user}` | Menghapus seluruh riwayat kunjungan |

Bentuk error konsisten berupa JSON `{"message": "..."}`; error validasi 422 menyertakan `errors` per field. Dokumentasi lebih rinci (contoh request/response, aturan validasi, CORS, JWT) ada di `backend/README.md` dan `backend/docs/`.

### Dokumentasi Tambahan & Postman

- **OpenAPI / Swagger-style UI (Scramble)**: `http://127.0.0.1:8000/docs/api` (spec JSON: `/docs/api.json`).
- **Postman Collection**: `backend/postman/FlipPlay.postman_collection.json` (79 request) + environment `backend/postman/FlipPlay.local.postman_environment.json` (`baseUrl = http://127.0.0.1:8000/api`). Import keduanya, pilih environment **FlipPlay - Local**.
- **Postman Riwayat Kunjungan**: `backend/postman/FlipPlay-History.postman_collection.json` (22 request) untuk menguji fitur riwayat kunjungan end-to-end; jalankan berurutan via Collection Runner (variabel token dan ID media terisi otomatis).
- **Fixture upload**: `backend/postman/fixtures/` (`cover.png`, `oversized.png`, `not-an-image.txt`).
- **`.env.example`**: `backend/.env.example` dan `frontend/.env.example`.
- **Dokumen backend**: `backend/README.md`, `backend/docs/IMPLEMENTASI_CRUD_API.md`, `backend/docs/IMPLEMENTASI_JWT_ROLE_UPLOAD.md`.
- **Keputusan arsitektur**: `docs/adr/0001-sveltekit-spa-dan-auth-localstorage.md`; istilah domain: `GLOSSARY.md`.

## Troubleshooting

- **500 di `/docs/api` atau error `SQLSTATE[HY000] [2002]`**: MySQL belum berjalan. Nyalakan MySQL di Laragon; `SESSION_DRIVER=database` membutuhkan koneksi DB.
- **Request dari frontend diblokir CORS**: pastikan frontend dibuka di `http://localhost:5173` dan `CORS_ALLOWED_ORIGINS` di `backend/.env` memuat origin tersebut.
- **Gambar cover tidak tampil**: pastikan `php artisan storage:link` sudah dijalankan dan `APP_URL` di `backend/.env` sesuai host yang bisa diakses browser (default `http://localhost:8000`).
- **401/403 saat aksi protected**: 401 berarti token tidak ada/kedaluwarsa/dicabut (frontend mengarahkan ke login); 403 berarti role/kepemilikan tidak sesuai dan pesannya ditampilkan di halaman.
