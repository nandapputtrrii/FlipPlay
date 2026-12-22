# FlipPlay

REST API Laravel 12 (JWT, role, Creator Studio, upload, CORS) dan frontend Vite.

## Menjalankan
Butuh PHP 8.4.1+, Composer, Node.js 18+.

Backend:
```bash
composer install
cp .env.example .env
php artisan key:generate
# isi JWT_SECRET di .env (string acak minimal 32 karakter)
# buat file kosong database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```
Frontend (terminal kedua):
```bash
cd frontend
cp .env.example .env
npm install
npm run dev   # http://localhost:5173
```

Akun demo (password `password123`): `ani@flipplay.test` (user), `creator@flipplay.test` (creator).

## Endpoint
| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/api/register` | Tidak | - | Daftar (role user) |
| POST | `/api/login` | Tidak | - | Login, dapat token |
| GET | `/api/media` | Tidak | - | Katalog (search, type, genre, per_page) |
| GET | `/api/media/{media}` | Tidak | - | Detail media |
| GET | `/api/me` | Ya | semua | Profil sendiri |
| GET | `/api/users` | Ya | semua | Daftar pengguna |
| GET | `/api/users/{user}` | Ya | semua | Detail pengguna |
| GET | `/api/users/{user}/collection` | Ya | pemilik | Lihat koleksi |
| POST | `/api/users/{user}/collection` | Ya | pemilik | Tambah ke koleksi |
| DELETE | `/api/users/{user}/collection/{media}` | Ya | pemilik | Hapus dari koleksi |
| GET | `/api/creator/media` | Ya | creator | Konten milik sendiri |
| POST | `/api/creator/media` | Ya | creator | Tambah konten (form-data) |
| GET | `/api/creator/media/{media}` | Ya | creator (pemilik) | Detail konten |
| PATCH | `/api/creator/media/{media}` | Ya | creator (pemilik) | Ubah konten |
| POST | `/api/creator/media/{media}/poster` | Ya | creator (pemilik) | Unggah cover (form-data) |
| DELETE | `/api/creator/media/{media}/poster` | Ya | creator (pemilik) | Hapus cover |
| DELETE | `/api/creator/media/{media}` | Ya | creator (pemilik) | Hapus konten |
| POST | `/api/logout` | Ya | semua | Cabut token |

Protected route memakai header `Authorization: Bearer <token>`. Error validasi: 422 (`message`, `errors`).

## Postman
Impor `postman/FlipPlay.postman_collection.json`, lalu jalankan Login (token tersimpan otomatis).

## Deployment (opsional)
- Backend: set `APP_URL`, `JWT_SECRET`, `CORS_ALLOWED_ORIGINS=https://domain-frontend`. Pakai penyimpanan persisten untuk database dan `storage/`. Di balik proxy HTTPS, tambahkan `$middleware->trustProxies(at: '*');` di `bootstrap/app.php`.
- Frontend: root `frontend`, build `npm run build`, output `dist`, env `VITE_API_URL=https://domain-backend/api`.
