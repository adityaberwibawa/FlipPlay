# Implementasi CRUD API FlipPlay — Ringkasan 5 Poin

Ringkasan implementasi REST API FlipPlay (Laravel 12) dalam 5 poin. Sejak Modul 4, seluruh
operasi tulis media dilindungi JWT + role `creator`, sedangkan katalog tetap publik. Detail
lapisan keamanan ada di [`IMPLEMENTASI_JWT_ROLE_UPLOAD.md`](IMPLEMENTASI_JWT_ROLE_UPLOAD.md).

| No | Poin | File utama |
| --- | --- | --- |
| 1 | CRUD API + status code | `routes/api.php`, `app/Http/Controllers/Api/MediaController.php` |
| 2 | Relasi Eloquent + migration + eager loading | `app/Models/`, `database/migrations/` |
| 3 | Form Request Validation + error 422 | `app/Http/Requests/`, `bootstrap/app.php` |
| 4 | API Resource + `whenLoaded` | `app/Http/Resources/` |
| 5 | Custom action attach/detach + pengujian Postman | `UserCollectionController.php`, `postman/`, `tests/` |

---

## 1. CRUD API & Status Code

**Route** — `routes/api.php`

Route media ditulis eksplisit agar middleware dapat dibedakan antara baca dan tulis:

```php
Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

Route::middleware('auth:api')->group(function () {
    Route::middleware('role:creator')->group(function () {
        Route::post('media', [MediaController::class, 'store']);
        Route::match(['put', 'patch'], 'media/{media}', [MediaController::class, 'update']);
        Route::delete('media/{media}', [MediaController::class, 'destroy']);
        Route::post('media/{media}/cover', [MediaController::class, 'uploadCover']);
        Route::delete('media/{media}/cover', [MediaController::class, 'destroyCover']);
    });
});
```

Route model binding `{media}` otomatis mencari data berdasarkan ID; jika tidak ada → `404`.

| Operasi | Endpoint | Akses | Implementasi | Sukses | Gagal |
| --- | --- | --- | --- | --- | --- |
| `index` | `GET /api/media` | Publik | `MediaController::index` | `200` | `422` filter tidak valid |
| `show` | `GET /api/media/{media}` | Publik | `MediaController::show` | `200` | `404` |
| `store` | `POST /api/media` | creator | `MediaController::store` | `201` | `401`, `403`, `422` |
| `update` | `PUT/PATCH /api/media/{media}` | creator + pemilik | `MediaController::update` | `200` | `401`, `403`, `404`, `422` |
| `destroy` | `DELETE /api/media/{media}` | creator + pemilik | `MediaController::destroy` | `200` | `401`, `403`, `404` |
| `uploadCover` | `POST /api/media/{media}/cover` | creator + pemilik | `MediaController::uploadCover` | `200` | `401`, `403`, `404`, `422` |
| `destroyCover` | `DELETE /api/media/{media}/cover` | creator + pemilik | `MediaController::destroyCover` | `200` | `401`, `403`, `404` |

**Detail penting**

- `index` memakai `search`, `type`, `premium`, `creator_id`, `include`, `per_page` lalu
  `paginate()`; response berisi `data`, `links`, `meta`.
- `store` mengambil `creator_id` dari `$request->user()` lalu mengembalikan **`201`**.
- `update` memanggil `Gate::authorize('manage', $media)` sebelum `$media->update(...)`.
- `destroy` mengembalikan **`200` + `message`** (bukan `204`). Baris pivot ikut terhapus karena
  foreign key `cascadeOnDelete()`, file cover ikut dihapus dari disk `public`.
- `uploadCover` menyimpan file ke disk `public` dan menghapus cover lama bila ada.

---

## 2. Relasi Eloquent, Migration & Eager Loading

### Migration

| Kebutuhan | Lokasi | Inti |
| --- | --- | --- |
| Tabel `media` | `database/migrations/2026_11_19_000002_create_media_table.php` | `title` unique, `type` enum, `metadata` JSON |
| Tabel pivot `media_user` | `database/migrations/2026_11_19_000003_create_media_user_table.php` | FK cascade, unique `(user_id, media_id)` |
| Kolom `plan` pengguna | `database/migrations/2026_11_19_000001_add_plan_to_users_table.php` | enum `gratis/plus` |
| Kolom `role` pengguna | `database/migrations/2026_12_03_000001_add_role_to_users_table.php` | enum `user/creator`, default `user` |
| `creator_id` + `cover_path` media | `database/migrations/2026_12_03_000002_add_creator_and_cover_to_media_table.php` | FK `nullOnDelete`, cover nullable |
| Revokasi token | `database/migrations/2026_12_03_000003_create_jwt_revocations_table.php` | `jti` unique, `expires_at` |

Relasi yang dipakai: **many-to-many** `User` ↔ `Media` melalui `media_user`, ditambah
**one-to-many** `User` (creator) ↔ `Media` melalui `media.creator_id`.

| Relasi | Lokasi |
| --- | --- |
| `User::media()` | `app/Models/User.php` |
| `User::createdMedia()` | `app/Models/User.php` |
| `Media::users()` | `app/Models/Media.php` |
| `Media::creator()` | `app/Models/Media.php` |
| Cast `metadata` → array | `app/Models/Media.php` |
| Scope `search` / `ofType` / `premium` / `ownedBy` | `app/Models/Media.php` |
| Accessor `cover_url`, `type_label`, `access_label` | `app/Models/Media.php` |

### Eager loading (mencegah N+1)

| Teknik | Lokasi | Fungsi |
| --- | --- | --- |
| `with('users')->withCount('users')` | `MediaController::index` | muat relasi + hitung sekaligus |
| `with('creator')` | `MediaController::index` | hanya saat `include=creator` |
| `load(['users', 'creator'])->loadCount('users')` | `MediaController::show` | muat pada model `show` |
| `withCount('media')` | `UserController::index` | `media_count` tanpa memuat data |
| `load(['media' => ...])` | `UserController::show` | koleksi user, urut pivot terbaru |
| `orderByPivot('created_at', 'desc')` | `UserCollectionController::index` | urut berdasarkan kolom pivot |

Relasi hanya dimuat bila diminta, sehingga endpoint daftar tetap ringan.

---

## 3. Form Request Validation & Error 422

| Form Request | Lokasi | Aturan utama |
| --- | --- | --- |
| `RegisterRequest` | `app/Http/Requests/RegisterRequest.php` | `name`, `email` unik, `password` min 8; role tidak diterima dari request |
| `LoginRequest` | `app/Http/Requests/LoginRequest.php` | `email`, `password` |
| `StoreMediaRequest` | `app/Http/Requests/StoreMediaRequest.php` | `title` required + unique, `type` in, `year` 1900–2100, metadata `required_if` per jenis |
| `UpdateMediaRequest` | `app/Http/Requests/UpdateMediaRequest.php` | semua field `sometimes`; unique judul mengabaikan ID saat ini; `authorize()` cek policy |
| `UploadMediaCoverRequest` | `app/Http/Requests/UploadMediaCoverRequest.php` | `cover` required, image, mimes/mimetypes gambar, maks 2048 KB; `authorize()` cek policy |
| `AddMediaToCollectionRequest` | `app/Http/Requests/AddMediaToCollectionRequest.php` | `media_id` required, integer, `exists:media,id`; `authorize()` cek pemilik koleksi |

Pesan Bahasa Indonesia ada di method `messages()` masing-masing Form Request.

**Alur 422**

1. Validasi gagal → Laravel melempar `ValidationException`.
2. `bootstrap/app.php` memaksa semua request `/api/*` dirender sebagai JSON.
3. Response otomatis berstatus **`422`**:

```json
{
  "message": "Judul media wajib diisi. (and 6 more errors)",
  "errors": {
    "title": ["Judul media wajib diisi."],
    "year": ["Tahun rilis harus berada di antara 1900 dan 2100."]
  }
}
```

**Error non-validasi**

- `401` — tanpa token/invalid/expired/revoked; handler `AuthenticationException` di
  `bootstrap/app.php`.
- `403` — role tidak cocok (`EnsureUserHasRole`), bukan pemilik konten (`MediaPolicy`), bukan
  pemilik koleksi, atau media premium untuk paket Gratis.
- `404` — route/model tidak ditemukan; handler JSON di `bootstrap/app.php`. Juga media yang
  tidak ada di koleksi atau cover yang belum ada.
- `422` — validasi gagal, duplikat judul/koleksi, `include` tidak dikenal.

---

## 4. API Resource & Format Response

| Resource | Lokasi | Isi |
| --- | --- | --- |
| `MediaResource` | `app/Http/Resources/MediaResource.php` | field media + label + metadata + `cover_url` + `creator_id` + relasi kondisional |
| `UserResource` | `app/Http/Resources/UserResource.php` | field user + `plan`/`role` + label + `media_count` + koleksi |

| Fitur | Lokasi | Perilaku |
| --- | --- | --- |
| `whenCounted('users')` | `MediaResource` | `users_count` hanya muncul jika dihitung |
| `whenLoaded('users')` | `MediaResource` | array `users` hanya muncul jika di-load |
| `whenLoaded('creator')` | `MediaResource` | objek `creator` hanya muncul jika di-load |
| `whenPivotLoaded('media_user')` | `MediaResource` | `added_at` hanya muncul lewat relasi koleksi |
| `whenCounted('media')` | `UserResource` | `media_count` kondisional |
| `whenLoaded('media')` | `UserResource` | koleksi media kondisional |

Kapan relasi muncul:

| Endpoint | Relasi di response |
| --- | --- |
| `GET /api/media` | tidak ada (ringan) |
| `GET /api/media?include=users` | `users`, `users_count` |
| `GET /api/media?include=creator` | `creator` |
| `GET /api/media/{id}` | `users`, `users_count`, `creator` |
| `GET /api/users` | `media_count` |
| `GET /api/users/{id}` | `media`, `media_count` |
| `GET /api/users/{id}/collection` | `added_at` |

Operasi tulis menambahkan `message` di luar `data` lewat `additional()` (`MediaController`,
`UserCollectionController`). Tanggal memakai ISO 8601, `metadata` kosong tetap menjadi `{}`,
dan `cover_url` bernilai `null` bila belum ada cover.

---

## 5. Custom Action Attach/Detach + Pengujian Postman

### Endpoint koleksi

| Aksi | Route | Akses | Implementasi | Sukses |
| --- | --- | --- | --- | --- |
| Baca koleksi | `GET /api/users/{user}/collection` | Publik | `UserCollectionController::index` | `200` |
| Attach | `POST /api/users/{user}/collection` | Bearer + self | `UserCollectionController::store` | `201` |
| Detach | `DELETE /api/users/{user}/collection/{media}` | Bearer + self | `UserCollectionController::destroy` | `200` |

Aturan pada `store`:

- Duplikat koleksi → `422`, dijaga juga unique index database.
- Media premium + pengguna Gratis → `403`.
- `media_id` tidak valid → `422` dari Form Request.
- Bukan pemilik koleksi → `403` dari `authorize()` Form Request.
- Berhasil → `attach()` + response `201`.

Pada `destroy`, `detach()` mengembalikan jumlah baris; jika `0` → `404`, jika berhasil → `200`.
Pemilik koleksi diperiksa lebih dulu (403).

### Postman

File: `postman/FlipPlay.postman_collection.json` (**79 request**) dan
`postman/FlipPlay.local.postman_environment.json`.

1. Import kedua file, pilih environment **FlipPlay - Local**.
2. Jalankan `php artisan migrate:fresh --seed`, `php artisan storage:link`, lalu
   `php artisan serve`.
3. Jalankan **Collection Runner** berurutan dari `00 - Info` sampai `07 - CORS`.

| Folder | Request | Skenario | Status |
| --- | --- | --- | --- |
| `00 - Info` | 2 | Info API + seed lookup `publicMediaId`/`premiumMediaId` | `200` |
| `01 - Authentication` | 17 | Register, role creator diabaikan, validasi, login, me, tanpa/invalid token, logout + revoke | `200`/`201`/`401`/`422` |
| `02 - Role Access` | 6 | Guest 401, user biasa 403 untuk tambah/update/hapus | `401`, `403` |
| `03 - Creator Studio` | 12 | List, create, validasi, detail, update, creator lain 403, 404, hapus | `200`/`201`/`403`/`404`/`422` |
| `04 - Upload Cover` | 14 | Upload valid + URL publik, tipe/ukuran/no-file 422, role salah 401/403, 404, hapus | `200`/`401`/`403`/`404`/`422` |
| `05 - Koleksi Pengguna` | 13 | Guest 401, attach, duplikat, premium Gratis/Plus, kepemilikan 403, detach, cleanup | `200`/`201`/`401`/`403`/`404`/`422` |
| `06 - Public Catalog` | 11 | Daftar/detail pengguna, 404, daftar/search/filter, filter 422, detail media | `200`/`404`/`422` |
| `07 - CORS` | 4 | Preflight dan header CORS untuk origin diizinkan/ditolak | `204`, `200` |

### Test otomatis

| Berkas | Cakupan |
| --- | --- |
| `tests/Feature/Api/AuthApiTest.php` | register role user + role request diabaikan, login/me/logout, token invalid/expired/tampered, revoke |
| `tests/Feature/Api/CreatorStudioApiTest.php` | role 401/403, create + ownership, update/hapus milik sendiri, validasi |
| `tests/Feature/Api/MediaUploadApiTest.php` | upload valid, URL publik, tipe/MIME/ukuran/no-file 422, ganti/hapus cover |
| `tests/Feature/Api/CorsTest.php` | preflight origin diizinkan/ditolak, header CORS |
| `tests/Feature/Api/MediaApiTest.php` | index, paginasi, filter, `creator_id`/`include`, show, 404 |
| `tests/Feature/Api/UserApiTest.php` | daftar/detail user, `media_count`, role, password tidak terekspos |
| `tests/Feature/Api/UserCollectionApiTest.php` | koleksi publik, auth/self-ownership, attach, duplikat `422`, premium `403`, detach `404` |

```bash
php artisan test
php artisan test --filter=AuthApiTest
php artisan test --filter=CreatorStudioApiTest
php artisan test --filter=MediaUploadApiTest
```

---

## Verifikasi Cepat

```bash
php artisan route:list --path=api   # 17 route
php artisan migrate:fresh --seed
php artisan storage:link
php artisan test                    # 70 test
```

| Status | Dipakai untuk |
| --- | --- |
| `200` | login, me, logout, index/show/update/destroy media, upload/hapus cover, koleksi |
| `201` | register, store media, attach koleksi |
| `204` | preflight CORS |
| `401` | tanpa token, token invalid/expired/revoked, kredensial salah |
| `403` | role tidak cocok, bukan pemilik konten/koleksi, media premium untuk Gratis |
| `404` | model/route tidak ada, cover/koleksi tidak ada |
| `422` | validasi gagal, duplikat judul/koleksi, `include` invalid |
