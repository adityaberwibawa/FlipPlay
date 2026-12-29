# Implementasi JWT, Role, Creator Studio, Upload & CORS

Dokumen ini melengkapi [`IMPLEMENTASI_CRUD_API.md`](IMPLEMENTASI_CRUD_API.md) dan menjelaskan
lapisan keamanan serta fitur baru pada FlipPlay API. Lokasi kode ditulis sebagai
`file::method` agar tetap stabil saat nomor baris bergeser.

| No | Fitur | File utama |
| --- | --- | --- |
| 1 | Autentikasi JWT + revoke | `app/Services/JwtService.php`, `app/Http/Controllers/Api/AuthController.php` |
| 2 | Middleware autentikasi & otorisasi | `app/Providers/AppServiceProvider.php`, `config/auth.php`, `app/Http/Middleware/EnsureUserHasRole.php` |
| 3 | Role & Creator Studio | `app/Models/User.php`, `app/Policies/MediaPolicy.php`, `routes/api.php` |
| 4 | Upload cover + akses publik | `app/Http/Requests/UploadMediaCoverRequest.php`, `MediaController`, `config/filesystems.php` |
| 5 | CORS + pengujian | `config/cors.php`, `tests/Feature/Api/`, `postman/` |

---

## 1. Autentikasi JWT

### Dependency & konfigurasi

- Paket: `firebase/php-jwt` **7.2.0**, algoritma **HS256**.
- `config/jwt.php` membaca `JWT_SECRET`, `JWT_ISSUER`, `JWT_TTL` (menit), dan `JWT_LEEWAY`
  (detik). Bila `JWT_SECRET` kosong, aplikasi memakai `APP_KEY`; `JwtService` tetap menolak
  secret kosong dengan `RuntimeException`.
- `phpunit.xml` menetapkan `JWT_SECRET` dan `JWT_ISSUER` khusus testing.

### `JwtService`

| Method | Perilaku |
| --- | --- |
| `issue(User $user)` | Membuat klaim `iss`, `sub`, `role`, `jti` (UUID), `iat`, `nbf`, `exp`; mengembalikan `access_token`, `token_type`, `expires_in`, `expires_at`, `jti` |
| `authenticate(Request $request)` | Mengambil Bearer token, decode, menolak `jti` yang dicabut, mencari user, lalu menyimpan klaim di `$request->attributes['jwt_claims']` |
| `decode(string $token)` | Verifikasi signature, expiry, `nbf`, issuer, dan kelengkapan klaim |
| `revoke(object $claims)` | `firstOrCreate` baris `jwt_revocations` berisi `jti`, `user_id`, `expires_at` |

Pesan error autentikasi yang dipakai:

| Kondisi | Pesan | Status |
| --- | --- | --- |
| Tanpa header Bearer | `Autentikasi diperlukan. Kirim header Authorization: Bearer <token>.` | 401 |
| Signature salah | `Tanda tangan token tidak valid.` | 401 |
| Token kedaluwarsa | `Token sudah kedaluwarsa. Silakan login kembali.` | 401 |
| Token belum valid (`nbf`) | `Token belum dapat digunakan.` | 401 |
| Issuer berbeda | `Issuer token tidak sesuai.` | 401 |
| Klaim tidak lengkap | `Token tidak lengkap.` | 401 |
| `jti` dicabut | `Token sudah dicabut. Silakan login kembali.` | 401 |

### Guard `api`

`AppServiceProvider::boot()` mendaftarkan:

```php
Auth::viaRequest('jwt', fn ($request) => app(JwtService::class)->authenticate($request));
```

`config/auth.php` menambahkan guard `api` dengan driver `jwt` dan provider `users`. Route
terproteksi memakai middleware `auth:api`. `bootstrap/app.php` merender
`AuthenticationException` sebagai JSON 401 untuk semua request `/api/*`.

### `AuthController`

| Method | Endpoint | Inti |
| --- | --- | --- |
| `register` | `POST /api/auth/register` | Validasi `RegisterRequest`, selalu role `user`, buat user, terbitkan token, `201` |
| `login` | `POST /api/auth/login` | Cari user berdasarkan email lowercase, `Hash::check`, terbitkan token, `200` |
| `me` | `GET /api/auth/me` | Kembalikan `UserResource` + `media_count` |
| `logout` | `POST /api/auth/logout` | Ambil `jwt_claims` dari request, panggil `revoke()`, `200` |

Registrasi publik tidak memakai `role` dari request: field tersebut tidak divalidasi dan role
selalu diisi `user`. Akun `creator` hanya dibuat melalui `UserSeeder`.

Respons register/login memuat `message`, `access_token`, `token_type`, `expires_in`,
`expires_at`, dan objek `user` di level atas (bukan di dalam `data`).

---

## 2. Role & Middleware Otorisasi

### Kolom `users.role`

Migration `2026_12_03_000001_add_role_to_users_table.php` menambahkan enum `user|creator`
(default `user`). `User` menyediakan konstanta `ROLE_USER`, `ROLE_CREATOR`, `ROLES`, serta:

- `isCreator()` — `role === creator`
- `hasRole(...$roles)` — pemeriksaan multi-role
- `role_label` — `Pengguna` / `Kreator`

### `EnsureUserHasRole`

Alias route `role` didaftarkan di `bootstrap/app.php`. Middleware:

1. Menolak request tanpa user dengan `AuthenticationException` (401).
2. Menolak role yang tidak cocok dengan `abort(403, 'Akses ditolak. Fitur ini hanya tersedia
   untuk role: ...')`.

Contoh pemakaian di `routes/api.php`:

```php
Route::middleware('role:creator')->group(function () {
    Route::post('media', [MediaController::class, 'store']);
    // ...
});
```

### `MediaPolicy`

`Gate::policy(Media::class, MediaPolicy::class)` didaftarkan di `AppServiceProvider`. Aturan
`manage(User $user, Media $media)` hanya mengizinkan creator pemilik:

```php
$user->isCreator()
    && $media->creator_id !== null
    && $media->creator_id === $user->getKey();
```

Policy dipakai oleh `UpdateMediaRequest::authorize()`, `UploadMediaCoverRequest::authorize()`,
serta `Gate::authorize('manage', $media)` pada `update`, `destroy`, `uploadCover`, dan
`destroyCover`.

---

## 3. Creator Studio

Creator Studio tetap memakai resource `/api/media` (tanpa route `/api/creator/media`).

| Operasi | Route | Middleware | Kepemilikan |
| --- | --- | --- | --- |
| List konten | `GET /api/media?creator_id={id}` | Publik | — |
| Tambah | `POST /api/media` | `auth:api`, `role:creator` | `creator_id` diisi dari token |
| Update | `PUT/PATCH /api/media/{media}` | `auth:api`, `role:creator`, policy | Wajib pemilik |
| Hapus | `DELETE /api/media/{media}` | `auth:api`, `role:creator`, policy | Wajib pemilik |
| Upload cover | `POST /api/media/{media}/cover` | `auth:api`, `role:creator`, policy | Wajib pemilik |
| Hapus cover | `DELETE /api/media/{media}/cover` | `auth:api`, `role:creator`, policy | Wajib pemilik |

`MediaController::store()` memakai:

```php
Media::create([
    ...$request->validated(),
    'creator_id' => $request->user()->getKey(),
]);
```

`creator_id` dari body diabaikan karena tidak ada di `$fillable` hasil validasi. `destroy()`
menyimpan judul dan `cover_path` sebelum menghapus, lalu menghapus file cover dari disk
`public`.

Filter katalog:

- `creator_id` — `Media::scopeOwnedBy()`.
- `include=creator` — eager load relasi `creator`.
- `include=users` — eager load `users` + `users_count`.
- Nilai `include` lain → **422** pada field `include`.

---

## 4. Upload Cover & Akses Publik

### Migration

`2026_12_03_000002_add_creator_and_cover_to_media_table.php` menambahkan:

- `creator_id` — FK `users.id`, `nullOnDelete`, di-index.
- `cover_path` — string nullable.

`Media` menambahkan `creator()`, `scopeOwnedBy()`, dan accessor `cover_url`:

```php
Storage::disk('public')->url($this->cover_path);
```

### Validasi (`UploadMediaCoverRequest`)

```php
'cover' => [
    'required', 'file', 'image',
    'mimes:jpg,jpeg,png,webp',
    'mimetypes:image/jpeg,image/png,image/webp',
    'max:2048',
],
```

Pesan utama: `File cover wajib diunggah.`, `Format cover harus jpg, jpeg, png, atau webp.`,
`Tipe MIME cover tidak didukung...`, dan `Ukuran cover maksimal 2 MB (2048 KB).`

### Penyimpanan

- `$request->file('cover')->store('media/covers', 'public')`.
- Path tersimpan di `media.cover_path`.
- File lama dihapus saat cover diganti atau media/cover dihapus.
- `php artisan storage:link` membuat `public/storage` menuju `storage/app/public`.
- URL publik berbentuk `{APP_URL}/storage/media/covers/{file}` dan dapat diakses tanpa token.

`MediaResource` menampilkan `cover_url` dan `creator_id`; relasi `creator` hanya muncul saat
di-load (`whenLoaded`).

---

## 5. Koleksi: Publik vs Terproteksi

| Operasi | Route | Akses |
| --- | --- | --- |
| Baca koleksi | `GET /api/users/{user}/collection` | Publik |
| Tambah ke koleksi | `POST /api/users/{user}/collection` | `auth:api` + self |
| Hapus dari koleksi | `DELETE /api/users/{user}/collection/{media}` | `auth:api` + self |

`AddMediaToCollectionRequest::authorize()` membandingkan `user()` dengan route `{user}`.
`UserCollectionController::destroy()` juga memeriksa kepemilikan sebelum `detach()`; bila bukan
pemilik → **403** `"Anda hanya dapat mengubah koleksi milik sendiri."`.

Aturan bisnis lama tetap berlaku: duplikat → 422, media premium untuk paket Gratis → 403,
media tidak ada di koleksi → 404.

---

## 6. CORS

`config/cors.php`:

- `paths` → `api/*`.
- `allowed_origins` → hasil parsing `CORS_ALLOWED_ORIGINS` (default
  `http://localhost:3000,http://localhost:5173`); nilai `*` didukung.
- `allowed_methods`/`allowed_headers` → `*`.
- `max_age` → 86400.
- `supports_credentials` → `CORS_SUPPORTS_CREDENTIALS` (default `false`).

Karena token dikirim lewat header `Authorization`, credential cookie lintas origin tidak
dibutuhkan. Preflight `OPTIONS` yang origin-nya tidak terdaftar tidak mendapat
`Access-Control-Allow-Origin`.

---

## 7. Pengujian

### Feature test

```bash
php artisan test
# Tests: 70 passed (264 assertions)
```

| Berkas | Skenario penting |
| --- | --- |
| `AuthApiTest.php` | register role user, role creator/asing diabaikan, email duplikat, login case-insensitive, `me`, token invalid/expired/tampered, logout mencabut token |
| `CreatorStudioApiTest.php` | guest 401, user 403, creator create/update/delete miliknya, creator lain 403, validasi media |
| `MediaUploadApiTest.php` | guest 401, user/creator lain 403, upload valid + file exists, tipe/MIME/ukuran/no-file 422, ganti cover menghapus file lama, hapus cover, cleanup saat media dihapus |
| `CorsTest.php` | preflight origin diizinkan 204 + header, origin lain tanpa header, response API ber-header CORS |
| `MediaApiTest.php` | filter `creator_id` + `include=creator`, `include` invalid 422, katalog publik |
| `UserCollectionApiTest.php` | koleksi publik, guest 401, self-ownership 403, attach/detach |

`Storage::fake('public')` dipakai pada test upload agar tidak menyentuh disk nyata.

### Postman

`postman/FlipPlay.postman_collection.json` berisi **79 request** dalam 8 folder. Test script
menyimpan token/ID secara otomatis:

- `userToken`, `creatorToken`, `creator2Token`, `plusToken`, `logoutToken`
- `userId`, `creatorId`, `creator2Id`, `plusUserId`
- `creatorMediaId`, `coverUrl`
- `publicMediaId`, `premiumMediaId` (dicari dari judul seed `Panel Terakhir` dan `Lorong Waktu`)

Fixture upload:

| File | Fungsi |
| --- | --- |
| `postman/fixtures/cover.png` | gambar valid ±4 KB |
| `postman/fixtures/oversized.png` | gambar valid ±3 MB untuk uji batas 2 MB |
| `postman/fixtures/not-an-image.txt` | file non-gambar untuk uji tipe |

Urutan folder: `00 - Info` → `01 - Authentication` → `02 - Role Access` →
`03 - Creator Studio` → `04 - Upload Cover` → `05 - Koleksi Pengguna` →
`06 - Public Catalog` → `07 - CORS`.

---

## Verifikasi Cepat

```bash
php artisan route:list --path=api      # 17 route
php artisan migrate:fresh --seed
php artisan storage:link
php artisan test                       # 70 test
php artisan serve
```

| Status | Dipakai untuk |
| --- | --- |
| 200 | login, me, logout, index/show/update/destroy media, upload/hapus cover, koleksi |
| 201 | register, tambah media, attach koleksi |
| 204 | preflight CORS |
| 401 | tanpa token, token invalid/expired/revoked, kredensial salah |
| 403 | role tidak cocok, bukan pemilik konten/koleksi, media premium untuk Gratis |
| 404 | model/route tidak ada, cover/koleksi tidak ada |
| 422 | validasi gagal, duplikat judul/koleksi, `include` invalid |
