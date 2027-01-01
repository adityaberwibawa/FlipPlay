# FlipPlay API — JWT, Role, Creator Studio & Upload

REST API **FlipPlay** berbasis Laravel 12 untuk mengelola katalog media (anime, drama, manga,
light novel) dan koleksi pribadi pengguna. API diamankan dengan **JWT Bearer token**,
**otorisasi berbasis role** (`user` dan `creator`), **Creator Studio** untuk CRUD konten,
**unggah cover** dengan validasi tipe/ukuran, serta **CORS** untuk client dan API yang berbeda
origin.

- **Framework:** Laravel 12.76 (PHP 8.3)
- **Database:** MySQL 8 (default `flipplay`); pengujian memakai SQLite in-memory
- **Autentikasi:** `firebase/php-jwt` 7.2 (HS256, custom guard `jwt`)
- **Pengujian:** 81 test (PHPUnit) + 79 request Postman
- **Base URL lokal:** `http://127.0.0.1:8000/api`

> Ringkasan implementasi CRUD: [`docs/IMPLEMENTASI_CRUD_API.md`](docs/IMPLEMENTASI_CRUD_API.md).
> Ringkasan JWT, role, upload, dan CORS:
> [`docs/IMPLEMENTASI_JWT_ROLE_UPLOAD.md`](docs/IMPLEMENTASI_JWT_ROLE_UPLOAD.md).

---

## 1. Kesesuaian dengan Ketentuan Demo

| Ketentuan | Implementasi |
| --- | --- |
| Autentikasi JWT | `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me` |
| Middleware autentikasi | Guard `api` driver `jwt` (`AppServiceProvider`, `config/auth.php`), alias route `auth:api` |
| Middleware otorisasi | Alias `role` → `EnsureUserHasRole`; `MediaPolicy::manage` untuk kepemilikan konten |
| Route publik & terproteksi | Katalog/pengguna publik; tulis media, cover, `me`, logout, dan koleksi terproteksi |
| Minimal dua role | `user` dan `creator` pada kolom `users.role` |
| Creator Studio | CRUD `/api/media` + cover, hanya `creator` dan hanya miliknya sendiri |
| Upload file + validasi | `POST /api/media/{media}/cover`, JPG/JPEG/PNG/WEBP, maks 2 MB |
| File publik via URL | Disimpan di disk `public`, diakses lewat `/storage/media/covers/...` |
| Pengujian Postman | 79 request: Auth, Role Access, Creator Studio, Upload, Koleksi, Publik, CORS |
| CORS | `config/cors.php`, origin dari `CORS_ALLOWED_ORIGINS` |

---

## 2. Struktur Data

```mermaid
erDiagram
    USERS ||--o{ MEDIA : "membuat"
    USERS ||--o{ MEDIA_USER : "memiliki koleksi"
    MEDIA ||--o{ MEDIA_USER : "dikoleksi"

    USERS {
        bigint id PK
        string name
        string email UK
        enum plan "gratis|plus"
        enum role "user|creator"
        timestamp created_at
    }

    MEDIA {
        bigint id PK
        string title UK
        enum type "anime|drama|manga|light_novel"
        bigint creator_id FK
        string genre
        smallint year
        text synopsis
        boolean is_premium
        json metadata
        string cover_path
        timestamp created_at
    }

    MEDIA_USER {
        bigint id PK
        bigint user_id FK
        bigint media_id FK
        timestamp created_at
    }

    JWT_REVOCATIONS {
        bigint id PK
        string jti UK
        bigint user_id
        timestamp expires_at
    }
```

**Catatan desain**

- `media_user` memakai **unique index `(user_id, media_id)`** sehingga media ganda di koleksi
  pengguna yang sama ditolak sampai level database.
- Foreign key memakai `cascadeOnDelete()`: menghapus media/pengguna otomatis membersihkan pivot;
  menghapus creator otomatis mengosongkan `creator_id` media (null-on-delete).
- `metadata` bertipe JSON menyimpan atribut khusus per jenis media.
- `jwt_revocations` menyimpan `jti` token yang di-logout sampai token kedaluwarsa. Jadwal harian
  di `routes/console.php` membersihkan baris yang sudah lewat `expires_at`.
- `media_visits` menyimpan riwayat kunjungan per pengguna dengan unique index `(user_id, media_id)`
  dan kolom `last_visited_at` yang di-upsert setiap kunjungan; foreign key `cascadeOnDelete()`
  membersihkan riwayat saat media/pengguna dihapus.
- `cover_path` menyimpan path relatif di disk `public`; URL publik dibentuk oleh accessor
  `Media::getCoverUrlAttribute()`.

### Role dan hak akses

| Role | Hak |
| --- | --- |
| `user` | Melihat katalog/pengguna, mengelola koleksi sendiri |
| `creator` | Semua hak `user` + CRUD media dan cover miliknya sendiri |

Registrasi publik selalu membuat akun dengan role `user`. Field `role` pada request register
diabaikan; akun `creator` hanya dibuat melalui `UserSeeder` agar hak Creator Studio tidak bisa
dinaikkan sendiri lewat API.

---

## 3. Instalasi

Prasyarat: PHP ≥ 8.2, Composer, MySQL (mis. Laragon), Git.

```bash
git clone https://github.com/adityaberwibawa/flipplay-laravel.git
cd flipplay-laravel/backend

composer install
cp .env.example .env
php artisan key:generate
```

Isi variabel JWT pada `.env` (buat secret acak):

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

```dotenv
JWT_SECRET=hasil_perintah_di_atas
JWT_TTL=120
JWT_ISSUER=http://localhost:8000
JWT_LEEWAY=30

CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173
CORS_SUPPORTS_CREDENTIALS=false
```

Sesuaikan koneksi database, buat database, lalu jalankan migration + seeder dan storage link:

```sql
CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

API siap diakses pada `http://127.0.0.1:8000/api`. Setelah mengubah `.env`, jalankan
`php artisan config:clear`.

### Data awal (seeder)

Semua akun memakai password `password`.

| Pengguna | Email | Role | Paket | Koleksi awal |
| --- | --- | --- | --- | --- |
| Adit | adit@flipmail.id | `user` | Gratis | Panel Terakhir, Arus Waktu |
| Bowo | bowo@flipmail.id | `creator` | Gratis | kosong |

Enam media contoh sama dengan katalog Modul 3 dan dimiliki oleh `bowo@flipmail.id` agar
Creator Studio langsung memiliki data untuk diuji.

---

## 4. Daftar Endpoint

Kolom **Akses**: `Publik`, `Bearer` (semua role), atau `creator` (Bearer + role creator +
kepemilikan konten).

| No | Method | Endpoint | Akses | Keterangan | Sukses |
| --- | --- | --- | --- | --- | --- |
| 1 | GET | `/api` | Publik | Informasi API | 200 |
| 2 | POST | `/api/auth/register` | Publik | Daftar akun + terbitkan token | 201 |
| 3 | POST | `/api/auth/login` | Publik | Login + terbitkan token | 200 |
| 4 | POST | `/api/auth/logout` | Bearer | Cabut token yang sedang dipakai | 200 |
| 5 | GET | `/api/auth/me` | Bearer | Profil pengguna saat ini | 200 |
| 6 | GET | `/api/media` | Publik | Daftar media + filter/paginasi | 200 |
| 7 | GET | `/api/media/{media}` | Publik | Detail media + creator + pengguna | 200 |
| 8 | POST | `/api/media` | creator | Tambah media (Creator Studio) | 201 |
| 9 | PUT/PATCH | `/api/media/{media}` | creator | Perbarui media milik sendiri | 200 |
| 10 | DELETE | `/api/media/{media}` | creator | Hapus media milik sendiri | 200 |
| 11 | POST | `/api/media/{media}/cover` | creator | Unggah/ganti cover | 200 |
| 12 | DELETE | `/api/media/{media}/cover` | creator | Hapus cover | 200 |
| 13 | GET | `/api/users` | Publik | Daftar pengguna + `media_count` | 200 |
| 14 | GET | `/api/users/{user}` | Publik | Detail pengguna + koleksi | 200 |
| 15 | GET | `/api/users/{user}/collection` | Publik | Koleksi media pengguna | 200 |
| 16 | POST | `/api/users/{user}/collection` | Bearer (self) | Tambah media ke koleksi sendiri | 201 |
| 17 | DELETE | `/api/users/{user}/collection/{media}` | Bearer (self) | Hapus media dari koleksi sendiri | 200 |
| 18 | GET | `/api/users/{user}/history` | Bearer (self) | Riwayat kunjungan media pengguna (terbaru ke lama) | 200 |
| 19 | POST | `/api/users/{user}/history` | Bearer (self) | Catat/refresh kunjungan media (`media_id`) | 201 |
| 20 | DELETE | `/api/users/{user}/history/{media}` | Bearer (self) | Hapus satu media dari riwayat kunjungan | 200 |
| 21 | DELETE | `/api/users/{user}/history` | Bearer (self) | Hapus seluruh riwayat kunjungan | 200 |

Verifikasi registrasi route:

```text
$ php artisan route:list --path=api

  GET|HEAD   api ................................................ api.info › routes/api.php:9
  POST       api/auth/login ............................. auth.login › Api\AuthController@login
  POST       api/auth/logout ........................... auth.logout › Api\AuthController@logout
  GET|HEAD   api/auth/me ...................................... auth.me › Api\AuthController@me
  POST       api/auth/register ....................... auth.register › Api\AuthController@register
  GET|HEAD   api/media ......................................... media.index › Api\MediaController@index
  POST       api/media ......................................... media.store › Api\MediaController@store
  GET|HEAD   api/media/{media} ................................... media.show › Api\MediaController@show
  PUT|PATCH  api/media/{media} ................................. media.update › Api\MediaController@update
  DELETE     api/media/{media} ............................... media.destroy › Api\MediaController@destroy
  POST       api/media/{media}/cover ..................... media.cover.store › Api\MediaController@uploadCover
  DELETE     api/media/{media}/cover .................. media.cover.destroy › Api\MediaController@destroyCover
  GET|HEAD   api/users ......................................... users.index › Api\UserController@index
  GET|HEAD   api/users/{user} .................................... users.show › Api\UserController@show
  GET|HEAD   api/users/{user}/collection ...... users.collection.index › Api\UserCollectionController@index
  POST       api/users/{user}/collection ...... users.collection.store › Api\UserCollectionController@store
  DELETE     api/users/{user}/collection/{media} users.collection.destroy › Api\UserCollectionController@destroy

                                                               Showing [17] routes
```

### Filter pada `GET /api/media`

| Query | Contoh | Fungsi |
| --- | --- | --- |
| `search` | `?search=waktu` | Cari judul (LIKE, tidak membedakan huruf besar/kecil) |
| `type` | `?type=anime` | Filter jenis: `anime`, `drama`, `manga`, `light_novel` |
| `premium` | `?premium=1` | Filter media premium (`0` untuk non-premium) |
| `creator_id` | `?creator_id=4` | Filter konten milik creator tertentu |
| `include` | `?include=users,creator` | Muat relasi `users`/`creator` + `users_count` |
| `per_page` | `?per_page=5` | Jumlah item per halaman (1–100, default 15) |

---

## 5. Alur Autentikasi JWT

### 5.1 Register

```http
POST /api/auth/register
Content-Type: application/json

{
  "name": "Pengguna Baru",
  "email": "pengguna.baru@flipmail.id",
  "password": "rahasia123"
}
```

**201 Created**

```json
{
  "message": "Registrasi berhasil. Token akses telah diterbitkan.",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 7200,
  "expires_at": "2026-12-03T10:00:00+00:00",
  "user": {
    "id": 6,
    "name": "Pengguna Baru",
    "email": "pengguna.baru@flipmail.id",
    "plan": "gratis",
    "plan_label": "Gratis",
    "role": "user",
    "role_label": "Pengguna",
    "created_at": "2026-12-03T08:00:00+00:00"
  }
}
```

Registrasi selalu menghasilkan role `user`. Jika body menyertakan `role`, nilainya diabaikan;
akun `creator` dibuat melalui `UserSeeder` (`bowo@flipmail.id`).

### 5.2 Login

```http
POST /api/auth/login
Content-Type: application/json

{ "email": "bowo@flipmail.id", "password": "password" }
```

**200 OK** mengembalikan bentuk yang sama dengan register. Email dinormalisasi menjadi huruf
kecil. Kredensial salah → **401** `"Email atau password salah."`.

### 5.3 Memakai Bearer token

```http
GET /api/auth/me
Authorization: Bearer <access_token>
Accept: application/json
```

**200 OK**

```json
{
  "data": {
    "id": 2,
    "name": "Bowo",
    "email": "bowo@flipmail.id",
    "plan": "gratis",
    "plan_label": "Gratis",
    "role": "creator",
    "role_label": "Kreator",
    "media_count": 6
  }
}
```

Tanpa header → **401** dengan pesan
`"Autentikasi diperlukan. Kirim header Authorization: Bearer <token>."`. Token tidak valid,
kedaluwarsa, issuer salah, atau sudah dicabut juga → **401** dengan pesan spesifik.

### 5.4 Logout (revoke)

```http
POST /api/auth/logout
Authorization: Bearer <access_token>
```

**200 OK**

```json
{ "message": "Logout berhasil. Token telah dicabut." }
```

`jti` token disimpan di `jwt_revocations`, sehingga token yang sama langsung ditolak
(`"Token sudah dicabut. Silakan login kembali."`). Token lain milik pengguna yang sama tetap
berlaku sampai kedaluwarsa.

---

## 6. Otorisasi Role & Creator Studio

### 6.1 Matriks akses tulis media

| Aktor | `POST /api/media` | `PATCH` media sendiri | `PATCH` media creator lain |
| --- | --- | --- | --- |
| Tanpa token | 401 | 401 | 401 |
| `user` | 403 | 403 | 403 |
| `creator` (pemilik) | 201 | 200 | — |
| `creator` (bukan pemilik) | 201 (kontennya sendiri) | — | 403 |

Pesan 403 role: `"Akses ditolak. Fitur ini hanya tersedia untuk role: creator."`
Pesan 403 kepemilikan berasal dari `MediaPolicy`.

### 6.2 Tambah media (Creator Studio)

```http
POST /api/media
Authorization: Bearer <token_creator>
Content-Type: application/json

{
  "title": "Kaijuu no Namida",
  "type": "anime",
  "genre": "Drama, Fantasi",
  "year": 2026,
  "synopsis": "Seorang anak menemukan monster purba yang menangis di tepi sungai kering.",
  "is_premium": false,
  "metadata": { "episodes": 12, "duration": 24, "studio": "Studio Kanawa" }
}
```

**201 Created**

```json
{
  "data": {
    "id": 7,
    "title": "Kaijuu no Namida",
    "type": "anime",
    "type_label": "Anime",
    "is_premium": false,
    "access_label": "Gratis",
    "cover_url": null,
    "creator_id": 2,
    "creator": {
      "id": 2,
      "name": "Bowo",
      "role": "creator",
      "role_label": "Kreator"
    },
    "metadata": { "episodes": 12, "duration": 24, "studio": "Studio Kanawa" }
  },
  "message": "Media berhasil ditambahkan ke katalog FlipPlay."
}
```

`creator_id` selalu diambil dari token, bukan dari body. Update dan hapus memakai
`Gate::authorize('manage', $media)` sehingga creator hanya dapat mengubah kontennya sendiri.

### 6.3 Update & hapus

```http
PATCH /api/media/7
Authorization: Bearer <token_creator_pemilik>

{ "genre": "Aksi, Misteri, Petualangan" }
```

```json
{
  "data": { "id": 7, "genre": "Aksi, Misteri, Petualangan", "creator_id": 4 },
  "message": "Data media berhasil diperbarui."
}
```

```http
DELETE /api/media/7
Authorization: Bearer <token_creator_pemilik>
```

```json
{ "message": "Media \"Kaijuu no Namida\" berhasil dihapus dari katalog." }
```

Menghapus media juga menghapus baris pivot koleksi dan file cover di disk `public`.

---

## 7. Upload Cover & Akses Publik

### 7.1 Unggah cover

```http
POST /api/media/7/cover
Authorization: Bearer <token_creator_pemilik>
Content-Type: multipart/form-data

cover: <file gambar>
```

**200 OK**

```json
{
  "data": {
    "id": 7,
    "title": "Kaijuu no Namida",
    "cover_url": "http://127.0.0.1:8000/storage/media/covers/abc123.png",
    "creator_id": 4
  },
  "message": "Cover media berhasil diunggah."
}
```

Aturan validasi:

| Aturan | Nilai |
| --- | --- |
| Wajib | file `cover` |
| Tipe file | `jpg`, `jpeg`, `png`, `webp` |
| MIME | `image/jpeg`, `image/png`, `image/webp` |
| Ukuran | maksimal 2 MB (2048 KB) |

Pelanggaran menghasilkan **422** dengan `errors.cover`, misalnya
`"Ukuran cover maksimal 2 MB (2048 KB)."` atau
`"Format cover harus jpg, jpeg, png, atau webp."`.

File disimpan di `storage/app/public/media/covers`. Jalankan `php artisan storage:link` sekali
agar URL publik `/storage/...` dapat diakses tanpa autentikasi. Mengganti cover menghapus file
lama; `DELETE /api/media/{media}/cover` menghapus file dan mengosongkan `cover_path`.

### 7.2 Akses publik

```http
GET http://127.0.0.1:8000/storage/media/covers/abc123.png
```

Tidak memerlukan Bearer token. `cover_url` juga muncul pada `GET /api/media` dan
`GET /api/media/{media}`.

---

## 8. Koleksi Pengguna

Membaca koleksi tetap publik, tetapi perubahan koleksi membutuhkan Bearer token dan hanya
boleh dilakukan oleh pemilik koleksi.

```http
POST /api/users/1/collection
Authorization: Bearer <token_user_1>
Content-Type: application/json

{ "media_id": 3 }
```

**201 Created**

```json
{
  "data": { "id": 3, "title": "Panel Terakhir", "type": "manga", "added_at": "..." },
  "message": "Media \"Panel Terakhir\" berhasil ditambahkan ke koleksi Adit."
}
```

- Media duplikat → **422** `errors.media_id`.
- Media premium untuk pengguna Gratis → **403**.
- Mengubah koleksi pengguna lain → **403** `"Anda hanya dapat mengubah koleksi milik sendiri."`.
- `DELETE /api/users/{user}/collection/{media}` untuk media yang tidak ada → **404**.

### 8.1 Riwayat Kunjungan Media

Riwayat kunjungan bersifat pribadi: seluruh endpoint membutuhkan Bearer token dan hanya boleh
diakses pemilik `{user}` (pengguna lain → **403**). Setiap media hanya muncul sekali per
pengguna; kunjungan ulang memperbarui `last_visited_at` (diisi otomatis oleh server) sehingga
media tersebut naik ke urutan teratas.

```http
POST /api/users/1/history
Authorization: Bearer <token_user_1>
Content-Type: application/json

{ "media_id": 3 }
```

**201 Created**

```json
{
  "data": { "id": 3, "title": "Panel Terakhir", "visited_at": "2026-12-31T10:00:00+00:00" },
  "message": "Kunjungan media \"Panel Terakhir\" berhasil dicatat di riwayat Adit."
}
```

- `GET /api/users/{user}/history` → daftar media di riwayat, urut `last_visited_at` terbaru ke
  terlama, berpaginasi (`per_page`, `page`), tiap item memuat `visited_at`.
- `DELETE /api/users/{user}/history/{media}` → hapus satu media dari riwayat (**404** bila tidak ada).
- `DELETE /api/users/{user}/history` → hapus seluruh riwayat pengguna.

---

## 9. CORS

`config/cors.php` membaca origin dari `CORS_ALLOWED_ORIGINS` (dipisah koma). Default:
`http://localhost:3000,http://localhost:5173`. Semua path `api/*` mendapat header CORS.

```http
OPTIONS /api/auth/login
Origin: http://localhost:5173
Access-Control-Request-Method: POST
Access-Control-Request-Headers: authorization,content-type
```

**204 No Content** dengan `Access-Control-Allow-Origin: http://localhost:5173`. Origin di luar
daftar tidak mendapat header `Access-Control-Allow-Origin`. Karena autentikasi memakai header
Bearer (bukan cookie), `supports_credentials` default `false`.

---

## 10. Aturan Validasi

| Field | Aturan |
| --- | --- |
| `name` (register) | wajib, string, maks 255 |
| `email` (register/login) | wajib, email, maks 255; unik saat register |
| `password` (register) | wajib, minimal 8 karakter |
| `title` | wajib, string, maks 255, **unik** di tabel `media` |
| `type` | wajib, salah satu `anime`, `drama`, `manga`, `light_novel` |
| `genre` | wajib, string, maks 255 |
| `year` | wajib, bilangan bulat, 1900–2100 |
| `synopsis` | wajib, string, 10–2000 karakter |
| `is_premium` | opsional, boolean |
| `metadata` | opsional, array |
| `metadata.episodes` | wajib untuk anime & drama, bilangan bulat ≥ 1 |
| `metadata.duration`, `metadata.studio` | wajib untuk anime |
| `metadata.country`, `metadata.air_schedule` | wajib untuk drama |
| `metadata.chapters`, `metadata.mangaka` | wajib untuk manga |
| `metadata.volumes`, `metadata.author` | wajib untuk light novel |
| `metadata.status` | wajib untuk manga & light novel, salah satu `ongoing`, `completed`, `hiatus` |
| `media_id` (koleksi) | wajib, bilangan bulat, harus ada di tabel `media` |
| `cover` (upload) | wajib, gambar JPG/JPEG/PNG/WEBP, maks 2 MB |

Pada `PATCH /api/media/{media}`, semua field bersifat `sometimes`, tetapi judul tetap unik
**kecuali** milik media yang sedang diubah (`Rule::unique(...)->ignore(...)`).

---

## 11. Pengujian

### 11.1 Otomatis

```bash
php artisan test
```

```text
  Tests:    81 passed (329 assertions)
  Duration: 7.35s
```

| Berkas | Cakupan |
| --- | --- |
| `AuthApiTest.php` | register role user + role request diabaikan, email duplikat, login, `me`, token invalid/expired/tampered, logout + revoke, 401 |
| `CreatorStudioApiTest.php` | 401/403 role, create + ownership, validasi, update/hapus milik sendiri vs creator lain |
| `MediaUploadApiTest.php` | 401/403, upload valid + URL publik, tipe/MIME/ukuran/no-file 422, ganti cover, hapus cover, cleanup |
| `CorsTest.php` | preflight origin diizinkan/ditolak, header CORS pada response API |
| `MediaApiTest.php` | index, paginasi, search, filter, `creator_id`/`include`, show, 404 |
| `UserApiTest.php` | daftar & detail pengguna, `media_count`, role, password tidak terekspos, info API |
| `UserCollectionApiTest.php` | koleksi publik, auth/self-ownership, attach, duplikat, premium, detach |
| `UserHistoryApiTest.php` | catat/refresh kunjungan, urutan terbaru, hapus satu/semua, kepemilikan 403, validasi 422 |

### 11.2 Postman

1. Jalankan `php artisan migrate:fresh --seed`, `php artisan storage:link`, lalu
   `php artisan serve`.
2. Import `postman/FlipPlay.postman_collection.json`.
3. Import `postman/FlipPlay.local.postman_environment.json` dan pilih **FlipPlay - Local**.
4. Jalankan **Collection Runner** berurutan dari folder `00 - Info` sampai `07 - CORS`.

Untuk pengujian khusus fitur riwayat kunjungan, tersedia collection sederhana terpisah:
`postman/FlipPlay-History.postman_collection.json` (22 request). Import collection tersebut lalu
jalankan berurutan lewat **Collection Runner** (folder `01 - Persiapan` sampai `04 - Menghapus
Riwayat`); token, ID pengguna, dan ID media diisi otomatis oleh test script. Variabel collection ini memakai prefix `hist*` (`histEmail`, `histOtherEmail`, `histPassword`,
`histUserToken`, `histUserId`, dan seterusnya) agar tidak tertimpa variabel environment lain
seperti `userToken`/`userId` lama dari collection utama; `baseUrl` tetap bisa diatur lewat
environment **FlipPlay - Local** atau variabel collection.

Collection berisi **79 request** dengan test script otomatis:

| Folder | Request | Cakupan |
| --- | --- | --- |
| `00 - Info` | 2 | Health check info API + seed lookup `publicMediaId`/`premiumMediaId` |
| `01 - Authentication` | 17 | Register user, role creator diabaikan, validasi dan email duplikat, login semua akun, password/email salah, `me`, tanpa/invalid token, logout, token dicabut |
| `02 - Role Access` | 6 | Guest 401 dan `user` 403 untuk tambah, update, serta hapus media |
| `03 - Creator Studio` | 12 | Daftar, tambah, validasi, detail, update, creator lain 403, 404, hapus |
| `04 - Upload Cover` | 14 | Upload valid + URL publik, tipe/ukuran/no-file 422, guest 401, user/creator lain 403, 404, hapus cover |
| `05 - Koleksi Pengguna` | 13 | Koleksi publik, guest 401, attach, duplikat, premium Gratis/Plus, kepemilikan 403, detach, cleanup |
| `06 - Public Catalog` | 11 | Daftar/detail pengguna, 404, daftar/search/filter media, filter 422, detail media |
| `07 - CORS` | 4 | Preflight dan header CORS untuk origin diizinkan/ditolak |

Token dan ID disimpan otomatis ke environment oleh test script (mis. `userToken`,
`creatorToken`, `creatorMediaId`, `coverUrl`, `publicMediaId`, `premiumMediaId`), sehingga urutan
folder perlu diikuti.

> Request upload memakai fixture `postman/fixtures/cover.png` (valid), `not-an-image.txt`
> (tipe salah), dan `oversized.png` (>2 MB). Jika Postman meminta, pilih ulang file dari folder
> `postman/fixtures`.

---

## 12. Struktur Folder Penting

```text
flipplay-laravel/backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php           # register, login, me, logout
│   │   │   ├── MediaController.php          # CRUD + cover + filter creator
│   │   │   ├── UserController.php           # daftar & detail pengguna
│   │   │   └── UserCollectionController.php # custom action koleksi
│   │   ├── Middleware/EnsureUserHasRole.php # alias route "role"
│   │   ├── Requests/
│   │   │   ├── RegisterRequest.php
│   │   │   ├── LoginRequest.php
│   │   │   ├── StoreMediaRequest.php
│   │   │   ├── UpdateMediaRequest.php
│   │   │   ├── UploadMediaCoverRequest.php
│   │   │   └── AddMediaToCollectionRequest.php
│   │   └── Resources/{MediaResource,UserResource}.php
│   ├── Models/{User,Media,JwtRevocation}.php
│   ├── Policies/MediaPolicy.php             # kepemilikan konten creator
│   ├── Providers/AppServiceProvider.php     # guard jwt + policy
│   └── Services/JwtService.php              # issue, decode, authenticate, revoke
├── bootstrap/app.php                        # alias role + JSON 401/404
├── config/{auth,cors,jwt}.php
├── database/
│   ├── factories/{MediaFactory,UserFactory}.php
│   ├── migrations/
│   │   ├── 2026_11_19_000001_add_plan_to_users_table.php
│   │   ├── 2026_11_19_000002_create_media_table.php
│   │   ├── 2026_11_19_000003_create_media_user_table.php
│   │   ├── 2026_12_03_000001_add_role_to_users_table.php
│   │   ├── 2026_12_03_000002_add_creator_and_cover_to_media_table.php
│   │   └── 2026_12_03_000003_create_jwt_revocations_table.php
│   └── seeders/{UserSeeder,MediaSeeder,CollectionSeeder}.php
├── lang/id/validation.php
├── postman/
│   ├── FlipPlay.postman_collection.json
│   ├── FlipPlay.local.postman_environment.json
│   └── fixtures/{cover.png,oversized.png,not-an-image.txt}
├── routes/
│   ├── api.php                              # seluruh endpoint API
│   ├── console.php                          # prune jwt_revocations harian
│   └── web.php
└── tests/Feature/Api/
    ├── AuthApiTest.php
    ├── CreatorStudioApiTest.php
    ├── MediaUploadApiTest.php
    ├── CorsTest.php
    ├── MediaApiTest.php
    ├── UserApiTest.php
    └── UserCollectionApiTest.php
```

---

## 13. Catatan

- Seluruh error pada `/api/*` selalu JSON (401/403/404/422), tanpa halaman HTML.
- Respons sukses memakai API Resource: data di dalam `data`, ditambah `message` untuk operasi
  tulis, serta `links`/`meta` untuk endpoint berpaginasi. Respons register/login mengembalikan
  token dan `user` di level atas.
- `JWT_SECRET` wajib diisi; bila kosong aplikasi melempar `RuntimeException` saat menerbitkan
  token.
- `APP_DEBUG=false` membuat error 500 tidak membocorkan stack trace.
- Untuk mereset data demo: `php artisan migrate:fresh --seed`.
