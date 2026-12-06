# Sistem Informasi Laboratorium Praktikum (UTM)

Aplikasi Laravel 13 + MySQL untuk pengelolaan praktikum: presensi, tugas, penilaian, evaluasi, laporan kendala fasilitas, dan rekap.
Empat role: **Mahasiswa**, **Asisten**, **Dosen**, **Laboran**. Seluruh 31 frame Figma memiliki halaman yang berfungsi.

## Kebutuhan
- **PHP 8.4** (wajib: `composer.lock` memakai Symfony 8) dengan ekstensi `pdo_mysql`, `mbstring`, `xml`, `zip`, `fileinfo`
- Composer 2, Node.js 20+ dan npm
- MySQL 8 / MariaDB 10.6+

## Instalasi
```bash
composer install
cp .env.example .env
php artisan key:generate

# Buat database (sekali saja)
mysql -u root -p -e "CREATE DATABASE capstone_praktikum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Sesuaikan DB_USERNAME / DB_PASSWORD di .env, lalu:
php artisan migrate --seed          # skema + data awal
php artisan storage:link            # opsional
npm install && npm run build        # untuk pengembangan: npm run dev
php artisan serve                   # http://localhost:8000
```
Alternatif memuat dump siap pakai: `mysql -u root -p capstone_praktikum < database/lab_praktikum.sql`.

## Akun uji (password: `password`)
| Role | Username (NIM/NIP/ID) | Email |
|---|---|---|
| Dosen | `198204122008122001` | demo.dosen@lab.test |
| Laboran | `LAB-001` | demo.laboran@lab.test |

Untuk role Asisten dan Mahasiswa perlu di tambahkan manual di dalam web

Tombol "coba sebagai" di halaman login aktif bila `LAB_DEMO_LOGIN=true`. **Setel `false` dan hapus akun seed di produksi.**
Praktikan yang dibuat asisten memiliki password awal = NIM-nya.

## Pengujian
```bash
php artisan test        # 53 tes, memakai SQLite in-memory (tidak menyentuh database MySQL)
```

## Dokumentasi
Lihat `DOKUMENTASI.md` (arsitektur, hak akses, aturan bisnis & asumsi, struktur database, hasil pengujian, keterbatasan).
