# Telkomplain (Peduli Kampus)

## Kontributor

| No | Nama | NIM | Kelas |
| :--- | :--- | :--- | :--- |
| 1 | Faiz Agit Zahiri | 103072400123 | IF 04-04 |
| 2 | Rizky Yusuf Maulana | 103072400054 | IF 04-04 |
| 3 | Naufal Luthfi Muzakki | 103072400137 | IF 04-04 |
| 4 | Nur Ro'yul Amin | 103072400159 | IF 04-04 |

Repository tugas mata kuliah **Implementasi dan Perancangan Perangkat Lunak (IPPL)**.

Telkomplain adalah aplikasi web pengaduan dan layanan kampus berbasis **Laravel 13** yang membantu mahasiswa melaporkan kendala fasilitas, teknologi informasi, kebersihan, keamanan, akademik, maupun kasus khusus secara terstruktur dan transparan.

## Fitur Utama

- **Feed Transparansi Publik (`/feed`)**: Daftar laporan kampus yang dapat dipantau publik (dengan perlindungan privasi untuk laporan anonim).
- **Portal Mahasiswa (`role: user`)**: Pengajuan tiket pengaduan beserta lokasi/layanan, unggah bukti, rekomendasi kategori otomatis berbasis IndoBERT, komentar, notifikasi, serta penilaian (rating) layanan.
- **Portal Petugas (`role: petugas`)**: Penanganan tiket masuk, pembaruan status dan catatan tindak lanjut, pengalihan tiket, serta peninjauan (review) hasil prediksi AI.
- **Portal Super Admin (`role: superadmin`)**: Analitik eksekutif, manajemen pengguna, master kategori, master layanan, master lokasi kampus, dan pengumuman kampus.
- **Integrasi AI IndoBERT (Opsional / Fail-Safe)**: Klasifikasi otomatis 6 kategori pengaduan dengan fallback aman ke mode mock atau antrean manual apabila layanan Python belum aktif.

### Kategori Pengaduan

| ID | Kode | Kategori |
| :--- | :--- | :--- |
| 1 | `FAS` | Fasilitas dan Sarana Prasarana |
| 2 | `IT` | Teknologi Informasi dan Jaringan |
| 3 | `KBR` | Kebersihan dan Lingkungan Kampus |
| 4 | `KMN` | Keamanan dan Ketertiban Kampus |
| 5 | `AKD` | Akademik dan Layanan Kemahasiswaan |
| 6 | `ANM` | Penanganan Anomali dan Kasus Khusus |

## Teknologi

- **Backend**: PHP `8.3`, Laravel `13.17`
- **Frontend**: Blade, Tailwind CSS `4.0`, Vite `8.0`
- **Database**: MySQL (`DB_DATABASE=layanan_kampus` secara default di `.env.example`)
- **AI Microservice (terpisah di Google Drive)**: Python, FastAPI, Uvicorn, PyTorch, Hugging Face Transformers (`indobenchmark/indobert-base-p1`)

## Instalasi Aplikasi Laravel

1. Clone repository dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/RoyulAmin/Tubes-IPPL-Peduli-Kampus.git
   cd Tubes-IPPL-Peduli-Kampus
   ```
2. Pasang dependensi PHP dan frontend:
   ```bash
   composer install
   npm install
   ```
3. Siapkan file environment dan application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database MySQL (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada file `.env`.
4. Jalankan migrasi, seeder, symlink storage, dan build aset:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```
5. Jalankan server pengembangan Laravel:
   ```bash
   php artisan serve
   ```
   Atau gunakan mode development gabungan melalui `composer run dev`.

---

## Sekilas Tentang Layanan AI IndoBERT

Untuk membantu mengkategorikan laporan mahasiswa secara otomatis, Telkomplain menggunakan microservice **Python FastAPI** berbasis model **`indobenchmark/indobert-base-p1`** yang telah di-*fine-tune* ke **6 kategori** pengaduan (`FAS`, `IT`, `KBR`, `KMN`, `AKD`, `ANM`).

Alur kerjanya secara ringkas:
1. Mahasiswa mengisi judul dan deskripsi pengaduan di portal `/pengaduan/student/create`.
2. Laravel (`App\Services\IndoBertService`) mengirim permintaan `POST` ke endpoint FastAPI `http://127.0.0.1:8001/api/v1/predict`.
3. Server FastAPI memproses teks dengan tokenizer dan model IndoBERT, mengembalikan `predicted_category_id`, `predicted_service_id`, `predicted_priority`, dan nilai `confidence`.
4. Jika skor `confidence` berada di bawah ambang batas default (`0.55`), prediksi otomatis dialihkan ke kategori anomali/khusus (`ANM`, ID `6`) agar dapat diverifikasi manual oleh petugas.
5. Jika service Python tidak aktif atau melewati timeout (maksimal 3 detik), Laravel tetap berjalan normal melalui fallback manual atau mode mock (`INDOBERT_MOCK=true`).

Karena ukuran bobot model (`model.safetensors`, sekitar 475 MB) dan environment Python terlalu besar untuk disimpan di GitHub, seluruh paket **`ai-service`** disediakan terpisah melalui Google Drive.

### Unduhan `ai-service.zip`

- **Google Drive**: [ai-service.zip](https://drive.google.com/file/d/1P3GoJ94-_BwYCMOLZY1fcgrxMZmtiQAt/view?usp=sharing)

---

## Tutorial Pemasangan & Konfigurasi IndoBERT

### 1. Ekstrak File ke Folder `ai-service/`

1. Unduh **`ai-service.zip`** dari tautan Google Drive di atas.
2. Ekstrak isinya ke folder `ai-service/` di root proyek Laravel ini (di dalam folder `Tubes-IPPL-Peduli-Kampus/ai-service/`).
3. Pastikan struktur utamanya menjadi seperti berikut (tidak bersarang ganda seperti `ai-service/ai-service/`):
   ```text
   Tubes-IPPL-Peduli-Kampus/
   └── ai-service/
       ├── main.py
       ├── requirements.txt
       ├── dataset/
       │   └── telkomplain_6cat_starter.csv
       ├── notebooks/
       │   └── train_indobert.ipynb
       ├── model/
       │   ├── config.json
       │   ├── model.safetensors
       │   ├── tokenizer.json
       │   └── tokenizer_config.json
       └── README.md
   ```
   > **Catatan:** Paket zip ini belum menyertakan virtual environment Python (`.venv/`) agar ukuran file lebih ringan dan kompatibel lintas perangkat. Buat `.venv/` baru pada langkah berikutnya.

### 2. Siapkan Virtual Environment & Install Dependensi Python

Pastikan **Python 3.10+** sudah terpasang, lalu jalankan perintah berikut dari root proyek.

**Windows (PowerShell):**
```powershell
cd ai-service
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
```

**macOS / Linux:**
```bash
cd ai-service
python3 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
```

### 3. Jalankan Server FastAPI IndoBERT

Masih dari dalam folder `ai-service/` dengan virtual environment aktif:
```bash
uvicorn main:app --host 127.0.0.1 --port 8001
```

Verifikasi bahwa server dan model sudah termuat dengan membuka:
```text
http://127.0.0.1:8001/health
```
Pastikan respons JSON menampilkan `"status": "ok"` dan `"model_loaded": true`.

### 4. Konfigurasi di Aplikasi Laravel (`.env`)

Buka file `.env` pada root proyek Laravel, lalu sesuaikan konfigurasi berikut agar terhubung ke server FastAPI:

```env
INDOBERT_API_URL=http://127.0.0.1:8001/api/v1/predict
INDOBERT_TIMEOUT=3
INDOBERT_MOCK=false
```

Penjelasan variabel (dibaca melalui `config/services.php`):
- `INDOBERT_API_URL`: URL endpoint prediksi FastAPI. Default: `http://127.0.0.1:8001/api/v1/predict`.
- `INDOBERT_TIMEOUT`: batas waktu permintaan HTTP dalam detik. Nilai di kode dibatasi antara `1` hingga `3` detik agar pengajuan tiket tetap responsif.
- `INDOBERT_MOCK`:
  - `false`: menggunakan server FastAPI IndoBERT asli.
  - `true`: menggunakan simulasi lokal berbasis kata kunci (tanpa perlu menjalankan server Python).

Setelah mengubah `.env`, bersihkan cache konfigurasi jika sebelumnya pernah di-cache:
```bash
php artisan config:clear
```

### 5. Uji Cepat Endpoint Prediksi (Opsional)

Untuk memastikan endpoint prediksi berfungsi dari terminal:

**Windows (PowerShell):**
```powershell
Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8001/api/v1/predict `
  -ContentType "application/json" `
  -Body '{"judul":"WiFi lambat di GKU","deskripsi":"Koneksi internet sering terputus saat kuliah."}'
```

**macOS / Linux / Git Bash:**
```bash
curl -X POST http://127.0.0.1:8001/api/v1/predict \
  -H "Content-Type: application/json" \
  -d '{"judul":"WiFi lambat di GKU","deskripsi":"Koneksi internet sering terputus saat kuliah."}'
```

### Menjalankan Tanpa Server Python (Mode Mock)

Jika hanya ingin menjalankan aplikasi Laravel tanpa mengunduh bobot model IndoBERT, biarkan konfigurasi default pada `.env`:
```env
INDOBERT_MOCK=true
```
Dalam mode ini, Laravel otomatis menjalankan klasifikasi simulasi berbasis kata kunci dari `App\Services\IndoBertService`.

---

## Troubleshooting Singkat

- **`"model_loaded": false` di `/health`**: Pastikan file `config.json` dan `model.safetensors` berada langsung di dalam `ai-service/model/` (bukan di subfolder ekstra).
- **Koneksi ditolak / timeout dari Laravel**: Pastikan server `uvicorn` berjalan di `127.0.0.1:8001` dan nilai `INDOBERT_API_URL` sesuai. Jika sedang memakai host/port berbeda, sesuaikan nilainya di `.env`.
- **Perubahan `.env` tidak terbaca**: Jalankan `php artisan config:clear` lalu ulangi permintaan.
