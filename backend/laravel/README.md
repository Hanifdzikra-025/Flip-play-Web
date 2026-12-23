<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## FlipPlay REST API

Backend API untuk katalog media dan koleksi pengguna. Database pengembangan lokal menggunakan MySQL Laragon pada schema `modul-5`. Database lama `codelab4_web` tidak digunakan atau diubah.

Atur koneksi database lokal di `.env` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=modul-5`, dan kredensial MySQL Laragon). Dari folder `backend\laravel`, jalankan:

```powershell
php artisan migrate --seed
php artisan db:seed --class=CreatorSeeder
php artisan serve
```

Server tersedia di `http://127.0.0.1:8000`. Jalankan `php artisan route:list --path=api` untuk daftar route.
Seeder demo membuat pengguna `dina@flipplay.test` dan `arga@flipplay.test`, beberapa media contoh, dan akun creator dari `FLIPPLAY_CREATOR_EMAIL` serta `FLIPPLAY_CREATOR_PASSWORD` di `.env`.

| Method | URL | Kegunaan |
| --- | --- | --- |
| GET | `/api/media?search=fri` | Daftar media atau cari judul |
| POST | `/api/media` | Tambah media |
| GET | `/api/media/{id}` | Detail media dan pengguna di koleksinya |
| PUT/PATCH | `/api/media/{id}` | Ubah media |
| DELETE | `/api/media/{id}` | Hapus media |
| GET | `/api/users` | Daftar pengguna |
| GET | `/api/users/{id}` | Detail pengguna beserta koleksinya |
| GET | `/api/users/{id}/collection` | Lihat koleksi pengguna |
| POST | `/api/users/{id}/collection` | Tambah media ke koleksi |
| DELETE | `/api/users/{id}/collection/{mediaId}` | Hapus media dari koleksi |

### Creator Studio

Creator Studio menyediakan CRUD media khusus akun ber-role `creator`. Semua request harus memakai JWT Bearer token creator. Endpoint katalog `/api/media` untuk melihat daftar dan detail media tetap publik.

| Method | URL | Kegunaan |
| --- | --- | --- |
| GET | `/api/creator/studio/media` | Daftar media di Creator Studio |
| POST | `/api/creator/studio/media` | Tambah media |
| GET | `/api/creator/studio/media/{id}` | Detail media |
| PUT/PATCH | `/api/creator/studio/media/{id}` | Ubah media |
| DELETE | `/api/creator/studio/media/{id}` | Hapus media |

Unggah thumbnail memakai field `thumbnail` bertipe file pada `multipart/form-data`. Format yang diterima adalah JPG, JPEG, PNG, atau WEBP, maksimal 10 MB. File disimpan di `storage/app/public/thumbnails`; respons menyertakan `thumbnail_path` dan `thumbnail_url`. Jika mengunggah file saat update melalui Postman, gunakan method `POST` dengan field form-data `_method` bernilai `PATCH`.

### Autentikasi JWT

Daftarkan akun dengan `name`, `email`, `password`, dan `password_confirmation` melalui `POST /api/auth/register`. Respons sukses berstatus `201` berisi `message` dan `user`. Gunakan `POST /api/auth/login` dengan `email` dan `password` untuk memperoleh `token`. Kirim token itu sebagai header `Authorization: Bearer <token>` untuk endpoint berikut:

| Method | URL | Kegunaan |
| --- | --- | --- |
| POST | `/api/auth/register` | Daftar akun dan memperoleh token |
| POST | `/api/auth/login` | Login dan memperoleh token |
| GET | `/api/auth/me` | Melihat akun dari token aktif |
| POST | `/api/auth/logout` | Logout dan mencabut token aktif |

Login sukses mengembalikan `message`, `user`, dan `token`; `/api/auth/me` mengembalikan `user`; logout mengembalikan `{"message":"Successfully logged out"}`. Setelah mengatur `JWT_SECRET` di `.env` dengan menjalankan `php artisan jwt:secret`, token yang sudah di-logout tidak dapat digunakan kembali.

Contoh body tambah media:

```json
{
  "title": "Frieren",
  "type": "anime",
  "genre": "Fantasy",
  "year": 2023,
  "episodes": 28
}
```

Contoh body tambah media ke koleksi:

```json
{
  "media_id": 1
}
```

Input tidak valid, judul duplikat, dan media yang sudah ada di koleksi yang sama menghasilkan status `422`. Penghapusan berhasil menghasilkan `204`.
Jalankan pengujian dengan `php artisan test`.
