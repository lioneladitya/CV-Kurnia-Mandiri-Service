# Panduan Deploy Online Gratis (UAT / Testing CV. KURNIA MANDIRI SERVICE)

Konfigurasi di repository ini sudah disiapkan untuk menjalankan aplikasi **Laravel 12 + PostgreSQL + Livewire 4 + DomPDF** secara gratis 24 jam menggunakan **Render.com** (Web Service Docker) dan **Neon.tech** atau **Supabase** (Database PostgreSQL gratis permanen).

---

## 1. Upload Project ke GitHub

Jalankan perintah berikut di folder project (`d:\PEKERJAAN`), ganti `<URL_REPO_GITHUB>` dengan repository GitHub Anda (boleh private atau public):

```powershell
git init
git add .
git commit -m "Siapkan aplikasi KMS dan konfigurasi deploy Render"
git branch -M main
git remote add origin <URL_REPO_GITHUB>
git push -u origin main
```

---

## 2. Buat Database PostgreSQL Gratis di Neon.tech

> Neon.tech dipilih untuk tahap UAT karena tier gratisnya **permanen** (berbeda dengan PostgreSQL gratis Render yang otomatis kedaluwarsa setelah 30 hari).

1. Daftar / login gratis di https://neon.tech.
2. Buat project baru (pilih region terdekat, misalnya `AWS Singapore` agar respons dari Indonesia lebih cepat).
3. Salin **Connection String** PostgreSQL (formatnya seperti `postgresql://user:password@ep-xxx.ap-southeast-1.aws.neon.tech/neondb?sslmode=require`).

*(Alternatif lain: bisa juga memakai PostgreSQL gratis dari https://supabase.com dengan menyalin URI Session Pooler / Direct Connection string.)*

---

## 3. Generate `APP_KEY`

Jalankan perintah ini di terminal laptop Anda untuk membuat kunci enkripsi baru (jangan memakai key dari `.env` lokal):

```powershell
php artisan key:generate --show
```

Salin hasil string `base64:...` tersebut.

---

## 4. Deploy ke Render.com (Gratis)

1. Daftar / login ke https://dashboard.render.com menggunakan akun GitHub Anda.
2. Klik **New +** -> **Blueprint** (atau **Web Service** dan pilih repository GitHub Anda).
3. Jika memakai **Blueprint**, Render otomatis membaca file `render.yaml` dan meminta pengisian 3 Environment Variables wajib:
   - `APP_KEY`: tempel hasil `base64:...` dari Langkah 3.
   - `APP_URL`: isi dengan URL service Render Anda nanti (misalnya `https://kurnia-mandiri-service.onrender.com`).
   - `DB_URL`: tempel Connection String PostgreSQL dari Neon.tech.
4. Klik **Apply** / **Create Web Service** dan tunggu proses build Docker selesai (~4 sampai 7 menit pada build pertama).
5. Saat container menyala pertama kali, `docker/entrypoint.sh` otomatis menjalankan:
   - `php artisan migrate --force`
   - `php artisan db:seed --force` (hanya berjalan 1 kali saat tabel `users` masih kosong, mengisi data awal bengkel & Landing Page).

---

## 5. Akun Login Awal & Pengamanan Sebelum Dibagikan ke Klien

Setelah deploy selesai dan healthcheck `/up` hijau, buka URL aplikasi Anda (`https://<nama-service>.onrender.com`):

- **Landing Page Publik:** `/`
- **Portal Login Admin:** `/login`
- **Akun Default Hasil Seeder:**
  - Administrator: `admin@kurniamandiri.co.id` / kata sandi: `password`
  - Service Advisor: `sa@kurniamandiri.co.id` / kata sandi: `password`

**Penting:** Sebelum membagikan link ke pihak CV. KURNIA MANDIRI SERVICE untuk UAT, segera masuk ke menu **Manajemen User** (`/admin/users`) dan ganti kata sandi default kedua akun tersebut atau buat akun khusus penguji.

---

## Catatan Batasan Free Tier Render

1. **Cold Start:** Service gratis Render masuk mode tidur jika tidak ada pengunjung selama 15 menit. Akses pertama setelah tidur membutuhkan ~30 sampai 50 detik untuk menyala kembali, lalu berjalan cepat seperti biasa.
2. **Storage Ephemeral:** File gambar/lampiran baru yang diunggah ke CMS atau WO tersimpan di disk container sementara (bisa ter-reset saat redeploy/restart container). Gambar bawaan landing page (`/images/landing/*.jpg`) dan logo (`/images/kms-logo.png`) aman karena ikut terpaket di dalam image Docker.
