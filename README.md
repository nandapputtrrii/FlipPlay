cd ~/Herd/flipplay-api
cat > README.md << 'EOF'
# FlipPlay

Aplikasi katalog anime dan manga: REST API Laravel 12 (JWT, role, Creator Studio, upload, CORS) dengan frontend Vite.

## Link Production
- Frontend: https://flip-play-mocha.vercel.app
- Backend: https://flipplay-production-089bcf40.up.railway.app/api

## Fitur
- Register, login, logout dengan JWT
- Creator Studio khusus role creator (tambah, hapus, unggah cover)
- Katalog dengan pencarian, filter, banner unggulan, dan halaman detail
- Koleksi pribadi
- Loading state dan pesan error

## Akun Demo
| Email | Password | Role |
|---|---|---|
| ani@flipplay.test | password123 | user |
| creator@flipplay.test | password123 | creator |

## Menjalankan di Lokal
Butuh PHP 8.4.1+, Composer, Node.js 18+.

Backend:
```bash
composer install
cp .env.example .env
php artisan key:generate
# isi JWT_SECRET di .env (string acak minimal 32 karakter)
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Frontend (terminal kedua):
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

## Dokumentasi Endpoint
| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | /api/register | Tidak | - | Daftar |
| POST | /api/login | Tidak | - | Login |
| GET | /api/media | Tidak | - | Katalog (search, type, genre) |
| GET | /api/media/{media} | Tidak | - | Detail media |
| GET | /api/me | Ya | semua | Profil sendiri |
| GET | /api/users | Ya | semua | Daftar pengguna |
| GET | /api/users/{user} | Ya | semua | Detail pengguna |
| GET | /api/users/{user}/collection | Ya | pemilik | Lihat koleksi |
| POST | /api/users/{user}/collection | Ya | pemilik | Tambah ke koleksi |
| DELETE | /api/users/{user}/collection/{media} | Ya | pemilik | Hapus dari koleksi |
| GET | /api/creator/media | Ya | creator | Konten sendiri |
| POST | /api/creator/media | Ya | creator | Tambah konten |
| GET | /api/creator/media/{media} | Ya | creator (pemilik) | Detail konten |
| PATCH | /api/creator/media/{media} | Ya | creator (pemilik) | Ubah konten |
| POST | /api/creator/media/{media}/poster | Ya | creator (pemilik) | Unggah cover |
| DELETE | /api/creator/media/{media}/poster | Ya | creator (pemilik) | Hapus cover |
| DELETE | /api/creator/media/{media} | Ya | creator (pemilik) | Hapus konten |
| POST | /api/logout | Ya | semua | Logout |

Protected route memakai header `Authorization: Bearer <token>`.

## Postman
Impor `postman/FlipPlay.postman_collection.json`, lalu jalankan Login. Untuk production, ubah variabel `baseUrl`.

## Deployment
- Backend (Railway): volume di `/app/storage`; variabel `APP_KEY`, `JWT_SECRET`, `DB_CONNECTION`, `DB_DATABASE`, `CORS_ALLOWED_ORIGINS`.
- Frontend (Vercel): root directory `frontend`, variabel `VITE_API_URL`.
EOF
git add README.md postman/FlipPlay.postman_collection.json
git commit -m "Perbarui README dan Postman"
git push
