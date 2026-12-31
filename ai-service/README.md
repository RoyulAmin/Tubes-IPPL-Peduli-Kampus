# ai-service (IndoBERT NLP Service)

Folder ini disiapkan untuk microservice klasifikasi pengaduan otomatis berbasis **IndoBERT (`indobenchmark/indobert-base-p1`)** menggunakan FastAPI.

Karena ukuran model dan environment Python cukup besar untuk GitHub, seluruh isi folder **`ai-service`** disimpan di Google Drive:

- **Download**: [ai-service.zip](https://drive.google.com/file/d/1P3GoJ94-_BwYCMOLZY1fcgrxMZmtiQAt/view?usp=sharing)

## Ringkasan Pemasangan

1. Unduh dan ekstrak `ai-service.zip` ke folder ini sehingga `main.py`, `requirements.txt`, dan `model/config.json` berada langsung di dalam `ai-service/`.
2. Buat virtual environment Python baru dan pasang dependensi:
   ```powershell
   # Windows PowerShell
   python -m venv .venv
   .\.venv\Scripts\Activate.ps1
   pip install -r requirements.txt
   ```
3. Jalankan server FastAPI:
   ```bash
   uvicorn main:app --host 127.0.0.1 --port 8001
   ```
4. Atur file `.env` di root proyek Laravel:
   ```env
   INDOBERT_API_URL=http://127.0.0.1:8001/api/v1/predict
   INDOBERT_TIMEOUT=3
   INDOBERT_MOCK=false
   ```

Panduan lengkap instalasi, pengujian endpoint, dan troubleshooting tersedia di [README.md](../README.md) pada root repository.
