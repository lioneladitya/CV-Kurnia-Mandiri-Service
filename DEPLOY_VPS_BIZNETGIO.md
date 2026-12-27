# Panduan Deploy ke VPS Biznet Gio (Ubuntu 24.04) + Domain Hostinger

Panduan ini memakai Docker Compose ([docker-compose.prod.yml](docker-compose.prod.yml)) yang menjalankan 3 container:
1. **`app`** - Aplikasi Laravel 12 + PHP 8.3 + GD + DomPDF + Vite build.
2. **`db`** - PostgreSQL 16 dengan penyimpanan permanen (`kms_pgdata`).
3. **`caddy`** - Reverse proxy dengan **SSL HTTPS Let's Encrypt otomatis** (dan redirect `www` ke domain utama).

---

## Langkah 1: Push Perubahan Terbaru ke GitHub (dari Laptop)

Pastikan semua file terbaru (termasuk kit deploy VPS ini) sudah masuk ke GitHub:

```powershell
git add -A
git commit -m "Tambah konfigurasi Docker Compose & Caddy untuk VPS Biznet Gio"
git push -u origin main
```

---

## Langkah 2: Buka Port di Firewall / Security Group Biznet Gio

Di dashboard VPS **Biznet Gio** -> menu **Security Group / Firewall**, pastikan 3 port Inbound berikut **diizinkan (Allow)**:
- **TCP `22`** (SSH)
- **TCP `80`** (HTTP / verifikasi SSL Let's Encrypt)
- **TCP `443`** (HTTPS)

Catat **IP Public (IPv4)** VPS Anda.

---

## Langkah 3: Arahkan Domain Hostinger ke VPS Biznet Gio

1. Login ke **hPanel Hostinger** -> **Domains** -> pilih domain Anda -> **DNS / Nameservers** -> **DNS records**.
2. Hapus record `A` bawaan yang mengarah ke parkir Hostinger, lalu tambahkan **2 A Record**:

| Type | Name | Points to | TTL |
| :--- | :--- | :--- | :--- |
| `A` | `@` | `<IP_PUBLIC_VPS_BIZNETGIO>` | `300` |
| `A` | `www` | `<IP_PUBLIC_VPS_BIZNETGIO>` | `300` |

3. Cek propagasi DNS dari PowerShell laptop:
   ```powershell
   nslookup domainanda.com
   ```
   Pastikan alamat yang muncul sudah sama dengan **IP Public VPS Biznet Gio** sebelum menjalankan deploy agar SSL langsung terbit.

---

## Langkah 4: Login SSH & Install Docker di VPS

Dari PowerShell laptop, masuk ke VPS (ganti `<USERNAME>` dan `<IP_PUBLIC_VPS>`):

```powershell
ssh <USERNAME>@<IP_PUBLIC_VPS>
```

Jalankan perintah berikut di dalam VPS:

```bash
sudo apt update && sudo apt upgrade -y
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
sudo apt install -y git ufw
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 443/udp
sudo ufw --force enable
```

Keluar SSH lalu login lagi agar izin grup `docker` aktif:

```bash
exit
```

---

## Langkah 5: Clone Project & Isi `.env.prod`

Masuk kembali ke VPS, lalu jalankan:

```bash
sudo mkdir -p /opt/kms
sudo chown -R $USER:$USER /opt/kms
git clone https://github.com/lioneladitya/CV-Kurnia-Mandiri-Service.git /opt/kms
cd /opt/kms
cp .env.prod.example .env.prod
```

*(Jika repository GitHub Anda bersifat **Private**, saat `git clone` masukkan Username `lioneladitya` dan Personal Access Token `ghp_...`.)*

Buat `APP_KEY` dan password database kuat:

```bash
echo "base64:$(openssl rand -base64 32)"
openssl rand -hex 20
```

Buka `.env.prod` untuk diisi:

```bash
nano .env.prod
```

Ubah 4 baris berikut:
- `DOMAIN=domainanda.com` *(tanpa `https://` dan tanpa `www`)*
- `APP_URL=https://domainanda.com`
- `APP_KEY=base64:...` *(hasil perintah di atas)*
- `DB_PASSWORD=...` *(hasil perintah `openssl rand -hex 20`)*

Simpan di nano: tekan `Ctrl+O`, `Enter`, lalu `Ctrl+X`.

---

## Langkah 6: Jalankan Deploy Pertama

```bash
chmod +x docker/deploy-vps.sh docker/backup-db.sh
bash docker/deploy-vps.sh
```

Build pertama membutuhkan waktu sekitar **3 sampai 6 menit**. Setelah selesai, Docker otomatis menjalankan:
- Migrasi PostgreSQL
- Seeding data awal (karena tabel `users` masih kosong)
- Penerbitan sertifikat SSL HTTPS gratis dari Caddy

Pantau log jika perlu:

```bash
docker compose --env-file .env.prod -f docker-compose.prod.yml logs -f app caddy
```

Tekan `Ctrl+C` untuk keluar dari tampilan log.

---

## Langkah 7: Wajib Setelah Website Live

1. Buka `https://domainanda.com` (Landing Page) dan `https://domainanda.com/login` (Admin Panel).
2. Login dengan akun awal hasil seeder:
   - Administrator: `admin@kurniamandiri.co.id` / password: `password`
   - Service Advisor: `sa@kurniamandiri.co.id` / password: `password`
3. Segera buka menu **Manajemen User** (`/admin/users`) lalu **ganti password default** semua akun.
4. Aktifkan **backup database harian otomatis** (pukul 02:00 setiap hari, simpan 14 hari terakhir):
   ```bash
   (crontab -l 2>/dev/null; echo "0 2 * * * /bin/bash /opt/kms/docker/backup-db.sh >> /opt/kms/backups/cron.log 2>&1") | crontab -
   ```

---

## Cara Update Aplikasi di Masa Depan

Setiap kali ada perubahan baru yang sudah di-push ke GitHub, cukup SSH ke VPS lalu jalankan:

```bash
cd /opt/kms
bash docker/deploy-vps.sh
```

Data database PostgreSQL dan file upload gambar di `storage/app/public` tetap aman karena disimpan di volume Docker permanen (`kms_pgdata` dan `kms_storage`).
