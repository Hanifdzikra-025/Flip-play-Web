# FlipPlay — Platform Katalog Hiburan

FlipPlay adalah aplikasi katalog hiburan dengan frontend HTML, CSS, dan JavaScript serta backend REST API Laravel. Pengguna dapat menjelajahi katalog anime, drama, manga, dan light novel. Creator dapat mengelola konten melalui Creator Studio.

## Teknologi

- **Frontend:** HTML, CSS, JavaScript, Tailwind CSS
- **Backend:** PHP 8.2+, Laravel 12, JWT Authentication
- **Database:** MySQL
- **Pengujian API:** PHPUnit dan Postman

## Fitur

- Katalog media dengan pencarian berdasarkan judul
- Filter kategori di halaman frontend
- Registrasi, login, dan autentikasi menggunakan JWT
- Koleksi media pengguna melalui API
- Creator Studio untuk menambah, mengubah, dan menghapus media
- Upload thumbnail untuk media (JPG, JPEG, PNG, atau WEBP; maksimal 10 MB)
- Halaman The Vibe Grid untuk menemukan anime

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- MySQL
- VS Code dengan ekstensi Live Server atau web server statis lain
- Node.js dan npm hanya jika diperlukan untuk proses pengembangan aset frontend

## Instalasi dan Menjalankan Project

### 1. Menyiapkan backend

Buka terminal di folder project, lalu masuk ke folder Laravel:

```powershell
cd backend\laravel
```

Buat file `.env` dari template jika belum ada:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Buat database MySQL untuk project, lalu sesuaikan konfigurasi database di `.env`. Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=modul-5
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nama database, username, dan password dengan instalasi MySQL masing-masing. Jangan commit file `.env` atau membagikan kredensial pribadi.

Pasang dependency, buat key lokal, jalankan migrasi dan data awal, lalu buat symlink storage:

```powershell
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
```

Untuk membuat akun creator, isi `FLIPPLAY_CREATOR_EMAIL` dan `FLIPPLAY_CREATOR_PASSWORD` di `.env`. Password harus minimal 8 karakter. Setelah itu jalankan:

```powershell
php artisan db:seed --class=CreatorSeeder
```

Jalankan server backend:

```powershell
php artisan serve
```

API akan tersedia di `http://127.0.0.1:8000/api`.

### 2. Menjalankan frontend

Di VS Code, buka folder project lalu jalankan Live Server dari `Frontend/index.html`. Dengan port default Live Server, frontend tersedia di `http://127.0.0.1:5500/Frontend/index.html`.

Alamat backend dikonfigurasi di [`Frontend/config.js`](./Frontend/config.js). Nilai default-nya adalah `http://127.0.0.1:8000/api`. Jika alamat atau port backend berubah, sesuaikan `apiBaseUrl`.

Pastikan `FRONTEND_URL` di `.env` backend sesuai dengan origin Live Server. Untuk port default, gunakan `FRONTEND_URL=http://127.0.0.1:5500`. Jika mengubah konfigurasi setelah Laravel berjalan, jalankan:

```powershell
php artisan config:clear
```

## Akun Lokal untuk Pengujian

Perintah `php artisan migrate --seed` membuat akun pengguna berikut:

| Role | Email | Password |
| --- | --- | --- |
| User | `dina@flipplay.test` | `password` |
| User | `arga@flipplay.test` | `password` |

Akun creator menggunakan email dan password dari `FLIPPLAY_CREATOR_EMAIL` dan `FLIPPLAY_CREATOR_PASSWORD` yang diatur di `.env` sebelum menjalankan `CreatorSeeder`.

Akun tersebut hanya untuk pengembangan lokal. Jangan gunakan kredensial contoh untuk lingkungan produksi.

## Halaman Frontend

- `Frontend/index.html` — halaman utama dan katalog
- `Frontend/category.html` — katalog berdasarkan kategori
- `Frontend/auth.html` — registrasi dan login
- `Frontend/studio.html` — Creator Studio
- `Frontend/api.html` — halaman The Vibe Grid

File frontend menggunakan path relatif. Pertahankan file CSS, JavaScript, dan folder `Frontend/images/` bersama halaman HTML-nya.

## Dokumentasi API

Base URL API: `http://127.0.0.1:8000/api`

Endpoint yang memerlukan autentikasi menggunakan header berikut:

```http
Authorization: Bearer <token>
```

| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| POST | `/auth/register` | Publik | Membuat akun user |
| POST | `/auth/login` | Publik | Login dan mendapatkan JWT |
| GET | `/auth/me` | Login | Mendapatkan profil akun aktif |
| POST | `/auth/logout` | Login | Logout dan membatalkan JWT |
| GET | `/media` | Publik | Daftar media; mendukung query `search` |
| GET | `/media/{id}` | Publik | Detail media |
| GET | `/creator/studio/media` | Creator | Daftar media di Creator Studio |
| POST | `/creator/studio/media` | Creator | Membuat media |
| GET | `/creator/studio/media/{id}` | Creator | Detail media di Creator Studio |
| PUT/PATCH | `/creator/studio/media/{id}` | Creator | Memperbarui media |
| DELETE | `/creator/studio/media/{id}` | Creator | Menghapus media |
| GET | `/users` | Login | Daftar pengguna |
| GET | `/users/{id}` | Login | Detail pengguna dan koleksinya |
| GET | `/users/{id}/collection` | Login | Melihat koleksi pengguna |
| POST | `/users/{id}/collection` | Login | Menambahkan media memakai `media_id` |
| DELETE | `/users/{id}/collection/{mediaId}` | Login | Menghapus media dari koleksi |

Pendaftaran membuat akun dengan role user. Endpoint pengelolaan media Creator Studio hanya dapat digunakan oleh akun creator. Validasi gagal mengembalikan HTTP `422`; autentikasi yang gagal mengembalikan HTTP `401`.

Lihat [`API.md`](./API.md) untuk detail field, validasi, dan contoh request. Koleksi Postman tersedia di [`postman/FlipPlay.postman_collection.json`](./postman/FlipPlay.postman_collection.json).

## Pengujian

Jalankan pengujian backend dari folder `backend\laravel`:

```powershell
php artisan test
```

Untuk mencoba API dengan Postman:

1. Jalankan backend.
2. Import `postman/FlipPlay.postman_collection.json`.
3. Login untuk mendapatkan JWT.
4. Isi variable `token` pada koleksi untuk mencoba endpoint yang memerlukan autentikasi.

## Struktur Folder

```text
.
├── API.md
├── Frontend/
│   ├── images/
│   ├── index.html
│   ├── auth.html
│   ├── category.html
│   ├── studio.html
│   └── api.html
├── backend/
│   └── laravel/
└── postman/
    └── FlipPlay.postman_collection.json
```