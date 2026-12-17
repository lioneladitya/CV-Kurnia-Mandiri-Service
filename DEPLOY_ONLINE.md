# Panduan Deploy Online 100% Gratis Tanpa Kartu Visa (Hugging Face Spaces + Neon.tech)

Konfigurasi di repository ini sudah disesuaikan (`Dockerfile` non-root UID 1000, port `7860`, HTTPS reverse-proxy, dan PostgreSQL SSL) untuk berjalan gratis 24 jam tanpa kartu kredit/Visa menggunakan **Hugging Face Spaces** dan database **Neon.tech** yang sudah Anda buat.

---

## 1. Pastikan Database Neon.tech & `APP_KEY` Sudah Siap

1. Di dashboard **Neon.tech** project Anda (`kms-workshop`), klik tombol hijau **`Connect`** -> salin **Connection String** (`postgresql://...`).
2. Di PowerShell (`D:\PEKERJAAN`), jalankan perintah berikut untuk membuat `APP_KEY` baru:
   ```powershell
   php artisan key:generate --show
   ```
   Salin hasil `base64:...`.

---

## 2. Buat Space Gratis di Hugging Face (Tanpa Kartu Visa)

1. Daftar / login gratis di https://huggingface.co.
2. Buka https://huggingface.co/new-space dan isi:
   - **Space name:** misalnya `kurnia-mandiri-service`
   - **License:** bebas (misal `mit`)
   - **Select the Space SDK:** pilih **`Docker`** -> pilih template **`Blank`**
   - **Space hardware:** pilih **`CPU basic (Free - 2 vCPU, 16 GB RAM)`**
   - **Visibility:** pilih **`Public`** agar link `*.hf.space` bisa langsung dibuka pihak CV. KURNIA MANDIRI SERVICE tanpa login Hugging Face.
3. Klik **Create Space**.

---

## 3. Isi 2 Secrets di Pengaturan Space

Masuk ke tab **Settings** di Space yang baru dibuat -> scroll ke bagian **Variables and secrets** -> klik **New secret** sebanyak 2 kali:

1. **`DB_URL`** -> tempel Connection String `postgresql://...` dari Neon.tech.
2. **`APP_KEY`** -> tempel string `base64:...` dari Langkah 1.

*(Seluruh environment produksi lain seperti `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, dan auto-migrate + auto-seed sudah diatur otomatis oleh `docker/entrypoint.sh`.)*

---

## 4. Upload Kode ke Hugging Face Space

1. Buat Access Token berizin tulis di https://huggingface.co/settings/tokens:
   - Klik **Create new token** -> pilih tab **Write** (atau Fine-grained dengan izin write repository) -> beri nama bebas -> salin token (`hf_...`).
2. Jalankan perintah berikut di PowerShell (`D:\PEKERJAAN`), ganti `<USERNAME_HF>`, `<TOKEN_HF>`, dan `<NAMA_SPACE>`:

```powershell
git push https://<USERNAME_HF>:<TOKEN_HF>@huggingface.co/spaces/<USERNAME_HF>/<NAMA_SPACE> main
```

3. Kembali ke halaman Space Anda dan buka tab **Logs** untuk memantau proses build Docker (~4 sampai 6 menit pada kali pertama).

---

## 5. Buka Link Aplikasi Online & Ganti Password Default

Gunakan link langsung **full-screen** (bukan tampilan iframe di halaman huggingface.co) saat mengirim ke klien:

`https://<USERNAME_HF>-<NAMA_SPACE>.hf.space`

- **Landing Page Publik:** `/`
- **Login Admin:** `/login`
- **Akun Awal Hasil Seeder:**
  - Administrator: `admin@kurniamandiri.co.id` / kata sandi: `password`
  - Service Advisor: `sa@kurniamandiri.co.id` / kata sandi: `password`

**Penting:** Segera login sebagai Administrator, buka menu **Manajemen User** (`/admin/users`), lalu ganti kata sandi default sebelum link dibagikan ke pihak CV. KURNIA MANDIRI SERVICE.
